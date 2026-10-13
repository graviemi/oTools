<?php

namespace oTools\Template\Filters;

use oTools\Template\Template;

class Html extends EscapeAbstract
{
	public function apply(mixed $value) : mixed
	{
		return htmlspecialchars(Template::string($value), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
	}
}
