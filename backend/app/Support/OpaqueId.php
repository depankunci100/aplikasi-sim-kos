<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Cryptographic HMAC-authenticated Opaque ID encoder/decoder.
 *
 * Converts sequential integer IDs (e.g. 1, 2, 3) into unpredictable,
 * tamper-proof 19-character URL-safe tokens keyed by APP_KEY so attackers
 * cannot enumerate or guess resource URLs (e.g. /rooms/1, /bookings/2).
 */
class OpaqueId
{
    /**
     * Route parameter names that represent database record IDs.
     */
    public const ROUTE_PARAM_NAMES = [
        'id',
        'itemId',
        'mediaId',
        'paymentId',
        'owner',
        'upgradeRequest',
        'property',
        'plan',
        'building',
    ];

    private const TAG_BYTES = 6;   // 48-bit HMAC authentication tag
    private const ID_BYTES = 8;    // 64-bit big-endian unsigned integer
    private const TOTAL_BYTES = 14; // 14 raw bytes -> 19 base64url chars
    public const TOKEN_LENGTH = 19;

    /**
     * Encode a positive integer ID into an unpredictable 19-char URL-safe token.
     */
    public static function encode(int $id, string $scope = 'route'): string
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('OpaqueId hanya mendukung integer positif.');
        }

        $key = self::deriveKey();
        $tag = substr(hash_hmac('sha256', $scope . ':' . $id, $key, true), 0, self::TAG_BYTES);
        $mask = substr(hash_hmac('sha256', 'mask:' . $scope . ':' . $tag, $key, true), 0, self::ID_BYTES);
        $packed = pack('J', $id);
        $cipher = $packed ^ $mask;

        return self::base64UrlEncode($tag . $cipher);
    }

    /**
     * Decode and verify an opaque token back to its original positive integer ID.
     * Returns null if the token is invalid, malformed, or tampered with.
     */
    public static function decode(string $token, string $scope = 'route'): ?int
    {
        if (strlen($token) !== self::TOKEN_LENGTH || !preg_match('/^[A-Za-z0-9_-]{19}$/', $token)) {
            return null;
        }

        $raw = self::base64UrlDecode($token);
        if ($raw === null || strlen($raw) !== self::TOTAL_BYTES) {
            return null;
        }

        $tag = substr($raw, 0, self::TAG_BYTES);
        $cipher = substr($raw, self::TAG_BYTES, self::ID_BYTES);

        $key = self::deriveKey();
        $mask = substr(hash_hmac('sha256', 'mask:' . $scope . ':' . $tag, $key, true), 0, self::ID_BYTES);
        $packed = $cipher ^ $mask;

        $unpacked = unpack('J', $packed);
        if (!isset($unpacked[1])) {
            return null;
        }

        $id = (int) $unpacked[1];
        if ($id <= 0) {
            return null;
        }

        $expectedTag = substr(hash_hmac('sha256', $scope . ':' . $id, $key, true), 0, self::TAG_BYTES);
        if (!hash_equals($expectedTag, $tag)) {
            return null;
        }

        return $id;
    }

    /**
     * Check if a string is already a valid opaque token.
     */
    public static function isValid(string $token, string $scope = 'route'): bool
    {
        return self::decode($token, $scope) !== null;
    }

    private static function deriveKey(): string
    {
        $appKey = (string) config('app.key', 'sewahunian-fallback-key');

        return hash('sha256', 'sewahunian-opaque-id-v1:' . $appKey, true);
    }

    private static function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $encoded): ?string
    {
        $padded = strtr($encoded, '-_', '+/');
        $padLen = strlen($padded) % 4;
        if ($padLen > 0) {
            $padded .= str_repeat('=', 4 - $padLen);
        }

        $decoded = base64_decode($padded, true);

        return $decoded === false ? null : $decoded;
    }
}
