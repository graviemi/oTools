<?php

namespace oTools\Template\Filters;

use oTools\Template\Template;

/* valeur d'en-tête HTTP : refuse CR, LF et l'octet nul, qui permettraient d'injecter des en-têtes */
class Header extends EscapeAbstract
{
	public function apply(mixed $value) : mixed
	{
		$value = Template::string($value);
		if (strpbrk($value, "\r\n\0") !== false)
			throw new FilterException('Caractère interdit dans un en-tête HTTP');
		return $value;
	}
}
