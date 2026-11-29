@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
    @php
        $canManage = auth()->user() && (auth()->user()->isAdmin() || auth()->user()->isPetugas());
    @endphp

    <div class="page">
        <div class="page-head">
            <div class="page-head-main">
                <span class="page-kicker">Inventaris</span>
                <h1 class="page-title">Kategori alat</h1>
                <p class="page-sub">
                    Kelompokkan alat sekolah agar pencarian dan laporan lebih mudah dibaca.
                </p>
            </div>

            <div class="page-actions">
                @if($canManage)
                    <button type="button" class="btn btn-primary" data-modal-open="#kategoriModal">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        Tambah kategori
                    </button>
                @endif

                <a href="{{ route('inventaris.index') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                    Inventaris
                </a>
            </div>
        </div>

        @if($errors->any())
            <div class="flash flash-error" role="alert">
                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div class="metric-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Total kategori</span>
                    <span class="metric-icon"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($totalKategori) }}</p>
                <p class="metric-meta">Kelompok alat</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Kategori aktif</span>
                    <span class="metric-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($kategoriAktif) }}</p>
                <p class="metric-meta">Dapat digunakan</p>
            </div>

            <div class="metric">
                <div class="metric-top">
                    <span class="metric-label">Jenis alat</span>
                    <span class="metric-icon"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i></span>
                </div>
                <p class="metric-value">{{ number_format($totalBarang) }}</p>
                <p class="metric-meta">Tersebar di semua kategori</p>
            </div>
        </div>

        <section class="card">
            <form action="{{ route('kategori.index') }}" method="GET" class="toolbar">
                <div class="search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <label class="sr-only" for="search">Cari kategori</label>
                    <input type="search" id="search" name="search" class="input"
                        value="{{ request('search') }}" placeholder="Cari nama atau kode kategori">
                </div>

                <div class="toolbar-spacer"></div>

                <button type="submit" class="btn btn-secondary">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    Cari
                </button>

                @if(request('search'))
                    <a href="{{ route('kategori.index') }}" class="btn btn-ghost">Reset</a>
                @endif
            </form>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama kategori</th>
                            <th>Deskripsi</th>
                            <th>Jumlah alat</th>
                            <th>Status</th>
                            <th class="cell-actions">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($kategori as $item)
                            <tr>
                                <td class="cell-strong nowrap">{{ $item->kode_kategori }}</td>
                                <td>
                                    <a href="{{ route('inventaris.index', ['kategori' => $item->id]) }}" class="row-title">
                                        {{ $item->nama_kategori }}
                                    </a>
                                </td>
                                <td>{{ $item->deskripsi ?: 'Tidak ada deskripsi' }}</td>
                                <td class="numeric">{{ number_format($item->total_barang) }}</td>
                                <td>
                                    @include('partials.status-badge', ['status' => $item->is_active ? 'aktif' : 'nonaktif'])
                                </td>
                                <td class="cell-actions">
                                    <div class="row" style="justify-content: flex-end; gap: 4px;">
                                        @if($canManage)
                                            <button type="button" class="icon-btn" style="width: 32px; height: 32px;"
                                            data-kategori-edit
                                            data-id="{{ $item->id }}"
                                            data-kode="{{ $item->kode_kategori }}"
                                            data-nama="{{ $item->nama_kategori }}"
                                            data-deskripsi="{{ $item->deskripsi }}">
                                                <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                            </button>

                                            <form action="{{ route('kategori.destroy', $item->id) }}" method="POST"
                                                class="form-delete" data-title="Hapus {{ $item->nama_kategori }}?"
                                                data-confirm="Kategori hanya dapat dihapus jika belum digunakan oleh alat."
                                                data-action="Ya, hapus kategori">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" class="icon-btn"
                                                    style="width: 32px; height: 32px; color: var(--red);"
                                                    aria-label="Hapus {{ $item->nama_kategori }}">
                                                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="small muted">-</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="table-empty">
                                        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                                        <strong>Belum ada kategori</strong>
                                        <span>Tambahkan kategori pertama untuk mengelompokkan alat.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $kategori->links('partials.pagination') }}
        </section>
    </div>

    {{-- Modal tambah --}}
    <div class="modal" id="kategoriModal" role="dialog" aria-modal="true"
        aria-labelledby="kategoriModalTitle" aria-hidden="true">
        <div class="modal-panel">
            <form action="{{ route('kategori.store') }}" method="POST">
                @csrf
                <input type="hidden" name="_form" value="create">

                <div class="modal-head">
                    <div>
                        <h2 class="modal-title" id="kategoriModalTitle">Tambah kategori</h2>
                        <p class="modal-sub">Buat kelompok baru untuk alat inventaris.</p>
                    </div>

                    <button type="button" class="modal-close" data-modal-close aria-label="Tutup dialog">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="modal-body">
                    <div class="form-grid">
                        <div class="field">
                            <label for="kode_kategori">Kode kategori <span class="req">*</span></label>
                            <input type="text" id="kode_kategori" name="kode_kategori" class="input"
                                value="{{ old('_form') === 'create' ? old('kode_kategori') : '' }}"
                                placeholder="Contoh: ELK" required>
                        </div>

                        <div class="field">
                            <label for="nama_kategori">Nama kategori <span class="req">*</span></label>
                            <input type="text" id="nama_kategori" name="nama_kategori" class="input"
                                value="{{ old('_form') === 'create' ? old('nama_kategori') : '' }}"
                                placeholder="Contoh: Elektronik" required>
                        </div>

                        <div class="field is-wide">
                            <label for="deskripsi">Deskripsi</label>
                            <textarea id="deskripsi" name="deskripsi" class="textarea" rows="3"
                                placeholder="Keterangan singkat kategori">{{ old('_form') === 'create' ? old('deskripsi') : '' }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan kategori</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal edit --}}
    <div class="modal" id="kategoriEditModal" role="dialog" aria-modal="true"
        aria-labelledby="kategoriEditTitle" aria-hidden="true">
        <div class="modal-panel">
            <form action="{{ old('_form') === 'edit' ? route('kategori.update', old('kategori_id')) : '' }}"
                method="POST" id="kategoriEditForm">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form" value="edit">
                <input type="hidden" name="kategori_id" id="edit_kategori_id" value="{{ old('kategori_id') }}">

                <div class="modal-head">
                    <div>
                        <h2 class="modal-title" id="kategoriEditTitle">Edit kategori</h2>
                        <p class="modal-sub">Perbarui nama atau deskripsi kategori.</p>
                    </div>

                    <button type="button" class="modal-close" data-modal-close aria-label="Tutup dialog">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="modal-body">
                    <div class="form-grid">
                        <div class="field">
                            <label for="edit_kode_kategori">Kode kategori <span class="req">*</span></label>
                            <input type="text" id="edit_kode_kategori" name="kode_kategori" class="input"
                                value="{{ old('_form') === 'edit' ? old('kode_kategori') : '' }}" required>
                        </div>

                        <div class="field">
                            <label for="edit_nama_kategori">Nama kategori <span class="req">*</span></label>
                            <input type="text" id="edit_nama_kategori" name="nama_kategori" class="input"
                                value="{{ old('_form') === 'edit' ? old('nama_kategori') : '' }}" required>
                        </div>

                        <div class="field is-wide">
                            <label for="edit_deskripsi">Deskripsi</label>
                            <textarea id="edit_deskripsi" name="deskripsi" class="textarea" rows="3">{{ old('_form') === 'edit' ? old('deskripsi') : '' }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var editModal = document.getElementById('kategoriEditModal');
            var editForm = document.getElementById('kategoriEditForm');

            document.querySelectorAll('[data-kategori-edit]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var data = button.dataset;

                    document.getElementById('edit_kategori_id').value = data.id;
                    document.getElementById('edit_kode_kategori').value = data.kode;
                    document.getElementById('edit_nama_kategori').value = data.nama;
                    document.getElementById('edit_deskripsi').value = data.deskripsi || '';

                    editForm.action = '{{ url('kategori') }}/' + data.id;

                    editModal.classList.add('is-open');
                    editModal.setAttribute('aria-hidden', 'false');
                    document.body.style.overflow = 'hidden';

                    var first = editModal.querySelector('input');
                    if (first) {
                        window.setTimeout(function () { first.focus(); }, 60);
                    }
                });
            });

            @if(old('_form') === 'create')
                var createModal = document.getElementById('kategoriModal');
                createModal.classList.add('is-open');
                createModal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
            @elseif(old('_form') === 'edit')
                editModal.classList.add('is-open');
                editModal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
            @endif
        });
    </script>
@endpush
