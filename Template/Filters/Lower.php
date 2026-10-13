<?php

namespace oTools\Template\Filters;

use oTools\Template\Template;

class Lower extends FilterAbstract
{
	public function apply(mixed $value) : mixed
	{
		return mb_strtolower(Template::string($value), 'UTF-8');
	}
}
