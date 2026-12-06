@extends('layouts.app')

@section('title', $supplier->exists ? 'Edit Supplier' : 'Tambah Supplier')
@section('page_title', $supplier->exists ? 'Edit Supplier' : 'Tambah Supplier')

@section('content')
    <div class="card" style="max-width: 860px;">
        <div class="card-header">
            <div>
                <h3 class="card-title">{{ $supplier->exists ? 'Edit Supplier' : 'Tambah Supplier Baru' }}</h3>
                <div class="card-subtitle">Isi data supplier dan nilai setiap kriteria penilaian.</div>
            </div>
        </div>

        <form action="{{ $supplier->exists ? route('supplier.update', $supplier) : route('supplier.store') }}" method="POST" novalidate>
            @csrf
            @if ($supplier->exists)
                @method('PUT')
            @endif

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="kode">Kode <span class="req">*</span></label>
                    <input type="text" id="kode" name="kode" value="{{ old('kode', $supplier->kode) }}"
                           class="form-control @error('kode') is-invalid @enderror" maxlength="20" required>
                    @error('kode')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nama">Nama Supplier <span class="req">*</span></label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $supplier->nama) }}"
                           class="form-control @error('nama') is-invalid @enderror" maxlength="150" required>
                    @error('nama')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="asal">Asal / Negara <span class="req">*</span></label>
                    <input type="text" id="asal" name="asal" value="{{ old('asal', $supplier->asal) }}"
                           class="form-control @error('asal') is-invalid @enderror" maxlength="100"
                           placeholder="Contoh: Aceh, Indonesia" required>
                    @error('asal')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="kontak">Kontak <span class="req">*</span></label>
                    <input type="text" id="kontak" name="kontak" value="{{ old('kontak', $supplier->kontak) }}"
                        class="form-control @error('kontak') is-invalid @enderror" maxlength="100"
                        placeholder="Nomor telepon atau email" required>
                    @error('kontak')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="section-title">Nilai Kriteria</div>

            @if ($criterias->isEmpty())
                <div class="alert alert-warning mb-0">
                    Belum ada kriteria. Tambahkan kriteria di menu <a href="{{ route('kriteria.index') }}">Kelola Kriteria</a> terlebih dahulu.
                </div>
            @else
                <div class="form-grid">
                    @foreach ($criterias as $criteria)
                        <div class="form-group">
                            <label class="form-label" for="nilai-{{ $criteria->id }}">
                                {{ $criteria->nama }} ({{ $criteria->kode }}) <span class="req">*</span>
                            </label>
                            <input type="number" step="0.01" min="0"
                                   id="nilai-{{ $criteria->id }}" name="nilai[{{ $criteria->id }}]"
                                   value="{{ old('nilai.' . $criteria->id, $scores[$criteria->id] ?? '') }}"
                                   class="form-control @error('nilai.' . $criteria->id) is-invalid @enderror">
                            @error('nilai.' . $criteria->id)
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ route('supplier.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection
