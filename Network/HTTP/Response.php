<?php

namespace oTools\Network\HTTP;

class Response
{
	protected int $_status;
	protected string $_reason;
	protected array $_headers;
	protected ?string $_bodyPath;
	protected bool $_owned;

	public function __construct(int $status, string $reason, array $headers, ?string $bodyPath = null, bool $owned = false)
	{
		$this->_status = $status;
		$this->_reason = $reason;
		$this->_headers = [];
		foreach ($headers as $name => $values)
			$this->_headers[strtolower($name)] = is_array($values) ? array_values($values) : [(string)$values];
		$this->_bodyPath = $bodyPath;
		$this->_owned = $owned && $bodyPath !== null;
	}

	public function __destruct()
	{
		if ($this->_owned && $this->_bodyPath !== null && is_file($this->_bodyPath))
			@unlink($this->_bodyPath);
	}

	public function status() : int
	{
		return $this->_status;
	}

	public function reason() : string
	{
		return $this->_reason;
	}

	public function headers() : array
	{
		return $this->_headers;
	}

	public function header(string $name) : ?string
	{
		$lc = strtolower($name);
		if (! isset($this->_headers[$lc]))
			return null;
		return $this->_headers[$lc][0];
	}

	public function headerAll(string $name) : array
	{
		return $this->_headers[strtolower($name)] ?? [];
	}

	public function bodyPath() : ?string
	{
		return $this->_bodyPath;
	}

	public function bodyStream()
	{
		if ($this->_bodyPath === null)
			return null;
		$fp = @fopen($this->_bodyPath,'rb');
		if ($fp === false)
			throw new Exception('cannot open body file "%s"',$this->_bodyPath);
		return $fp;
	}

	public function body() : string
	{
		if ($this->_bodyPath === null)
			return '';
		$data = @file_get_contents($this->_bodyPath);
		if ($data === false)
			throw new Exception('cannot read body file "%s"',$this->_bodyPath);
		return $data;
	}

	public function emit() : void
	{
		if ($this->_bodyPath === null)
			return;
		if (@readfile($this->_bodyPath) === false)
			throw new Exception('cannot read body file "%s"',$this->_bodyPath);
	}

	public function moveBodyTo(string $path) : void
	{
		if ($this->_bodyPath === null)
			throw new Exception('no body to move');
		if (! @rename($this->_bodyPath,$path))
		{
			if (! @copy($this->_bodyPath,$path))
				throw new Exception('cannot move body to "%s"',$path);
			@unlink($this->_bodyPath);
		}
		$this->_bodyPath = $path;
		$this->_owned = false;
	}

	public function releaseBody() : ?string
	{
		$path = $this->_bodyPath;
		$this->_owned = false;
		return $path;
	}
}
