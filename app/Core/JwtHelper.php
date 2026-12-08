<?php

namespace App\Core;

use JsonException;

/**
 * JwtHelper - Utilitas JWT HS256 (Sign & Verify dengan Expiration Check)
 * Kompatibel penuh dengan PHP 8+ tanpa warning/deprecation.
 */
class JwtHelper
{
    private const DEFAULT_ALGO = 'HS256';
    private const DEFAULT_TTL = 3600;
    private const FALLBACK_SECRET = 'kost-griya-mandiri-jwt-secret-key-2026';

    /**
     * Membuat JWT bertanda tangan HMAC-SHA256 (HS256)
     */
    public static function sign(array $payload, ?int $ttlSeconds = null, ?string $secret = null): string
    {
        $secretKey = self::resolveSecret($secret);
        $ttl = $ttlSeconds ?? self::resolveTtl();

        $now = time();
        if (!isset($payload['iat'])) {
            $payload['iat'] = $now;
        }
        if (!isset($payload['exp'])) {
            $payload['exp'] = (int)$payload['iat'] + max(1, $ttl);
        }

        $header = [
            'alg' => self::DEFAULT_ALGO,
            'typ' => 'JWT',
        ];

        try {
            $headerJson = json_encode($header, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            $payloadJson = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $e) {
            throw new \RuntimeException('Gagal melakukan encoding payload JWT: ' . $e->getMessage(), 0, $e);
        }

        $headerEncoded = self::base64UrlEncode($headerJson);
        $payloadEncoded = self::base64UrlEncode($payloadJson);
        $signingInput = $headerEncoded . '.' . $payloadEncoded;

        $signature = hash_hmac('sha256', $signingInput, $secretKey, true);
        $signatureEncoded = self::base64UrlEncode($signature);

        return $signingInput . '.' . $signatureEncoded;
    }

    /**
     * Memverifikasi tanda tangan HS256 dan masa berlaku (exp) token JWT.
     * Mengembalikan payload array jika valid, atau null jika tidak valid / kedaluwarsa.
     */
    public static function verify(?string $token, ?string $secret = null): ?array
    {
        if ($token === null) {
            return null;
        }

        $token = trim($token);
        if ($token === '') {
            return null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;
        if ($headerEncoded === '' || $payloadEncoded === '' || $signatureEncoded === '') {
            return null;
        }

        $headerRaw = self::base64UrlDecode($headerEncoded);
        $payloadRaw = self::base64UrlDecode($payloadEncoded);
        $signatureRaw = self::base64UrlDecode($signatureEncoded);

        if ($headerRaw === null || $payloadRaw === null || $signatureRaw === null) {
            return null;
        }

        $header = json_decode($headerRaw, true);
        if (!is_array($header) || json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        if (($header['alg'] ?? null) !== self::DEFAULT_ALGO) {
            return null;
        }

        $payload = json_decode($payloadRaw, true);
        if (!is_array($payload) || json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        $secretKey = self::resolveSecret($secret);
        $expectedSignature = hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, $secretKey, true);

        if (!hash_equals($expectedSignature, $signatureRaw)) {
            return null;
        }

        $now = time();

        if (!isset($payload['exp']) || !is_numeric($payload['exp'])) {
            return null;
        }

        if ((int)$payload['exp'] < $now) {
            return null;
        }

        if (isset($payload['nbf']) && is_numeric($payload['nbf']) && (int)$payload['nbf'] > $now) {
            return null;
        }

        return $payload;
    }

    /**
     * Mengekstrak token dari header "Authorization: Bearer <token>"
     */
    public static function extractBearerToken(?string $authorizationHeader): ?string
    {
        if ($authorizationHeader === null) {
            return null;
        }

        $authorizationHeader = trim($authorizationHeader);
        if ($authorizationHeader === '') {
            return null;
        }

        if (preg_match('/^Bearer\s+(.+)$/i', $authorizationHeader, $matches) !== 1) {
            return null;
        }

        $token = trim($matches[1]);
        return $token !== '' ? $token : null;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): ?string
    {
        if ($data === '' || preg_match('/^[A-Za-z0-9_-]+$/', $data) !== 1) {
            return null;
        }

        $remainder = strlen($data) % 4;
        if ($remainder !== 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        return $decoded !== false ? $decoded : null;
    }

    private static function resolveSecret(?string $secret): string
    {
        if ($secret !== null && $secret !== '') {
            return $secret;
        }

        if (function_exists('config')) {
            $configured = config('jwt.secret');
            if (is_string($configured) && $configured !== '') {
                return $configured;
            }
        }

        return self::FALLBACK_SECRET;
    }

    private static function resolveTtl(): int
    {
        if (function_exists('config')) {
            $ttl = (int)config('jwt.ttl', self::DEFAULT_TTL);
            if ($ttl > 0) {
                return $ttl;
            }
        }

        return self::DEFAULT_TTL;
    }
}
