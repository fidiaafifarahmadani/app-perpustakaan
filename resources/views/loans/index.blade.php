@extends('layouts.app')

@section('title', 'Daftar Peminjaman')

@section('content')
    <h1>Daftar Peminjaman</h1>

    <p><a href="{{ route('loans.create') }}" class="btn">+ Tambah Peminjaman</a></p>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Anggota</th>
                <th>Petugas</th>
                <th>Buku</th>
                <th>Tgl Pinjam</th>
                <th>Tgl Kembali</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($loans as $loan)
                <tr>
                    <td>{{ $loan['id'] }}</td>
                    <td>{{ $loan['member']['nama'] }}</td>
                    <td>{{ $loan['user']['name'] ?? '-' }}</td>
                    <td>
                        @forelse (($loan['loanItems'] ?? []) as $item)
                        {{ $item['book']['judul'] ?? '-' }}@if (!$loop->last), @endif
                        @empty
                        -
                        @endforelse
                    </td>
                    <td>{{ $loan['tanggal_pinjam'] }}</td>
                    <td>{{ $loan['tanggal_kembali'] }}</td>
                    <td>
    <span class="status status-{{ $loan['status'] }}">
        {{ ucfirst($loan['status']) }}
    </span>
</td>
                    <td>
                        <a href="{{ route('loans.show', $loan['id']) }}">Detail</a>
                        |
                       <a href="{{ route('loans.edit', $loan['id']) }}">Edit</a>

@if ($loan['status'] === 'dipinjam')
    |
    <form class="inline" action="{{ route('loans.kembalikan', $loan['id']) }}" method="POST">
        @csrf
        @method('PUT')
        <button type="submit">Kembalikan</button>
    </form>
@endif

|

<form class="inline" action="{{ route('loans.destroy', $loan['id']) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">Belum ada data peminjaman.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    @if ($meta && $meta['last_page'] > 1)
    <div class="pagination">
        @if ($meta['current_page'] > 1)
            <a href="{{ route('loans.index', ['page' => $meta['current_page'] - 1]) }}">
                &laquo; Sebelumnya
            </a>
        @endif

        <span>
            Halaman {{ $meta['current_page'] }} dari {{ $meta['last_page'] }}
        </span>

        @if ($meta['current_page'] < $meta['last_page'])
            <a href="{{ route('loans.index', ['page' => $meta['current_page'] + 1]) }}">
                Selanjutnya &raquo;
            </a>
        @endif
    </div>
@endif
    @endsection