@extends('layouts.app')

@section('title', 'PIN Pengguna — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="max-w-md mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold text-stone-900">Detail PIN Akun</h1>
            <a href="{{ route('akun.index') }}" class="text-sm text-stone-600 hover:text-stone-900">Kembali</a>
        </div>

        <div class="rounded-xl border border-stone-200 bg-white p-6 space-y-4">
            <div>
                <div class="text-xs text-stone-500">Nama</div>
                <div class="text-base font-medium text-stone-900">{{ $pengguna->nama }}</div>
            </div>
            <div>
                <div class="text-xs text-stone-500">Username</div>
                <div class="text-sm font-mono text-stone-800">{{ $pengguna->username }}</div>
            </div>
            <div>
                <div class="text-xs text-stone-500">Role</div>
                <div class="text-sm text-stone-800">{{ $pengguna->role->label() }}</div>
            </div>
            <div class="rounded-lg bg-stone-100 p-4">
                <div class="text-xs text-stone-500">PIN (Terdekripsi)</div>
                <div class="mt-1 text-2xl font-bold tracking-widest font-mono text-stone-900">
                    {{ $pinPlaintext }}
                </div>
            </div>
        </div>
    </div>
@endsection
