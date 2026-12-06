@extends('layouts.app')

@section('title', $criteria->exists ? 'Edit Kriteria' : 'Tambah Kriteria')
@section('page_title', $criteria->exists ? 'Edit Kriteria' : 'Tambah Kriteria')

@section('content')
    <div class="card" style="max-width: 720px;">
        <div class="card-header">
            <div>
                <h3 class="card-title">{{ $criteria->exists ? 'Edit Kriteria' : 'Tambah Kriteria Baru' }}</h3>
                <div class="card-subtitle">Lengkapi data kriteria penilaian di bawah ini.</div>
            </div>
        </div>

        <form action="{{ $criteria->exists ? route('kriteria.update', $criteria) : route('kriteria.store') }}" method="POST" novalidate>
            @csrf
            @if ($criteria->exists)
                @method('PUT')
            @endif

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="kode">Kode <span class="req">*</span></label>
                    <input type="text" id="kode" name="kode" value="{{ old('kode', $criteria->kode) }}"
                           class="form-control @error('kode') is-invalid @enderror" maxlength="20" required>
                    @error('kode')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="tipe">Tipe <span class="req">*</span></label>
                    @php $tipe = old('tipe', $criteria->tipe ?: 'benefit'); @endphp
                    <select id="tipe" name="tipe" class="form-control @error('tipe') is-invalid @enderror" required>
                        <option value="benefit" {{ $tipe === 'benefit' ? 'selected' : '' }}>Benefit (semakin besar semakin baik)</option>
                        <option value="cost" {{ $tipe === 'cost' ? 'selected' : '' }}>Cost (semakin kecil semakin baik)</option>
                    </select>
                    @error('tipe')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group full">
                    <label class="form-label" for="nama">Nama Kriteria <span class="req">*</span></label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $criteria->nama) }}"
                           class="form-control @error('nama') is-invalid @enderror" maxlength="100"
                           placeholder="Contoh: Aroma" required>
                    @error('nama')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            @unless ($criteria->exists)
                <div class="alert alert-warning mt-12 mb-0">
                    Menambah kriteria akan mereset hasil AHP dan ranking. Matriks perbandingan perlu diisi ulang.
                </div>
            @endunless

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ route('kriteria.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection
