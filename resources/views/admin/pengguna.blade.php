@extends('layouts.app')

@section('title', 'Kelola Pengguna - AniVibe')

@section('content')
    <div class="container page-form">
        <div class="page-head">
            <div>
                <span class="eyebrow-badge">Admin</span>
                <h1>Kelola pengguna</h1>
                <p class="muted">Halaman khusus admin.</p>
            </div>
        </div>

        <div class="table-panel">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Daftar Saya</th>
                    <th>Ulasan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pengguna as $u)
                    <tr>
                        <td>{{ $u->name }}</td>
                        <td>{{ $u->email }}</td>
                        <td><span class="badge {{ $u->role === 'admin' ? 'badge-fav' : '' }}">{{ $u->role }}</span></td>
                        <td>{{ $u->daftar_count }}</td>
                        <td>{{ $u->ulasan_count }}</td>
                        <td>
                            @if ($u->id !== auth()->id())
                                <form class="inline" action="{{ route('admin.pengguna.hapus', $u) }}" method="POST" onsubmit="return confirm('Hapus pengguna ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger">Hapus</button>
                                </form>
                            @else
                                <span class="muted small">Akun kamu</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </div>
@endsection
