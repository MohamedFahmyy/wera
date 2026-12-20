@extends('layouts.app')
@section('header-title', __('Grid Advertisements'))
@section('header-subtitle', __('Place advertisements inside the product grid'))

@push('css')
<style>
    .ga-board {
        display: grid;
        grid-template-columns: repeat(var(--ga-cols, 5), minmax(0, 1fr));
        /* Row height matches a storefront product card (219x366 measured),
           so the board previews the real proportions and a 1x2 ad is exactly
           two cards tall. */
        grid-auto-rows: 326px;
        grid-auto-flow: row dense;
        gap: 14px;
    }
    .ga-cell { position: relative; min-width: 0; }
    .ga-cell .ga-inner {
        height: 100%;
        border: 1px solid var(--bs-border-color, #e8eaee);
        border-radius: 12px;
        overflow: hidden;
        background: #fff;
        display: flex;
        flex-direction: column;
    }
    .ga-ad .ga-inner { border-color: var(--theme-color); box-shadow: 0 0 0 2px var(--theme-hover-bg); }
    /* A small target, so the rest of the card stays free for dragging. */
    .ga-edit-link {
        position: absolute; bottom: 8px; right: 8px; z-index: 4;
        width: 28px; height: 28px; border-radius: 8px;
        display: inline-flex; align-items: center; justify-content: center;
        background: rgba(255,255,255,.95); color: #475467; font-size: 11px;
        box-shadow: 0 1px 4px rgba(16,24,40,.14);
    }
    .ga-edit-link:hover { background: var(--theme-color); color: #fff; }
    /* Mirrors the storefront ProductCard: a fixed-height image area with the
       artwork contained inside it, then a text block beneath. A square
       `aspect-ratio` here made the board's cards a different shape from the
       page they are meant to preview, so a dragged ad never looked the size
       it would actually be. */
    .ga-thumb {
        width: 100%; height: 208px; display: block;
        object-fit: contain; background: #f6f7f9; flex: none;
    }
    /* The ad card is all creative: the image covers the cell at whatever
       size the spans give it, rather than being boxed into the product
       card's fixed 208px strip with empty card below. */
    .ga-ad-inner { position: relative; display: block; background: #fff; }
    .ga-ad-img {
        width: 100%; height: 100%; display: block;
        object-fit: contain; background: #f6f7f9;
    }
    .ga-ad-caption {
        position: absolute; inset-inline: 0; bottom: 0; z-index: 2;
        padding: 20px 10px 8px; font-size: 12px; font-weight: 600; color: #fff;
        background: linear-gradient(to top, rgba(0,0,0,.72), transparent);
    }
    .ga-ad-off {
        display: inline-block; margin-top: 2px; padding: 0 6px;
        border-radius: 5px; background: rgba(255,255,255,.9);
        color: #b42318; font-size: 11px;
    }
    .ga-meta {
        padding: 10px; font-size: 12px; color: #344054;
        flex: 1 1 auto; display: flex; flex-direction: column; justify-content: center;
    }
    .ga-price { font-weight: 600; margin-top: 2px; color: var(--theme-color); }
    /* The whole ad card is draggable, so the grab cursor belongs on it --
       the grip stays as a visual hint of that. */
    .ga-ad { cursor: grab; }
    .ga-ad:active { cursor: grabbing; }
    .ga-grip { position: absolute; top: 6px; left: 6px; z-index: 3;
        background: rgba(255,255,255,.92); border-radius: 6px; padding: 2px 6px;
        color: #98a2b3; pointer-events: none; }
    .ga-num { position: absolute; top: 6px; right: 6px; z-index: 3; font-size: 11px;
        background: rgba(255,255,255,.92); border-radius: 6px; padding: 1px 6px; color: #6b7280; }
    .ga-size { position: absolute; top: 6px; right: 6px; z-index: 3; font-size: 11px;
        background: var(--theme-color); color: #fff; border-radius: 6px; padding: 1px 6px; }
    .ga-drag-ghost { opacity: .35; }
    /* Status only tints while a save is in flight or has failed -- the one
       moment the board and the server disagree. */
    .ga-toolbar.is-dirty { background: #fff8e6; border-radius: 8px; }
    .ga-toolbar.is-dirty .ga-status { color: #a66300; font-weight: 600; }

    /* --- Dark theme -------------------------------------------------------
       The admin panel's dark mode is a `.app-theme-dark` class on the
       container (see public/assets/css/style.css), not a media query, so the
       board has to opt in the same way every other admin screen does. */
    .app-theme-dark .ga-cell .ga-inner {
        background: var(--dark-theme-color);
        border-color: var(--dark-border-color);
    }
    .app-theme-dark .ga-ad .ga-inner { border-color: var(--theme-color); }
    .app-theme-dark .ga-ad-inner { background: var(--dark-theme-color); }
    .app-theme-dark .ga-thumb,
    .app-theme-dark .ga-ad-img { background: var(--dark-theme-body-color); }
    .app-theme-dark .ga-meta { color: #fff; }
    .app-theme-dark .ga-empty { color: #98a2b3; }
    /* Chips sit on artwork of any brightness, so they darken rather than
       lighten -- a near-white chip on a pale banner is unreadable. */
    .app-theme-dark .ga-grip,
    .app-theme-dark .ga-num {
        background: rgba(0,0,0,.55); color: #d0d5dd;
    }
    .app-theme-dark .ga-edit-link {
        background: rgba(0,0,0,.6); color: #e4e7ec;
    }
    .app-theme-dark .ga-edit-link:hover { background: var(--theme-color); color: #fff; }
    .app-theme-dark .ga-toolbar.is-dirty { background: #3a2f12; }
    .app-theme-dark .ga-toolbar.is-dirty .ga-status { color: #fdb022; }
</style>
@endpush

@section('content')
    <div class="d-flex align-items-center flex-wrap gap-3 justify-content-between px-3">
        <div>
            <h4 class="mb-0">{{ __('Grid Advertisements') }}</h4>
            <small class="text-muted">
                {{ __('Drag a banner anywhere on the card to move it. Every move saves by itself.') }}
            </small>
        </div>

        @hasPermission('admin.grid-advertisement.create')
            <a href="{{ route('admin.grid-advertisement.create') }}" class="btn py-2 btn-primary">
                <i class="fa fa-plus-circle"></i> {{ __('Add Advertisement') }}
            </a>
        @endhasPermission
    </div>

    <div class="container-fluid mt-3">
        <div class="card">
            <div class="card-body">

                <div class="ga-toolbar d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 p-2"
                    data-ga-toolbar>
                    <form method="GET" class="d-flex align-items-center gap-2 mb-0">
                        <label class="form-label mb-0">{{ __('Section') }}</label>
                        <select name="section" class="form-control" style="width:auto"
                            onchange="this.form.submit()">
                            @foreach ($sections as $key => $section)
                                <option value="{{ $key }}" @selected($key === $activeKey)>{{ $section['label'] }}</option>
                            @endforeach
                        </select>
                    </form>

                    <div class="d-flex align-items-center gap-2">
                        <span class="ga-status small text-muted" data-ga-status></span>
                        <label class="form-label mb-0 small">{{ __('Preview columns') }}</label>
                        @foreach ([3, 4, 5] as $cols)
                            <button type="button" class="btn btn-sm {{ $cols === 5 ? 'btn-primary' : 'btn-light' }}"
                                data-ga-cols-btn="{{ $cols }}">{{ $cols }}</button>
                        @endforeach
                    </div>
                </div>

                @if ($products->isEmpty() && $ads->isEmpty())
                    <p class="text-muted mb-0">{{ __('This section has no products yet.') }}</p>
                @else
                    @php
                        // Weave the ads into the product order exactly as the
                        // storefront does: an ad at position 3 follows the
                        // third product.
                        $byPosition = $ads->groupBy('position');
                        $slots = [];
                        foreach ($byPosition->get(0, collect()) as $ad) { $slots[] = ['ad', $ad]; }
                        foreach ($products as $i => $product) {
                            $slots[] = ['product', $product];
                            foreach ($byPosition->get($i + 1, collect()) as $ad) { $slots[] = ['ad', $ad]; }
                        }
                        // An ad placed past the end of a short list still shows.
                        foreach ($byPosition->keys()->filter(fn ($p) => $p > $products->count())->sort() as $p) {
                            foreach ($byPosition->get($p) as $ad) { $slots[] = ['ad', $ad]; }
                        }
                        $productNumber = 0;
                    @endphp

                    <div class="ga-board" data-ga-board style="--ga-cols:5">
                        @foreach ($slots as [$kind, $item])
                            @if ($kind === 'ad')
                                <div class="ga-cell ga-ad" data-ga-ad="{{ $item->id }}"
                                    style="grid-column: span {{ min($item->column_span, 3) }};
                                           grid-row: span {{ min($item->row_span, 3) }};">
                                    <span class="ga-grip"><i class="fa-solid fa-grip-vertical"></i></span>
                                    <span class="ga-size">{{ $item->column_span }}&times;{{ $item->row_span }}</span>
                                    <a href="{{ route('admin.grid-advertisement.edit', $item) }}"
                                        class="ga-edit-link" title="{{ __('Edit') }}"
                                        aria-label="{{ __('Edit advertisement') }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    {{-- Unlike a product cell, the creative fills the whole
                                         card with its caption over it -- that is how the
                                         storefront renders it, and the board exists to
                                         preview that. --}}
                                    <div class="ga-inner ga-ad-inner">
                                        <img src="{{ $item->thumbnail }}" class="ga-ad-img" alt="">
                                        @if ($item->title || ! $item->status)
                                            <div class="ga-ad-caption">
                                                @if ($item->title)
                                                    <span class="text-truncate d-block">{{ $item->title }}</span>
                                                @endif
                                                @unless ($item->status)
                                                    <span class="ga-ad-off">{{ __('Inactive') }}</span>
                                                @endunless
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @else
                                @php $productNumber++; @endphp
                                <div class="ga-cell">
                                    <span class="ga-num">{{ $productNumber }}</span>
                                    <div class="ga-inner">
                                        <img src="{{ $item->thumbnail }}" class="ga-thumb" alt="">
                                        <div class="ga-meta">
                                            <div class="text-truncate">{{ $item->name }}</div>
                                            <div class="ga-price">{{ showCurrency($item->price ?? 0) }}</div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif

            </div>
        </div>

        @if ($ads->isNotEmpty())
            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">{{ __('Advertisements in this section') }}</h6>
                    <div class="table-responsive">
                        <table class="table border-left-right">
                            <thead>
                                <tr>
                                    <th>{{ __('Banner') }}</th>
                                    <th>{{ __('Title') }}</th>
                                    <th>{{ __('Size') }}</th>
                                    <th class="text-center">{{ __('Status') }}</th>
                                    <th class="text-center">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($ads as $ad)
                                    <tr>
                                        <td><img src="{{ $ad->thumbnail }}" height="54"></td>
                                        <td>{{ $ad->title ?: '—' }}</td>
                                        <td>{{ $ad->column_span }}&times;{{ $ad->row_span }}</td>
                                        <td class="text-center">
                                            @hasPermission('admin.grid-advertisement.toggle')
                                                <a href="{{ route('admin.grid-advertisement.toggle', $ad) }}"
                                                    class="btn btn-sm {{ $ad->status ? 'btn-success' : 'btn-secondary' }}">
                                                    {{ $ad->status ? __('Active') : __('Inactive') }}
                                                </a>
                                            @endhasPermission
                                        </td>
                                        <td class="text-center">
                                            @hasPermission('admin.grid-advertisement.edit')
                                                <a href="{{ route('admin.grid-advertisement.edit', $ad) }}"
                                                    class="btn btn-sm btn-light"><i class="fa fa-edit"></i></a>
                                            @endhasPermission
                                            @hasPermission('admin.grid-advertisement.destroy')
                                                <a href="{{ route('admin.grid-advertisement.destroy', $ad) }}"
                                                    class="btn btn-sm btn-light text-danger"
                                                    onclick="return confirm('{{ __('Delete this advertisement?') }}')">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            @endhasPermission
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const board = document.querySelector('[data-ga-board]');
        if (!board) return;

        const toolbar = document.querySelector('[data-ga-toolbar]');
        const status = document.querySelector('[data-ga-status]');

        document.querySelectorAll('[data-ga-cols-btn]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('[data-ga-cols-btn]').forEach(b => {
                    b.classList.remove('btn-primary'); b.classList.add('btn-light');
                });
                btn.classList.remove('btn-light'); btn.classList.add('btn-primary');
                // Preview only -- the storefront's column count is its own.
                board.style.setProperty('--ga-cols', btn.dataset.gaColsBtn);
            });
        });

        let dirty = false;
        const setDirty = (value, message) => {
            dirty = value;
            toolbar?.classList.toggle('is-dirty', value);
            if (message !== undefined) status.textContent = message;
        };

        // An ad's position is how many product cells precede it, which is
        // exactly what the storefront's merge expects.
        const collect = () => {
            let products = 0;
            const placements = [];
            board.querySelectorAll('.ga-cell').forEach(function (cell) {
                if (cell.classList.contains('ga-ad')) {
                    placements.push({
                        id: Number(cell.dataset.gaAd),
                        position: products,
                        sort_order: placements.length,
                    });
                } else {
                    products++;
                }
            });
            return placements;
        };

        const renumber = () => {
            let n = 0;
            board.querySelectorAll('.ga-cell').forEach(function (cell) {
                if (cell.classList.contains('ga-ad')) return;
                const badge = cell.querySelector('.ga-num');
                if (badge) badge.textContent = ++n;
            });
        };

        // Auto-save: every move persists itself, so there is no save button.
        let saveTimer = null, inFlight = false, pending = false, clearTimer = null;

        const save = () => {
            if (inFlight) { pending = true; return; }

            const placements = collect();
            if (!placements.length) { setDirty(false, ''); return; }

            inFlight = true;
            clearTimeout(clearTimer);
            status.textContent = @json(__('Saving…'));

            fetch(@json(route('admin.grid-advertisement.reorder')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token()),
                },
                body: JSON.stringify({ placements }),
            })
                .then(r => { if (!r.ok) throw new Error('save failed'); return r.json(); })
                .then(() => {
                    setDirty(false, @json(__('Saved')));
                    clearTimer = setTimeout(() => { status.textContent = ''; }, 2000);
                })
                .catch(() => {
                    // Left dirty on purpose: the board no longer matches the
                    // server, and the next move retries the whole list anyway.
                    setDirty(true, @json(__('Could not save — check your connection.')));
                })
                .finally(() => {
                    inFlight = false;
                    if (pending) { pending = false; save(); }
                });
        };

        // Debounced so nudging an ad several cells sends one request.
        const queueSave = () => {
            clearTimeout(saveTimer);
            saveTimer = setTimeout(save, 600);
        };

        let dragging = false;

        // A drag that finishes on the card would otherwise fire a click on the
        // edit link and navigate away, losing the placement.
        board.addEventListener('click', function (event) {
            if (!dragging) return;
            const link = event.target.closest('.ga-edit-link');
            if (!link) return;
            event.preventDefault();
            event.stopPropagation();
        }, true);

        new Sortable(board, {
            animation: 150,
            ghostClass: 'ga-drag-ghost',
            // No `handle`: the whole card is the grab area. The grip icon is
            // kept as an affordance, but an admin can start a drag anywhere on
            // the banner rather than hunting for a 20px corner target.
            // `filter` keeps the edit link clickable.
            filter: '.ga-edit-link',
            preventOnFilter: false,
            // Every cell is sortable: restricting this to ads leaves Sortable
            // nothing to swap an ad against. Products are never persisted --
            // collect() sends ads only.
            draggable: '.ga-cell',
            // Native HTML5 drag mis-measures cells spanning several rows or
            // columns, so the pointer-driven fallback is what places a 2x2 ad
            // where the admin dropped it.
            forceFallback: true,
            fallbackOnBody: true,
            scroll: true,
            bubbleScroll: true,
            onStart: () => { dragging = true; },
            onEnd: function (e) {
                setTimeout(() => { dragging = false; }, 0);
                if (e.oldIndex === e.newIndex) return;
                renumber();
                setDirty(true, @json(__('Saving…')));
                queueSave();
            },
        });

        // Moves save themselves, so the only thing worth warning about is a
        // save still in flight or waiting out its debounce.
        window.addEventListener('beforeunload', function (e) {
            if (dirty || inFlight) { e.preventDefault(); e.returnValue = ''; }
        });

        // A tab hidden mid-debounce would sit on the change until it returned.
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'hidden' && dirty) {
                clearTimeout(saveTimer);
                save();
            }
        });
    });
</script>
@endpush
