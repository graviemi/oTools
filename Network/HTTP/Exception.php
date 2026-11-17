<?php

namespace oTools\Network\HTTP;

class Exception extends \Exception
{
	public function __construct(string $message,...$args)
	{
		parent::__construct(vsprintf($message,$args));
	}
}
