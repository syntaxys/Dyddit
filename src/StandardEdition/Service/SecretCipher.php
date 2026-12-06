<?php

namespace Syntaxys\Dyddit\StandardEdition\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

class SecretCipher
{
    private const CIPHER = 'aes-256-gcm';
    private readonly string $key;

    public function __construct(
        #[Autowire('%kernel.secret%')]
        string $appSecret,
    ) {
        $this->key = hash('sha256', $appSecret, true);
    }

    public function encrypt(string $plainText): string
    {
        if ($plainText === '') {
            return '';
        }

        $ivLength = openssl_cipher_iv_length(self::CIPHER);
        $iv = random_bytes($ivLength);
        $tag = '';

        $cipherText = openssl_encrypt($plainText, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipherText === false) {
            throw new \RuntimeException('Failed to encrypt secret value.');
        }

        return base64_encode($iv . $tag . $cipherText);
    }

    public function decrypt(?string $encoded): string
    {
        if ($encoded === null || $encoded === '') {
            return '';
        }

        $raw = base64_decode($encoded, true);
        if ($raw === false) {
            return '';
        }

        $ivLength = openssl_cipher_iv_length(self::CIPHER);
        $tagLength = 16;

        if (strlen($raw) <= $ivLength + $tagLength) {
            return '';
        }

        $iv = substr($raw, 0, $ivLength);
        $tag = substr($raw, $ivLength, $tagLength);
        $cipherText = substr($raw, $ivLength + $tagLength);

        $plainText = openssl_decrypt($cipherText, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $iv, $tag);

        return $plainText === false ? '' : $plainText;
    }
}
