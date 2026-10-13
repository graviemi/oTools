<?php

namespace oTools\Security;

use oTools\Exception;

class Vault
{
	const PREFIX = 'sodium:';

	protected string $key;

	public function __construct(string $key)
	{
		if (strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES)
			throw new Exception('master key must be %d bytes long',SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
		$this->key = $key;
	}

	public static function generateKey() : string
	{
		return base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES));
	}

	public function encrypt(string $plaintext) : string
	{
		$nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
		$cipher = sodium_crypto_secretbox($plaintext,$nonce,$this->key);
		return self::PREFIX.base64_encode($nonce.$cipher);
	}

	public function decrypt(string $value) : string
	{
		if (strncmp($value,self::PREFIX,strlen(self::PREFIX)) !== 0)
			return $value;
		$blob = base64_decode(substr($value,strlen(self::PREFIX)),true);
		if ($blob === false)
			throw new Exception('malformed encrypted secret (base64)');
		if (strlen($blob) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES)
			throw new Exception('malformed encrypted secret (too short)');
		$nonce = substr($blob,0,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
		$cipher = substr($blob,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
		$plain = sodium_crypto_secretbox_open($cipher,$nonce,$this->key);
		if ($plain === false)
			throw new Exception('secret decryption failed');
		return $plain;
	}
}
