<?php

namespace oTools\Expressions\Nodes;

use oTools\Expressions\Evaluators\IEvaluator;

abstract class Node
{
	abstract public function evaluate(IEvaluator $evaluator) : mixed;

	/** noms des symboles référencés par l'expression */
	public function symbols() : array
	{
		return [];
	}
}