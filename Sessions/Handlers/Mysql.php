<?php

namespace oTools\Sessions\Handlers;

use oTools\mysql\base;

class Mysql extends HandlerAbstract
{
	protected $base;
	protected $table;
	protected $ttl;

	public function __construct(base $base, string $table, int $ttl)
	{
		$this->base = $base;
		$this->table = $table;
		$this->ttl = $ttl;
	}

	public function load()
	{
		if (is_null($this->id))
			return [];
		// expired sessions are ignored even if gc() has not removed them yet
		$result = $this->base->request()
			->sql(sprintf('SELECT /data FROM /%s WHERE /id = :id AND /time >= :lim',$this->table))
			->sbinds($this->id,time() - $this->ttl)
			->exec();
		if (count($result) !== 1)
			return [];
		return unserialize($result[0]['data']);
	}

	public function exists() : bool
	{
		if (is_null($this->id))
			return false;
		$result = $this->base->request()
			->sql(sprintf('SELECT /id FROM /%s WHERE /id = :id AND /time >= :lim',$this->table))
			->sbinds($this->id,time() - $this->ttl)
			->exec();
		return count($result) === 1;
	}

	public function save(array &$data)
	{
		$this->base->request()
			->sql(sprintf('INSERT INTO /%s (/id, /data, /time) VALUES (:id, :dt, :tm) ON DUPLICATE KEY UPDATE /data = :dt, /time = :tm',$this->table))
			->sbinds($this->id,serialize($data),time())
			->exec();
	}

	public function touch()
	{
		$this->base->request()
			// an expired session must not be revived (its old data would become valid again)
			->sql(sprintf('UPDATE /%s SET /time = :tm WHERE /id = :id AND /time >= :lim',$this->table))
			->sbinds(time(),$this->id,time() - $this->ttl)
			->exec();
	}

	public function remove()
	{
		$this->base->request()
			->sql(sprintf('DELETE FROM /%s WHERE /id = :id',$this->table))
			->sbinds($this->id)
			->exec();
	}

	public function gc()
	{
		$this->base->request()
			->sql(sprintf('DELETE FROM /%s WHERE /time < :tm',$this->table))
			->sbinds(time() - $this->ttl)
			->exec();
	}
}
