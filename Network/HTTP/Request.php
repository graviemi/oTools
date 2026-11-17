<?php

namespace oTools\Network\HTTP;

/* description d'une requête HTTP, exécutée par Client::send()

     $request = (new Request('https://api.example.org/v1/items'))
       ->setMethod('POST')
       ->addQuery('apikey', $key)
       ->setHeader('Accept', 'application/json')
       ->setBody('{"a":1}', 'application/json')
       ->setTimeout(5, 30);
*/
class Request
{
	const METHODS = ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];
	const AUTHENTICATIONS = ['basic', 'digest'];
	/** nom d'en-tête : token de la RFC 9110 */
	const HEADER_NAME = '/\A[!#$%&\'*+.^_`|~0-9A-Za-z-]+\z/';

	protected string $_url;
	protected string $_method = 'GET';
	protected array $_query = [];
	/** nom en minuscules => [nom, [valeurs]] */
	protected array $_headers = [];
	protected ?string $_body = null;
	/** ressource de flux lue pour le corps */
	protected $_stream = null;
	protected ?int $_length = null;
	protected ?array $_authentication = null;
	protected int $_connectTimeout = 5;
	protected int $_timeout = 30;
	protected int $_redirects = 0;
	protected bool $_verify = true;

	public function __construct(string $url)
	{
		$parts = parse_url($url);
		if ($parts === false || ! isset($parts['scheme'], $parts['host']))
			throw new Exception('invalid URL "%s"', $url);
		if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true))
			throw new Exception('unsupported URL scheme "%s"', $parts['scheme']);
		// le fragment n'est jamais transmis au serveur
		$this->_url = explode('#', $url, 2)[0];
	}

	public function setMethod(string $method) : static
	{
		$method = strtoupper($method);
		if (! in_array($method, self::METHODS, true))
			throw new Exception('unsupported HTTP method "%s"', $method);
		$this->_method = $method;
		return $this;
	}

	/* paramètre ajouté à la chaîne de requête de l'URL, encodé selon la RFC 3986 */
	public function addQuery(string $name, string $value) : static
	{
		$this->_query[] = [$name, $value];
		return $this;
	}

	/* remplace toutes les valeurs de l'en-tête */
	public function setHeader(string $name, string $value) : static
	{
		$this->_headers[strtolower(self::headerName($name))] = [$name, [self::headerValue($value)]];
		return $this;
	}

	/* ajoute une valeur à l'en-tête */
	public function addHeader(string $name, string $value) : static
	{
		$key = strtolower(self::headerName($name));
		if (! isset($this->_headers[$key]))
			$this->_headers[$key] = [$name, []];
		$this->_headers[$key][1][] = self::headerValue($value);
		return $this;
	}

	/* nom => valeur ou liste de valeurs, chaque en-tête remplaçant le précédent */
	public function setHeaders(array $headers) : static
	{
		foreach ($headers as $name => $values)
		{
			$this->removeHeader($name);
			foreach ((array) $values as $value)
				$this->addHeader($name, (string) $value);
		}
		return $this;
	}

	public function removeHeader(string $name) : static
	{
		unset($this->_headers[strtolower($name)]);
		return $this;
	}

	public function setBody(string $body, ?string $type = null) : static
	{
		$this->_body = $body;
		$this->_stream = null;
		$this->_length = null;
		if ($type !== null)
			$this->setHeader('Content-Type', $type);
		return $this;
	}

	/* corps lu depuis un flux, par exemple fopen('php://input', 'rb') ; sans longueur, il est envoyé par morceaux */
	public function setStream($stream, ?string $type = null, ?int $length = null) : static
	{
		if (! is_resource($stream))
			throw new Exception('body stream must be a resource');
		$this->_stream = $stream;
		$this->_length = $length;
		$this->_body = null;
		if ($type !== null)
			$this->setHeader('Content-Type', $type);
		return $this;
	}

	public function setAuthentication(string $type, string $username, string $password) : static
	{
		$type = strtolower($type);
		if (! in_array($type, self::AUTHENTICATIONS, true))
			throw new Exception('unsupported authentication "%s"', $type);
		$this->_authentication = [$type, $username, $password];
		return $this;
	}

	public function setBearer(string $token) : static
	{
		return $this->setHeader('Authorization', 'Bearer ' . $token);
	}

	/* délais en secondes : établissement de la connexion, requête complète */
	public function setTimeout(int $connect, int $total) : static
	{
		if ($connect < 1 || $total < 1)
			throw new Exception('timeouts must be positive');
		$this->_connectTimeout = $connect;
		$this->_timeout = $total;
		return $this;
	}

	/* nombre maximal de redirections suivies, 0 pour n'en suivre aucune */
	public function setRedirects(int $max) : static
	{
		if ($max < 0)
			throw new Exception('redirect count must not be negative');
		$this->_redirects = $max;
		return $this;
	}

	/* vérification du certificat TLS du serveur */
	public function setVerify(bool $verify) : static
	{
		$this->_verify = $verify;
		return $this;
	}

	public function getMethod() : string
	{
		return $this->_method;
	}

	/* URL complétée par les paramètres ajoutés avec addQuery() */
	public function getURL() : string
	{
		if (count($this->_query) === 0)
			return $this->_url;
		$query = implode('&', array_map(fn($p) => rawurlencode($p[0]) . '=' . rawurlencode($p[1]), $this->_query));
		return $this->_url . (str_contains($this->_url, '?') ? '&' : '?') . $query;
	}

	/** lignes "Nom: valeur" */
	public function getHeaderLines() : array
	{
		$lines = [];
		foreach ($this->_headers as [$name, $values])
			foreach ($values as $value)
				$lines[] = sprintf('%s: %s', $name, $value);
		return $lines;
	}

	public function hasHeader(string $name) : bool
	{
		return isset($this->_headers[strtolower($name)]);
	}

	public function getBody() : ?string
	{
		return $this->_body;
	}

	public function getStream()
	{
		return $this->_stream;
	}

	public function getLength() : ?int
	{
		return $this->_length;
	}

	public function getAuthentication() : ?array
	{
		return $this->_authentication;
	}

	public function getConnectTimeout() : int
	{
		return $this->_connectTimeout;
	}

	public function getTimeout() : int
	{
		return $this->_timeout;
	}

	public function getRedirects() : int
	{
		return $this->_redirects;
	}

	public function getVerify() : bool
	{
		return $this->_verify;
	}

	protected static function headerName(string $name) : string
	{
		if (preg_match(self::HEADER_NAME, $name) !== 1)
			throw new Exception('invalid header name "%s"', $name);
		return $name;
	}

	/* un retour à la ligne permettrait d'injecter des en-têtes */
	protected static function headerValue(string $value) : string
	{
		if (strpbrk($value, "\r\n\0") !== false)
			throw new Exception('invalid character in header value');
		return $value;
	}
}
