<?php

namespace oTools\Template\Filters;

use DateTimeImmutable,
	DateTimeInterface,
	oTools\Exception,
	oTools\Template\Template;

/* date:format, format au sens de DateTimeInterface::format() : date:Y-m-d */
class Date extends FilterAbstract
{
	public function __construct(protected ?string $argument = null)
	{
		if ($argument === null || $argument === '')
			throw new Exception('Le filtre "date" attend un format : date:Y-m-d');
	}

	public function apply(mixed $value) : mixed
	{
		if (! $value instanceof DateTimeInterface)
		{
			try {
				$value = new DateTimeImmutable(Template::string($value));
			} catch (\Exception $e) {
				throw new FilterException('Date invalide : "%s"', Template::string($value));
			}
		}
		return $value->format($this->argument);
	}
}
