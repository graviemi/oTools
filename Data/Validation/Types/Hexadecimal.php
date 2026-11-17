<?php

namespace oTools\Data\Validation\Types;

/**
 * Hexadécimal, préfixe 0x optionnel, insensible à la casse : 1F, 0xff
 */
class Hexadecimal extends TypeAbstract
{
	protected const PATTERN = '/\A(0x)?[0-9a-f]+\z/i';

	public function convert(string $literal) : int|float
	{
		return hexdec(preg_replace('/\A0x/i', '', $literal));
	}
}
