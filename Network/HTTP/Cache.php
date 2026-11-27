<?php

namespace oTools\Network\HTTP;

class Cache
{
	const CACHEABLE_STATUS = [200, 203, 300, 301, 308, 404, 410];
	const HEURISTIC_FRACTION = 0.1;
	const HEURISTIC_MAX_SECONDS = 86400;
	/** âge à partir duquel un fichier sans entrée valide est considéré comme abandonné */
	const ORPHAN_AGE = 3600;

	protected string $_directory;

	public function __construct(string $directory)
	{
		$this->_directory = rtrim($directory,'/');
		if (! is_dir($this->_directory))
		{
			if (! @mkdir($this->_directory,0700,true) && ! is_dir($this->_directory))
				throw new Exception('cannot create cache directory "%s"',$this->_directory);
		}
	}

	public function lookup(string $method, string $url) : ?Lookup
	{
		$key = self::keyFor($method,$url);
		$metaPath = $this->path($key,'meta');
		$bodyPath = $this->path($key,'body');

		if (! is_file($metaPath))
			return null;
		$raw = @file_get_contents($metaPath);
		if ($raw === false)
			return null;
		try
		{
			$meta = json_decode($raw,true,32,JSON_THROW_ON_ERROR);
		}
		catch (\JsonException $e)
		{
			return null;
		}
		if (! is_array($meta) || ! isset($meta['status'],$meta['headers'],$meta['expires_at']))
			return null;

		$body = is_file($bodyPath) ? $bodyPath : null;
		$response = new Response(
			(int)$meta['status'],
			(string)($meta['reason'] ?? ''),
			$meta['headers'],
			$body,
			false
		);
		$fresh = ((int)$meta['expires_at']) > time();
		$conditional = [];
		if (! $fresh)
		{
			if (($etag = $response->header('etag')) !== null)
				$conditional['If-None-Match'] = $etag;
			if (($lm = $response->header('last-modified')) !== null)
				$conditional['If-Modified-Since'] = $lm;
		}
		return new Lookup($response,$fresh,$conditional);
	}

	/* $ttl en secondes : plafond de la durée déduite des en-têtes, ou durée imposée si $force
	   (Cache-Control, Expires et Last-Modified sont alors ignorés) */
	public function store(string $method, string $url, Response $response, ?int $ttl = null, bool $force = false) : void
	{
		$now = time();
		if ($force)
		{
			if ($ttl === null || $ttl < 1)
				throw new Exception('forced cache requires a positive ttl');
			if (! self::isStorable($method,$response))
				return;
			$expiresAt = $now + $ttl;
		}
		else
		{
			if (! self::isCacheable($method,$response))
				return;
			$expiresAt = self::cap(self::computeExpiresAt($response,$now),$now,$ttl);
			if ($expiresAt === null
				&& $response->header('etag') === null
				&& $response->header('last-modified') === null)
				return;
		}

		$key = self::keyFor($method,$url);
		$metaPath = $this->path($key,'meta',true);
		$bodyPath = $this->path($key,'body');

		if ($response->bodyPath() !== null)
			$response->moveBodyTo($bodyPath);
		elseif (is_file($bodyPath))
			@unlink($bodyPath);

		$meta = [
			'status' => $response->status(),
			'reason' => $response->reason(),
			'headers' => $response->headers(),
			'stored_at' => $now,
			'expires_at' => $expiresAt ?? $now,
		];
		self::writeAtomic($metaPath,json_encode($meta,JSON_THROW_ON_ERROR));
	}

	public function revalidate(string $method, string $url, array $newHeaders, ?int $ttl = null, bool $force = false) : void
	{
		$key = self::keyFor($method,$url);
		$metaPath = $this->path($key,'meta');
		if (! is_file($metaPath))
			return;
		$raw = @file_get_contents($metaPath);
		if ($raw === false)
			return;
		try
		{
			$meta = json_decode($raw,true,32,JSON_THROW_ON_ERROR);
		}
		catch (\JsonException $e)
		{
			return;
		}
		$normalized = [];
		foreach ($newHeaders as $name => $values)
			$normalized[strtolower($name)] = is_array($values) ? array_values($values) : [(string)$values];
		$meta['headers'] = array_merge($meta['headers'],$normalized);
		$now = time();
		$fakeResp = new Response((int)$meta['status'],(string)($meta['reason'] ?? ''),$meta['headers']);
		$expiresAt = $force && $ttl !== null ? $now + $ttl : self::cap(self::computeExpiresAt($fakeResp,$now),$now,$ttl);
		$meta['expires_at'] = $expiresAt ?? $now;
		$meta['stored_at'] = $now;
		self::writeAtomic($metaPath,json_encode($meta,JSON_THROW_ON_ERROR));
	}

	/* nettoyage probabiliste : un appel sur $probability nettoie un sous-répertoire tiré au hasard */
	public function collect(int $probability, int $grace) : void
	{
		if ($probability < 1)
			throw new Exception('garbage collection probability must be positive');
		if (random_int(1,$probability) === 1)
			$this->purge($grace,sprintf('%02x',random_int(0,255)));
	}

	/* supprime les entrées périmées d'un sous-répertoire ("3f"), ou de tous si $prefix est null.
	   Une entrée revalidable (ETag ou Last-Modified) est gardée $grace secondes après son expiration :
	   un 304 évite alors de retransférer le corps. Les fichiers orphelins (.body sans .meta, .tmp,
	   .meta illisible) sont supprimés quand ils ont plus de ORPHAN_AGE secondes, pour ne pas
	   toucher une écriture en cours. */
	public function purge(int $grace, ?string $prefix = null) : void
	{
		if ($grace < 0)
			throw new Exception('garbage collection grace must not be negative');
		if ($prefix !== null && preg_match('/\A[0-9a-f]{2}\z/',$prefix) !== 1)
			throw new Exception('invalid cache prefix "%s"',$prefix);
		$directories = $prefix === null ? glob($this->_directory.'/[0-9a-f][0-9a-f]',GLOB_ONLYDIR) : [$this->_directory.'/'.$prefix];
		$now = time();
		foreach ($directories as $directory)
		{
			if (! is_dir($directory) || ($files = @scandir($directory)) === false)
				continue;
			foreach ($files as $file)
			{
				$path = $directory.'/'.$file;
				if (! is_file($path))
					continue;
				$old = ($mtime = @filemtime($path)) !== false && $mtime < $now - self::ORPHAN_AGE;
				$extension = pathinfo($file,PATHINFO_EXTENSION);
				$base = substr($path,0,-strlen($extension) - 1);
				if ($extension === 'body')
				{
					if ($old && ! is_file($base.'.meta'))
						@unlink($path);
				}
				elseif ($extension === 'meta')
				{
					$meta = json_decode((string) @file_get_contents($path),true);
					if (! is_array($meta) || ! isset($meta['expires_at']))
					{
						if ($old)
							self::remove($base);
						continue;
					}
					$revalidable = isset($meta['headers']['etag']) || isset($meta['headers']['last-modified']);
					if ((int) $meta['expires_at'] + ($revalidable ? $grace : 0) < $now)
						self::remove($base);
				}
				elseif ($old)
					@unlink($path);
			}
		}
	}

	protected static function remove(string $base) : void
	{
		@unlink($base.'.meta');
		@unlink($base.'.body');
	}

	/* comme Git : <répertoire>/<2 premiers caractères de la clé>/<reste de la clé>.<ext>,
	   pour éviter un répertoire unique contenant toutes les entrées */
	protected function path(string $key, string $ext, bool $create = false) : string
	{
		$directory = sprintf('%s/%s',$this->_directory,substr($key,0,2));
		if ($create && ! is_dir($directory))
		{
			if (! @mkdir($directory,0700) && ! is_dir($directory))
				throw new Exception('cannot create cache directory "%s"',$directory);
		}
		return sprintf('%s/%s.%s',$directory,substr($key,2),$ext);
	}

	public static function keyFor(string $method, string $url) : string
	{
		return sha1(strtoupper($method).' '.$url);
	}

	protected static function writeAtomic(string $path, string $content) : void
	{
		$tmp = $path.'.tmp';
		if (@file_put_contents($tmp,$content,LOCK_EX) === false)
			throw new Exception('cannot write "%s"',$tmp);
		if (! @rename($tmp,$path))
		{
			@unlink($tmp);
			throw new Exception('cannot rename "%s"',$path);
		}
	}

	protected static function cap(?int $expiresAt, int $now, ?int $ttl) : ?int
	{
		if ($expiresAt === null || $ttl === null)
			return $expiresAt;
		return min($expiresAt,$now + $ttl);
	}

	/* méthode et statut permettant la mise en cache, indépendamment des en-têtes */
	public static function isStorable(string $method, Response $response) : bool
	{
		return in_array(strtoupper($method),['GET','HEAD'],true)
			&& in_array($response->status(),self::CACHEABLE_STATUS,true);
	}

	public static function isCacheable(string $method, Response $response) : bool
	{
		if (! self::isStorable($method,$response))
			return false;
		$cc = self::parseCacheControl($response->header('cache-control') ?? '');
		if (isset($cc['no-store']))
			return false;
		if (isset($cc['private']))
			return false;
		return true;
	}

	public static function computeExpiresAt(Response $response, int $now) : ?int
	{
		$cc = self::parseCacheControl($response->header('cache-control') ?? '');
		if (isset($cc['no-cache']))
			return $now;
		if (isset($cc['s-maxage']))
			return $now + (int)$cc['s-maxage'];
		if (isset($cc['max-age']))
			return $now + (int)$cc['max-age'];
		if (($expires = $response->header('expires')) !== null)
		{
			$ts = strtotime($expires);
			if ($ts !== false)
			{
				$date = $response->header('date');
				$base = ($date !== null && ($d = strtotime($date)) !== false) ? $d : $now;
				return $now + max(0,$ts - $base);
			}
		}
		if (($lm = $response->header('last-modified')) !== null)
		{
			$ts = strtotime($lm);
			if ($ts !== false && $ts < $now)
			{
				$ttl = (int)min(self::HEURISTIC_MAX_SECONDS,($now - $ts) * self::HEURISTIC_FRACTION);
				if ($ttl > 0)
					return $now + $ttl;
			}
		}
		return null;
	}

	public static function parseCacheControl(string $header) : array
	{
		$out = [];
		if ($header === '')
			return $out;
		foreach (preg_split('/\s*,\s*/',$header) as $part)
		{
			if ($part === '')
				continue;
			if (strpos($part,'=') !== false)
			{
				[$k,$v] = explode('=',$part,2);
				$out[strtolower(trim($k))] = trim($v," \t\"");
			}
			else
				$out[strtolower(trim($part))] = true;
		}
		return $out;
	}
}
