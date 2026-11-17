<?php

namespace oTools\Expressions\Evaluators;

interface IEvaluator
{
	public function evaluate(string|null $operator, mixed ...$values) : mixed;
}