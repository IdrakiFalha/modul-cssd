<div wire:poll.20s>
    <x-page-header title="Dashboard Admin"
                   subtitle="Pantauan sirkulasi alat lintas zona CSSD, master data, dan jejak audit terbaru">
        <x-slot:actions>
            <a href="{{ route('admin.audit') }}" wire:navigate class="btn-primary">Audit &amp; Override</a>
            <a href="{{ route('admin.users') }}" wire:navigate class="btn-secondary">Kelola Pengguna</a>
        </x-slot:actions>
    </x-page-header>

    <x-cssd-flow-strip :counts="$flowCounts" :notes="[
        'dirty' => 'Masuk CSSD, cuci, pengeringan, cek kebersihan',
        'clean' => 'Siap kemas, pengemasan, sterilisasi, cek steril',
        'sterile' => 'Tersimpan steril dan siap distribusi',
        'unit' => 'Diterima dan sedang dipakai unit',
    ]" />

    <div class="mt-6 grid gap-5 lg:grid-cols-3">
        <div class="card p-5">
            <h2 class="text-sm font-semibold text-ink-primary">Operasional aktif</h2>
            <dl class="mt-3 space-y-2.5 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-ink-secondary">Order sedang berjalan</dt>
                    <dd class="stat-num font-semibold text-ink-primary">{{ $openOrdersCount }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-ink-secondary">Distribusi menunggu konfirmasi</dt>
                    <dd class="stat-num font-semibold text-ink-primary">{{ $pendingPickupsCount }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 border-t border-border-hairline pt-2.5">
                    <dt class="text-ink-secondary">Batch nonaktif (diganti, hilang, pensiun)</dt>
                    <dd class="stat-num font-medium text-ink-muted">{{ $zoneCounts[\App\Enums\ZoneBucket::Inactive->value] ?? 0 }}</dd>
                </div>
            </dl>
        </div>

        <div class="card p-5">
            <h2 class="text-sm font-semibold text-ink-primary">Master data aktif</h2>
            <dl class="mt-3 space-y-2.5 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-ink-secondary">Unit / ruangan</dt>
                    <dd class="stat-num font-semibold text-ink-primary">{{ $activeUnitsCount }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-ink-secondary">Katalog alat &amp; set instrumen</dt>
                    <dd class="stat-num font-semibold text-ink-primary">{{ $activeItemsCount }} alat · {{ $activeSetsCount }} set</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-ink-secondary">Pengguna aktif</dt>
                    <dd class="stat-num font-semibold text-ink-primary">{{ $activeUsersCount }}</dd>
                </div>
            </dl>
        </div>

        <div class="card flex flex-col justify-between p-5">
            <div>
                <h2 class="text-sm font-semibold text-ink-primary">Koreksi &amp; pengelolaan</h2>
                <p class="mt-1 text-sm text-ink-secondary">
                    Telusuri jejak batch hilang, lakukan override status beralasan, atau kelola master unit dan katalog alat.
                </p>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('admin.audit') }}" wire:navigate class="btn-secondary">Pencarian Audit</a>
                <a href="{{ route('admin.items') }}" wire:navigate class="btn-secondary">Katalog Alat</a>
            </div>
        </div>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border-hairline px-5 py-4">
            <h2 class="text-base font-semibold text-ink-primary">Aktivitas batch terbaru</h2>
            <a href="{{ route('admin.audit') }}" wire:navigate class="inline-flex min-h-11 items-center text-sm font-medium text-brand hover:underline">
                Lihat semua audit
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Kode batch</th>
                        <th>Alat / set</th>
                        <th>Perpindahan status</th>
                        <th>Petugas</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentEvents as $event)
                        <tr wire:key="adm-ev-{{ $event->id }}">
                            <td class="whitespace-nowrap font-mono text-xs text-ink-muted">
                                {{ $event->occurred_at?->format('d/m H:i:s') }}
                            </td>
                            <td>
                                <a href="{{ route('batches.show', $event->item_batch_id) }}" wire:navigate
                                   class="font-mono text-xs font-semibold text-brand hover:underline">
                                    {{ $event->itemBatch?->public_code }}
                                </a>
                            </td>
                            <td class="font-medium text-ink-primary">
                                {{ $event->itemBatch?->displayName() ?? '-' }}
                            </td>
                            <td class="text-xs">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($event->from_status)
                                        <span class="text-ink-muted">{{ $event->from_status->label() }}</span>
                                        <span class="text-ink-muted" aria-hidden="true">/</span>
                                    @endif
                                    <x-state-pill :state="$event->to_status" />
                                    @if ($event->is_admin_override)
                                        <span class="rounded-md bg-red-50 px-2 py-0.5 text-xs font-medium text-red-800 ring-1 ring-inset ring-red-300">Override</span>
                                    @endif
                                </div>
                            </td>
                            <td class="text-xs text-ink-secondary">{{ $event->actorName() }}</td>
                            <td class="text-xs text-ink-muted">{{ $event->note ?: ($event->stationLabel() ?: '-') }}</td>
                        </tr>
                    @empty
                        <x-empty-state colspan="6"
                                       title="Belum ada aktivitas batch tercatat"
                                       description="Aktivitas pemindaian stasiun dan koreksi status akan muncul otomatis di sini." />
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
