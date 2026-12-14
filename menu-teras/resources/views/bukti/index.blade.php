@extends('layouts.app')

@section('title', 'Unggah Bukti Transfer — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="max-w-lg mx-auto space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Unggah Bukti Transfer</h1>
            <p class="text-sm text-stone-600">Masukkan nomor pesanan transfer dan foto struk (JPG, PNG, atau WebP maksimal 5 MB).</p>
        </div>

        @if ($pesananTransferBelumAdaBukti->isNotEmpty())
            <section class="rounded-xl border border-amber-200 bg-amber-50 p-4 space-y-2">
                <div class="text-xs font-semibold text-amber-900">Pesanan Transfer Belum Ada Bukti (ketuk untuk isi):</div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($pesananTransferBelumAdaBukti as $pesanan)
                        <button
                            type="button"
                            data-pilih-nomor="{{ $pesanan->nomor_pesanan }}"
                            class="rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-mono font-semibold text-stone-900 hover:bg-amber-100"
                        >
                            {{ $pesanan->nomor_pesanan }} · Meja {{ $pesanan->meja?->nomor ?? '-' }} · Rp {{ number_format($pesanan->total, 0, ',', '.') }}
                        </button>
                    @endforeach
                </div>
            </section>
        @endif

        <form method="POST" action="{{ route('bukti.store') }}" enctype="multipart/form-data"
              class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            @csrf

            <div>
                <label for="nomor_pesanan" class="block text-sm font-medium text-stone-700 mb-1">
                    Nomor Pesanan
                </label>
                <input
                    id="nomor_pesanan"
                    name="nomor_pesanan"
                    type="text"
                    value="{{ old('nomor_pesanan') }}"
                    required
                    placeholder="contoh: ORD-0101"
                    class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm font-mono focus:border-stone-900 focus:outline-none"
                >
                @error('nomor_pesanan')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="foto" class="block text-sm font-medium text-stone-700 mb-1">
                    Foto Bukti Transfer
                </label>
                <input
                    id="foto"
                    name="foto"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    capture="environment"
                    required
                    class="w-full rounded-lg border border-stone-300 bg-stone-50 px-3 py-2 text-sm"
                >
                @error('foto')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-stone-900 px-4 py-3 text-sm font-semibold text-white hover:bg-stone-800"
            >
                Unggah Bukti Transfer
            </button>
        </form>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-3">
            <h2 class="text-sm font-semibold text-stone-900">Riwayat Unggah Terbaru</h2>

            @if ($riwayatBukti->isEmpty())
                <p class="text-xs text-stone-500">Belum ada bukti transfer diunggah.</p>
            @else
                <div class="divide-y divide-stone-100 text-sm">
                    @foreach ($riwayatBukti as $bukti)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div>
                                <div class="font-mono font-semibold text-stone-900">{{ $bukti->pesanan->nomor_pesanan }}</div>
                                <div class="text-xs text-stone-500">
                                    Diunggah oleh {{ $bukti->diunggahOleh->nama }} · {{ $bukti->created_at?->format('d/m H:i') }}
                                </div>
                            </div>
                            <a href="{{ route('bukti.file', $bukti) }}" target="_blank"
                               class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                Lihat
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    @push('scripts')
    <script>
        document.querySelectorAll('[data-pilih-nomor]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.getElementById('nomor_pesanan');
                if (input) {
                    input.value = btn.getAttribute('data-pilih-nomor');
                    input.focus();
                }
            });
        });
    </script>
    @endpush
@endsection
