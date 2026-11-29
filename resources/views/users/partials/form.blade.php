@php
    $isEdit = isset($user);
@endphp

<div class="form-grid">
    <div class="field is-wide @error('name') has-error @enderror">
        <label for="name">Nama lengkap <span class="req">*</span></label>
        <input type="text" id="name" name="name" class="input"
            value="{{ old('name', $user->name ?? '') }}" autocomplete="name" required>
        @error('name')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="field is-wide @error('email') has-error @enderror">
        <label for="email">Alamat email <span class="req">*</span></label>
        <input type="email" id="email" name="email" class="input"
            value="{{ old('email', $user->email ?? '') }}" autocomplete="email" required>
        @error('email')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="field @error('role') has-error @enderror">
        <label for="role">Peran <span class="req">*</span></label>
        <select id="role" name="role" class="select" required>
            <option value="peminjam" @selected(old('role', $user->role ?? 'peminjam') === 'peminjam')>Peminjam</option>
            <option value="petugas" @selected(old('role', $user->role ?? '') === 'petugas')>Petugas</option>
            <option value="admin" @selected(old('role', $user->role ?? '') === 'admin')>Administrator</option>
        </select>
        @error('role')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="field @error('no_induk') has-error @enderror">
        <label for="no_induk">NIP atau NIS</label>
        <input type="text" id="no_induk" name="no_induk" class="input"
            value="{{ old('no_induk', $user->no_induk ?? '') }}">
        @error('no_induk')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="field @error('kelas') has-error @enderror">
        <label for="kelas">Kelas</label>
        <input type="text" id="kelas" name="kelas" class="input"
            value="{{ old('kelas', $user->kelas ?? '') }}" placeholder="Contoh: XI IPA 2">
        @error('kelas')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="field @error('jabatan') has-error @enderror">
        <label for="jabatan">Jabatan</label>
        <input type="text" id="jabatan" name="jabatan" class="input"
            value="{{ old('jabatan', $user->jabatan ?? '') }}" placeholder="Contoh: Kepala laboratorium">
        @error('jabatan')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="field @error('no_hp') has-error @enderror">
        <label for="no_hp">Nomor HP</label>
        <input type="text" id="no_hp" name="no_hp" class="input"
            value="{{ old('no_hp', $user->no_hp ?? '') }}" autocomplete="tel">
        @error('no_hp')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="field is-wide @error('alamat') has-error @enderror">
        <label for="alamat">Alamat</label>
        <textarea id="alamat" name="alamat" class="textarea" rows="3">{{ old('alamat', $user->alamat ?? '') }}</textarea>
        @error('alamat')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="field @error('password') has-error @enderror">
        <label for="password">Password {{ $isEdit ? '' : '*' }}</label>

        <div style="position: relative;">
            <input type="password" id="password" name="password" class="input"
                placeholder="{{ $isEdit ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}"
                autocomplete="new-password" @if(!$isEdit) minlength="8" required @endif
                style="padding-right: 46px;">

            <button type="button" class="btn btn-ghost btn-sm" data-password-toggle="password"
                aria-label="Tampilkan password" aria-pressed="false"
                style="position: absolute; top: 50%; right: 4px; transform: translateY(-50%); min-height: 34px; width: 34px; padding: 0;">
                <i class="fa-regular fa-eye" aria-hidden="true"></i>
            </button>
        </div>

        @error('password')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="field @error('password_confirmation') has-error @enderror">
        <label for="password_confirmation">Konfirmasi password</label>

        <div style="position: relative;">
            <input type="password" id="password_confirmation" name="password_confirmation" class="input"
                placeholder="Ulangi password" autocomplete="new-password"
                style="padding-right: 46px;">

            <button type="button" class="btn btn-ghost btn-sm" data-password-toggle="password_confirmation"
                aria-label="Tampilkan konfirmasi password" aria-pressed="false"
                style="position: absolute; top: 50%; right: 4px; transform: translateY(-50%); min-height: 34px; width: 34px; padding: 0;">
                <i class="fa-regular fa-eye" aria-hidden="true"></i>
            </button>
        </div>

        @error('password_confirmation')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>
</div>
