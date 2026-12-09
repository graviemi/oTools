<?php

namespace oTools\Sessions;

use ArrayAccess,
	Countable,
	oTools\Sessions\Handlers\HandlerInterface,
	oTools\Sessions\Identifiers\IdentifierInterface;

class Session implements ArrayAccess,Countable
{
	protected HandlerInterface $handler;
	protected IdentifierInterface $identifier;
	protected bool $changed = false;
	protected array $data = [];
	protected float $gc_probability; // probability (0 to 1) of running garbage collection on session start

	public function __construct(HandlerInterface $handler,IdentifierInterface $identifier,float $gc_probability = 0.01)
	{
		$this->handler = $handler;
		$this->identifier = $identifier;
		$this->gc_probability = $gc_probability;
	}

	protected function _gc() : void
	{
		if (($this->gc_probability > 0) && (random_int(1,1000000) <= $this->gc_probability * 1000000))
			$this->handler->gc();
	}

	public function __destruct()
	{
		if ($this->started())
		{
			if ($this->changed)
				$this->handler->save($this->data);
			else
				$this->handler->touch();
		}
	}

	public function setArray(array &$data) : void
	{
		$this->data =& $data;
	}

	/**
	 * True if the client presents a session identifier AND this session is stored and not
	 * expired (or has just been modified during this request). Starts the session.
	 */
	public function exists() : bool
	{
		// session created or modified during this request (not yet saved, cookie not yet received)
		if ($this->started() && $this->changed)
			return true;
		if (! $this->identifier->exists())
			return false;
		$this->start();
		return $this->handler->exists();
	}

	public function started() : bool
	{
		return $this->identifier->isSet();
	}

	public function id() : string
	{
		return $this->identifier->get();
	}

	public function start() : void
	{
		if (! $this->started())
		{
			$this->_gc();
			$this->handler->open($this->identifier->get());
			$this->data = $this->handler->load();
		}
	}

	public function destroy() : void
	{
		// identifier only : an expired session must still forget its cookie
		if ($this->identifier->exists())
		{
			if (! $this->started())
				$this->start();
			$this->handler->remove();
			$this->identifier->forget();
		}
	}

	public function touch()
	{
		$this->handler->touch();
		$this->identifier->touch();
	}

	public function __get($key)
	{
		return $this->offsetGet($key);
	}

	public function __set($key,$value)
	{
		$this->offsetSet($key,$value);
	}

	public function offsetExists($key) : bool
	{
		$this->start();
		return isset($this->data[$key]);
	}

	public function offsetGet($key) : mixed
	{
		$this->start();
		return ($this->offsetExists($key))?$this->data[$key]:null;
	}

	public function offsetSet($key,$value) : void
	{
		$this->start();
		$this->changed = true;
		if (is_null($key))
			$this->data[] = $value;
		else
			$this->data[$key] = $value;
	}

	public function offsetUnset($key) : void
	{
		$this->start();
		$this->changed = true;
		unset($this->data[$key]);
	}

	public function count() : int
	{
		$this->start();
		return count($this->data);
	}

	public function toArray() : array
	{
		$this->start();
		return $this->data;
	}
}
