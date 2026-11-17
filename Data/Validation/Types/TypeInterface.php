<?php

namespace oTools\Data\Validation\Types;

interface TypeInterface
{
	public function validate(string $literal) : bool;

	/** Convertit un littéral préalablement validé en valeur PHP */
	public function convert(string $literal) : mixed;
}
