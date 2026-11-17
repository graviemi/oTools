<?php

namespace oTools\Data\Validation\Types;

/**
 * Adresse IPv4 en notation décimale pointée : 192.168.0.1
 */
class IPv4 extends TypeAbstract
{
	public function validate(string $literal) : bool
	{
		return filter_var($literal, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
	}
}
