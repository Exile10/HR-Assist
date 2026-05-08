<?php

namespace App\Support;

/**
 * Kenyan National ID format helper.
 *
 * Kenyan IDs are 7- or 8-digit numeric strings with no check-digit and no
 * embedded structure we can validate offline. We normalize, format-check, and
 * defer authoritative validation to the NRB API client.
 */
final class KenyanNationalId
{
    public const MIN_LENGTH = 7;
    public const MAX_LENGTH = 8;

    public static function normalize(string $raw): string
    {
        return preg_replace('/\D+/', '', $raw) ?? '';
    }

    public static function isValidFormat(string $raw): bool
    {
        $n = self::normalize($raw);
        $len = strlen($n);
        return $len >= self::MIN_LENGTH && $len <= self::MAX_LENGTH && ctype_digit($n);
    }

    public static function equals(?string $a, ?string $b): bool
    {
        if ($a === null || $b === null) return false;
        return self::normalize($a) === self::normalize($b);
    }
}
