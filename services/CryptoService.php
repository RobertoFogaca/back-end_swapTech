<?php
namespace Services;

class CryptoService
{
    private static string $method = 'AES-256-CBC';

    // -------------------------------------------------------------
    // Deriva chave forte a partir do APP_CRYPTO_KEY do .env
    // -------------------------------------------------------------
    private static function getKey(): string
    {
        $key = $_ENV['APP_CRYPTO_KEY'] ?? '';

        // Força 32 bytes exatos (AES256)
        return substr(hash('sha256', $key, true), 0, 32);
    }

    // -------------------------------------------------------------
    // Criptografar
    // -------------------------------------------------------------
    public static function encrypt(?string $plaintext): ?string
    {
        if ($plaintext === null || $plaintext === '') return null;

        $key = self::getKey();
        $iv = random_bytes(16);

        $cipher = openssl_encrypt($plaintext, self::$method, $key, OPENSSL_RAW_DATA, $iv);

        if ($cipher === false) return null;

        return base64_encode($iv . $cipher);
    }

    // -------------------------------------------------------------
    // Descriptografar
    // -------------------------------------------------------------
    public static function decrypt(?string $ciphertext): ?string
    {
        if ($ciphertext === null || $ciphertext === '') return null;

        $key = self::getKey();
        $data = base64_decode($ciphertext, true);

        if ($data === false || strlen($data) < 17) return null;

        $iv = substr($data, 0, 16);
        $cipher = substr($data, 16);

        $plain = openssl_decrypt($cipher, self::$method, $key, OPENSSL_RAW_DATA, $iv);

        return $plain !== false ? $plain : null;
    }
}
