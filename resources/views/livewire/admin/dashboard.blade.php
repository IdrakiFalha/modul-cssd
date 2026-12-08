<div wire:poll.20s>
    <x-page-header title="Dashboard Admin"
                   subtitle="Ringkasan sirkulasi alat lintas zona CSSD, master data, dan jejak audit terbaru.">
        <x-slot:actions>
            <a href="{{ route('admin.audit') }}" wire:navigate class="btn-primary">Audit &amp; Override</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($zones as $zone)
            <div class="card p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $zone->label() }}</span>
                    <x-state-pill :state="$zone" />
                </div>
                <div class="mt-3 text-3xl font-bold text-slate-900">{{ $zoneCounts[$zone->value] ?? 0 }}</div>
                <div class="mt-1 text-xs text-slate-500">Batch pada zona ini</div>
            </div>
        @endforeach
    </div>

    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="card p-5">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Operasional Aktif</div>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-slate-600">Order Sedang Berjalan</dt>
                    <dd class="font-semibold text-slate-900">{{ $openOrdersCount }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-600">Distribusi Menunggu Konfirmasi</dt>
                    <dd class="font-semibold text-slate-900">{{ $pendingPickupsCount }}</dd>
                </div>
            </dl>
        </div>

        <div class="card p-5">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Master Data Aktif</div>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-slate-600">Unit / Ruangan</dt>
                    <dd class="font-semibold text-slate-900">{{ $activeUnitsCount }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-600">Alat &amp; Set Instrumen</dt>
                    <dd class="font-semibold text-slate-900">{{ $activeItemsCount }} alat &middot; {{ $activeSetsCount }} set</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-600">Pengguna Aktif</dt>
                    <dd class="font-semibold text-slate-900">{{ $activeUsersCount }}</dd>
                </div>
            </dl>
        </div>

        <div class="card flex flex-col justify-between p-5">
            <div>
                <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Akses Cepat</div>
                <p class="mt-1 text-xs text-slate-500">Telusuri batch hilang atau lakukan koreksi status manual.</p>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('admin.audit') }}" wire:navigate class="btn-secondary">Pencarian Audit</a>
                <a href="{{ route('admin.users') }}" wire:navigate class="btn-secondary">Kelola Pengguna</a>
            </div>
        </div>
    </div>

    <div class="card mt-6">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Aktivitas Batch Terbaru</h2>
            <a href="{{ route('admin.audit') }}" wire:navigate class="text-xs font-medium text-teal-700 hover:underline">
                Lihat Semua Audit &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Kode Batch</th>
                        <th>Alat / Set</th>
                        <th>Perpindahan</th>
                        <th>Petugas</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentEvents as $event)
                        <tr wire:key="adm-ev-{{ $event->id }}">
                            <td class="whitespace-nowrap text-xs text-slate-500">
                                {{ $event->occurred_at?->format('d/m H:i:s') }}
                            </td>
                            <td>
                                <a href="{{ route('batches.show', $event->item_batch_id) }}" wire:navigate
                                   class="font-mono text-xs font-semibold text-teal-700 hover:underline">
                                    {{ $event->itemBatch?->public_code }}
                                </a>
                            </td>
                            <td class="font-medium text-slate-900">
                                {{ $event->itemBatch?->displayName() ?? '—' }}
                            </td>
                            <td class="text-xs">
                                @if ($event->from_status)
                                    <span class="text-slate-500">{{ $event->from_status->label() }}</span>
                                    <span class="mx-1 text-slate-400">&rarr;</span>
                                @endif
                                <x-state-pill :state="$event->to_status" />
                                @if ($event->is_admin_override)
                                    <span class="ml-1 rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-semibold text-red-700">OVERRIDE</span>
                                @endif
                            </td>
                            <td class="text-xs text-slate-600">{{ $event->actorName() }}</td>
                            <td class="text-xs text-slate-500">{{ $event->note ?: ($event->stationLabel() ?: '—') }}</td>
                        </tr>
                    @empty
                        <x-empty-state colspan="6" title="Belum ada aktivitas batch tercatat" />
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
