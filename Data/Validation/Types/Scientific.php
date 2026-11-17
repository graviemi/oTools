<?php

namespace oTools\Data\Validation\Types;

/**
 * Décimal en notation exponentielle (exposant obligatoire) : 12e-3, -1.5E+10
 */
class Scientific extends TypeAbstract
{
	protected const PATTERN = '/\A[+-]?(\d+(\.\d*)?|\.\d+)e[+-]?\d+\z/i';

	public function convert(string $literal) : float
	{
		return (float)$literal;
	}
}
