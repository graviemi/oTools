<?php

namespace oTools\Template\Filters;

use oTools\Template\Template;

class Trim extends FilterAbstract
{
	public function apply(mixed $value) : mixed
	{
		return trim(Template::string($value));
	}
}
