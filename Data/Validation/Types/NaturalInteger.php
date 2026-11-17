<?php

namespace oTools\Data\Validation\Types;

/**
 * Entier naturel : 0, 42, 1234
 */
class NaturalInteger extends TypeAbstract
{
	protected const PATTERN = '/\A\d+\z/';

	public function convert(string $literal) : int
	{
		return (int)$literal;
	}
}
