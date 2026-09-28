<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Aturan status masa berlaku dokumen, dipakai bersama oleh resource dan filter
 * agar hasilnya selalu konsisten.
 */
final class ExpiryStatus
{
    public const EXPIRING_SOON_DAYS = 30;

    public const EXPIRED = 'expired';
    public const EXPIRING_SOON = 'expiring_soon';
    public const VALID = 'valid';
    public const NO_EXPIRY = 'no_expiry';

    /**
     * Selisih hari dari hari ini ke tanggal berlaku. Negatif berarti sudah lewat.
     */
    public static function daysUntil(?CarbonInterface $expiry): ?int
    {
        if ($expiry === null) {
            return null;
        }

        return (int) round(today()->diffInDays($expiry->copy()->startOfDay(), false));
    }

    public static function for(?CarbonInterface $expiry): string
    {
        $days = self::daysUntil($expiry);

        return match (true) {
            $days === null => self::NO_EXPIRY,
            $days < 0 => self::EXPIRED,
            $days <= self::EXPIRING_SOON_DAYS => self::EXPIRING_SOON,
            default => self::VALID,
        };
    }
}