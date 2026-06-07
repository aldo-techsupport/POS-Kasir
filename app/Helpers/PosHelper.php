<?php

namespace App\Helpers;

class PosHelper
{
    public static function formatRupiah(int $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    public static function genInvoice(): string
    {
        $date = now()->format('Ymd');
        $rand = strtoupper(substr(str_shuffle('0123456789abcdefghijklmnopqrstuvwxyz'), 0, 5));
        return "INV-{$date}-{$rand}";
    }

    public static function formatDate(\DateTime|string $date): string
    {
        if (is_string($date)) {
            $date = new \DateTime($date);
        }
        return $date->format('d M Y, H:i');
    }
}
