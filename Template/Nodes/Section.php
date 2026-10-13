<?php

namespace oTools\Template\Nodes;

use oTools\Template\Template,
	oTools\Template\Filters\FilterInterface;

/* suite de nœuds, rendue seulement si la valeur "source.nom" est présente ;
   sans nom, la section est inconditionnelle (racine du gabarit) */
class Section extends Node
{
	public function __construct(protected ?string $name, protected array $children)
	{}

	public function name() : ?string
	{
		return $this->name;
	}

	public function children() : array
	{
		return $this->children;
	}

	/* un seul enfant : sa valeur est rendue sans conversion en chaîne */
	public function evaluate(array $sources, ?FilterInterface $filter = null) : mixed
	{
		if ($this->name !== null && self::resolve($this->name, $sources) === null)
			return '';
		if (count($this->children) === 1)
			return $this->child($this->children[0], $sources, $filter);
		$result = '';
		foreach ($this->children as $child)
			$result .= Template::string($this->child($child, $sources, $filter));
		return $result;
	}

	/* $filter s'applique aux placeholders, pas au texte du gabarit */
	protected function child(Node $child, array $sources, ?FilterInterface $filter) : mixed
	{
		if ($child instanceof Section)
			return $child->evaluate($sources, $filter);
		if ($filter === null || $child instanceof Text)
			return $child->evaluate($sources);
		$value = $child instanceof Filter ? $child->evaluate($sources, $filter) : $child->evaluate($sources);
		return $filter->apply($value);
	}

	public function references() : array
	{
		$references = $this->name === null ? [] : [$this->name];
		foreach ($this->children as $child)
			$references = array_merge($references, $child->references());
		return array_values(array_unique($references));
	}
}
