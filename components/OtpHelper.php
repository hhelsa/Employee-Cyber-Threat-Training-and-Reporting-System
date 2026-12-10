<?php

namespace app\components;

/**
 * Login OTP code hashing (must match between issue and verify).
 */
final class OtpHelper
{
    public static function hashForUser(string $sixDigitCode, int $userId): string
    {
        return hash('sha256', $sixDigitCode . ':' . $userId);
    }
}
