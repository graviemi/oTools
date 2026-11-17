<?php

namespace oTools\Expressions\Evaluators;

abstract class Evaluator implements IEvaluator
{
	protected array $_operations = [];
	protected array $_symbolTable = [];

	public function __construct(array $symbolTable)
	{
		$this->_symbolTable = $symbolTable;
	}
}