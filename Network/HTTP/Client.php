<?php

namespace oTools\Network\HTTP;

use CurlHandle;

/* exécute des Request ; le corps de la réponse est écrit dans un fichier temporaire
   supprimé avec la Response, sauf s'il est déplacé (Response::moveBodyTo()) */
class Client
{
	protected ?CurlHandle $_handle = null;
	protected string $_directory;
	protected string $_reason = '';
	protected int $_status = 0;
	protected array $_headers = [];

	/* $directory : répertoire des fichiers temporaires, celui du système par défaut */
	public function __construct(?string $directory = null)
	{
		$this->_directory = $directory ?? sys_get_temp_dir();
	}

	public function send(Request $request) : Response
	{
		if (($path = @tempnam($this->_directory, 'http-')) === false)
			throw new Exception('cannot create temporary file in "%s"', $this->_directory);
		if (($file = @fopen($path, 'wb')) === false)
		{
			@unlink($path);
			throw new Exception('cannot open temporary file "%s"', $path);
		}
		try {
			$this->exec($request, $file);
		} catch (Exception $e) {
			fclose($file);
			@unlink($path);
			throw $e;
		}
		fclose($file);
		return new Response($this->_status, $this->_reason, $this->_headers, $path, true);
	}

	protected function exec(Request $request, $file) : void
	{
		if ($this->_handle === null)
			$this->_handle = curl_init();
		else
			curl_reset($this->_handle);
		$this->_status = 0;
		$this->_reason = '';
		$this->_headers = [];
		$headers = $request->getHeaderLines();
		$options = [
			CURLOPT_URL => $request->getURL(),
			CURLOPT_PROTOCOLS_STR => 'http,https',
			CURLOPT_REDIR_PROTOCOLS_STR => 'http,https',
			CURLOPT_FOLLOWLOCATION => $request->getRedirects() > 0,
			CURLOPT_MAXREDIRS => $request->getRedirects(),
			CURLOPT_CONNECTTIMEOUT => $request->getConnectTimeout(),
			CURLOPT_TIMEOUT => $request->getTimeout(),
			CURLOPT_SSL_VERIFYPEER => $request->getVerify(),
			CURLOPT_SSL_VERIFYHOST => $request->getVerify() ? 2 : 0,
			CURLOPT_FILE => $file,
			CURLOPT_HEADERFUNCTION => [$this, 'header'],
		];
		switch ($method = $request->getMethod())
		{
			case 'GET':
				$options[CURLOPT_HTTPGET] = true;
				break;
			case 'HEAD':
				$options[CURLOPT_NOBODY] = true;
				break;
			default:
				$options[CURLOPT_CUSTOMREQUEST] = $method;
		}
		if (($body = $request->getBody()) !== null)
			$options[CURLOPT_POSTFIELDS] = $body;
		elseif (($stream = $request->getStream()) !== null)
		{
			$options[CURLOPT_UPLOAD] = true;
			$options[CURLOPT_INFILE] = $stream;
			if (($length = $request->getLength()) !== null)
				$options[CURLOPT_INFILESIZE] = $length;
		}
		// curl attend sinon "100 Continue" avant d'envoyer un corps
		if (($body !== null || $request->getStream() !== null) && ! $request->hasHeader('Expect'))
			$headers[] = 'Expect:';
		$options[CURLOPT_HTTPHEADER] = $headers;
		if (($authentication = $request->getAuthentication()) !== null)
		{
			[$type, $username, $password] = $authentication;
			$options[CURLOPT_HTTPAUTH] = $type === 'digest' ? CURLAUTH_DIGEST : CURLAUTH_BASIC;
			$options[CURLOPT_USERNAME] = $username;
			$options[CURLOPT_PASSWORD] = $password;
		}
		if (! curl_setopt_array($this->_handle, $options))
			throw new Exception('curl options error : %s', curl_error($this->_handle));
		if (curl_exec($this->_handle) === false)
			throw new ConnectionException(curl_errno($this->_handle), 'HTTP request to "%s" failed : %s', $request->getURL(), curl_error($this->_handle));
	}

	/* appelée par curl pour chaque ligne d'en-tête ; une ligne de statut (redirection, 100 Continue)
	   annule les en-têtes de la réponse précédente */
	public function header(CurlHandle $handle, string $line) : int
	{
		if (preg_match('/\AHTTP\/\S+\s+(\d{3})(?:\s+([^\r\n]*))?/', $line, $matches))
		{
			$this->_status = (int) $matches[1];
			$this->_reason = $matches[2] ?? '';
			$this->_headers = [];
		}
		elseif (preg_match('/\A([^:\s]+)\s*:\s*([^\r\n]*)/', $line, $matches))
			$this->_headers[strtolower($matches[1])][] = trim($matches[2]);
		return strlen($line);
	}
}
