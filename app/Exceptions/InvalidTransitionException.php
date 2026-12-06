<?php

namespace App\Exceptions;

use App\Enums\ItemBatchStatus;
use App\Enums\ScanStation;
use RuntimeException;

/**
 * Perpindahan status yang melanggar state machine. Pesannya sudah dalam
 * bahasa petugas, jadi aman langsung ditampilkan di layar stasiun scan.
 */
class InvalidTransitionException extends RuntimeException
{
    public static function wrongStation(ScanStation $station, ItemBatchStatus $current): self
    {
        $next = collect($current->allowedTransitions())->map(fn (ItemBatchStatus $s) => $s->label())->implode(' / ');

        return new self(
            "Stasiun {$station->label()} tidak cocok: batch ini sedang \"{$current->label()}\"."
            .($next !== '' ? " Langkah berikutnya: {$next}." : ' Batch ini sudah di akhir alur.')
        );
    }

    public static function inactive(ItemBatchStatus $current, ?string $replacementCode = null): self
    {
        if ($current === ItemBatchStatus::Superseded && $replacementCode) {
            return new self("Barcode ini sudah diganti. Pindai barcode barunya: {$replacementCode}.");
        }

        return new self("Batch ini sudah tidak beredar (\"{$current->label()}\"). Hubungi Admin bila perlu dikoreksi.");
    }

    public static function rejected(string $message): self
    {
        return new self($message);
    }

    public static function codeNotFound(string $code): self
    {
        return new self("Kode \"{$code}\" tidak ditemukan.");
    }
}
