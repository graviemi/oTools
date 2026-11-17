<?php

namespace oTools\Data\Validation;

use ArrayObject,
	oTools\Exception,
	oTools\Data\Validation\Types\TypeInterface,
	oTools\Expressions\Parser,
	oTools\Expressions\Evaluators\Calculate;

/* Schéma de validation : des champs nommés et typés, et des contraintes
   exprimées sous forme d'expressions booléennes référençant ces noms.

     $schema = (new Schema())
       ->field('age', new NaturalInteger)
       ->field('code', new Text('/\A[A-Z]{3}\z/'))
       ->field('remarque', new Text('/\A.{0,200}\z/'), true)   // facultatif
       ->field('debut', new ISO8601)
       ->field('fin', new ISO8601)
       ->constraint('age >= 18 && age < 120')
       ->constraint('ts(fin) > ts(debut)');

     $errors = $schema->validate($_POST);   // vide = valide
*/
class Schema
{
	/** nom du champ => TypeInterface */
	protected array $types = [];
	/** nom du champ => true pour les champs facultatifs */
	protected array $optional = [];
	/** expression source => Node */
	protected array $constraints = [];
	protected Parser $parser;

	public function __construct()
	{
		$this->parser = new Parser();
	}

	/* un champ facultatif absent n'est pas une erreur, et les contraintes
	   qui le référencent ne sont pas évaluées */
	public function field(string $name, TypeInterface $type, bool $optional = false) : static
	{
		if (preg_match('/\A' . Parser::SYMBOL . '\z/', $name) !== 1
			|| in_array(strtolower($name), ['true','false'], true))
			throw new Exception('Nom de champ invalide : "%s"', $name);
		$this->types[$name] = $type;
		if ($optional)
			$this->optional[$name] = true;
		else
			unset($this->optional[$name]);
		return $this;
	}

	/* l'expression est analysée immédiatement : une erreur de syntaxe
	   est levée à la construction du schéma */
	public function constraint(string $expression) : static
	{
		$this->constraints[$expression] = $this->parser->parse($expression);
		return $this;
	}

	/* retourne les erreurs indexées par nom de champ ou par expression */
	public function validate(array $values) : ArrayObject
	{
		$errors = new ArrayObject();
		$symbols = [];
		$absent = [];
		foreach ($this->types as $name => $type)
		{
			$literal = $values[$name] ?? null;
			if ($literal === null && isset($this->optional[$name]))
				$absent[] = $name;
			elseif (! is_string($literal))
				$errors[$name] = sprintf('champ "%s" manquant', $name);
			elseif (! $type->validate($literal))
				$errors[$name] = sprintf('type invalide pour "%s"', $name);
			else
				$symbols[$name] = $type->convert($literal);
		}
		// inutile d'évaluer des contraintes sur des valeurs invalides
		if (count($errors) > 0)
			return $errors;

		$calculate = new Calculate($symbols);
		foreach ($this->constraints as $expression => $node)
		{
			if (count(array_intersect($node->symbols(), $absent)) > 0)
				continue;
			try {
				$satisfied = $node->evaluate($calculate) === true;
			} catch (Exception $e) {
				$errors[$expression] = $e->getMessage();
				continue;
			}
			if (! $satisfied)
				$errors[$expression] = sprintf('contrainte non respectée : %s', $expression);
		}
		return $errors;
	}
}
