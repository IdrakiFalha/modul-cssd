<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Membaca teks panel panduan dan langkah tur per halaman dari
 * resources/guides/*.php (data terpisah dari logika, mudah diedit).
 */
final class PageGuides
{
    /** @var array<string, array>|null */
    private static ?array $guides = null;

    /** @var array<string, array>|null */
    private static ?array $tours = null;

    public static function guide(?string $route): ?array
    {
        self::$guides ??= require resource_path('guides/panduan-halaman.php');

        return $route ? (self::$guides[$route] ?? null) : null;
    }

    /** @return array<int, array{target: string, title: string, body: string, closest?: string}> */
    public static function tour(?string $route): array
    {
        $file = resource_path('guides/tur-halaman.php');
        self::$tours ??= is_file($file) ? require $file : [];

        return $route ? (self::$tours[$route] ?? []) : [];
    }

    /** Teks aman-HTML dengan **tebal** sederhana (tanpa markdown lain). */
    public static function format(string $text): HtmlString
    {
        return new HtmlString(preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($text)));
    }
}
