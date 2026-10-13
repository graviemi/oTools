<?php

namespace oTools\Template\Filters;

/* absence explicite d'échappement : la valeur est insérée telle quelle */
class Raw extends EscapeAbstract
{
	public function apply(mixed $value) : mixed
	{
		return $value;
	}
}
