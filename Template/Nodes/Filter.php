<?php

namespace oTools\Template\Nodes;

use oTools\Template\Filters\FilterInterface;

/* filtre appliqué à la valeur d'un nœud */
class Filter extends Node
{
	public function __construct(protected FilterInterface $filter, protected Node $node)
	{}

	public function filter() : FilterInterface
	{
		return $this->filter;
	}

	public function node() : Node
	{
		return $this->node;
	}

	public function escapes() : bool
	{
		return $this->filter->escapes();
	}

	/* un filtre de même classe que $forced est ignoré, $forced étant appliqué au résultat final */
	public function evaluate(array $sources, ?FilterInterface $forced = null) : mixed
	{
		$value = $this->node instanceof Filter ? $this->node->evaluate($sources, $forced) : $this->node->evaluate($sources);
		if ($forced !== null && $this->filter::class === $forced::class)
			return $value;
		return $this->filter->apply($value);
	}

	public function references() : array
	{
		return $this->node->references();
	}
}
