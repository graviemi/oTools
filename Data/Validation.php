<?php

namespace oTools\Data;

use oTools\Exception;

class Validation
{
	protected static function validate(string $value, string $type)
	{
		if (preg_match('|/([^/\\\\]*(?:\\\\.[^/\\\\])*)/|',$type) === 1)
			return preg_match(stripcslashes($type),$value) === 1;
		$class = sprintf('\\oTools\\Data\\Validation\\Types\\%s',$type);
		if (! class_exists($class))
			return false;
		return $class::validate($value);
	}


	protected static function verify(array $values, array $expressions)
	{
		
	}
}