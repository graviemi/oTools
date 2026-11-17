<?php

namespace oTools\Expressions\Evaluators;

use DateTimeInterface,
	oTools\Exception;

/* Évaluateur qui produit du MathML de présentation à partir d'une expression,
   sur le même principe que Calculate : chaque opérande est d'abord transformée
   (ici en fragment MathML) puis combinée par l'opération courante.
   Toutes les opérations retournent une chaîne de caractères.

   Le résultat est un fragment (typiquement un <mrow>) ; pour un document
   autonome, l'encadrer dans <math> … </math>. */
class MathML extends Evaluator
{

	public function __construct(array $symbolTable = [])
	{
		parent::__construct($symbolTable);
		$this->_operations = [
			// un symbole se rend par son nom
			'symbol' => fn($name) => '<mi>' . $this->esc((string)$name) . '</mi>',
			// logique
			'||' => fn($x, $y) => $this->mrow($x, $this->mo('∨'), $y),
			'&&' => fn($x, $y) => $this->mrow($x, $this->mo('∧'), $y),
			'!'  => fn($x) => $this->mrow($this->mo('¬'), $x),
			// comparaison ('<' et '>' doivent être échappés en XML)
			'='  => fn($x, $y) => $this->mrow($x, $this->mo('='), $y),
			'<'  => fn($x, $y) => $this->mrow($x, $this->mo('&lt;'), $y),
			'>'  => fn($x, $y) => $this->mrow($x, $this->mo('&gt;'), $y),
			'<=' => fn($x, $y) => $this->mrow($x, $this->mo('≤'), $y),
			'>=' => fn($x, $y) => $this->mrow($x, $this->mo('≥'), $y),
			// bit à bit
			'|'  => fn($x, $y) => $this->mrow($x, $this->mo('|'), $y),
			'&'  => fn($x, $y) => $this->mrow($x, $this->mo('&amp;'), $y),
			// arithmétique ('+' et '-' sont unaires ou binaires)
			'+'  => fn(...$a) => count($a) === 1
				? $this->mrow($this->mo('+'), $a[0])
				: $this->mrow($a[0], $this->mo('+'), $a[1]),
			'-'  => fn(...$a) => count($a) === 1
				? $this->mrow($this->mo('−'), $a[0])
				: $this->mrow($a[0], $this->mo('−'), $a[1]),
			'*'  => fn($x, $y) => $this->mrow($x, $this->mo('·'), $y),
			'/'  => fn($x, $y) => '<mfrac>' . $x . $y . '</mfrac>',
			'%'  => fn($x, $y) => $this->mrow($x, $this->mo('mod'), $y),
			'^'  => fn($x, $y) => '<msup>' . $x . $y . '</msup>',
			// fonctions
			'abs'   => fn($x) => $this->mrow($this->mo('|'), $x, $this->mo('|')),
			'sqrt'  => fn($x) => '<msqrt>' . $x . '</msqrt>',
			'floor' => fn($x) => $this->mrow($this->mo('⌊'), $x, $this->mo('⌋')),
			'ceil'  => fn($x) => $this->mrow($this->mo('⌈'), $x, $this->mo('⌉')),
			'round' => fn($x, $p = null) => $this->func('round', $p === null ? [$x] : [$x, $p]),
			'min'   => fn(...$a) => $this->func('min', $a),
			'max'   => fn(...$a) => $this->func('max', $a),
			'pow'   => fn($x, $y) => '<msup>' . $x . $y . '</msup>',
			'ts'    => fn($x) => $this->func('ts', [$x]),
		];
	}

	public function evaluate(string|null $operator, mixed ...$values) : string
	{
		// valeur littérale
		if ($operator === null)
			return $this->literal($values[0] ?? null);
		if (isset($this->_operations[$operator]))
			return $this->_operations[$operator](...$values);
		throw new Exception("Opérateur inconnu : %s", $operator);
	}

	/* rend une valeur littérale (nombre, booléen, date, chaîne, null) */
	protected function literal(mixed $value) : string
	{
		if ($value === null)
			return '<mtext>null</mtext>';
		if (is_bool($value))
			return '<mtext>' . ($value ? 'true' : 'false') . '</mtext>';
		if (is_int($value) || is_float($value))
			return '<mn>' . $value . '</mn>';
		if ($value instanceof DateTimeInterface)
			return '<mtext>' . $this->esc($value->format('c')) . '</mtext>';
		return '<mtext>' . $this->esc((string)$value) . '</mtext>';
	}

	protected function mrow(string ...$parts) : string
	{
		return '<mrow>' . implode('', $parts) . '</mrow>';
	}

	protected function mo(string $symbol) : string
	{
		return '<mo>' . $symbol . '</mo>';
	}

	/* application de fonction : name( arg , arg , … ) */
	protected function func(string $name, array $args) : string
	{
		return $this->mrow(
			'<mi>' . $this->esc($name) . '</mi>',
			$this->mo('('),
			implode($this->mo(','), $args),
			$this->mo(')')
		);
	}

	protected function esc(string $s) : string
	{
		return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
	}
}
