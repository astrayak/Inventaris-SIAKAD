@extends('layouts.app')

@section('title', 'Edit Pengguna')

@section('content')
    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Administrasi</span>
                <h1 class="page-title">Edit pengguna</h1>
                <p class="page-sub">
                    Perbarui data akun {{ $user->name }}. Password hanya diubah jika diisi.
                </p>
            </div>

            <div class="page-actions">
                <a href="{{ route('users.show', $user) }}" class="btn btn-secondary">
                    <i class="fa-regular fa-eye" aria-hidden="true"></i>
                    Lihat profil
                </a>

                <a href="{{ route('users.index') }}" class="btn btn-ghost">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Kembali
                </a>
            </div>
        </div>

        <form action="{{ route('users.update', $user) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="grid grid-main">
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Data pengguna</h2>
                            <p class="card-sub">{{ $user->email }}</p>
                        </div>
                    </div>

                    <div class="card-body">
                        @if($user->id === auth()->id())
                            <div class="notice is-info" style="margin-bottom: 16px;">
                                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                                <div>
                                    <strong>Akun Anda sendiri.</strong>
                                    <span class="muted">Peran administrator dipertahankan agar akses tidak hilang.</span>
                                </div>
                            </div>
                        @endif

                        @include('users.partials.form')
                    </div>
                </section>

                <div class="stack">
                    <section class="card">
                        <div class="card-head">
                            <h2 class="card-title">Ringkasan akun</h2>
                        </div>

                        <div class="card-body">
                            <div class="row" style="gap: 12px; margin-bottom: 14px;">
                                <x-avatar :user="$user" class="avatar-lg" />

                                <div style="min-width: 0;">
                                    <strong style="display: block;">{{ $user->name }}</strong>
                                    <span class="small muted">{{ $user->email }}</span>
                                </div>
                            </div>

                            <dl class="kv">
                                <div class="kv-row">
                                    <dt>Status</dt>
                                    <dd>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</dd>
                                </div>
                                <div class="kv-row">
                                    <dt>Terdaftar</dt>
                                    <dd>{{ $user->created_at?->locale('id')->translatedFormat('d M Y') ?? 'Tidak tercatat' }}</dd>
                                </div>
                                <div class="kv-row">
                                    <dt>Peminjaman</dt>
                                    <dd>{{ number_format($user->peminjaman()->count()) }}</dd>
                                </div>
                            </dl>
                        </div>
                    </section>

                    <section class="card">
                        <div class="card-body">
                            <div class="form-actions" style="padding-top: 0; border-top: 0; flex-direction: column; align-items: stretch;">
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                    Simpan perubahan
                                </button>

                                <a href="{{ route('users.index') }}" class="btn btn-ghost btn-block">Batal</a>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </form>
    </div>
@endsection
