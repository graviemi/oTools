<?php

namespace oTools\Data\Validation\Types;

use oTools\Exception;

/**
 * Chaîne validée par une expression régulière fournie au constructeur :
 * new Text('/\A[A-Z]{3}\z/')
 */
class Text extends TypeAbstract
{
	public function __construct(protected string $pattern)
	{
		if (@preg_match($pattern, '') === false)
			throw new Exception('Expression régulière invalide : %s', $pattern);
	}

	public function validate(string $literal) : bool
	{
		return preg_match($this->pattern, $literal) === 1;
	}
}
