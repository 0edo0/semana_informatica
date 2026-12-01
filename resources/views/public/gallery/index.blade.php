@extends('layouts.public')

@section('title', 'Galería · EXPODEV 2026')

@section('content')
@php
    use Illuminate\Support\Str;

    $allDayImages  = collect($groupedGallery)->flatMap(fn ($d) => $d['images']);
    $totalImages   = $allDayImages->count();
    $activityList  = $allDayImages->map(fn ($i) => $i->activity->title ?? null)->filter()->unique()->values();
@endphp

    <!-- HERO DE LA GALERÍA -->
    <header class="gallery-hero position-relative overflow-hidden">
        <div class="gallery-orb gallery-orb-1" aria-hidden="true"></div>
        <div class="gallery-orb gallery-orb-2" aria-hidden="true"></div>

        <div class="container position-relative" style="z-index: 2;">
            <div class="text-center">
                <div data-aos="fade-down">
                    <span class="sch-badge">
                        <i class="fa-regular fa-images me-2"></i>
                        Galería de Fotos · EXPODEV 2026
                    </span>
                </div>

                <h1 class="sch-title" data-aos="fade-up" data-aos-delay="100">
                    <span class="title-line">Nuestros</span>
                    <span class="text-neon-sch">Mejores Momentos</span>
                </h1>

                <p class="sch-sub mx-auto" data-aos="fade-up" data-aos-delay="200">
                    Revive la experiencia de la Semana Informática DSI. Explora las fotos
                    organizadas día por día y descubre todo lo que vivimos.
                </p>
            </div>
        </div>
    </header>

    <main class="container position-relative pb-5" style="z-index: 2;">

        @if ($totalImages > 0)
            <!-- FILTROS -->
            <div class="gallery-filters" id="galleryFilters">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-regular fa-calendar chip-icon" aria-hidden="true"></i>
                    <div class="chip-row" role="group" aria-label="Filtrar por día">
                        <button type="button" class="chip active" data-filter="day" data-value="all">Todos los días</button>
                        @foreach ($groupedGallery as $day)
                            <button type="button" class="chip" data-filter="day" data-value="{{ $day['day_number'] }}">
                                Día {{ $day['day_number'] }}
                                <small>{{ $day['short_date'] }}</small>
                            </button>
                        @endforeach
                    </div>
                </div>

                @if ($activityList->isNotEmpty())
                    <div class="d-flex align-items-center gap-2 mt-2">
                        <i class="fa-solid fa-tag chip-icon" aria-hidden="true"></i>
                        <div class="chip-row" role="group" aria-label="Filtrar por actividad">
                            <button type="button" class="chip active" data-filter="act" data-value="all">Todas las actividades</button>
                            @foreach ($activityList as $title)
                                <button type="button" class="chip" data-filter="act" data-value="{{ Str::slug($title) }}">{{ $title }}</button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="filters-count" aria-live="polite">
                    <i class="fa-solid fa-camera me-1"></i>
                    <span id="visibleCount">{{ $totalImages }} {{ $totalImages === 1 ? 'foto' : 'fotos' }}</span>
                </div>
            </div>
        @endif

        <!-- LISTADO POR DÍAS -->
        @forelse ($groupedGallery as $day)
            <section id="dia-{{ $day['day_number'] }}" class="day-section mb-5">
                <div class="day-header mb-3 mb-md-4 d-flex align-items-center gap-3">
                    <div class="day-badge">
                        <span class="day-number">Día {{ $day['day_number'] }}</span>
                    </div>
                    <div class="day-info">
                        <h2 class="day-title m-0">{{ $day['date_formatted'] }}</h2>
                        <span class="day-count small">
                            <i class="fa-solid fa-camera me-1"></i>
                            <span class="js-count">{{ $day['images']->count() }} {{ $day['images']->count() === 1 ? 'fotografía' : 'fotografías' }}</span>
                        </span>
                    </div>
                </div>

                <!-- Grilla tipo tetris: cada foto conserva su proporción -->
                <div class="gallery-grid">
                    @foreach ($day['images'] as $image)
                        <button type="button" class="gallery-item"
                                data-day="{{ $day['day_number'] }}"
                                data-day-label="Día {{ $day['day_number'] }} · {{ $day['date_formatted'] }}"
                                data-act="{{ Str::slug($image->activity->title ?? '') }}"
                                data-activity="{{ $image->activity->title ?? '' }}"
                                data-img="{{ $image->image_url }}"
                                data-title="{{ $image->title ?? 'Recuerdo del evento' }}"
                                aria-label="Ampliar: {{ $image->title ?? 'foto del evento' }}">
                            <img src="{{ $image->image_url }}" alt="{{ $image->title ?? 'Foto del evento' }}" loading="lazy" decoding="async">
                            <span class="gallery-item-overlay">
                                <i class="fa-solid fa-magnifying-glass-plus mb-2" style="font-size: 1.4rem;"></i>
                                @if ($image->title)
                                    <span class="d-block text-white fw-bold text-truncate">{{ $image->title }}</span>
                                @endif
                            </span>
                        </button>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="text-center py-5 glass-panel">
                <i class="fa-regular fa-image text-muted mb-3" style="font-size: 4rem;"></i>
                <h3 class="text-white">Aún no hay fotos disponibles</h3>
                <p class="text-muted">Nuestro equipo está subiendo las mejores imágenes del evento. ¡Vuelve pronto!</p>
            </div>
        @endforelse

        <!-- Sin resultados con los filtros actuales -->
        <div id="noResults" class="text-center py-5 glass-panel" hidden>
            <i class="fa-regular fa-face-frown text-muted mb-3" style="font-size: 3rem;"></i>
            <h4 class="text-white">No hay fotos con esta combinación</h4>
            <p class="text-muted mb-3">Prueba con otro día u otra actividad.</p>
            <button type="button" class="chip active" id="resetFilters">Ver todas las fotos</button>
        </div>
    </main>

    <!-- VISOR (lightbox) -->
    <div class="modal fade" id="lightboxModal" tabindex="-1" aria-label="Visor de fotos" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content lb">
                <button type="button" class="lb-btn lb-close" data-bs-dismiss="modal" aria-label="Cerrar">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                <span class="lb-count" id="lbCount"></span>
                <button type="button" class="lb-btn lb-nav lb-prev" id="lbPrev" aria-label="Foto anterior"><i class="fa-solid fa-chevron-left"></i></button>
                <button type="button" class="lb-btn lb-nav lb-next" id="lbNext" aria-label="Foto siguiente"><i class="fa-solid fa-chevron-right"></i></button>

                <div class="lb-stage" id="lbStage">
                    <img id="lbImg" src="" alt="">
                </div>

                <div class="lb-caption">
                    <div class="lb-title" id="lbTitle"></div>
                    <small id="lbMeta"></small>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('styles')
<style>
    :root {
        --df-black:      var(--color-deep, #050208);
        --df-purple-600: var(--color-electric, #9333ea);
        --df-violet:     var(--color-violet, #c084fc);
        --df-text:       var(--color-text, #e9e2f5);
        --df-muted:      var(--color-text-soft, #9b8fb3);
        --df-border:     rgba(147, 51, 234, .22);
        /* Altura de tu navbar fija: ajústala si los filtros quedan tapados */
        --nav-offset: 72px;
    }

    /* ---------- Hero ---------- */
    .gallery-hero { padding: 8rem 0 3rem; }
    .gallery-orb { position: absolute; border-radius: 50%; filter: blur(90px); z-index: 1; pointer-events: none; }
    .gallery-orb-1 { width: 420px; height: 420px; top: -140px; right: -100px; background: radial-gradient(circle, rgba(147, 51, 234, .28), transparent 70%); animation: schDrift 13s ease-in-out infinite alternate; }
    .gallery-orb-2 { width: 340px; height: 340px; bottom: -110px; left: -110px; background: radial-gradient(circle, rgba(107, 33, 168, .26), transparent 70%); animation: schDrift 15s ease-in-out infinite alternate-reverse; }
    @keyframes schDrift { from { transform: translate(0, 0) scale(1); } to { transform: translate(-35px, 25px) scale(1.1); } }

    .sch-badge { display: inline-flex; align-items: center; padding: .5rem 1.2rem; border-radius: 50rem; border: 1px solid rgba(192, 132, 252, .40); background: rgba(147, 51, 234, .12); backdrop-filter: blur(10px); color: var(--df-violet); font-size: .85rem; font-weight: 500; letter-spacing: .5px; box-shadow: 0 0 18px rgba(147, 51, 234, .25); margin-bottom: 1rem; }
    .sch-title { font-size: clamp(2.4rem, 6vw, 4.4rem); font-weight: 800; line-height: 1; letter-spacing: -1.5px; margin-bottom: 1rem; }
    .sch-title .title-line { display: block; background: linear-gradient(180deg, #ffffff 30%, #d8b4fe 100%); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; filter: drop-shadow(0 0 22px rgba(147, 51, 234, .35)); }
    .text-neon-sch { color: var(--df-violet); text-shadow: 0 0 18px rgba(192, 132, 252, .75), 0 0 45px rgba(147, 51, 234, .45); }
    .sch-sub { color: var(--df-muted); font-size: 1rem; max-width: 58ch; margin-bottom: 1.6rem; }

    /* ---------- Filtros ---------- */
    .gallery-filters {
        position: sticky; top: var(--nav-offset); z-index: 20; margin-bottom: 2rem;
        padding: .75rem 1rem; border-radius: 16px; border: 1px solid var(--df-border);
        background: rgba(18, 11, 30, .85); backdrop-filter: blur(14px);
    }
    .chip-icon { flex: 0 0 auto; color: var(--df-violet); width: 1rem; text-align: center; }
    .chip-row {
        display: flex; gap: .5rem; overflow-x: auto; padding: .2rem 0; min-width: 0;
        scrollbar-width: none; -webkit-overflow-scrolling: touch;
    }
    .chip-row::-webkit-scrollbar { display: none; }
    .chip {
        flex: 0 0 auto; display: inline-flex; align-items: baseline; gap: .4rem; white-space: nowrap;
        padding: .4rem .95rem; border-radius: 50rem; font-size: .85rem; cursor: pointer;
        color: var(--df-text); background: rgba(147, 51, 234, .08); border: 1px solid var(--df-border);
        transition: background .2s, border-color .2s, box-shadow .2s;
    }
    .chip small { font-size: .7rem; color: var(--df-muted); }
    .chip:hover { border-color: rgba(192, 132, 252, .55); }
    .chip:focus-visible { outline: 2px solid var(--df-violet); outline-offset: 2px; }
    .chip.active {
        color: #fff; border-color: rgba(192, 132, 252, .5);
        background: linear-gradient(135deg, var(--df-purple-600), #6b21a8);
        box-shadow: 0 0 14px rgba(147, 51, 234, .4);
    }
    .chip.active small { color: rgba(255,255,255,.8); }
    .filters-count { margin-top: .6rem; font-size: .78rem; color: var(--df-muted); text-align: right; }

    /* ---------- Cabecera del día ---------- */
    .day-header { background: rgba(18, 11, 30, .55); padding: 1rem 1.5rem; border-radius: 16px; border: 1px solid var(--df-border); backdrop-filter: blur(10px); }
    .day-badge { background: linear-gradient(135deg, var(--df-purple-600), #6b21a8); padding: .5rem 1rem; border-radius: 12px; border: 1px solid rgba(192, 132, 252, .5); box-shadow: 0 0 15px rgba(147, 51, 234, .4); white-space: nowrap; }
    .day-number { font-family: 'Outfit', sans-serif; font-weight: 800; color: #fff; text-transform: uppercase; letter-spacing: 1px; font-size: 1rem; }
    .day-title { font-family: 'Outfit', sans-serif; font-weight: 700; color: #fff; font-size: 1.4rem; text-transform: capitalize; }
    .day-count { color: var(--df-muted); }

    /* ---------- Grilla tipo tetris ----------
       Filas de 4px + "dense": el JS asigna a cada foto las filas que necesita
       según su proporción real, y las fotos horizontales ocupan 2 columnas. */
    .gallery-grid {
        --gap: 12px;
        display: grid; grid-auto-flow: dense; grid-auto-rows: 4px;
        grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
        column-gap: var(--gap); row-gap: 0;
    }
    .gallery-item {
        position: relative; display: block; width: 100%; padding: 0; overflow: hidden;
        align-self: start; cursor: zoom-in; border-radius: 14px;
        border: 1px solid var(--df-border); background: #120b1e;
        height: 200px; grid-row-end: span 52; /* valores iniciales; el JS los ajusta */
    }
    .gallery-item.wide { grid-column: span 2; }
    .gallery-item img {
        width: 100%; height: 100%; object-fit: cover; display: block;
        opacity: 0; transition: opacity .4s ease, transform .5s ease;
    }
    .gallery-item img.loaded { opacity: 1; }
    .gallery-item:focus-visible { outline: 3px solid var(--df-violet); outline-offset: 2px; }
    .gallery-item[hidden], .day-section[hidden] { display: none !important; }

    .gallery-item-overlay {
        position: absolute; inset: 0; display: flex; flex-direction: column; justify-content: flex-end;
        padding: 1rem; text-align: left; color: var(--df-violet); opacity: 0; transition: opacity .3s ease;
        background: linear-gradient(to top, rgba(5, 2, 8, .9) 0%, rgba(5, 2, 8, 0) 60%);
    }
    @media (hover: hover) {
        .gallery-item:hover img { transform: scale(1.07); }
        .gallery-item:hover .gallery-item-overlay { opacity: 1; }
    }
    @media (hover: none) { .gallery-item-overlay { display: none; } }

    @media (max-width: 991.98px) {
        .gallery-grid { grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); }
    }
    /* Teléfono: 3 columnas de fotos pequeñas, mismo acomodo tetris */
    @media (max-width: 575.98px) {
        .gallery-grid { --gap: 6px; grid-template-columns: repeat(3, 1fr); }
        .gallery-item { border-radius: 8px; }
        .gallery-hero { padding: 6rem 0 2rem; }
        .day-header { padding: .75rem 1rem; gap: .75rem !important; }
        .day-title { font-size: 1.05rem; }
        .day-number { font-size: .85rem; }
        .gallery-filters { padding: .6rem .75rem; border-radius: 12px; }
    }

    /* ---------- Visor ---------- */
    #lightboxModal { z-index: 2000; }
    /* Solo mientras el visor está abierto: no afecta a otros modales (p. ej. el de login) */
    body.lb-open .modal-backdrop { z-index: 1990; }
    .lb { background: rgba(5, 2, 8, .96); border: 0; border-radius: 0; color: #fff; }
    .lb-stage { flex: 1; min-height: 0; display: grid; place-items: center; padding: 3.5rem .5rem 5.5rem; touch-action: pan-y; }
    .lb-stage img { max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 8px; user-select: none; -webkit-user-drag: none; transition: opacity .2s; box-shadow: 0 0 60px rgba(147, 51, 234, .25); }
    .lb-stage img.is-loading { opacity: .25; }
    .lb-btn {
        position: absolute; z-index: 5; width: 2.75rem; height: 2.75rem; border-radius: 50%; border: 1px solid var(--df-border);
        display: grid; place-items: center; color: #fff; background: rgba(18, 11, 30, .75); backdrop-filter: blur(6px);
        transition: background .2s;
    }
    .lb-btn:hover, .lb-btn:focus-visible { background: var(--df-purple-600); outline: none; }
    .lb-close { top: .9rem; right: .9rem; }
    .lb-nav { top: 50%; transform: translateY(-50%); }
    .lb-prev { left: .75rem; }
    .lb-next { right: .75rem; }
    .lb-nav[hidden] { display: none; }
    .lb-count { position: absolute; top: 1.2rem; left: 1.1rem; z-index: 5; font-size: .85rem; color: var(--df-muted); }
    .lb-caption {
        position: absolute; inset: auto 0 0 0; padding: 1.5rem 1.25rem 1rem; text-align: center;
        background: linear-gradient(to top, rgba(5, 2, 8, .9), rgba(5, 2, 8, 0));
    }
    .lb-title { font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.05rem; }
    .lb-caption small { color: var(--df-violet); text-transform: capitalize; }
    @media (max-width: 575.98px) {
        .lb-btn { width: 2.4rem; height: 2.4rem; }
        .lb-nav { opacity: .85; }
    }

    @media (prefers-reduced-motion: reduce) {
        .gallery-orb, .gallery-item img, .gallery-item-overlay, .chip { animation: none; transition: none; }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const $  = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];

    const items    = $$('.gallery-item');
    const sections = $$('.day-section');
    const grids    = $$('.gallery-grid');
    const ROW = 4; // debe coincidir con grid-auto-rows

    /* ======================= Grilla tipo tetris ======================= */
    const ratioOf = (it) => {
        const img = it.querySelector('img');
        return img.naturalWidth && img.naturalHeight ? img.naturalWidth / img.naturalHeight : 4 / 3;
    };

    function layout() {
        grids.forEach((grid) => {
            if (!grid.offsetParent) return; // sección oculta por el filtro
            const style = getComputedStyle(grid);
            const cols  = style.gridTemplateColumns.split(' ').length;
            const gap   = parseFloat(style.columnGap) || 0;
            const vis   = $$('.gallery-item:not([hidden])', grid);

            // 1) Las fotos bien horizontales ocupan 2 columnas (si hay espacio)
            vis.forEach((it) => it.classList.toggle('wide', cols >= 3 && ratioOf(it) >= 1.7));

            // 2) Cada foto recibe las filas que necesita según su proporción real
            vis.forEach((it) => {
                const w = it.getBoundingClientRect().width;
                const r = Math.min(Math.max(ratioOf(it), 0.62), 1.8); // evita tiras extremas
                const span = Math.ceil((w / r + gap) / ROW);
                it.style.gridRowEnd = 'span ' + span;
                it.style.height = (span * ROW - gap) + 'px';
            });
        });
    }

    let raf;
    const schedule = () => { cancelAnimationFrame(raf); raf = requestAnimationFrame(layout); };

    items.forEach((it) => {
        const img = it.querySelector('img');
        const done = () => { img.classList.add('loaded'); schedule(); };
        img.complete && img.naturalWidth ? img.classList.add('loaded') : img.addEventListener('load', done);
        img.addEventListener('error', () => { img.classList.add('loaded'); });
    });
    window.addEventListener('resize', schedule);
    window.addEventListener('load', schedule);

    /* ============================ Filtros ============================ */
    const state = { day: 'all', act: 'all' };

    function apply() {
        let total = 0;
        sections.forEach((sec) => {
            let n = 0;
            $$('.gallery-item', sec).forEach((it) => {
                const ok = (state.day === 'all' || it.dataset.day === state.day)
                        && (state.act === 'all' || it.dataset.act === state.act);
                it.hidden = !ok;
                if (ok) n++;
            });
            sec.hidden = n === 0;
            $('.js-count', sec).textContent = n + (n === 1 ? ' fotografía' : ' fotografías');
            total += n;
        });
        const counter = $('#visibleCount');
        if (counter) counter.textContent = total + (total === 1 ? ' foto' : ' fotos');
        const empty = $('#noResults');
        if (empty) empty.hidden = total !== 0 || !items.length;
        schedule();
    }

    function setChips() {
        $$('.chip[data-filter]').forEach((c) => {
            const on = state[c.dataset.filter] === c.dataset.value;
            c.classList.toggle('active', on);
            c.setAttribute('aria-pressed', on);
        });
    }

    $$('.chip[data-filter]').forEach((chip) => {
        chip.addEventListener('click', () => {
            state[chip.dataset.filter] = chip.dataset.value;
            setChips(); apply();
            if (chip.dataset.filter === 'day') {
                history.replaceState(null, '', state.day === 'all'
                    ? location.pathname + location.search
                    : '#dia-' + state.day);
            }
            chip.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
        });
    });

    const reset = $('#resetFilters');
    if (reset) reset.addEventListener('click', () => {
        state.day = 'all'; state.act = 'all';
        setChips(); apply();
        history.replaceState(null, '', location.pathname + location.search);
    });

    // Enlace directo a un día: /galeria#dia-2
    const m = location.hash.match(/^#dia-(\d+)$/);
    if (m && sections.some((s) => s.id === 'dia-' + m[1])) { state.day = m[1]; setChips(); }
    apply();

    /* ============================= Visor ============================= */
    const modalEl = $('#lightboxModal');
    document.body.appendChild(modalEl); // evita que el modal quede atrapado en el layout
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modalEl.addEventListener('show.bs.modal', () => document.body.classList.add('lb-open'));
    modalEl.addEventListener('hidden.bs.modal', () => document.body.classList.remove('lb-open'));

    const lbImg = $('#lbImg'), lbTitle = $('#lbTitle'), lbMeta = $('#lbMeta'), lbCount = $('#lbCount');
    const lbPrev = $('#lbPrev'), lbNext = $('#lbNext'), stage = $('#lbStage');
    let list = [], idx = 0;

    function show(i) {
        idx = (i + list.length) % list.length;
        const d = list[idx].dataset;
        lbImg.classList.add('is-loading');
        lbImg.onload = () => lbImg.classList.remove('is-loading');
        lbImg.src = d.img;
        lbImg.alt = d.title;
        lbTitle.textContent = d.title;
        lbMeta.textContent = [d.dayLabel, d.activity].filter(Boolean).join(' · ');
        lbCount.textContent = (idx + 1) + ' / ' + list.length;
        lbPrev.hidden = lbNext.hidden = list.length < 2;
        [idx + 1, idx - 1].forEach((j) => {
            const n = list[(j + list.length) % list.length];
            if (n) new Image().src = n.dataset.img; // precarga vecinas
        });
    }

    items.forEach((it) => it.addEventListener('click', () => {
        list = items.filter((x) => !x.hidden); // navega solo entre las fotos filtradas
        show(list.indexOf(it));
        modal.show();
    }));

    lbPrev.addEventListener('click', () => show(idx - 1));
    lbNext.addEventListener('click', () => show(idx + 1));
    document.addEventListener('keydown', (e) => {
        if (!modalEl.classList.contains('show')) return;
        if (e.key === 'ArrowLeft') show(idx - 1);
        if (e.key === 'ArrowRight') show(idx + 1);
    });

    let startX = null;
    stage.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
    stage.addEventListener('touchend', (e) => {
        if (startX === null) return;
        const dx = e.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 50) show(idx + (dx < 0 ? 1 : -1));
        startX = null;
    });
    stage.addEventListener('click', (e) => { if (e.target === stage) modal.hide(); });
    modalEl.addEventListener('hidden.bs.modal', () => lbImg.removeAttribute('src'));
});
</script>
@endpush