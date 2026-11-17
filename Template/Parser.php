<?php

namespace oTools\Template;

use oTools\Exception,
	oTools\Data\Lexer,
	oTools\Template\Filters\FilterInterface,
	oTools\Template\Nodes\Node,
	oTools\Template\Nodes\Text,
	oTools\Template\Nodes\Value,
	oTools\Template\Nodes\Filter,
	oTools\Template\Nodes\Section;

/* Analyseur descendant récursif produisant un arbre de Node.

	Deux analyseurs lexicaux : le premier découpe le gabarit en texte et en balises,
   le second découpe le contenu d'une balise.
*/
class Parser
{
	/** Motif d'un nom : source, clé, filtre */
	public const SYMBOL = '[a-zA-Z_][a-zA-Z0-9_.]*';

	protected static array $templateRules = [
		['/\G\{\?(' . self::SYMBOL . ')\}/','open'],
		['/\G\{\?\}/','close'],
		['/\G\{\{((?:[^"}]|"(?:[^"\\\\]|\\\\.)*")+)\}\}/s','tag'],
		['/\G((?:(?!{[{?])[^\\\\]|\\\\.)+)/s','text'],
	];
	protected static array $tagRules = [
		['/\G\s+/','blank'],
		['/\G(\?\?)/','coalesce'],
		['/\G(\|)/','pipe'],
		['/\G(:)/','colon'],
		['/\G"([^"\\\\]*(?:\\\\.[^"\\\\]*)*)"/s','string'],
		['/\G(' . self::SYMBOL . ')/','symbol']
	];

	/** nom du filtre => classe implémentant FilterInterface */
	protected array $filters = [
		'date' => Filters\Date::class,
		'lower' => Filters\Lower::class,
		'upper' => Filters\Upper::class,
		'trim' => Filters\Trim::class,
		'dn' => Filters\Dn::class,
		'header' => Filters\Header::class,
		'html' => Filters\Html::class,
		'ldap' => Filters\Ldap::class,
		'path' => Filters\Path::class,
		'raw' => Filters\Raw::class,
		'url' => Filters\Url::class,
	];
	protected Lexer $template;
	protected Lexer $tag;
	/** contenu de la balise en cours d'analyse, pour les messages d'erreur */
	protected string $content = '';

	/* $filters complète ou remplace les filtres prédéfinis : nom => classe */
	public function __construct(array $filters = [])
	{
		foreach ($filters as $name => $class)
		{
			if (preg_match('/\A' . self::SYMBOL . '\z/', $name) !== 1)
				throw new Exception('Nom de filtre invalide : "%s"', $name);
			if (! is_subclass_of($class, FilterInterface::class))
				throw new Exception('La classe du filtre "%s" doit implémenter FilterInterface', $name);
			$this->filters[$name] = $class;
		}
		$this->template = new Lexer(self::$templateRules);
		$this->tag = new Lexer(self::$tagRules);
	}

	/* template → element* */
	public function parse(string $template) : Section
	{
		$this->template->init($template);
		$this->template->next();
		$children = $this->parseElements();
		if ($this->template->valid())
			throw new Exception('syntax error', $this->template->current()->getValue());
		return new Section(null, $children);
	}

	/* element* : jusqu'à la fin du gabarit ou jusqu'à une fermeture de section */
	protected function parseElements() : array
	{
		$children = [];
		while ($this->template->valid() && $this->template->current()->getName() !== 'close')
			$children[] = $this->parseElement();
		return $children;
	}

	/* element → text | section | placeholder */
	protected function parseElement() : Node
	{
		return match ($this->template->current()->getName()) {
			'text' => $this->parseText(),
			'open' => $this->parseSection(),
			'tag' => $this->parsePlaceholder(),
			default => throw new Exception('syntax error')
		};
	}

	/* text */
	protected function parseText() : Text
	{
		$text = new Text(strtr($this->template->current()->getValue(),['\\{' => '{','\\\\' => '\\']));
		$this->template->next();
		return $text;
	}

	protected function parseSection() : Section
	{
		$name = $this->template->current()->getValue();
		$this->template->next();
		$children = $this->parseElements();
		if (! $this->template->valid())
			throw new Exception('unexpected end : section "%s" not closed', $name);
		$this->template->next();
		return new Section($name, $children);
	}

	/* placeholder → '{{' filtered '}}' */
	protected function parsePlaceholder() : Node
	{
		$this->content = $this->template->current()->getValue();
		$this->tag->init($this->content);
		$this->advance();
		$node = $this->parseFiltered();
		if ($this->currentToken() !== null)
			throw $this->error('fin de balise');
		$this->template->next();
		return $node;
	}

	/* filtered → value ( '|' filter )* */
	protected function parseFiltered() : Node
	{
		$node = $this->parseValue();
		while ($this->currentToken() === 'pipe')
		{
			$this->advance();
			$escaped = $node instanceof Filter && $node->escapes();
			$node = $this->parseFilter($node);
			if ($escaped)
				throw new Exception('Le filtre d\'échappement doit être le dernier dans {{%s}}', $this->content);
		}
		return $node;
	}

	protected function parseValue() : Node
	{
		if ($this->currentToken() === 'string')
			return new Text($this->parseString());
		$name = $this->parseSymbol();
		if ($this->currentToken() !== 'coalesce')
			return new Value($name);
		$this->advance();
		return new Value($name, $this->parseValue());
	}

	/* filter → symbol ( ':' argument )? */
	protected function parseFilter(Node $node) : Filter
	{
		$name = $this->parseSymbol();
		$argument = null;
		if ($this->currentToken() === 'colon')
		{
			$this->advance();
			$argument = $this->parseArgument();
		}
		if (! isset($this->filters[$name]))
			throw new Exception('Filtre inconnu : "%s"', $name);
		return new Filter(new $this->filters[$name]($argument), $node);
	}

	protected function parseArgument() : string
	{
		if ($this->currentToken() === 'string')
			return $this->parseString();
		return $this->parseSymbol();
	}

	/* terminal : littéral entre guillemets */
	protected function parseString() : string
	{
		return preg_replace('/\\\\(.)/s', '$1', $this->expect('string', 'littéral'));
	}

	/* terminal : nom simple */
	protected function parseSymbol() : string
	{
		return $this->expect('symbol', 'symbole');
	}

	/* jeton suivant de la balise, en ignorant les blancs */
	protected function advance() : void
	{
		do {
			$this->tag->next();
		} while ($this->tag->valid() && $this->currentToken() === 'blank');
	}

	protected function currentToken() : ?string
	{
		if (! $this->tag->valid())
			return null;
		return $this->tag->current()->getName();
	}

	/* consomme un jeton du type attendu et retourne sa valeur */
	protected function expect(string $token, string $expected) : string
	{
		if ($this->currentToken() !== $token)
			throw $this->error($expected);
		$value = $this->tag->current()->getValue();
		$this->advance();
		return $value;
	}

	protected function error(string $expected) : Exception
	{
		$found = $this->tag->valid() ? sprintf('"%s"', $this->tag->current()->getValue()) : 'fin de balise';
		return new Exception('%s attendu dans {{%s}}, obtenu %s', $expected, $this->content, $found);
	}
}
