<?php

namespace oTools\Template\Filters;

use oTools\Template\Template;

/* valeur insérée dans un segment de chemin ou un paramètre d'URL (RFC 3986) */
class Url extends EscapeAbstract
{
	public function apply(mixed $value) : mixed
	{
		return rawurlencode(Template::string($value));
	}
}
