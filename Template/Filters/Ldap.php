<?php

namespace oTools\Template\Filters;

use oTools\Template\Template;

/* valeur insérée dans un filtre de recherche LDAP (RFC 4515) */
class Ldap extends EscapeAbstract
{
	public function apply(mixed $value) : mixed
	{
		return strtr(Template::string($value), ['\\' => '\5c', '*' => '\2a', '(' => '\28', ')' => '\29', "\0" => '\00']);
	}
}
