@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
    {{-- ============ Kartu statistik ============ --}}
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon indigo">
                <svg class="icon" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <div>
                <div class="stat-label">Jumlah Supplier</div>
                <div class="stat-value">{{ $supplierCount }}</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon coffee">
                <svg class="icon" viewBox="0 0 24 24"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
            </div>
            <div>
                <div class="stat-label">Jumlah Kriteria</div>
                <div class="stat-value">{{ $criteriaCount }}</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon amber">
                <svg class="icon" viewBox="0 0 24 24"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
            </div>
            <div>
                <div class="stat-label">Supplier Terbaik</div>
                @if ($best)
                    <div class="stat-value small">{{ $best->supplier->nama }}</div>
                    <div class="stat-note text-muted">Skor {{ number_format($best->skor, 4, ',', '.') }}</div>
                @else
                    <div class="stat-value small text-muted">Belum dihitung</div>
                @endif
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">
                <svg class="icon" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <div>
                <div class="stat-label">Consistency Ratio (CR)</div>
                @if ($ahp)
                    <div class="stat-value">{{ number_format($ahp->cr, 4, ',', '.') }}</div>
                    <div class="stat-note">
                        @if ($ahp->is_consistent)
                            <span class="badge badge-green">Konsisten</span>
                        @else
                            <span class="badge badge-red">Tidak Konsisten</span>
                        @endif
                    </div>
                @else
                    <div class="stat-value small text-muted">Belum dihitung</div>
                @endif
            </div>
        </div>
    </div>

    {{-- ============ Grafik ============ --}}
    <div class="grid-2-1">
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Skor Preferensi TOPSIS per Supplier</h3>
                    <div class="card-subtitle">Diurutkan dari skor tertinggi.</div>
                </div>
            </div>

            @if ($rankings->isNotEmpty())
                <div class="chart-box">
                    <canvas id="barChart"></canvas>
                </div>
            @else
                <div class="empty-state">
                    Belum ada hasil ranking. Hitung terlebih dahulu di menu
                    <a href="{{ route('ranking.index') }}">Ranking</a>.
                </div>
            @endif
        </div>

        <div class="card" style="margin-top: 0;">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Bobot Kriteria (AHP)</h3>
                    <div class="card-subtitle">Proporsi pengaruh tiap kriteria.</div>
                </div>
            </div>

            @if ($hasWeights)
                <div class="chart-box donut">
                    <canvas id="donutChart"></canvas>
                </div>

                <ul class="legend">
                    @foreach ($criterias as $criteria)
                        <li>
                            <span class="legend-name">
                                <span class="swatch" style="background: {{ $palette[$loop->index % count($palette)] }}"></span>
                                {{ $criteria->nama }}
                            </span>
                            <span class="legend-value">{{ number_format($criteria->bobot * 100, 2, ',', '.') }}%</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="empty-state">
                    Bobot belum dihitung. Isi matriks di menu
                    <a href="{{ route('kriteria.index') }}">Kelola Kriteria</a>.
                </div>
            @endif
        </div>
    </div>

    {{-- ============ Top 5 ============ --}}
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Top 5 Supplier</h3>
                <div class="card-subtitle">Lima supplier dengan skor preferensi tertinggi.</div>
            </div>
            <a href="{{ route('ranking.index') }}" class="btn btn-secondary btn-sm">Lihat Ranking Lengkap</a>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="num">Peringkat</th>
                        <th>Nama Supplier</th>
                        <th class="num">Skor</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($top5 as $row)
                        <tr>
                            <td class="num">
                                <span class="rank-badge {{ $row->peringkat <= 3 ? 'r' . $row->peringkat : '' }}">{{ $row->peringkat }}</span>
                            </td>
                            <td class="fw-600">{{ $row->supplier->nama }}</td>
                            <td class="num fw-600">{{ number_format($row->skor, 4, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="empty-state">Belum ada data ranking.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
@if ($rankings->isNotEmpty() || $hasWeights)
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        @if ($rankings->isNotEmpty())
        // ---------- Grafik batang: skor preferensi ----------
        var barLabels = @json($rankings->map(fn ($r) => $r->supplier->nama)->values());
        var barScores = @json($rankings->map(fn ($r) => round($r->skor, 4))->values());

        new Chart(document.getElementById('barChart'), {
            type: 'bar',
            data: {
                labels: barLabels,
                datasets: [{
                    label: 'Skor Preferensi',
                    data: barScores,
                    // Peringkat 1 berwarna coklat kopi, sisanya indigo
                    backgroundColor: barScores.map(function (_, i) { return i === 0 ? '#7a4a2b' : '#4f46e5'; }),
                    borderRadius: 8,
                    maxBarThickness: 40
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, max: 1, grid: { color: '#eef0f6' } },
                    x: { grid: { display: false }, ticks: { autoSkip: false, maxRotation: 60, minRotation: 40 } }
                }
            }
        });
        @endif

        @if ($hasWeights)
        // ---------- Grafik donut: bobot kriteria ----------
        var palette = @json($palette);
        var donutLabels = @json($criterias->pluck('nama')->values());
        var donutData = @json($criterias->map(fn ($c) => round($c->bobot * 100, 2))->values());

        new Chart(document.getElementById('donutChart'), {
            type: 'doughnut',
            data: {
                labels: donutLabels,
                datasets: [{
                    data: donutData,
                    backgroundColor: donutData.map(function (_, i) { return palette[i % palette.length]; }),
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: function (ctx) { return ' ' + ctx.label + ': ' + ctx.parsed + '%'; } } }
                }
            }
        });
        @endif
    })();
</script>
@endif
@endpush
