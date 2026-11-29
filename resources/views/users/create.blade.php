@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Administrasi</span>
                <h1 class="page-title">Tambah pengguna</h1>
                <p class="page-sub">
                    Buat akun baru untuk administrator, petugas, atau peminjam.
                </p>
            </div>

            <div class="page-actions">
                <a href="{{ route('users.index') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Kembali
                </a>
            </div>
        </div>

        <form action="{{ route('users.store') }}" method="POST">
            @csrf

            <div class="grid grid-main">
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2 class="card-title">Data pengguna</h2>
                            <p class="card-sub">Informasi akun dan peran akses</p>
                        </div>
                    </div>

                    <div class="card-body">
                        @include('users.partials.form')
                    </div>
                </section>

                <div class="stack">
                    <section class="card">
                        <div class="card-head">
                            <h2 class="card-title">Panduan peran</h2>
                        </div>

                        <div class="card-body">
                            <div class="timeline">
                                <div class="timeline-item">
                                    <span class="timeline-dot"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span>
                                    <div class="timeline-body">
                                        <strong>Administrator</strong>
                                        <span>Akses penuh termasuk pengguna, laporan, dan pengaturan.</span>
                                    </div>
                                </div>

                                <div class="timeline-item">
                                    <span class="timeline-dot"><i class="fa-solid fa-user-gear" aria-hidden="true"></i></span>
                                    <div class="timeline-body">
                                        <strong>Petugas</strong>
                                        <span>Mengelola inventaris, peminjaman, pengembalian, dan stok.</span>
                                    </div>
                                </div>

                                <div class="timeline-item">
                                    <span class="timeline-dot"><i class="fa-solid fa-user-group" aria-hidden="true"></i></span>
                                    <div class="timeline-body">
                                        <strong>Peminjam</strong>
                                        <span>Melihat katalog alat dan mengajukan peminjaman.</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="card">
                        <div class="card-body">
                            <div class="form-actions" style="padding-top: 0; border-top: 0; flex-direction: column; align-items: stretch;">
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                                    Simpan pengguna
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
