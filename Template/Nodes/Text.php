<?php

namespace oTools\Template\Nodes;

/* chaîne littérale : texte du gabarit ou littéral entre guillemets */
class Text extends Node
{
	public function __construct(protected string $text)
	{}

	public function text() : string
	{
		return $this->text;
	}

	public function evaluate(array $sources) : mixed
	{
		return $this->text;
	}
}
