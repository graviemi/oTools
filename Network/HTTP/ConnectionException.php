<?php

namespace oTools\Network\HTTP;

/* échec de l'échange avec le serveur ; le code est le numéro d'erreur curl (CURLE_OPERATION_TIMEDOUT...) */
class ConnectionException extends Exception
{
	public function __construct(int $errno, string $message, ...$args)
	{
		parent::__construct($message, ...$args);
		$this->code = $errno;
	}

	public function timedOut() : bool
	{
		return $this->code === CURLE_OPERATION_TIMEDOUT;
	}
}
