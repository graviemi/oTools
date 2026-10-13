<?php

namespace oTools\Template\Filters;

use oTools\Exception;

/* filtre de transformation sans argument */
abstract class FilterAbstract implements FilterInterface
{
	public function __construct(?string $argument = null)
	{
		if ($argument !== null)
			throw new Exception('Le filtre "%s" n\'accepte pas d\'argument', static::name());
	}

	public function escapes() : bool
	{
		return false;
	}

	protected static function name() : string
	{
		return strtolower(substr(strrchr(static::class, '\\'), 1));
	}
}
