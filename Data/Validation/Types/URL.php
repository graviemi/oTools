<?php

namespace oTools\Data\Validation\Types;

/**
 * URL absolue (RFC 2396) avec schéma : https://example.org/chemin?a=1
 */
class URL extends TypeAbstract
{
	public function validate(string $literal) : bool
	{
		return filter_var($literal, FILTER_VALIDATE_URL) !== false;
	}
}
