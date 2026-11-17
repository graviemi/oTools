<?php

namespace oTools\Data\Validation\Types;

use DateTimeImmutable;

/**
 * Date ISO 8601 (format étendu), heure et fuseau optionnels :
 * 2026-10-02, 2026-10-02T14:30:00, 2026-10-02T14:30:00.123Z, 2026-10-02T14:30+02:00
 */
class ISO8601 extends TypeAbstract
{
	protected const PATTERN = '/\A(\d{4})-(\d{2})-(\d{2})(?:T([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d(?:[.,]\d+)?)?(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)?)?\z/';

	public function validate(string $literal) : bool
	{
		if (preg_match(static::PATTERN, $literal, $matches) !== 1)
			return false;
		return checkdate((int)$matches[2], (int)$matches[3], (int)$matches[1]);
	}

	public function convert(string $literal) : DateTimeImmutable
	{
		return new DateTimeImmutable(str_replace(',', '.', $literal));
	}
}
