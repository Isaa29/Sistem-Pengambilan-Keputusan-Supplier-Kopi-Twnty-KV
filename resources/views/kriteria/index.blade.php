@extends('layouts.app')

@section('title', 'Kelola Kriteria')
@section('page_title', 'Kelola Kriteria')

@section('content')
    {{-- ============ Daftar kriteria ============ --}}
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Daftar Kriteria</h3>
                <div class="card-subtitle">Kriteria penilaian cupping kopi beserta bobot hasil AHP.</div>
            </div>
            @if ($criterias->count() < $maxCriteria)
                <a href="{{ route('kriteria.create') }}" class="btn btn-primary">
                    <svg class="icon" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Tambah Kriteria
                </a>
            @endif
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Kriteria</th>
                        <th>Tipe</th>
                        <th class="num">Bobot (AHP)</th>
                        <th class="text-right"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($criterias as $criteria)
                        <tr>
                            <td><span class="badge badge-indigo">{{ $criteria->kode }}</span></td>
                            <td class="fw-600">{{ $criteria->nama }}</td>
                            <td>
                                @if ($criteria->tipe === 'benefit')
                                    <span class="badge badge-green">Benefit</span>
                                @else
                                    <span class="badge badge-red">Cost</span>
                                @endif
                            </td>
                            <td class="num">
                                @if ($hasWeights)
                                    {{ number_format($criteria->bobot * 100, 2, ',', '.') }}%
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="actions">
                                <a href="{{ route('kriteria.edit', $criteria) }}" class="btn btn-warning btn-sm">Edit</a>
                                <form action="{{ route('kriteria.destroy', $criteria) }}" method="POST"
                                      data-confirm="Hapus kriteria {{ $criteria->nama }}? Nilai supplier pada kriteria ini serta hasil AHP dan ranking akan ikut terhapus.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty-state">Belum ada kriteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ============ Matriks perbandingan berpasangan ============ --}}
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Perbandingan Berpasangan (AHP)</h3>
                <div class="card-subtitle">
                    Bandingkan kriteria pada baris terhadap kriteria pada kolom. Nilai kebalikan terisi otomatis.
                </div>
            </div>
        </div>

        @if ($criterias->count() < 2)
            <div class="alert alert-info mb-0">
                Minimal diperlukan 2 kriteria untuk membuat perbandingan berpasangan.
            </div>
        @else
            <div class="scale-legend">
                <div><strong>1</strong> : Sama penting</div>
                <div><strong>3</strong> : Sedikit lebih penting</div>
                <div><strong>5</strong> : Lebih penting</div>
                <div><strong>7</strong> : Sangat lebih penting</div>
                <div><strong>9</strong> : Mutlak lebih penting</div>
                <div><strong>2, 4, 6, 8</strong> : Nilai antara</div>
                <div><strong>1/3, 1/5, dst.</strong> : Kriteria kolom lebih penting dari baris</div>
            </div>

            <form action="{{ route('kriteria.ahp') }}" method="POST">
                @csrf

                <div class="table-wrap">
                    <table class="ahp-matrix">
                        <thead>
                            <tr>
                                <th class="row-head">Kriteria</th>
                                @foreach ($criterias as $col)
                                    <th title="{{ $col->nama }}">{{ $col->kode }}<br><span style="font-weight:500">{{ $col->nama }}</span></th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($criterias as $i => $row)
                                <tr>
                                    <th class="row-head">{{ $row->kode }} &middot; {{ $row->nama }}</th>
                                    @foreach ($criterias as $j => $col)
                                        @if ($i === $j)
                                            <td class="diag">1</td>
                                        @elseif ($i < $j)
                                            @php
                                                $current = old('nilai.' . $row->id . '.' . $col->id, $selected[$row->id][$col->id] ?? '1');
                                            @endphp
                                            <td>
                                                <select name="nilai[{{ $row->id }}][{{ $col->id }}]"
                                                        class="form-control"
                                                        data-recip="recip-{{ $row->id }}-{{ $col->id }}">
                                                    @foreach ($scale as $option)
                                                        <option value="{{ $option }}" {{ (string) $current === $option ? 'selected' : '' }}>{{ $option }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        @else
                                            @php
                                                // Sel segitiga bawah = kebalikan dari sel simetrisnya di segitiga atas
                                                $upper = old('nilai.' . $col->id . '.' . $row->id, $selected[$col->id][$row->id] ?? '1');
                                                $reciprocal = \App\Services\AhpService::formatReciprocal(\App\Services\AhpService::parseValue((string) $upper));
                                            @endphp
                                            <td class="recip" id="recip-{{ $col->id }}-{{ $row->id }}">{{ $reciprocal }}</td>
                                        @endif
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-coffee btn-lg">
                        <svg class="icon" viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Simpan &amp; Hitung Bobot
                    </button>
                </div>
            </form>
        @endif
    </div>

    {{-- ============ Hasil ringkas AHP ============ --}}
    @if ($hasWeights && $result)
        @php $maxWeight = max($criterias->max('bobot'), 0.000001); @endphp
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Hasil Pembobotan AHP</h3>
                    <div class="card-subtitle">Ringkasan bobot kriteria dan konsistensi matriks.</div>
                </div>
            </div>

            <div class="result-box">
                <div class="result-grid">
                    <div class="result-item">
                        <div class="r-label">Consistency Ratio (CR)</div>
                        <div class="r-value">{{ number_format($result->cr, 4, ',', '.') }}</div>
                    </div>
                    <div class="result-item">
                        <div class="r-label">Status Konsistensi (CR &le; 0,1)</div>
                        <div class="r-value">
                            @if ($result->is_consistent)
                                <span class="badge badge-green">Konsisten</span>
                            @else
                                <span class="badge badge-red">Tidak Konsisten</span>
                            @endif
                        </div>
                    </div>
                </div>

                @foreach ($criterias as $criteria)
                    <div class="weight-row">
                        <div class="w-name">{{ $criteria->kode }} &middot; {{ $criteria->nama }}</div>
                        <div class="w-bar"><span style="width: {{ round($criteria->bobot / $maxWeight * 100, 2) }}%"></span></div>
                        <div class="w-val">{{ number_format($criteria->bobot * 100, 2, ',', '.') }}%</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    // Perbarui sel kebalikan (segitiga bawah) secara langsung saat pilihan berubah
    (function () {
        function parse(v) {
            if (v.indexOf('/') > -1) {
                var p = v.split('/');
                return parseFloat(p[0]) / parseFloat(p[1]);
            }
            return parseFloat(v);
        }

        function reciprocal(v) {
            if (v >= 1) {
                return v === 1 ? '1' : '1/' + Math.round(v);
            }
            return String(Math.round(1 / v));
        }

        document.querySelectorAll('select[data-recip]').forEach(function (select) {
            select.addEventListener('change', function () {
                var target = document.getElementById(select.getAttribute('data-recip'));
                if (target) {
                    target.textContent = reciprocal(parse(select.value));
                }
            });
        });
    })();
</script>
@endpush
