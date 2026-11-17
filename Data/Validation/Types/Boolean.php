<?php

namespace oTools\Data\Validation\Types;

/**
 * Booléen, insensible à la casse : true, FALSE, True
 */
class Boolean extends TypeAbstract
{
	protected const PATTERN = '/\A(true|false)\z/i';

	public function convert(string $literal) : bool
	{
		return strtolower($literal) === 'true';
	}
}
