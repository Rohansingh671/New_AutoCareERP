<?php

namespace App\Services;

class BranchAccessToken
{
    public static function encode(array $payload): string
    {
        $secret = config('branch-access.secret');
        if (!$secret) {
            throw new \RuntimeException('Branch access secret is not configured.');
        }

        $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \RuntimeException('Failed to encode branch access payload.');
        }

        $payloadPart = self::base64UrlEncode($json);
        $signature = hash_hmac('sha256', $payloadPart, $secret, true);

        return $payloadPart . '.' . self::base64UrlEncode($signature);
    }

    public static function decode(string $token): ?array
    {
        $secret = config('branch-access.secret');
        if (!$secret) {
            return null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }

        [$payloadPart, $signaturePart] = $parts;
        $signature = self::base64UrlDecode($signaturePart);
        if ($signature === null) {
            return null;
        }

        $expected = hash_hmac('sha256', $payloadPart, $secret, true);
        if (!hash_equals($expected, $signature)) {
            return null;
        }

        $payloadJson = self::base64UrlDecode($payloadPart);
        if ($payloadJson === null) {
            return null;
        }

        $payload = json_decode($payloadJson, true);

        return is_array($payload) ? $payload : null;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): ?string
    {
        $padded = $data;
        $remainder = strlen($padded) % 4;
        if ($remainder !== 0) {
            $padded .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($padded, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
