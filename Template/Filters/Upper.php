<?php

namespace oTools\Template\Filters;

use oTools\Template\Template;

class Upper extends FilterAbstract
{
	public function apply(mixed $value) : mixed
	{
		return mb_strtoupper(Template::string($value), 'UTF-8');
	}
}
