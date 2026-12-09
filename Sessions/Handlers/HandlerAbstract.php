<?php

namespace oTools\Sessions\Handlers;

abstract class HandlerAbstract implements HandlerInterface 
{
	protected $id = null;

	public function open(string $id)
	{
		$this->id = $id;
	}

	public function load()
	{}

	// handlers unable to check their storage keep the previous behaviour (cookie only)
	public function exists() : bool
	{
		return true;
	}

	public function save(array &$data)
	{}

	public function touch()
	{}

	public function remove()
	{}

	public function gc()
	{}
}
