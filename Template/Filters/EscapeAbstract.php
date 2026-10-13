<?php

namespace oTools\Template\Filters;

/* filtre d'échappement : rend la valeur sûre pour un contexte de destination */
abstract class EscapeAbstract extends FilterAbstract
{
	public function escapes() : bool
	{
		return true;
	}
}
