<?php $__env->startSection('title', 'Antrean Antar Pramusaji — ' . config('app.name', 'Menu Teras')); ?>

<?php $__env->startSection('content'); ?>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Antrean Antar Pramusaji</h1>
                <p class="text-sm text-stone-600">Daftar tiket siap antar dari Barista dan Kitchen (pembaruan otomatis tiap 4 detik).</p>
            </div>

            <button
                type="button"
                id="tombol-aktifkan-suara-antar"
                class="rounded-lg bg-sky-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-sky-700"
            >
                Aktifkan suara
            </button>
        </div>

        <div id="grid-tiket-antar" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
        <p id="antar-kosong" class="hidden rounded-xl border border-dashed border-stone-300 bg-white p-8 text-center text-sm text-stone-500">
            Belum ada pesanan siap antar.
        </p>
    </div>

    <?php $__env->startPush('scripts'); ?>
    <script>
        (() => {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const pollUrl = <?php echo json_encode(route('antar.tiket'), 15, 512) ?>;
            let state = <?php echo json_encode($dataAwal, 15, 512) ?>;

            let audioCtx = null;
            let suaraAktif = false;
            const idSiapTerlihat = new Set(state.tiket.map((t) => t.id));

            const tombolSuara = document.getElementById('tombol-aktifkan-suara-antar');
            const gridEl = document.getElementById('grid-tiket-antar');
            const kosongEl = document.getElementById('antar-kosong');

            // Chime lembut Pramusaji (berbeda dari alarm dapur)
            function mainkanChimePramusaji() {
                if (!suaraAktif || !audioCtx) return;
                const now = audioCtx.currentTime;
                const nada = [523.25, 659.25, 783.99];

                nada.forEach((freq, idx) => {
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now + idx * 0.14);
                    gain.gain.setValueAtTime(0.09, now + idx * 0.14);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.14 + 0.35);
                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.start(now + idx * 0.14);
                    osc.stop(now + idx * 0.14 + 0.36);
                });
            }

            tombolSuara.addEventListener('click', async () => {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!audioCtx && AudioCtx) {
                    audioCtx = new AudioCtx();
                }
                if (audioCtx && audioCtx.state === 'suspended') {
                    await audioCtx.resume();
                }
                suaraAktif = true;
                tombolSuara.textContent = 'Suara Aktif';
                tombolSuara.classList.remove('bg-sky-600', 'hover:bg-sky-700');
                tombolSuara.classList.add('bg-emerald-600', 'hover:bg-emerald-700');
                mainkanChimePramusaji();
            });

            function renderAntrean() {
                gridEl.innerHTML = '';

                if (!state.tiket || state.tiket.length === 0) {
                    kosongEl.classList.remove('hidden');
                    return;
                }
                kosongEl.classList.add('hidden');

                state.tiket.forEach((tiket) => {
                    const card = document.createElement('div');
                    card.className = 'rounded-xl border-2 border-emerald-400 bg-white p-4 space-y-3';

                    const itemsHtml = tiket.items.map((item) => `
                        <li class="text-sm text-stone-800">
                            <span class="font-semibold">${item.jumlah}x</span> ${item.nama_item}
                            ${item.nama_varian ? `<span class="text-stone-500">(${item.nama_varian})</span>` : ''}
                            ${item.catatan ? `<div class="text-xs text-stone-500">Catatan: ${item.catatan}</div>` : ''}
                        </li>
                    `).join('');

                    const tombolHtml = tiket.boleh_antar
                        ? `<button type="button" data-antar-url="${tiket.antar_url}"
                                class="w-full rounded-lg bg-emerald-700 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-800">
                                Tandai diantar
                           </button>`
                        : '';

                    card.innerHTML = `
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-mono text-sm font-bold text-stone-900">${tiket.nomor_pesanan}</div>
                                <div class="text-sm font-semibold text-emerald-800">Meja ${tiket.meja} · ${tiket.nama_pemesan}</div>
                            </div>
                            <div class="text-right">
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 uppercase">
                                    ${tiket.stasiun}
                                </span>
                                ${tiket.waktu_siap ? `<div class="mt-1 text-[11px] font-mono text-stone-500">Siap ${tiket.waktu_siap}</div>` : ''}
                            </div>
                        </div>
                        <ul class="space-y-1.5 border-t border-stone-200 pt-2.5">${itemsHtml}</ul>
                        ${tombolHtml}
                    `;

                    gridEl.appendChild(card);
                });

                gridEl.querySelectorAll('[data-antar-url]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        btn.disabled = true;
                        const res = await fetch(btn.getAttribute('data-antar-url'), {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                        });

                        if (res.ok) {
                            await muatUlang();
                        } else {
                            btn.disabled = false;
                        }
                    });
                });
            }

            async function muatUlang() {
                try {
                    const res = await fetch(pollUrl, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const dataBaru = await res.json();

                    let adaTiketSiapBaru = false;
                    dataBaru.tiket.forEach((t) => {
                        if (!idSiapTerlihat.has(t.id)) {
                            idSiapTerlihat.add(t.id);
                            adaTiketSiapBaru = true;
                        }
                    });

                    state = dataBaru;
                    renderAntrean();

                    if (adaTiketSiapBaru) {
                        mainkanChimePramusaji();
                    }
                } catch (e) {
                    // Abaikan gangguan jaringan sementara saat polling
                }
            }

            renderAntrean();
            setInterval(muatUlang, 4000);
        })();
    </script>
    <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/antar/index.blade.php ENDPATH**/ ?>