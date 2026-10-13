<?php

namespace oTools\Template\Filters;

use oTools\Template\Template;

/* valeur d'attribut insérée dans un DN LDAP (RFC 4514) */
class Dn extends EscapeAbstract
{
	public function apply(mixed $value) : mixed
	{
		$raw = Template::string($value);
		$value = strtr($raw, [
			'\\' => '\\\\', ',' => '\,', '+' => '\+', '"' => '\"', '<' => '\<',
			'>' => '\>', ';' => '\;', '=' => '\=', "\0" => '\00',
		]);
		// espace ou "#" initial, espace final
		if ($raw !== '' && ($raw[0] === ' ' || $raw[0] === '#'))
			$value = '\\' . $value;
		if (strlen($raw) > 1 && $raw[-1] === ' ')
			$value = substr($value, 0, -1) . '\ ';
		return $value;
	}
}
