<?php
namespace Services;

class JwtService
{
    private string $secret;
    private int $expirationTime = 60 * 60 * 24 * 7; // 7 dias

    public function __construct()
    {
        $this->secret = $_ENV['JWT_SECRET'] ?? '';
    }

    public function gerarToken(int $userId): string
    {
        $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
        $iat = time();

        $payload = json_encode([
            'iss' => 'swaptech-api',
            'iat' => $iat,
            'exp' => $iat + $this->expirationTime,
            'user_id' => $userId
        ]);

        $header64 = rtrim(strtr(base64_encode($header), '+/', '-_'), '=');
        $payload64 = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');

        $signature = hash_hmac('sha256', "$header64.$payload64", $this->secret, true);
        $signature64 = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

        return "$header64.$payload64.$signature64";
    }

    public function validarToken(string $jwt)
    {
        $partes = explode('.', $jwt);
        if (count($partes) !== 3) return false;

        [$header64, $payload64, $signature64] = $partes;

        $validSignature = rtrim(
            strtr(
                base64_encode(hash_hmac('sha256', "$header64.$payload64", $this->secret, true)),
                '+/', '-_'
            ),
            '='
        );

        if (!hash_equals($validSignature, $signature64)) {
            return false;
        }

        $payload = json_decode(base64_decode(strtr($payload64, '-_', '+/')), true);

        if (!$payload || !isset($payload['exp'])) return false;

        if (time() > $payload['exp']) return false;

        return $payload;
    }
}
