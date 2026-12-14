@extends('layouts.app')

@section('title', 'Cetak QR Meja — '.config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-6 print:space-y-0">
        <div class="flex flex-wrap items-center justify-between gap-4 print:hidden">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Cetak QR Meja</h1>
                <p class="text-sm text-stone-600">Grid QR untuk ditempel pada meja. Gunakan fitur cetak browser.</p>
            </div>
            <button type="button" onclick="window.print()"
                    class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
                Cetak / Simpan PDF
            </button>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 print:grid-cols-2">
            @foreach ($mejaList as $meja)
                <div class="rounded-xl border border-stone-200 bg-white p-4 text-center print:break-inside-avoid">
                    <div class="mb-3 text-base font-semibold text-stone-900">Meja {{ $meja->nomor }}</div>
                    <div class="mx-auto w-48">
                        {!! app(\App\Services\QrService::class)->svg($meja->urlQr()) !!}
                    </div>
                    <div class="mt-3 text-xs text-stone-500">{{ $meja->urlQr() }}</div>
                    <div class="mt-3 print:hidden">
                        <a href="{{ route('owner.meja.svg', $meja) }}" download
                           class="inline-block rounded-md border border-stone-300 px-3 py-1.5 text-xs font-medium text-stone-700 hover:bg-stone-100">
                            Unduh SVG
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
