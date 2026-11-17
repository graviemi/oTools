<?php

namespace oTools\Network\HTTP;

class Lookup
{
	public Response $response;
	public bool $fresh;
	public array $conditionalHeaders;

	public function __construct(Response $response, bool $fresh, array $conditionalHeaders = [])
	{
		$this->response = $response;
		$this->fresh = $fresh;
		$this->conditionalHeaders = $conditionalHeaders;
	}
}
