@extends('layouts.app')

@section('title', 'Ranking')
@section('page_title', 'Ranking')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Ranking Supplier (TOPSIS)</h3>
                <div class="card-subtitle">
                    @if ($calculatedAt)
                        Terakhir dihitung: {{ $calculatedAt->timezone(config('app.timezone'))->format('d/m/Y') }}
                    @else
                        Klik tombol di samping untuk menghitung peringkat supplier.
                    @endif
                </div>
            </div>

            <form action="{{ route('ranking.calculate') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-coffee btn-lg">
                    Hitung Ranking TOPSIS
                </button>
            </form>
        </div>

        @unless ($ahpReady)
            <div class="alert alert-warning mb-0">
                @if (! $ahp)
                    Bobot kriteria belum dihitung. Isi matriks perbandingan di menu
                    <a href="{{ route('kriteria.index') }}">Kelola Kriteria</a> lalu klik "Simpan &amp; Hitung Bobot".
                @else
                    Matriks perbandingan AHP belum konsisten (CR = {{ number_format($ahp->cr, 4, ',', '.') }}).
                    Perbaiki nilainya di menu <a href="{{ route('kriteria.index') }}">Kelola Kriteria</a> sampai CR &le; 0,1.
                @endif
            </div>
        @endunless
    </div>

    @if ($rankings->isNotEmpty())
        {{-- ============ Tabel ranking ============ --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Hasil Perankingan</h3>
                    <div class="card-subtitle">Diurutkan dari skor preferensi tertinggi.</div>
                </div>
            </div>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th class="num">Peringkat</th>
                            <th>Kode</th>
                            <th>Supplier</th>
                            <th>Asal</th>
                            <th class="num">Skor Preferensi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rankings as $row)
                            <tr>
                                <td class="num">
                                    <span class="rank-badge {{ $row->peringkat <= 3 ? 'r' . $row->peringkat : '' }}">{{ $row->peringkat }}</span>
                                </td>
                                <td><span class="badge badge-coffee">{{ $row->supplier->kode }}</span></td>
                                <td class="fw-600">{{ $row->supplier->nama }}</td>
                                <td>{{ $row->supplier->asal }}</td>
                                <td class="num fw-600">{{ number_format($row->skor, 4, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ============ Bar chart ============ --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Grafik Skor Preferensi</h3>
                    <div class="card-subtitle">Skor TOPSIS tiap supplier, urut dari tertinggi.</div>
                </div>
            </div>
            <div class="chart-box">
                <canvas id="rankingChart"></canvas>
            </div>
        </div>
    @elseif ($ahpReady)
        <div class="card">
            <div class="empty-state">Belum ada hasil ranking.</div>
        </div>
    @endif
@endsection

@push('scripts')
@if ($rankings->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        var labels = @json($rankings->map(fn ($r) => $r->supplier->nama)->values());
        var scores = @json($rankings->map(fn ($r) => round($r->skor, 4))->values());

        // Tiga teratas diberi warna emas, perak, perunggu; sisanya indigo
        var colors = scores.map(function (_, i) {
            return ['#f5b301', '#9aa3b2', '#b9722f'][i] || '#4f46e5';
        });

        new Chart(document.getElementById('rankingChart'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Skor Preferensi',
                    data: scores,
                    backgroundColor: colors,
                    borderRadius: 8,
                    maxBarThickness: 46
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
    })();
</script>
@endif
@endpush
