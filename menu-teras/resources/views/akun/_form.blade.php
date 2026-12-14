<div class="space-y-4">
    <div>
        <label for="nama" class="block text-sm font-medium text-stone-700 mb-1">Nama</label>
        <input id="nama" name="nama" type="text"
               value="{{ old('nama', $pengguna->nama ?? '') }}" required
               class="w-full rounded-lg border border-stone-300 px-3.5 py-2 text-sm focus:border-stone-900 focus:outline-none">
        @error('nama')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="username" class="block text-sm font-medium text-stone-700 mb-1">Username</label>
        <input id="username" name="username" type="text"
               value="{{ old('username', $pengguna->username ?? '') }}" required
               class="w-full rounded-lg border border-stone-300 px-3.5 py-2 text-sm focus:border-stone-900 focus:outline-none">
        @error('username')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="role" class="block text-sm font-medium text-stone-700 mb-1">Role</label>
        <select id="role" name="role" required
                class="w-full rounded-lg border border-stone-300 px-3.5 py-2 text-sm bg-white focus:border-stone-900 focus:outline-none">
            @foreach ($daftarRole as $role)
                <option value="{{ $role->value }}"
                    @selected(old('role', isset($pengguna) ? $pengguna->role->value : '') === $role->value)>
                    {{ $role->label() }}
                </option>
            @endforeach
        </select>
        @error('role')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="pin" class="block text-sm font-medium text-stone-700 mb-1">
            PIN {{ isset($pengguna) ? '(kosongkan jika tidak diubah)' : '' }}
        </label>
        <input id="pin" name="pin" type="text" inputmode="numeric"
               {{ isset($pengguna) ? '' : 'required' }}
               class="w-full rounded-lg border border-stone-300 px-3.5 py-2 text-sm focus:border-stone-900 focus:outline-none"
               placeholder="Minimal 6 digit angka">
        @error('pin')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-col gap-2 pt-1">
        <label class="inline-flex items-center gap-2 text-sm text-stone-700">
            <input type="checkbox" name="akses_villa" value="1"
                   @checked((bool) old('akses_villa', $pengguna->akses_villa ?? false))
                   class="rounded border-stone-300 text-stone-900">
            <span>Akses Modul Villa</span>
        </label>

        <label class="inline-flex items-center gap-2 text-sm text-stone-700">
            <input type="checkbox" name="aktif" value="1"
                   @checked((bool) old('aktif', $pengguna->aktif ?? true))
                   class="rounded border-stone-300 text-stone-900">
            <span>Akun Aktif</span>
        </label>
    </div>
</div>
