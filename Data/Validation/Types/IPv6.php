<?php

namespace oTools\Data\Validation\Types;

/**
 * Adresse IPv6, formes compressées incluses : 2001:db8::1, ::ffff:192.168.0.1
 */
class IPv6 extends TypeAbstract
{
	public function validate(string $literal) : bool
	{
		return filter_var($literal, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
	}
}
