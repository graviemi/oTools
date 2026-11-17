<?php

namespace oTools\Data\Validation\Types;

/**
 * Binaire, préfixe 0b optionnel, insensible à la casse : 1010, 0b1010
 */
class Binary extends TypeAbstract
{
	protected const PATTERN = '/\A(0b)?[01]+\z/i';

	public function convert(string $literal) : int|float
	{
		return bindec(preg_replace('/\A0b/i', '', $literal));
	}
}
