<?php

namespace oTools\Data\Validation\Types;

/**
 * Entier relatif : 42, -42, +42
 */
class RelativeInteger extends TypeAbstract
{
	protected const PATTERN = '/\A[+-]?\d+\z/';

	public function convert(string $literal) : int
	{
		return (int)$literal;
	}
}
