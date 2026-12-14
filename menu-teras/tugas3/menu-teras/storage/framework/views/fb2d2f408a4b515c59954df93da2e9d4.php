<?php $__env->startSection('title', 'Layar ' . $dataAwal['label_stasiun'] . ' — ' . config('app.name', 'Menu Teras')); ?>

<?php $__env->startSection('content'); ?>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Layar <?php echo e($dataAwal['label_stasiun']); ?></h1>
                <p class="text-sm text-stone-600">
                    Tiket aktif stasiun <?php echo e(ucfirst($dataAwal['stasiun'])); ?> (pembaruan otomatis tiap 4 detik).
                    Ambang timer baru: kuning <?php echo e($dataAwal['ambang_kuning']); ?> mnt, merah <?php echo e($dataAwal['ambang_merah']); ?> mnt.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <?php if($isOwner): ?>
                    <a href="<?php echo e(route('dapur.index', ['stasiun' => 'barista'])); ?>"
                       class="rounded-lg border px-3 py-1.5 text-xs font-medium <?php echo e($dataAwal['stasiun'] === 'barista' ? 'bg-stone-900 text-white border-stone-900' : 'border-stone-300 text-stone-700'); ?>">
                        Barista (Lt. 2)
                    </a>
                    <a href="<?php echo e(route('dapur.index', ['stasiun' => 'kitchen'])); ?>"
                       class="rounded-lg border px-3 py-1.5 text-xs font-medium <?php echo e($dataAwal['stasiun'] === 'kitchen' ? 'bg-stone-900 text-white border-stone-900' : 'border-stone-300 text-stone-700'); ?>">
                        Kitchen (Lt. 1)
                    </a>
                <?php endif; ?>

                <button
                    type="button"
                    id="tombol-aktifkan-suara-dapur"
                    class="rounded-lg bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-amber-700"
                >
                    Aktifkan suara
                </button>
            </div>
        </div>

        <div class="border-b border-stone-200 flex gap-4 text-sm font-medium">
            <button type="button" data-tab="antrean"
                    class="tab-btn border-b-2 border-stone-900 pb-2.5 text-stone-900">
                Antrean Tiket
            </button>
            <button type="button" data-tab="masukan"
                    class="tab-btn border-b-2 border-transparent pb-2.5 text-stone-500 hover:text-stone-900">
                Masukan
            </button>
        </div>

        <div id="panel-antrean">
            <div id="grid-tiket-dapur" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
            <p id="dapur-kosong" class="hidden rounded-xl border border-dashed border-stone-300 bg-white p-8 text-center text-sm text-stone-500">
                Belum ada tiket aktif untuk stasiun ini.
            </p>
        </div>

        <div id="panel-masukan" class="hidden space-y-3">
            <div id="daftar-masukan-dapur" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
            <p id="masukan-kosong" class="hidden rounded-xl border border-dashed border-stone-300 bg-white p-8 text-center text-sm text-stone-500">
                Belum ada masukan pelanggan untuk stasiun ini.
            </p>
        </div>
    </div>

    <?php $__env->startPush('scripts'); ?>
    <script>
        (() => {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const pollUrl = <?php echo json_encode(route('dapur.tiket', $isOwner ? ['stasiun' => $dataAwal['stasiun']] : []), 512) ?>;
            let state = <?php echo json_encode($dataAwal, 15, 512) ?>;

            let audioCtx = null;
            let suaraAktif = false;
            const idTiketTerlihat = new Set(state.tiket.map((t) => t.id));
            const statusAmbangTeralarm = new Map();

            const tombolSuara = document.getElementById('tombol-aktifkan-suara-dapur');
            const gridEl = document.getElementById('grid-tiket-dapur');
            const kosongEl = document.getElementById('dapur-kosong');

            function mainkanAlarmDapur(jenis = 'baru') {
                if (!suaraAktif || !audioCtx) return;
                const now = audioCtx.currentTime;
                const freqs = jenis === 'ambang' ? [880, 660, 880] : [740, 988];

                freqs.forEach((freq, idx) => {
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.type = jenis === 'ambang' ? 'sawtooth' : 'square';
                    osc.frequency.setValueAtTime(freq, now + idx * 0.16);
                    gain.gain.setValueAtTime(0.08, now + idx * 0.16);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.16 + 0.14);
                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.start(now + idx * 0.16);
                    osc.stop(now + idx * 0.16 + 0.15);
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
                tombolSuara.classList.remove('bg-amber-600', 'hover:bg-amber-700');
                tombolSuara.classList.add('bg-emerald-600', 'hover:bg-emerald-700');
                mainkanAlarmDapur('baru');
            });

            document.querySelectorAll('.tab-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const target = btn.getAttribute('data-tab');
                    document.querySelectorAll('.tab-btn').forEach((b) => {
                        b.classList.remove('border-stone-900', 'text-stone-900');
                        b.classList.add('border-transparent', 'text-stone-500');
                    });
                    btn.classList.add('border-stone-900', 'text-stone-900');
                    btn.classList.remove('border-transparent', 'text-stone-500');

                    document.getElementById('panel-antrean').classList.toggle('hidden', target !== 'antrean');
                    document.getElementById('panel-masukan').classList.toggle('hidden', target !== 'masukan');
                });
            });

            function formatTimer(detik) {
                const d = Math.max(0, Math.floor(detik));
                const mnt = String(Math.floor(d / 60)).padStart(2, '0');
                const dtk = String(d % 60).padStart(2, '0');
                return `${mnt}:${dtk}`;
            }

            function hitungWarnaTimer(tiket, detikTunggu) {
                if (tiket.status !== 'baru') return 'normal';
                const menit = Math.floor(detikTunggu / 60);
                if (menit >= state.ambang_merah) return 'merah';
                if (menit >= state.ambang_kuning) return 'kuning';
                return 'normal';
            }

            function kelasKartu(warna) {
                if (warna === 'merah') return 'border-rose-500 bg-rose-50';
                if (warna === 'kuning') return 'border-amber-400 bg-amber-50';
                return 'border-stone-200 bg-white';
            }

            function kelasBadgeTimer(warna) {
                if (warna === 'merah') return 'bg-rose-600 text-white';
                if (warna === 'kuning') return 'bg-amber-400 text-stone-900';
                return 'bg-stone-100 text-stone-800';
            }

            function renderKartu() {
                gridEl.innerHTML = '';

                if (!state.tiket || state.tiket.length === 0) {
                    kosongEl.classList.remove('hidden');
                    return;
                }
                kosongEl.classList.add('hidden');

                const nowMs = Date.now();
                const serverNowMs = Date.parse(state.server_now);
                const driftMs = isNaN(serverNowMs) ? 0 : (nowMs - serverNowMs);

                state.tiket.forEach((tiket) => {
                    const baruMs = Date.parse(tiket.waktu_baru_iso);
                    const detik = isNaN(baruMs)
                        ? tiket.detik_tunggu
                        : Math.max(0, Math.floor((Date.now() - driftMs - baruMs) / 1000));
                    const warna = hitungWarnaTimer(tiket, detik);

                    if (warna !== 'normal' && statusAmbangTeralarm.get(tiket.id) !== warna) {
                        statusAmbangTeralarm.set(tiket.id, warna);
                        mainkanAlarmDapur('ambang');
                    }

                    const card = document.createElement('div');
                    card.className = `rounded-xl border-2 p-4 space-y-3 transition ${kelasKartu(warna)}`;
                    card.setAttribute('data-tiket-id', tiket.id);

                    const itemsHtml = tiket.items.map((item) => `
                        <li class="text-sm text-stone-800">
                            <span class="font-semibold">${item.jumlah}x</span> ${item.nama_item}
                            ${item.nama_varian ? `<span class="text-stone-500">(${item.nama_varian})</span>` : ''}
                            ${item.catatan ? `<div class="text-xs text-amber-800">Catatan: ${item.catatan}</div>` : ''}
                        </li>
                    `).join('');

                    const aksiHtml = (tiket.boleh_ubah && tiket.status_berikutnya)
                        ? `<button type="button" data-aksi-tiket="${tiket.id}" data-url="${tiket.aksi_url}" data-status="${tiket.status_berikutnya}"
                                class="w-full rounded-lg bg-stone-900 px-3 py-2 text-sm font-medium text-white hover:bg-stone-800">
                                ${tiket.label_aksi}
                           </button>`
                        : '';

                    card.innerHTML = `
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-mono text-sm font-bold text-stone-900">${tiket.nomor_pesanan}</div>
                                <div class="text-xs text-stone-600">Meja ${tiket.meja} · ${tiket.nama_pemesan}</div>
                            </div>
                            <div class="text-right space-y-1">
                                <span data-timer-badge class="inline-block rounded-md px-2 py-0.5 font-mono text-xs font-semibold ${kelasBadgeTimer(warna)}">
                                    ${formatTimer(detik)}
                                </span>
                                <div class="text-[11px] uppercase tracking-wide font-semibold text-stone-500">${tiket.status}</div>
                            </div>
                        </div>
                        <ul class="space-y-1.5 border-t border-stone-200/80 pt-2.5">${itemsHtml}</ul>
                        ${aksiHtml}
                    `;

                    gridEl.appendChild(card);
                });

                gridEl.querySelectorAll('[data-aksi-tiket]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        btn.disabled = true;
                        const url = btn.getAttribute('data-url');
                        const status = btn.getAttribute('data-status');

                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ status }),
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

                    let adaTiketBaru = false;
                    dataBaru.tiket.forEach((t) => {
                        if (!idTiketTerlihat.has(t.id)) {
                            idTiketTerlihat.add(t.id);
                            if (t.status === 'baru') adaTiketBaru = true;
                        }
                    });

                    state = dataBaru;
                    renderKartu();
                    renderMasukan();

                    if (adaTiketBaru) {
                        mainkanAlarmDapur('baru');
                    }
                } catch (e) {
                    // Abaikan gangguan jaringan sementara saat polling
                }
            }

            function renderMasukan() {
                const listEl = document.getElementById('daftar-masukan-dapur');
                const emptyEl = document.getElementById('masukan-kosong');
                if (!listEl || !emptyEl) return;

                listEl.innerHTML = '';
                const masukan = state.masukan || [];

                if (masukan.length === 0) {
                    emptyEl.classList.remove('hidden');
                    return;
                }
                emptyEl.classList.add('hidden');

                masukan.forEach((m) => {
                    const card = document.createElement('div');
                    card.className = 'rounded-xl border border-stone-200 bg-white p-4 space-y-2';
                    card.innerHTML = `
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-medium text-stone-900">
                                    ${m.nama_item}${m.nama_varian ? ` (${m.nama_varian})` : ''}
                                </div>
                                <div class="text-xs text-stone-500 font-mono">
                                    ${m.nomor_pesanan} · Meja ${m.meja} · ${m.stasiun.toUpperCase()}
                                </div>
                            </div>
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">
                                ${m.rating}/5
                            </span>
                        </div>
                        ${m.komentar ? `<p class="text-sm text-stone-700">"${m.komentar}"</p>` : ''}
                        <div class="text-[11px] text-stone-400 font-mono">${m.waktu} WIB</div>
                    `;
                    listEl.appendChild(card);
                });
            }

            renderKartu();
            renderMasukan();
            setInterval(renderKartu, 1000);
            setInterval(muatUlang, 4000);
        })();
    </script>
    <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/dapur/index.blade.php ENDPATH**/ ?>