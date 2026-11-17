<?php

namespace oTools\Data\Validation\Types;

abstract class TypeAbstract implements TypeInterface
{
	/** Expression régulière validant le littéral (par défaut : ne valide rien) */
	protected const PATTERN = '/(?!)/';

	public function validate(string $literal) : bool
	{
		return preg_match(static::PATTERN, $literal) === 1;
	}

	/** Par défaut, le littéral est conservé tel quel */
	public function convert(string $literal) : mixed
	{
		return $literal;
	}
}
