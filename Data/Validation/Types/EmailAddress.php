<?php

namespace oTools\Data\Validation\Types;

/**
 * Adresse e-mail (syntaxe HTML5) : jean.dupont@example.org
 */
class EmailAddress extends TypeAbstract
{
	protected const PATTERN = '/\A[a-zA-Z0-9.!#$%&\'*+\/=?^_`{|}~-]+@[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)*\z/';
}
