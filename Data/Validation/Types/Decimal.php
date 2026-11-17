<?php

namespace oTools\Data\Validation\Types;

/**
 * Décimal : 12, -12.5, +.5, 3.
 */
class Decimal extends TypeAbstract
{
	protected const PATTERN = '/\A[+-]?(\d+(\.\d*)?|\.\d+)\z/';

	public function convert(string $literal) : float
	{
		return (float)$literal;
	}
}
