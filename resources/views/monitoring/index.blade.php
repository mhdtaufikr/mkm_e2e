<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071b2a">
    <title>Monitoring TV - MKM Stamping Ledger</title>
    <link rel="icon" href="{{ asset('assets/img/mkm_logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --panel: rgba(255,255,255,.075);
            --panel-border: rgba(255,255,255,.12);
            --muted: #91a8b8;
        }
        * { box-sizing: border-box; }
        html, body { width: 100%; height: 100%; margin: 0; overflow: hidden; }
        body {
            color: #f8fafc;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background:
                radial-gradient(circle at 85% 5%, rgba(13,148,136,.3), transparent 28%),
                radial-gradient(circle at 15% 90%, rgba(8,145,178,.18), transparent 30%),
                linear-gradient(135deg, #061522 0%, #082d3d 52%, #063f43 100%);
        }
        .tv-header {
            position: fixed; inset: 0 0 auto 0; height: 74px; z-index: 20;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 28px; border-bottom: 1px solid var(--panel-border);
            background: rgba(3, 17, 28, .72); backdrop-filter: blur(16px);
        }
        .tv-main { position: fixed; inset: 74px 0 48px; }
        .tv-slide {
            position: absolute; inset: 0; padding: 18px 28px;
            opacity: 0; transform: translateX(28px); pointer-events: none;
            background:
                radial-gradient(circle at 85% 5%, rgba(13,148,136,.28), transparent 28%),
                linear-gradient(135deg, #061522 0%, #082d3d 52%, #063f43 100%);
            transition: opacity .65s ease, transform .65s ease;
        }
        .tv-slide.active { opacity: 1; transform: translateX(0); pointer-events: auto; }
        .glass { border: 1px solid var(--panel-border); background: var(--panel); box-shadow: 0 20px 45px rgba(0,0,0,.12); backdrop-filter: blur(12px); }
        .overview-grid { height: 100%; display: grid; grid-template-rows: 126px minmax(0, 1fr) 138px; gap: 14px; }
        .kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
        .flow-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 14px; min-height: 0; }
        .flow-card { min-width: 0; border-radius: 20px; padding: clamp(15px, 1.25vw, 24px); display: flex; flex-direction: column; justify-content: space-between; }
        .flow-arrow { position: absolute; top: 50%; right: -21px; z-index: 4; width: 28px; height: 28px; border-radius: 999px; display: grid; place-items: center; color: #67e8f9; background: #083344; border: 1px solid rgba(103,232,249,.35); transform: translateY(-50%); }
        .bottom-grid { display: grid; grid-template-columns: 1.5fr 1fr; gap: 14px; }
        .chart-grid { height: 100%; display: grid; grid-template-columns: minmax(0, 1.8fr) minmax(330px, .72fr); gap: 16px; }
        .chart-panel { min-height: 0; border-radius: 22px; padding: 18px 22px; display: flex; flex-direction: column; }
        .chart-wrap { position: relative; min-height: 0; flex: 1; }
        .tv-footer { position: fixed; inset: auto 0 0; height: 48px; z-index: 20; display: flex; align-items: center; justify-content: space-between; padding: 0 28px; color: var(--muted); font-size: 12px; background: rgba(3,17,28,.78); border-top: 1px solid var(--panel-border); }
        .slide-dot { width: 28px; height: 5px; border: 0; border-radius: 99px; padding: 0; background: rgba(255,255,255,.2); transition: all .25s ease; }
        .slide-dot.active { width: 48px; background: #22d3ee; }
        .progress-track { position: fixed; left: 0; right: 0; bottom: 46px; height: 2px; background: rgba(255,255,255,.08); z-index: 25; }
        .progress-bar { height: 100%; width: 0; background: #22d3ee; }
        .progress-bar.running { animation: slide-progress 15s linear forwards; }
        @keyframes slide-progress { from { width: 0; } to { width: 100%; } }
        @media (max-width: 1300px) {
            .tv-header { height: 64px; padding: 0 20px; }
            .tv-main { top: 64px; }
            .tv-slide { padding: 12px 18px; }
            .overview-grid { grid-template-rows: 112px minmax(0,1fr) 125px; gap: 10px; }
            .kpi-grid, .flow-grid, .bottom-grid, .chart-grid { gap: 10px; }
            .flow-card { border-radius: 16px; padding: 14px; }
        }
    </style>
</head>
<body>
    <header class="tv-header">
        <div class="flex items-center gap-4">
            <div class="flex h-11 w-16 items-center justify-center rounded-xl bg-white p-2">
                <img src="{{ asset('assets/img/mkm_logo.png') }}" alt="MKM" class="max-h-full max-w-full object-contain">
            </div>
            <div>
                <div class="text-[11px] font-bold uppercase tracking-[.22em] text-cyan-300">Live Production Monitoring</div>
                <h1 class="m-0 text-xl font-extrabold tracking-tight">MKM Stamping Ledger</h1>
            </div>
        </div>
        <div class="flex items-center gap-7">
            <div class="text-right">
                <div class="text-[10px] font-bold uppercase tracking-[.16em] text-slate-400">Snapshot ledger</div>
                <div class="mt-1 text-sm font-bold">{{ $dashboard['snapshot_date'] }}</div>
            </div>
            <div class="h-9 w-px bg-white/10"></div>
            <div class="text-right">
                <div id="tvDate" class="text-[10px] font-bold uppercase tracking-[.16em] text-cyan-300"></div>
                <div id="tvClock" class="mt-0.5 text-2xl font-black tabular-nums"></div>
            </div>
            <a href="{{ route('home', ['plant' => $currentPlant['code']]) }}" class="rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-xs font-bold text-slate-200 no-underline hover:bg-white/10">Kembali</a>
        </div>
    </header>

    <main class="tv-main">
        <section class="tv-slide active" data-slide="0">
            <div class="overview-grid">
                <div class="kpi-grid">
                    <article class="glass flex items-center justify-between rounded-[20px] px-6 py-4">
                        <div><div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total alur BOM</div><div class="mt-1 text-4xl font-black">{{ number_format($dashboard['total_rows']) }}</div><div class="mt-1 text-xs text-slate-400">Relasi material aktif</div></div>
                        <div class="grid h-12 w-12 place-items-center rounded-2xl bg-cyan-400/10 text-2xl text-cyan-300">⌘</div>
                    </article>
                    <article class="glass flex items-center justify-between rounded-[20px] border-rose-400/30 px-6 py-4">
                        <div><div class="text-[11px] font-bold uppercase tracking-wider text-rose-200">Perlu perhatian</div><div class="mt-1 text-4xl font-black text-rose-400">{{ number_format($dashboard['negative_rows']) }}</div><div class="mt-1 text-xs text-slate-400">Alur memiliki stok minus</div></div>
                        <div class="grid h-12 w-12 place-items-center rounded-2xl bg-rose-400/10 text-2xl text-rose-300">!</div>
                    </article>
                    <article class="glass flex items-center justify-between rounded-[20px] px-6 py-4">
                        <div><div class="text-[11px] font-bold uppercase tracking-wider text-emerald-200">Alur aman</div><div class="mt-1 text-4xl font-black text-emerald-400">{{ number_format($dashboard['healthy_rows']) }}</div><div class="mt-1 text-xs text-slate-400">Tidak ada stok minus</div></div>
                        <div class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-400/10 text-xl text-emerald-300">✓</div>
                    </article>
                    <article class="glass flex items-center justify-between rounded-[20px] px-6 py-4">
                        <div><div class="text-[11px] font-bold uppercase tracking-wider text-indigo-200">Finished good</div><div class="mt-1 text-4xl font-black text-indigo-300">{{ number_format($dashboard['stages']['l306']['stock'], 0, ',', '.') }}</div><div class="mt-1 text-xs text-slate-400">Saldo akhir L306</div></div>
                        <div class="grid h-12 w-12 place-items-center rounded-2xl bg-indigo-400/10 text-xl text-indigo-300">▦</div>
                    </article>
                </div>

                <div class="flow-grid">
                    @php
                        $tvColors = [
                            'l301' => ['badge' => 'bg-emerald-400/15 text-emerald-300', 'border' => 'border-emerald-300/20'],
                            'l302' => ['badge' => 'bg-amber-400/15 text-amber-300', 'border' => 'border-amber-300/20'],
                            'l305' => ['badge' => 'bg-sky-400/15 text-sky-300', 'border' => 'border-sky-300/20'],
                            'l310' => ['badge' => 'bg-violet-400/15 text-violet-300', 'border' => 'border-violet-300/20'],
                            'l306' => ['badge' => 'bg-indigo-400/15 text-indigo-300', 'border' => 'border-indigo-300/20'],
                        ];
                    @endphp
                    @foreach($dashboard['stages'] as $key => $stage)
                        @php
                            $movementMax = max(abs($stage['received']), abs($stage['supply']), 1);
                            $receivedWidth = min(100, abs($stage['received']) / $movementMax * 100);
                            $supplyWidth = min(100, abs($stage['supply']) / $movementMax * 100);
                            $netMovement = $stage['received'] - $stage['supply'];
                        @endphp
                        <article class="flow-card glass relative border {{ $tvColors[$key]['border'] }}">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="rounded-lg px-3 py-1.5 text-xs font-black {{ $tvColors[$key]['badge'] }}">{{ $stage['label'] }}</span>
                                    <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $stage['negative'] > 0 ? 'bg-rose-400/15 text-rose-300' : 'bg-emerald-400/15 text-emerald-300' }}">{{ $stage['negative'] > 0 ? $stage['negative'].' minus' : 'Aman' }}</span>
                                </div>
                                <h2 class="mb-0 mt-5 text-[clamp(16px,1.2vw,22px)] font-extrabold">{{ $stage['name'] }}</h2>
                                <p class="mb-0 mt-1 text-xs text-slate-400">Saldo proses saat ini</p>
                                <div class="mt-2 text-[clamp(30px,2.6vw,48px)] font-black tracking-tight {{ $stage['stock'] < 0 ? 'text-rose-400' : 'text-white' }}">{{ number_format($stage['stock'], 0, ',', '.') }}</div>
                            </div>
                            <div class="my-5 flex flex-1 flex-col justify-between rounded-2xl border border-white/10 bg-slate-950/20 px-4 py-4">
                                <div class="flex items-end justify-between gap-3">
                                    <div>
                                        <div class="text-[9px] font-bold uppercase tracking-[.14em] text-slate-500">Opening stock</div>
                                        <div class="mt-0.5 text-base font-extrabold text-slate-200">{{ number_format($stage['beginning'], 0, ',', '.') }}</div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-[9px] font-bold uppercase tracking-[.14em] text-slate-500">Net movement</div>
                                        <div class="mt-0.5 text-base font-extrabold {{ $netMovement < 0 ? 'text-rose-300' : 'text-emerald-300' }}">{{ $netMovement > 0 ? '+' : '' }}{{ number_format($netMovement, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div class="mt-4 space-y-3">
                                    <div>
                                        <div class="mb-1.5 flex items-center justify-between text-[9px] font-bold uppercase tracking-wider"><span class="text-cyan-200">Arus masuk</span><span class="text-slate-400">{{ number_format($stage['received'], 0, ',', '.') }}</span></div>
                                        <div class="h-1.5 overflow-hidden rounded-full bg-white/10"><div class="h-full rounded-full bg-cyan-400" style="width: {{ $receivedWidth }}%"></div></div>
                                    </div>
                                    <div>
                                        <div class="mb-1.5 flex items-center justify-between text-[9px] font-bold uppercase tracking-wider"><span class="text-amber-200">Arus keluar</span><span class="text-slate-400">{{ number_format($stage['supply'], 0, ',', '.') }}</span></div>
                                        <div class="h-1.5 overflow-hidden rounded-full bg-white/10"><div class="h-full rounded-full bg-amber-300" style="width: {{ $supplyWidth }}%"></div></div>
                                    </div>
                                </div>
                                <div class="mt-4 border-t border-white/10 pt-3">
                                    <div class="text-[8px] font-bold uppercase tracking-[.14em] text-slate-500">Rekonsiliasi ledger</div>
                                    <div class="mt-1 whitespace-nowrap text-center text-[10px] font-extrabold tabular-nums text-slate-300">
                                        {{ number_format($stage['beginning'], 0, ',', '.') }}
                                        <span class="text-cyan-300">+</span> {{ number_format($stage['received'], 0, ',', '.') }}
                                        <span class="text-amber-300">−</span> {{ number_format($stage['supply'], 0, ',', '.') }}
                                        <span class="text-slate-500">=</span>
                                        <span class="text-white">{{ number_format($stage['stock'], 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2 border-t border-white/10 pt-4">
                                <div><div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Received</div><div class="mt-1 text-sm font-bold text-cyan-100">{{ number_format($stage['received'], 0, ',', '.') }}</div></div>
                                <div class="text-right"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Supply</div><div class="mt-1 text-sm font-bold text-amber-100">{{ number_format($stage['supply'], 0, ',', '.') }}</div></div>
                            </div>
                            @if(!$loop->last)<span class="flow-arrow">›</span>@endif
                        </article>
                    @endforeach
                </div>

                <div class="bottom-grid">
                    <article class="glass flex min-w-0 items-center gap-5 rounded-[20px] px-6 py-4">
                        <div class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-rose-400/15 text-2xl font-black text-rose-300">!</div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-extrabold text-rose-200">Material prioritas untuk ditindaklanjuti</div>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @forelse($dashboard['critical'] as $item)
                                    <span class="rounded-full border border-rose-300/15 bg-rose-400/10 px-3 py-1.5 text-xs font-bold text-rose-200">{{ $item['material'] }} · {{ number_format($item['stock'], 0, ',', '.') }}</span>
                                @empty
                                    <span class="text-sm text-emerald-300">Tidak ada stok minus.</span>
                                @endforelse
                            </div>
                        </div>
                    </article>
                    <article class="glass flex items-center justify-between rounded-[20px] px-6 py-4">
                        <div><div class="text-[11px] font-bold uppercase tracking-[.15em] text-cyan-300">Formula utama</div><div class="mt-2 text-lg font-extrabold">Stock = Beginning + Received − Supply</div><div class="mt-1 text-xs text-slate-400">Tarik API terakhir: {{ $dashboard['last_import'] }}</div></div>
                        <div class="rounded-xl bg-white/5 px-4 py-2 text-right"><div class="text-[10px] uppercase text-slate-500">Auto sync</div><div class="mt-1 text-xs font-bold">{{ $dashboard['schedule_label'] }}</div></div>
                    </article>
                </div>
            </div>
        </section>

        <section class="tv-slide" data-slide="1">
            <div class="chart-grid">
                <article class="chart-panel glass">
                    <div class="flex items-end justify-between gap-4">
                        <div><div class="text-[11px] font-bold uppercase tracking-[.18em] text-cyan-300">Process comparison</div><h2 class="mb-0 mt-1 text-2xl font-black">Received, Supply & Stock per Stage</h2></div>
                        <div class="text-right text-xs text-slate-400">Snapshot {{ $dashboard['snapshot_date'] }}<br>Angka dalam quantity ledger</div>
                    </div>
                    <div class="chart-wrap mt-4"><canvas id="processChart"></canvas></div>
                </article>
                <div class="grid min-h-0 grid-rows-[1fr_auto] gap-4">
                    <article class="chart-panel glass">
                        <div><div class="text-[11px] font-bold uppercase tracking-[.18em] text-rose-300">Health distribution</div><h2 class="mb-0 mt-1 text-xl font-black">Status Alur Material</h2></div>
                        <div class="chart-wrap mt-2"><canvas id="healthChart"></canvas></div>
                    </article>
                    <article class="glass rounded-[20px] p-5">
                        <div class="text-[11px] font-bold uppercase tracking-[.18em] text-amber-300">Highlight</div>
                        <div class="mt-3 flex items-center justify-between"><span class="text-sm text-slate-300">Stage warning terbanyak</span><strong class="text-lg">{{ $dashboard['bottleneck']['label'] }}</strong></div>
                        <div class="mt-2 flex items-center justify-between"><span class="text-sm text-slate-300">Jumlah warning</span><strong class="text-lg text-rose-300">{{ $dashboard['bottleneck']['negative'] }}</strong></div>
                        <div class="mt-2 flex items-center justify-between"><span class="text-sm text-slate-300">Snapshot konsisten</span><strong class="text-emerald-300">{{ $dashboard['snapshot_consistent'] ? 'Ya' : 'Tidak' }}</strong></div>
                    </article>
                </div>
            </div>
        </section>
    </main>

    <div class="progress-track"><div id="slideProgress" class="progress-bar running"></div></div>
    <footer class="tv-footer">
        <div class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-emerald-400 shadow-[0_0_10px_#34d399]"></span> Monitoring aktif · halaman diperbarui otomatis setiap 5 menit</div>
        <div class="flex items-center gap-3">
            <span id="slideLabel">Ringkasan Operasional</span>
            <button class="slide-dot active" data-target="0" aria-label="Ringkasan"></button>
            <button class="slide-dot" data-target="1" aria-label="Chart"></button>
            <button id="fullscreenButton" class="ml-2 rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-[11px] font-bold text-slate-200">Fullscreen</button>
        </div>
    </footer>

    <script>
        const stageLabels = @json(collect($dashboard['stages'])->pluck('label')->values());
        const receivedData = @json(collect($dashboard['stages'])->pluck('received')->values());
        const supplyData = @json(collect($dashboard['stages'])->pluck('supply')->values());
        const stockData = @json(collect($dashboard['stages'])->pluck('stock')->values());
        const slideNames = ['Ringkasan Operasional', 'Analisa Chart'];
        const slides = Array.from(document.querySelectorAll('.tv-slide'));
        const dots = Array.from(document.querySelectorAll('.slide-dot'));
        const progress = document.getElementById('slideProgress');
        let activeSlide = 0;
        let slideTimer;

        function updateClock() {
            const now = new Date();
            document.getElementById('tvClock').textContent = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false, timeZone: 'Asia/Jakarta' });
            document.getElementById('tvDate').textContent = now.toLocaleDateString('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' });
        }

        function restartProgress() {
            progress.classList.remove('running');
            void progress.offsetWidth;
            progress.classList.add('running');
        }

        function showSlide(index) {
            activeSlide = (index + slides.length) % slides.length;
            slides.forEach((slide, position) => slide.classList.toggle('active', position === activeSlide));
            dots.forEach((dot, position) => dot.classList.toggle('active', position === activeSlide));
            document.getElementById('slideLabel').textContent = slideNames[activeSlide];
            restartProgress();
            clearInterval(slideTimer);
            slideTimer = setInterval(() => showSlide(activeSlide + 1), 15000);
        }

        Chart.defaults.color = '#b7c7d3';
        Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
        new Chart(document.getElementById('processChart'), {
            type: 'bar',
            data: {
                labels: stageLabels,
                datasets: [
                    { label: 'Received', data: receivedData, backgroundColor: 'rgba(34,211,238,.72)', borderRadius: 8 },
                    { label: 'Supply', data: supplyData, backgroundColor: 'rgba(251,191,36,.72)', borderRadius: 8 },
                    { label: 'Stock', data: stockData, backgroundColor: 'rgba(129,140,248,.78)', borderRadius: 8 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                animation: { duration: 900 },
                plugins: { legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8, padding: 18 } } },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { weight: '700' } } },
                    y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,.07)' }, ticks: { callback: value => new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value) } }
                }
            }
        });

        new Chart(document.getElementById('healthChart'), {
            type: 'doughnut',
            data: {
                labels: ['Aman', 'Perlu perhatian'],
                datasets: [{ data: [{{ $dashboard['healthy_rows'] }}, {{ $dashboard['negative_rows'] }}], backgroundColor: ['#34d399', '#fb7185'], borderWidth: 0, hoverOffset: 4 }]
            },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '68%',
                plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 16 } } }
            }
        });

        dots.forEach(dot => dot.addEventListener('click', () => showSlide(Number(dot.dataset.target))));
        document.addEventListener('keydown', event => {
            if (event.key === 'ArrowRight') showSlide(activeSlide + 1);
            if (event.key === 'ArrowLeft') showSlide(activeSlide - 1);
        });
        document.getElementById('fullscreenButton').addEventListener('click', () => {
            if (!document.fullscreenElement) document.documentElement.requestFullscreen().catch(() => {});
            else document.exitFullscreen();
        });
        setInterval(updateClock, 1000);
        updateClock();
        showSlide(0);
        setTimeout(() => window.location.reload(), 300000);
    </script>
</body>
</html>
