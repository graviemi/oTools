<?php

namespace oTools\Data\Validation\Types;

/**
 * Octal, préfixe 0o optionnel, insensible à la casse : 755, 0o755
 */
class Octal extends TypeAbstract
{
	protected const PATTERN = '/\A(0o)?[0-7]+\z/i';

	public function convert(string $literal) : int|float
	{
		return octdec(preg_replace('/\A0o/i', '', $literal));
	}
}
