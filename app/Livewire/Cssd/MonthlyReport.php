<?php

namespace App\Livewire\Cssd;

use App\Services\MonthlyReportService;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rekap bulanan CSSD untuk laporan instalasi/akreditasi. Admin dan petugas
 * CSSD. Angka dihitung dari jejak audit (lihat MonthlyReportService), jadi
 * tidak perlu input tambahan dari petugas.
 */
class MonthlyReport extends Component
{
    /** Bulan yang direkap, format YYYY-MM (bisa dibagikan lewat URL). */
    #[Url(as: 'bulan')]
    public string $month = '';

    public function mount(): void
    {
        $this->month = $this->normalize($this->month);
    }

    public function updatedMonth(): void
    {
        $this->month = $this->normalize($this->month);
    }

    public function previous(): void
    {
        $this->month = $this->selected()->subMonth()->format('Y-m');
    }

    public function next(): void
    {
        $next = $this->selected()->addMonth();
        if ($next->lessThanOrEqualTo(CarbonImmutable::now()->startOfMonth())) {
            $this->month = $next->format('Y-m');
        }
    }

    public function exportCsv(MonthlyReportService $service): StreamedResponse
    {
        $report = $service->build($this->selected());
        $rows = $service->csvRows($report);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel membaca huruf UTF-8 dengan benar
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, 'rekap-cssd-'.$this->month.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function selected(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $this->month);
    }

    /** Bulan kosong/salah format/di masa depan → bulan berjalan. */
    private function normalize(string $value): string
    {
        $now = CarbonImmutable::now()->startOfMonth();

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return $now->format('Y-m');
        }

        $month = CarbonImmutable::createFromFormat('!Y-m', $value);

        return $month->greaterThan($now) ? $now->format('Y-m') : $month->format('Y-m');
    }

    public function render(MonthlyReportService $service)
    {
        $selected = $this->selected();

        return view('livewire.cssd.monthly-report', [
            'report' => $service->build($selected),
            'isCurrentMonth' => $selected->equalTo(CarbonImmutable::now()->startOfMonth()),
            'maxMonth' => CarbonImmutable::now()->format('Y-m'),
        ]);
    }
}
