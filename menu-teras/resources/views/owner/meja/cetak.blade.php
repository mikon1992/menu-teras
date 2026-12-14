@extends('layouts.app')

@section('title', 'Cetak QR Meja — ' . config('app.name', 'Menu Teras'))

@section('content')
    <style>
        @media print {
            header,
            .no-print {
                display: none !important;
            }

            main {
                max-width: none;
                padding: 0;
            }

            body {
                background: #ffffff;
            }

            .qr-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 10px;
            }

            .qr-item {
                border: 1px solid #d4d4d4 !important;
                break-inside: avoid;
            }
        }
    </style>

    <div class="no-print mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Cetak QR Meja</h1>
            <p class="text-sm text-stone-600">Cetak atau unduh SVG untuk setiap meja. Kode QR mengarah ke menu meja tersebut.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('meja.index') }}" class="rounded-lg border border-stone-300 bg-white px-3.5 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">
                Kelola Meja
            </a>
            <button type="button" onclick="window.print()"
                    class="rounded-lg bg-stone-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-stone-800">
                Cetak
            </button>
        </div>
    </div>

    @if ($mejaList->isEmpty())
        <p class="py-10 text-center text-sm text-stone-500">Belum ada meja.</p>
    @else
        <div class="qr-grid grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($mejaList as $meja)
                <div class="qr-item rounded-xl border border-stone-200 bg-white p-4 text-center">
                    <div class="text-sm font-semibold text-stone-900">Meja {{ $meja->nomor }}</div>

                    <div class="qr-cetak mx-auto mt-3 w-40">
                        {!! app(\App\Services\QrService::class)->svg($meja->urlQr()) !!}
                    </div>

                    <div class="mt-2 break-all text-[10px] text-stone-500">{{ $meja->urlQr() }}</div>

                    <a href="{{ route('meja.qr', $meja) }}" download
                       class="no-print mt-2 inline-block rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                        Unduh SVG
                    </a>
                </div>
            @endforeach
        </div>
    @endif
@endsection
