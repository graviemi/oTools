<?php

namespace oTools\Sessions\Handlers;

interface HandlerInterface
{
	public function open(string $id);
	public function load();
	public function exists() : bool; // true if the opened session is stored and not expired
	public function save(array &$data);
	public function touch();
	public function remove();
	public function gc();
}
