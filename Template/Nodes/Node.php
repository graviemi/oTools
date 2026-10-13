<?php

namespace oTools\Template\Nodes;

use oTools\Exception;

abstract class Node
{
	abstract public function evaluate(array $sources) : mixed;

	/** références "source.nom" utilisées par le nœud et ses descendants */
	public function references() : array
	{
		return [];
	}

	/* "source.cle.sous_cle" : null si la clé est absente, erreur si la source est inconnue */
	protected static function resolve(string $name, array $sources) : mixed
	{
		$path = explode('.', $name);
		$source = array_shift($path);
		if (! array_key_exists($source, $sources))
			throw new Exception('Source inconnue : "%s"', $source);
		$value = $sources[$source];
		foreach ($path as $key)
		{
			if (! is_array($value) || ! array_key_exists($key, $value))
				return null;
			$value = $value[$key];
		}
		return $value;
	}
}
