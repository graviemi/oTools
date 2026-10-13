<?php

namespace oTools\Template;

use DateTimeInterface,
	Stringable,
	oTools\Exception,
	oTools\Template\Filters\FilterInterface,
	oTools\Template\Nodes\Section;

class Template
{
	protected Section $tree;

	/* $filters complète ou remplace les filtres prédéfinis : nom => classe */
	public function __construct(string $template, array $filters = [])
	{
		$this->tree = (new Parser($filters))->parse($template);
	}

	/* $filter est appliqué à la valeur finale de chaque {{...}} */
	public function render(array $sources, ?FilterInterface $filter = null) : mixed
	{
		return $this->tree->evaluate($sources, $filter);
	}

	/** arbre syntaxique, pour vérifier les références avant tout rendu */
	public function tree() : Section
	{
		return $this->tree;
	}

	/* conversion en chaîne d'une valeur insérée dans du texte */
	public static function string(mixed $value) : string
	{
		return match (true) {
			is_string($value) => $value,
			is_int($value), is_float($value), $value instanceof Stringable => (string) $value,
			is_bool($value) => $value ? 'true' : 'false',
			$value instanceof DateTimeInterface => $value->format(DATE_ATOM),
			default => throw new Exception('Valeur de type %s non convertible en chaîne', get_debug_type($value)),
		};
	}
}
