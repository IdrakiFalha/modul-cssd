<?php

namespace App\Enums;

/** Cara kode label masuk ke sistem; dicatat di jejak audit tiap perpindahan. */
enum ScanInputMethod: string
{
    /** Kamera perangkat (qr-scanner). */
    case Camera = 'camera';

    /** Scanner fisik (USB/Bluetooth) yang bekerja sebagai keyboard. */
    case Scanner = 'scanner';

    /** Diketik tangan, mis. saat label rusak. */
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Camera => 'Kamera',
            self::Scanner => 'Scanner Fisik',
            self::Manual => 'Ketik Manual',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $m) => [$m->value => $m->label()])
            ->all();
    }
}
