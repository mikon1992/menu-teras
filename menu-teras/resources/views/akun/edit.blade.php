@extends('layouts.app')

@section('title', 'Ubah Akun — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="max-w-lg mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold text-stone-900">Ubah Akun: {{ $pengguna->nama }}</h1>
            <a href="{{ route('akun.index') }}" class="text-sm text-stone-600 hover:text-stone-900">Kembali</a>
        </div>

        <form method="POST" action="{{ route('akun.update', $pengguna) }}"
              class="rounded-xl border border-stone-200 bg-white p-6 space-y-5">
            @csrf
            @method('PUT')

            @include('akun._form', ['pengguna' => $pengguna])

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('akun.index') }}"
                   class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
                    Perbarui
                </button>
            </div>
        </form>
    </div>
@endsection
