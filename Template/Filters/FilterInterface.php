<?php

namespace oTools\Template\Filters;

interface FilterInterface
{
	/** $argument : texte suivant ":" dans le gabarit, null en son absence */
	public function __construct(?string $argument = null);

	public function apply(mixed $value) : mixed;

	/** vrai pour un filtre d'échappement, qui doit terminer la chaîne de filtres */
	public function escapes() : bool;
}
