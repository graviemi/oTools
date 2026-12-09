<?php

namespace oTools\Sessions\Identifiers;

use oTools\oToolsException;

class Cookie implements IdentifierInterface
{
	protected string|null $id = null; // session ID value
	protected string $name; // cookie name
	protected int $lifetime; // cookie time to live
	protected string $domain; // cookie definition domain
	protected string $path; // cookie definition path
	protected bool $secure; // true if only on secure HTTP (https)
	protected bool $httponly; // true if only on HTTP protocol
	protected ?string $samesite; // SameSite attribute : 'Strict', 'Lax', 'None' or null (no attribute)

	public function __construct(string $name,int $lifetime,string $domain,string $path = '/',bool $secure = true,bool $httponly = true,?string $samesite = null)
	{
		if (($samesite !== null) && (! in_array($samesite,['Strict','Lax','None'],true)))
			throw new oToolsException('invalid SameSite value "%s"',$samesite);
		if (($samesite === 'None') && (! $secure))
			throw new oToolsException('SameSite=None requires a secure cookie');
		$this->name = $name;
		$this->lifetime = $lifetime;
		$this->domain = $domain;
		$this->path = $path;
		$this->secure = $secure;
		$this->httponly = $httponly;
		$this->samesite = $samesite;
	}

	protected function _options(int $expires) : array
	{
		$options = [
			'expires' => $expires,
			'path' => $this->path,
			'domain' => $this->domain,
			'secure' => $this->secure,
			'httponly' => $this->httponly
		];
		if ($this->samesite !== null)
			$options['samesite'] = $this->samesite;
		return $options;
	}

	public function exists()
	{
		return isset($_COOKIE[$this->name]);
	}

	public function isSet()
	{
		return ($this->id !== null);
	}

	public function get()
	{
		if (! $this->isSet())
		{
			if (isset($_COOKIE[$this->name]))
				$this->id = $_COOKIE[$this->name];
			else
				$this->id = strtr(base64_encode(random_bytes(30)),'/+','_-');
			$this->touch();
		}
		return $this->id;
	}

	public function touch()
	{
		if ($this->isSet())
		{
			if (! setcookie($this->name,$this->id,$this->_options(time() + $this->lifetime)))
				throw new oToolsException('cannot create cookie "%s"',$this->name);
		}
	}

	public function forget()
	{
		if ($this->isSet())
		{
			if (! setcookie($this->name,'',$this->_options(time() - 60)))
				throw new oToolsException('cannot remove cookie "%s"',$this->name);
			$this->id = null;
		}
	}
}

