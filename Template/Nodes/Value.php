<?php

namespace oTools\Template\Nodes;

use oTools\Exception;

/* valeur référencée par "source.nom", et valeur par défaut si elle est absente (??) */
class Value extends Node
{
	public function __construct(protected string $name, protected ?Node $default = null)
	{}

	public function name() : string
	{
		return $this->name;
	}

	public function default() : ?Node
	{
		return $this->default;
	}

	public function evaluate(array $sources) : mixed
	{
		if (($value = self::resolve($this->name, $sources)) !== null)
			return $value;
		if ($this->default === null)
			throw new Exception('Aucune valeur pour "%s"', $this->name);
		return $this->default->evaluate($sources);
	}

	public function references() : array
	{
		return array_merge([$this->name], $this->default?->references() ?? []);
	}
}
