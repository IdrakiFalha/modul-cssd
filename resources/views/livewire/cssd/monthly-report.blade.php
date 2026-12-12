@php
    $p = $report['packages'];
    $fmtHours = fn (?float $h) => $h === null ? '–' : ($h < 48 ? number_format($h, 1, ',', '.').' jam' : number_format($h / 24, 1, ',', '.').' hari');
    $summary = [
        ['label' => 'Order masuk', 'value' => $report['orders']['total'], 'note' => $report['orders']['cito'].' CITO · '.$report['orders']['cancelled'].' dibatalkan'],
        ['label' => 'Paket didata', 'value' => $p['intake'], 'note' => 'Paket baru dari hitung fisik CSSD'],
        ['label' => 'Paket lolos steril', 'value' => $p['sterile'], 'note' => 'Lolos cek label steril, masuk gudang'],
        ['label' => 'Paket diserahkan', 'value' => $p['delivered'], 'note' => $report['pickups']['total'].' serah terima · '.$report['pickups']['confirmed'].' dikonfirmasi unit'],
    ];
    $issues = [
        ['label' => 'Recall siklus gagal', 'value' => $p['recalled'], 'note' => 'Paket ditarik karena indikator gagal'],
        ['label' => 'Kedaluwarsa', 'value' => $p['expired'], 'note' => 'Lewat ED di gudang, disterilkan ulang'],
        ['label' => 'Hilang', 'value' => $p['lost'], 'note' => 'Ditandai hilang lewat koreksi admin'],
        ['label' => 'Tidak dipakai lagi', 'value' => $p['retired'], 'note' => 'Rusak / dikeluarkan dari pemakaian'],
    ];
@endphp

<div>
    <x-page-header title="Rekap Bulanan" subtitle="Ringkasan kerja CSSD per bulan untuk laporan instalasi dan akreditasi.">
        <x-slot:actions>
            <button type="button" wire:click="exportCsv" class="btn-secondary print:hidden">
                Unduh Excel (CSV)
            </button>
            <button type="button" onclick="window.print()" class="btn-primary print:hidden">
                Cetak / Simpan PDF
            </button>
        </x-slot:actions>
    </x-page-header>

    {{-- Pemilih bulan --}}
    <div class="card mb-5 flex flex-wrap items-end gap-3 p-4 print:hidden" data-tour="month-picker">
        <button type="button" wire:click="previous" class="btn-secondary" aria-label="Bulan sebelumnya">
            <span aria-hidden="true">‹</span> Sebelumnya
        </button>
        <div>
            <label for="month" class="field-label">Bulan</label>
            <input id="month" type="month" wire:model.live="month" max="{{ $maxMonth }}" class="field-input w-auto">
        </div>
        <button type="button" wire:click="next" class="btn-secondary" aria-label="Bulan berikutnya" @disabled($isCurrentMonth)>
            Berikutnya <span aria-hidden="true">›</span>
        </button>
        <p class="text-small text-slate-600 sm:ml-auto" wire:loading.remove>
            {{ $isCurrentMonth ? 'Bulan berjalan — angka masih bertambah sampai akhir bulan.' : 'Bulan sudah lewat — angka final.' }}
        </p>
        <p class="text-small text-slate-600 sm:ml-auto" wire:loading>Menghitung…</p>
    </div>

    {{-- Judul khusus cetak --}}
    <div class="mb-4 hidden print:block">
        <p class="text-small text-slate-600">SIM Alat CSSD · RS Kemenkes Surabaya</p>
        <p class="text-small text-slate-600">Dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}</p>
    </div>

    <h2 class="mb-3 font-display text-title font-semibold text-slate-900">{{ $report['label'] }}</h2>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-tour="report-summary">
        @foreach ($summary as $s)
            <div class="card p-5">
                <div class="text-sm font-medium text-slate-700">{{ $s['label'] }}</div>
                <div class="mt-1 text-3xl font-semibold tabular-nums text-slate-900">{{ number_format($s['value'], 0, ',', '.') }}</div>
                <div class="mt-1 text-xs text-slate-500">{{ $s['note'] }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-3">
        <div class="card p-5" data-tour="report-time">
            <h2 class="text-sm font-semibold text-slate-900">Waktu Proses</h2>
            <p class="mt-0.5 text-xs text-slate-500">Dari paket didata sampai lolos steril masuk gudang.</p>
            <dl class="mt-4 space-y-3">
                <div class="flex items-baseline justify-between gap-3">
                    <dt class="text-small text-slate-700">Rata-rata</dt>
                    <dd class="text-xl font-semibold tabular-nums text-slate-900">{{ $fmtHours($report['turnaround']['avg_hours']) }}</dd>
                </div>
                <div class="flex items-baseline justify-between gap-3">
                    <dt class="text-small text-slate-700">Median (nilai tengah)</dt>
                    <dd class="text-xl font-semibold tabular-nums text-slate-900">{{ $fmtHours($report['turnaround']['median_hours']) }}</dd>
                </div>
                <div class="flex items-baseline justify-between gap-3">
                    <dt class="text-small text-slate-700">Konfirmasi terima unit</dt>
                    <dd class="text-xl font-semibold tabular-nums text-slate-900">
                        {{ $report['pickups']['avg_confirm_minutes'] === null ? '–' : $report['pickups']['avg_confirm_minutes'].' menit' }}
                    </dd>
                </div>
            </dl>
            <p class="mt-3 text-xs text-slate-500">Dihitung dari {{ $report['turnaround']['count'] }} paket.</p>
        </div>

        <div class="card p-5 lg:col-span-2" data-tour="report-issues">
            <h2 class="text-sm font-semibold text-slate-900">Kejadian yang Perlu Ditinjau</h2>
            <p class="mt-0.5 text-xs text-slate-500">Angka di atas nol ditandai "Perlu tinjau" — bahan evaluasi mutu bulanan.</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ($issues as $i)
                    <div @class([
                        'rounded-lg border p-3',
                        'border-red-200 bg-red-50' => $i['value'] > 0,
                        'border-slate-200 bg-slate-50' => $i['value'] === 0,
                    ])>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-small font-medium text-slate-800">{{ $i['label'] }}</span>
                            <span @class(['text-xl font-semibold tabular-nums', 'text-red-800' => $i['value'] > 0, 'text-slate-900' => $i['value'] === 0])>{{ $i['value'] }}</span>
                        </div>
                        <div class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-slate-600">
                            <span>{{ $i['note'] }}</span>
                            @if ($i['value'] > 0)
                                <span class="font-semibold text-red-800">· Perlu tinjau</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card mt-5" data-tour="report-cycles">
        <div class="border-b border-slate-200 px-5 py-3">
            <h2 class="text-sm font-semibold text-slate-900">Siklus Mesin per Metode</h2>
            <p class="text-xs text-slate-500">
                {{ $report['cycles']['total'] }} siklus dimulai bulan ini
                @if ($report['cycles']['running'] > 0) · {{ $report['cycles']['running'] }} masih berjalan @endif
            </p>
        </div>
        @if ($report['cycles']['by_method'] === [])
            <p class="px-5 py-6 text-small text-slate-600">Belum ada siklus mesin di bulan ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Metode</th>
                            <th class="text-right">Siklus</th>
                            <th class="text-right">Lolos</th>
                            <th class="text-right">Gagal</th>
                            <th class="text-right">Paket</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['cycles']['by_method'] as $m)
                            <tr>
                                <td>{{ $m['method'] }}</td>
                                <td class="text-right tabular-nums">{{ $m['total'] }}</td>
                                <td class="text-right tabular-nums">{{ $m['passed'] }}</td>
                                <td @class(['text-right tabular-nums', 'font-semibold text-red-800' => $m['failed'] > 0])>{{ $m['failed'] }}</td>
                                <td class="text-right tabular-nums">{{ $m['packages'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card mt-5" data-tour="report-units">
        <div class="border-b border-slate-200 px-5 py-3">
            <h2 class="text-sm font-semibold text-slate-900">Per Unit</h2>
            <p class="text-xs text-slate-500">Paket dihitung menurut unit pemiliknya.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Unit</th>
                        <th class="text-right">Order</th>
                        <th class="text-right">CITO</th>
                        <th class="text-right">Paket Didata</th>
                        <th class="text-right">Paket Diserahkan</th>
                        <th class="text-right">Hilang</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['units'] as $u)
                        <tr>
                            <td>{{ $u['unit'] }}</td>
                            <td class="text-right tabular-nums">{{ $u['orders'] }}</td>
                            <td class="text-right tabular-nums">{{ $u['cito'] }}</td>
                            <td class="text-right tabular-nums">{{ $u['intake'] }}</td>
                            <td class="text-right tabular-nums">{{ $u['delivered'] }}</td>
                            <td @class(['text-right tabular-nums', 'font-semibold text-red-800' => $u['lost'] > 0])>{{ $u['lost'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-slate-600">Belum ada unit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
