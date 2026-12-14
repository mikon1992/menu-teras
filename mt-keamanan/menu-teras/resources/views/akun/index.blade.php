@extends('layouts.app')

@section('title', 'Kelola Akun — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Kelola Akun Staf</h1>
                <p class="text-sm text-stone-600">Daftar akun pengguna, status aktif, hak akses villa, dan PIN.</p>
            </div>
            <a href="{{ route('akun.create') }}"
               class="inline-flex items-center rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
                + Tambah Akun
            </a>
        </div>

        <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white">
            <table class="min-w-full divide-y divide-stone-200 text-sm">
                <thead class="bg-stone-50 text-left text-xs font-medium uppercase text-stone-500">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Akses Villa</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @foreach ($daftarPengguna as $item)
                        <tr>
                            <td class="px-4 py-3 font-medium text-stone-900">
                                {{ $item->nama }}
                                @if ($item->is_owner_utama)
                                    <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">
                                        Owner Utama
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-stone-600 font-mono text-xs">{{ $item->username }}</td>
                            <td class="px-4 py-3 text-stone-700">{{ $item->role->label() }}</td>
                            <td class="px-4 py-3">
                                @if ($item->akses_villa)
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">Ya</span>
                                @else
                                    <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs font-medium text-stone-600">Tidak</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($item->aktif)
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">Aktif</span>
                                @else
                                    <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-800">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('akun.pin', $item) }}"
                                       class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        Lihat PIN
                                    </a>
                                    <a href="{{ route('akun.edit', $item) }}"
                                       class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        Ubah
                                    </a>
                                    @if (! $item->is_owner_utama && $item->id !== auth()->id())
                                        <form method="POST" action="{{ route('akun.toggle-aktif', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium {{ $item->aktif ? 'text-rose-700 hover:bg-rose-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                                {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
