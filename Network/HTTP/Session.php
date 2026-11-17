<?php

namespace oTools\HTTP;

class Session
{
	protected static array $_defaultOptions = [
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_MAXREDIRS => 3,
		CURLOPT_CONNECTTIMEOUT => 5
	];

	protected string $_host;
	protected string|null $_cachePath;
	protected string|null $_cookiesPath;
	protected array $request_header = [];
	protected string $response;
	protected array $infos;
	protected array $redirect = [];
	protected int $error_number;
	protected string $error_message;

	public function __construct(string $host, string|null $cachePath = null, string|null $cookiesPath = null)
	{
		$this->_host = $host;
		$this->_cachePath = $cachePath;
		$this->_cookiesPath = $cookiesPath;
	}

	protected function resetOptions()
	{
		$this->_options = self::$_defaultOptions;
	}

	public function setOption(int $option, $value)
	{
		$this->options[$option] = $value;
	}

	public function get(string $url)
	{}
}