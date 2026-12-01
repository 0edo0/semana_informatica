@extends('layouts.admin')

@section('title', 'Galería de Fotos')

@section('content')

{{-- Si tu layout ya muestra los mensajes success/error, elimina este bloque --}}
@foreach (['success' => 'success', 'error' => 'danger'] as $key => $type)
    @if (session($key))
        <div class="alert alert-{{ $type }} alert-dismissible fade show" role="alert">
            {{ session($key) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif
@endforeach

{{-- Encabezado --}}
<div class="gallery-header mb-4">
    <div>
        <h2 class="text-white mb-1 gallery-title">
            <i class="fa-solid fa-images me-2" style="color: var(--adm-violet, #8b5cf6);"></i> Galería de Fotos
        </h2>
        <p class="text-white-50 mb-0 small">
            {{ $galleries->total() }} {{ $galleries->total() === 1 ? 'imagen' : 'imágenes' }}
            @if (request('date'))
                del {{ \Carbon\Carbon::parse(request('date'))->format('d/m/Y') }}
            @endif
        </p>
    </div>
    <button class="btn btn-neon gallery-upload-btn" data-bs-toggle="modal" data-bs-target="#uploadModal">
        <i class="fa-solid fa-cloud-arrow-up me-2"></i> Subir imagen
    </button>
</div>

<div class="glass-panel p-3 p-md-4">

    {{-- Filtro por fecha: chips con scroll horizontal (funciona bien en móvil) --}}
    <nav class="date-chips mb-4" aria-label="Filtrar por fecha de subida">
        <a href="{{ route('admin.gallery.index') }}"
           class="date-chip {{ request('date') ? '' : 'active' }}">Todas</a>
        @foreach ($availableDates as $date)
            <a href="{{ route('admin.gallery.index', ['date' => $date]) }}"
               class="date-chip {{ request('date') == $date ? 'active' : '' }}">
                {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}
            </a>
        @endforeach
    </nav>

    {{-- Grid --}}
    <div class="row g-2 g-md-3 row-cols-2 row-cols-md-3 row-cols-xl-4">
        @forelse ($galleries as $gallery)
            <div class="col">
                <article class="gallery-card">
                    {{-- Abrir visor --}}
                    <button type="button" class="gallery-open js-open"
                            data-src="{{ $gallery->image_url }}"
                            data-title="{{ $gallery->title ?? 'Sin título' }}"
                            data-date="{{ $gallery->created_at->format('d/m/Y') }}"
                            data-activity="{{ $gallery->activity->title ?? '' }}"
                            aria-label="Ver {{ $gallery->title ?? 'imagen' }}">
                        <img src="{{ $gallery->image_url }}" alt="{{ $gallery->title ?? 'Imagen de la galería' }}"
                             loading="lazy" decoding="async">
                    </button>

                    {{-- Eliminar --}}
                    <button type="button" class="gallery-delete"
                            data-bs-toggle="modal" data-bs-target="#deleteModal"
                            data-id="{{ $gallery->id }}"
                            data-title="{{ $gallery->title ?? 'Sin título' }}"
                            data-thumb="{{ $gallery->image_url }}"
                            title="Eliminar" aria-label="Eliminar imagen">
                        <i class="fa-solid fa-trash"></i>
                    </button>

                    {{-- Info --}}
                    <div class="gallery-info">
                        <p class="mb-0 fw-semibold text-truncate">{{ $gallery->title ?? 'Sin título' }}</p>
                        <small class="d-flex align-items-center gap-2 flex-wrap">
                            <span><i class="fa-regular fa-calendar me-1"></i>{{ $gallery->created_at->format('d/m/Y') }}</span>
                            @if ($gallery->activity)
                                <span class="badge bg-purple-soft text-truncate">{{ $gallery->activity->title }}</span>
                            @endif
                        </small>
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12 text-center py-5">
                <i class="fa-regular fa-images text-white-50 mb-3" style="font-size: 3rem;"></i>
                <h5 class="text-white">
                    {{ request('date') ? 'No hay imágenes en esta fecha' : 'Aún no hay imágenes' }}
                </h5>
                <p class="text-white-50 small mb-3">
                    {{ request('date') ? 'Prueba con otra fecha o quita el filtro.' : 'Sube la primera foto del evento.' }}
                </p>
                @if (request('date'))
                    <a href="{{ route('admin.gallery.index') }}" class="btn btn-outline-light btn-sm">Quitar filtro</a>
                @else
                    <button class="btn btn-neon btn-sm" data-bs-toggle="modal" data-bs-target="#uploadModal">
                        <i class="fa-solid fa-cloud-arrow-up me-2"></i> Subir imagen
                    </button>
                @endif
            </div>
        @endforelse
    </div>

    @if ($galleries->hasPages())
        <div class="mt-4 d-flex flex-column align-items-center gap-2 gallery-pagination">
            <small class="text-white-50">
                Mostrando {{ $galleries->firstItem() }}–{{ $galleries->lastItem() }} de {{ $galleries->total() }}
            </small>
            {{ $galleries->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>

{{-- ============ Modal: subir imagen ============ --}}
<div class="modal fade" id="uploadModal" tabindex="-1" aria-labelledby="uploadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form class="modal-content dark-modal" id="uploadForm" method="POST"
              action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="uploadModalLabel">Subir imagen</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">
                        @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                @endif

                <label for="imageInput" class="dropzone" id="dropzone">
                    <img id="previewImg" class="d-none" alt="Vista previa">
                    <div id="dropzoneHint">
                        <i class="fa-solid fa-cloud-arrow-up mb-2" style="font-size: 2rem;"></i>
                        <div class="fw-semibold">Toca para elegir una foto</div>
                        <small class="text-white-50">o arrástrala aquí · JPG, PNG, WEBP · máx. 5 MB</small>
                    </div>
                </label>
                <input type="file" name="image" id="imageInput" accept="image/*" class="visually-hidden" required>
                <div id="fileError" class="text-danger small mt-2 d-none"></div>

                <div class="mt-3">
                    <label for="titleInput" class="form-label small text-white-50">Título (opcional)</label>
                    <input type="text" name="title" id="titleInput" maxlength="255"
                           class="form-control form-control-dark" value="{{ old('title') }}" placeholder="Ej. Inauguración">
                </div>

                <div class="mt-3">
                    <label for="activityInput" class="form-label small text-white-50">Actividad (opcional)</label>
                    <select name="activity_id" id="activityInput" class="form-select form-control-dark">
                        <option value="">Sin actividad</option>
                        @foreach ($activities as $activity)
                            <option value="{{ $activity->id }}" {{ old('activity_id') == $activity->id ? 'selected' : '' }}>
                                {{ $activity->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-violet" id="uploadSubmit">
                    <span class="spinner-border spinner-border-sm me-2 d-none" role="status"></span>
                    <span class="label">Subir imagen</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ============ Modal: confirmar eliminación ============ --}}
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content dark-modal" id="deleteForm" method="POST" action="#">
            @csrf @method('DELETE')
            <div class="modal-body text-center p-4">
                <img id="deleteThumb" class="delete-thumb mb-3" alt="">
                <h5 id="deleteModalLabel" class="mb-1">¿Eliminar esta imagen?</h5>
                <p class="text-white-50 small mb-0">
                    <strong id="deleteTitle" class="text-white"></strong><br>
                    También se borrará de Cloudinary. Esta acción no se puede deshacer.
                </p>
            </div>
            <div class="modal-footer justify-content-center border-0 pt-0 gap-2">
                <button type="button" class="btn btn-outline-light flex-fill" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger flex-fill" id="deleteSubmit">
                    <span class="spinner-border spinner-border-sm me-2 d-none" role="status"></span>
                    <span class="label">Eliminar</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ============ Modal: visor de imagen ============ --}}
<div class="modal fade" id="viewerModal" tabindex="-1" aria-label="Visor de imagen" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen">
        <div class="modal-content viewer">
            <button type="button" class="btn-close btn-close-white viewer-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            <button type="button" class="viewer-nav prev" id="viewerPrev" aria-label="Anterior"><i class="fa-solid fa-chevron-left"></i></button>
            <button type="button" class="viewer-nav next" id="viewerNext" aria-label="Siguiente"><i class="fa-solid fa-chevron-right"></i></button>
            <div class="viewer-stage" id="viewerStage">
                <img id="viewerImg" alt="">
            </div>
            <div class="viewer-caption">
                <div class="fw-semibold" id="viewerTitle"></div>
                <small class="text-white-50" id="viewerMeta"></small>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    :root { --g-violet: var(--adm-violet, #8b5cf6); }

    /* Encabezado */
    .gallery-header { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
    .gallery-title { font-family: 'Outfit', sans-serif; font-weight: 800; font-size: clamp(1.4rem, 5vw, 2rem); }
    @media (max-width: 575.98px) {
        .gallery-upload-btn { width: 100%; padding-block: .7rem; }
    }

    /* Chips de fecha */
    .date-chips {
        display: flex; gap: .5rem; overflow-x: auto; padding-bottom: .5rem;
        scroll-snap-type: x proximity; -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
    }
    .date-chip {
        flex: 0 0 auto; scroll-snap-align: start; text-decoration: none;
        padding: .45rem .95rem; border-radius: 999px; font-size: .85rem;
        color: rgba(255,255,255,.75); border: 1px solid rgba(255,255,255,.15);
        background: rgba(255,255,255,.04); transition: background .2s, color .2s, border-color .2s;
    }
    .date-chip:hover { color: #fff; border-color: var(--g-violet); }
    .date-chip.active { background: var(--g-violet); border-color: var(--g-violet); color: #fff; font-weight: 600; }

    /* Tarjeta de imagen */
    .gallery-card {
        position: relative; overflow: hidden; border-radius: .75rem; aspect-ratio: 4 / 3;
        background: #000; border: 1px solid rgba(255,255,255,.12);
    }
    .gallery-open { position: absolute; inset: 0; width: 100%; height: 100%; padding: 0; border: 0; background: none; cursor: zoom-in; }
    .gallery-open img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .4s ease; }
    .gallery-open:focus-visible { outline: 3px solid var(--g-violet); outline-offset: -3px; }
    .gallery-info {
        position: absolute; inset: auto 0 0 0; padding: 1.5rem .75rem .6rem; color: #fff; pointer-events: none;
        background: linear-gradient(to top, rgba(0,0,0,.85), rgba(0,0,0,0));
        font-size: .85rem; opacity: 0; transition: opacity .25s ease;
    }
    .gallery-info small { font-size: .7rem; color: rgba(255,255,255,.7); }
    .gallery-delete {
        position: absolute; top: .5rem; right: .5rem; z-index: 2;
        width: 2.25rem; height: 2.25rem; border-radius: 50%; border: 0;
        background: rgba(220,53,69,.92); color: #fff; display: grid; place-items: center;
        opacity: 0; transition: opacity .25s ease, transform .15s ease;
    }
    .gallery-delete:active { transform: scale(.92); }
    .gallery-delete:focus-visible { opacity: 1; outline: 2px solid #fff; }

    /* Equipos con mouse: se revela al pasar el cursor */
    @media (hover: hover) {
        .gallery-card:hover .gallery-open img { transform: scale(1.08); }
        .gallery-card:hover .gallery-info,
        .gallery-card:hover .gallery-delete { opacity: 1; }
    }
    /* Táctil: no existe hover, así que siempre visible */
    @media (hover: none) {
        .gallery-info, .gallery-delete { opacity: 1; }
        .gallery-delete { width: 2.5rem; height: 2.5rem; }
    }

    .bg-purple-soft { background: rgba(139,92,246,.25); color: #d8c8ff; font-weight: 500; max-width: 100%; }

    /* Paginación */
    .gallery-pagination { overflow-x: auto; }
    .gallery-pagination .pagination { flex-wrap: wrap; justify-content: center; margin-bottom: 0; gap: .15rem; }

    /* Los modales siempre por encima del sidebar y la barra superior */
    .modal { z-index: 2000; }
    .modal-backdrop { z-index: 1990; }
    .btn-violet { background: var(--g-violet); border: 1px solid var(--g-violet); color: #fff; font-weight: 600; }
    .btn-violet:hover, .btn-violet:focus { background: #7c4de8; border-color: #7c4de8; color: #fff; }
    .btn-violet:disabled { opacity: .7; color: #fff; }

    /* Modales oscuros */
    .dark-modal { background: #15111f; color: #fff; border: 1px solid rgba(255,255,255,.12); border-radius: 1rem; }
    .dark-modal .modal-header, .dark-modal .modal-footer { border-color: rgba(255,255,255,.1); }
    @media (max-width: 575.98px) { .dark-modal { border-radius: 0; } }
    .form-control-dark {
        background: rgba(255,255,255,.06) !important; color: #fff !important;
        border: 1px solid rgba(255,255,255,.15) !important;
    }
    .form-control-dark::placeholder { color: rgba(255,255,255,.4); }
    .form-control-dark:focus { border-color: var(--g-violet) !important; box-shadow: 0 0 0 .2rem rgba(139,92,246,.25) !important; }
    .form-control-dark option { background: #15111f; color: #fff; }

    /* Zona de subida */
    .dropzone {
        display: flex; align-items: center; justify-content: center; text-align: center; cursor: pointer;
        min-height: 180px; padding: 1rem; border: 2px dashed rgba(255,255,255,.25); border-radius: .75rem;
        background: rgba(255,255,255,.03); transition: border-color .2s, background .2s; overflow: hidden;
    }
    .dropzone:hover, .dropzone.drag { border-color: var(--g-violet); background: rgba(139,92,246,.08); }
    .visually-hidden:focus-visible + .dropzone, #imageInput:focus-visible ~ .dropzone { outline: 2px solid var(--g-violet); }
    .dropzone img { max-width: 100%; max-height: 260px; border-radius: .5rem; object-fit: contain; }

    /* Modal eliminar */
    .delete-thumb { width: 96px; height: 96px; object-fit: cover; border-radius: .75rem; border: 1px solid rgba(255,255,255,.15); }

    /* Visor */
    .viewer { background: rgba(5,3,10,.97); border: 0; border-radius: 0; }
    .viewer-stage { flex: 1; display: grid; place-items: center; padding: 3.5rem 0 5rem; touch-action: pan-y; min-height: 0; }
    .viewer-stage img { max-width: 100%; max-height: 100%; object-fit: contain; user-select: none; -webkit-user-drag: none; }
    .viewer-close { position: absolute; top: 1rem; right: 1rem; z-index: 5; padding: .75rem; }
    .viewer-nav {
        position: absolute; top: 50%; transform: translateY(-50%); z-index: 5;
        width: 2.75rem; height: 2.75rem; border-radius: 50%; border: 0; color: #fff;
        background: rgba(255,255,255,.14); backdrop-filter: blur(4px);
    }
    .viewer-nav:hover { background: var(--g-violet); }
    .viewer-nav.prev { left: .75rem; }
    .viewer-nav.next { right: .75rem; }
    .viewer-nav[hidden] { display: none; }
    .viewer-caption {
        position: absolute; inset: auto 0 0 0; padding: 1rem 1.25rem; color: #fff; text-align: center;
        background: linear-gradient(to top, rgba(0,0,0,.8), rgba(0,0,0,0));
    }
    @media (max-width: 575.98px) { .viewer-nav { width: 2.4rem; height: 2.4rem; } }

    @media (prefers-reduced-motion: reduce) {
        .gallery-open img, .gallery-info, .gallery-delete, .date-chip { transition: none; }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Los modales deben colgar directamente de <body>. Si quedan dentro del
    // contenedor del layout (que usa transform/animación), "position: fixed"
    // se calcula respecto a ese contenedor y el modal queda recortado y bloqueado.
    document.querySelectorAll('.modal').forEach((m) => document.body.appendChild(m));

    const $ = (id) => document.getElementById(id);
    const setLoading = (btn, on, text) => {
        btn.disabled = on;
        btn.querySelector('.spinner-border').classList.toggle('d-none', !on);
        btn.querySelector('.label').textContent = text;
    };

    /* ---------- Eliminar ---------- */
    const deleteModal = $('deleteModal');
    const deleteForm = $('deleteForm');
    const deleteUrl = @json(route('admin.gallery.destroy', '__ID__'));

    deleteModal.addEventListener('show.bs.modal', (e) => {
        const btn = e.relatedTarget;
        if (!btn) return;
        deleteForm.action = deleteUrl.replace('__ID__', btn.dataset.id);
        $('deleteTitle').textContent = btn.dataset.title;
        $('deleteThumb').src = btn.dataset.thumb;
        setLoading($('deleteSubmit'), false, 'Eliminar');
    });
    deleteForm.addEventListener('submit', () => setLoading($('deleteSubmit'), true, 'Eliminando…'));

    /* ---------- Subir ---------- */
    const input = $('imageInput');
    const dropzone = $('dropzone');
    const preview = $('previewImg');
    const hint = $('dropzoneHint');
    const fileError = $('fileError');
    const MAX = 5 * 1024 * 1024;

    const resetPreview = () => {
        if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
        preview.removeAttribute('src');
        preview.classList.add('d-none');
        hint.classList.remove('d-none');
    };

    const handleFile = (file) => {
        fileError.classList.add('d-none');
        if (!file) return resetPreview();
        let msg = '';
        if (!file.type.startsWith('image/')) msg = 'El archivo debe ser una imagen.';
        else if (file.size > MAX) msg = 'La imagen supera los 5 MB (' + (file.size / 1048576).toFixed(1) + ' MB).';
        if (msg) {
            input.value = '';
            resetPreview();
            fileError.textContent = msg;
            fileError.classList.remove('d-none');
            return;
        }
        resetPreview();
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('d-none');
        hint.classList.add('d-none');
    };

    input.addEventListener('change', () => handleFile(input.files[0]));
    ['dragenter', 'dragover'].forEach(ev => dropzone.addEventListener(ev, (e) => { e.preventDefault(); dropzone.classList.add('drag'); }));
    ['dragleave', 'drop'].forEach(ev => dropzone.addEventListener(ev, (e) => { e.preventDefault(); dropzone.classList.remove('drag'); }));
    dropzone.addEventListener('drop', (e) => {
        if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; handleFile(input.files[0]); }
    });

    $('uploadForm').addEventListener('submit', () => setLoading($('uploadSubmit'), true, 'Subiendo…'));
    $('uploadModal').addEventListener('hidden.bs.modal', () => {
        $('uploadForm').reset();
        resetPreview();
        fileError.classList.add('d-none');
        setLoading($('uploadSubmit'), false, 'Subir imagen');
    });

    @if ($errors->any())
        bootstrap.Modal.getOrCreateInstance($('uploadModal')).show();
    @endif

    /* ---------- Visor ---------- */
    const items = [...document.querySelectorAll('.js-open')];
    const viewerEl = $('viewerModal');
    const viewer = bootstrap.Modal.getOrCreateInstance(viewerEl);
    let current = 0;

    const show = (i) => {
        current = (i + items.length) % items.length;
        const d = items[current].dataset;
        $('viewerImg').src = d.src;
        $('viewerImg').alt = d.title;
        $('viewerTitle').textContent = d.title;
        $('viewerMeta').textContent = [d.date, d.activity].filter(Boolean).join(' · ') + '  (' + (current + 1) + '/' + items.length + ')';
        const single = items.length < 2;
        $('viewerPrev').hidden = single;
        $('viewerNext').hidden = single;
    };

    items.forEach((el, i) => el.addEventListener('click', () => { show(i); viewer.show(); }));
    $('viewerPrev').addEventListener('click', () => show(current - 1));
    $('viewerNext').addEventListener('click', () => show(current + 1));

    document.addEventListener('keydown', (e) => {
        if (!viewerEl.classList.contains('show')) return;
        if (e.key === 'ArrowLeft') show(current - 1);
        if (e.key === 'ArrowRight') show(current + 1);
    });

    // Deslizar en móvil
    let startX = null;
    const stage = $('viewerStage');
    stage.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
    stage.addEventListener('touchend', (e) => {
        if (startX === null) return;
        const dx = e.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 50) show(current + (dx < 0 ? 1 : -1));
        startX = null;
    });
    // Clic en el fondo cierra el visor
    stage.addEventListener('click', (e) => { if (e.target === stage) viewer.hide(); });
    viewerEl.addEventListener('hidden.bs.modal', () => { $('viewerImg').removeAttribute('src'); });
});
</script>
@endpush