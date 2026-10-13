<?php

namespace oTools\Template\Filters;

use oTools\Exception,
	oTools\Template\Template;

/* nom de fichier sans répertoire : refuse "/", "\", l'octet nul, "." et ".." */
class Path extends EscapeAbstract
{
	public function apply(mixed $value) : mixed
	{
		$value = Template::string($value);
		if ($value === '' || $value === '.' || $value === '..' || strpbrk($value, "/\\\0") !== false)
			throw new Exception('Nom de fichier invalide : "%s"', $value);
		return $value;
	}
}
