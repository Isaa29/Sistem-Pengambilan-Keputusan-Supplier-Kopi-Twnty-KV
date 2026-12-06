@extends('layouts.app')

@section('title', 'Dataset')
@section('page_title', 'Dataset')

@section('content')
    {{-- ============ Matriks keputusan ============ --}}
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Matriks Keputusan</h3>
                <div class="card-subtitle">
                    {{ $suppliers->count() }} supplier &times; {{ $criterias->count() }} kriteria.
                </div>
            </div>
            <a href="{{ route('dataset.export') }}" class="btn btn-success">
                <svg class="icon" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export CSV
            </a>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="num">No</th>
                        <th>Kode</th>
                        <th>Supplier</th>
                        @foreach ($criterias as $criteria)
                            <th class="num" title="{{ $criteria->nama }}">{{ $criteria->kode }}<br>{{ $criteria->nama }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($suppliers as $supplier)
                        @php $scores = $supplier->scores->pluck('nilai', 'criteria_id'); @endphp
                        <tr>
                            <td class="num">{{ $loop->iteration }}</td>
                            <td><span class="badge badge-coffee">{{ $supplier->kode }}</span></td>
                            <td class="fw-600">{{ $supplier->nama }}</td>
                            @foreach ($criterias as $criteria)
                                <td class="num">
                                    @if ($scores->has($criteria->id))
                                        {{ number_format($scores[$criteria->id], 2, ',', '.') }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 3 + $criterias->count() }}" class="empty-state">
                                Belum ada data supplier. Tambahkan lewat menu Kelola Supplier atau import file CSV di bawah.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ============ Import CSV ============ --}}
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Import Dataset dari CSV</h3>
                <div class="card-subtitle">
                    Supplier dengan kode yang sudah ada akan diperbarui, kode baru akan ditambahkan.
                </div>
            </div>
            <a href="{{ route('dataset.sample') }}" class="btn btn-secondary">
                <svg class="icon" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Unduh Contoh CSV
            </a>
        </div>

        <form action="{{ route('dataset.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="upload-box">
                <input type="file" name="file" accept=".csv,.txt" class="form-control" style="max-width: 420px;" required>
                <button type="submit" class="btn btn-primary">
                    <svg class="icon" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    Import CSV
                </button>
            </div>
            @error('file')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </form>

        <div class="section-title">Format File CSV</div>
        <p class="text-muted mb-0">
            Baris pertama adalah header. Kolom <strong>kode</strong>, <strong>nama</strong>, <strong>asal</strong>, <strong>kontak</strong>, dan satu kolom untuk setiap kriteria
            ({{ $criterias->pluck('kode')->implode(', ') ?: 'belum ada kriteria' }}) wajib ada dan terisi.
            Pemisah kolom boleh titik koma (;) atau koma (,), desimal boleh memakai koma atau titik.
        </p>
    </div>
@endsection
