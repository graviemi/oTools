<?php

namespace oTools\Expressions\Nodes;

use DateTimeImmutable,
	DateMalformedStringException,
	oTools\Exception;
use oTools\Expressions\Evaluators\IEvaluator;

class Value extends Node
{
	public function __construct(protected string $value, protected string $type)
	{}

	protected function _type_integer(string $v)
	{
		return (int)$v;
	}

	protected function _type_boolean(string $v)
	{
		return strtolower($v) === 'true';
	}

	protected function _type_float(string $v)
	{
		return (float)$v;
	}

	protected function _type_date(string $v)
	{
		// sans ce contrôle, DateTimeImmutable reporte silencieusement (30 février => 2 mars)
		[$year, $month, $day] = array_map('intval', explode('-', substr($v, 0, 10)));
		if (! checkdate($month, $day, $year))
			throw new Exception('Date invalide : %s', $v);
		try {
			return new DateTimeImmutable($v);
		} catch (DateMalformedStringException $e) {
			throw new Exception('Date invalide : %s', $v);
		}
	}

	public function evaluate(IEvaluator $evaluator) : mixed
	{
		$convert = sprintf('_type_%s',$this->type);
		if (method_exists($this,$convert))
			return $evaluator->evaluate(null,$this->$convert($this->value));
		return $evaluator->evaluate(null,$this->value);
	}
}