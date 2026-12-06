@extends('layouts.app')

@section('title', 'Kelola Supplier')
@section('page_title', 'Kelola Supplier')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Daftar Supplier</h3>
                <div class="card-subtitle">Total {{ $suppliers->total() }} supplier{{ $search !== '' ? ' sesuai pencarian' : '' }}.</div>
            </div>
            <a href="{{ route('supplier.create') }}" class="btn btn-primary">
                <svg class="icon" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Tambah Supplier
            </a>
        </div>

        <div class="toolbar">
            <form action="{{ route('supplier.index') }}" method="GET" class="search-box">
                <input type="text" name="q" value="{{ $search }}" class="form-control"
                       placeholder="Cari kode, nama, atau asal supplier...">
                <button type="submit" class="btn btn-secondary">Cari</button>
                @if ($search !== '')
                    <a href="{{ route('supplier.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </form>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="num">No</th>
                        <th>Kode</th>
                        <th>Nama Supplier</th>
                        <th>Asal</th>
                        <th>Kontak</th>
                        <th class="text-right"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($suppliers as $supplier)
                        <tr>
                            <td class="num">{{ $suppliers->firstItem() + $loop->index }}</td>
                            <td><span class="badge badge-coffee">{{ $supplier->kode }}</span></td>
                            <td class="fw-600">{{ $supplier->nama }}</td>
                            <td>{{ $supplier->asal }}</td>
                            <td>{{ $supplier->kontak ?: '-' }}</td>
                            <td class="actions">
                                <a href="{{ route('supplier.edit', $supplier) }}" class="btn btn-warning btn-sm">Edit</a>
                                <form action="{{ route('supplier.destroy', $supplier) }}" method="POST"
                                      data-confirm="Hapus supplier {{ $supplier->nama }}? Seluruh nilai kriterianya ikut terhapus.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state">
                                {{ $search !== '' ? 'Tidak ada supplier yang cocok dengan pencarian.' : 'Belum ada supplier.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($suppliers->hasPages())
            <div class="pagination-wrap">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>
@endsection
