@extends('storefront.layout.theme10')

@php
    $pageHeading = isset($activeBrand) && $activeBrand ? $activeBrand->name : __('Véhicules');
@endphp
@section('page-title', $pageHeading . ' - ' . $store->name)

@php
    $brand_logo_url  = rtrim(\App\Models\Utility::get_file('uploads/brand_image/'), '/') . '/';
    $variant_img_url = rtrim(\App\Models\Utility::get_file('uploads/family_image/'), '/') . '/';
    $moto_media_url  = rtrim(\App\Models\Utility::get_file('uploads/moto_details/'), '/') . '/';

    // Gather distinct permits/badges & models for filter dropdowns
    $allPermits = collect();
    foreach ($motos as $m) {
        $md = $m->motoDetail ?? null;
        if ($md && !empty($md->permit_label)) $allPermits->push($md->permit_label);
    }
    $allPermits = $allPermits->unique()->values();

    // Models to show as quick category pills (if activeBrand is selected, show that brand's models; else all models)
    $pillModels = collect();
    foreach ($brands as $b) {
        if (!empty($selectedBrandId) && (string)$b->id !== (string)$selectedBrandId) continue;
        foreach ($b->categories as $c) {
            $c->setRelation('brand', $b);
            $pillModels->push($c);
        }
    }
@endphp

@push('css-page')
<style>
    /* ── MOTORSPORTS MAROC CLEAN CATALOG (IMAGE 3) ── */
    .msm-page { background: #ffffff; padding: 36px 0 80px; }
    .msm-crumb {
        font-size: 12.5px;
        color: #64748b;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .msm-crumb a { color: #64748b; text-decoration: none; }
    .msm-crumb a:hover { color: var(--mn-accent); }
    .msm-kicker {
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.12em;
        color: var(--mn-accent);
        margin-bottom: 6px;
    }
    .msm-title {
        font-size: clamp(2rem, 3.8vw, 3rem);
        font-weight: 900;
        color: #0f172a;
        margin: 0 0 10px;
        letter-spacing: -0.02em;
    }
    .msm-lead {
        font-size: 14.5px;
        color: #64748b;
        max-width: 680px;
        line-height: 1.65;
        margin: 0 0 22px;
    }

    /* Model / Category Pills */
    .msm-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 28px;
    }
    .msm-pill {
        background: #fff;
        color: #1e293b;
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        padding: 7px 15px;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.18s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .msm-pill:hover, .msm-pill.active {
        background: #0f172a;
        border-color: #0f172a;
        color: #fff;
    }

    /* Search + Sort Row */
    .msm-top-controls {
        display: grid;
        grid-template-columns: 1fr 240px;
        gap: 16px;
        margin-bottom: 16px;
    }
    .msm-ctrl-lbl {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 6px;
    }
    .msm-input, .msm-select {
        width: 100%;
        padding: 10px 14px;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        font-size: 13.5px;
        color: #0f172a;
        background: #fff;
        font-family: inherit;
    }
    .msm-input:focus, .msm-select:focus { outline: none; border-color: var(--mn-accent); }

    /* Affiner la recherche Card */
    .msm-filter-panel {
        background: #f4f6f9;
        border: 1px solid #e5e9f0;
        border-radius: 16px;
        padding: 20px 22px;
        margin-bottom: 18px;
    }
    .msm-filter-panel-title {
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 14px;
    }
    .msm-filter-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 14px;
    }
    .msm-filter-foot {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-top: 14px;
        font-size: 12px;
        color: #64748b;
    }
    .msm-reset-link {
        color: var(--mn-accent);
        font-weight: 700;
        text-decoration: underline;
        background: none;
        border: none;
        padding: 0;
        cursor: pointer;
        font-size: 12.5px;
    }

    /* Active Filter Chips */
    .msm-active-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 18px;
        min-height: 8px;
    }
    .msm-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #eff6ff;
        color: #1e40af;
        border: 1px solid #bfdbfe;
        border-radius: 999px;
        padding: 4px 12px;
        font-size: 12px;
        font-weight: 700;
    }
    .msm-chip button {
        background: none; border: none; color: #1e40af; cursor: pointer; font-weight: 800; padding: 0; line-height: 1;
    }

    /* Results Meta Row */
    .msm-results-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 20px;
        font-size: 13px;
        color: #64748b;
    }

    /* 3-Column Motorsports Maroc Cards */
    .msm-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 22px;
    }
    .msm-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        overflow: hidden;
        text-decoration: none;
        color: inherit;
        display: flex;
        flex-direction: column;
        transition: all 0.22s ease;
    }
    .msm-card:hover {
        border-color: var(--mn-accent);
        transform: translateY(-4px);
        box-shadow: 0 18px 36px rgba(15, 23, 42, 0.08);
    }
    .msm-card-img {
        position: relative;
        height: 220px;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 18px;
    }
    .msm-card-img img { max-width: 100%; max-height: 100%; object-fit: contain; transition: transform .28s ease; }
    .msm-card:hover .msm-card-img img { transform: scale(1.06); }
    .msm-card-year {
        position: absolute;
        top: 12px; left: 12px;
        background: #fff;
        color: #0f172a;
        font-size: 11px;
        font-weight: 800;
        padding: 3px 10px;
        border-radius: 999px;
        border: 1px solid #e5e7eb;
    }
    .msm-card-body { padding: 18px 20px 20px; display: flex; flex-direction: column; flex: 1; }
    .msm-card-brand { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; }
    .msm-card-name { font-size: 18.5px; font-weight: 800; color: #0f172a; margin: 4px 0 3px; }
    .msm-card-model { font-size: 13px; color: #64748b; margin-bottom: 12px; }
    .msm-card-swatches { display: flex; gap: 6px; margin-bottom: 14px; }
    .msm-card-swatch { width: 13px; height: 13px; border-radius: 50%; border: 1.5px solid rgba(0,0,0,0.2); }
    .msm-card-foot {
        margin-top: auto;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 13.5px;
    }
    .msm-card-price { font-weight: 800; color: #0f172a; }
    .msm-card-link { font-weight: 700; color: var(--mn-accent); }

    /* Pagination */
    .msm-pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 6px;
        margin-top: 40px;
    }
    .msm-page-btn {
        min-width: 38px;
        height: 38px;
        padding: 0 12px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #1e293b;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: all .18s;
    }
    .msm-page-btn:hover:not(:disabled) { border-color: var(--mn-accent); color: var(--mn-accent); }
    .msm-page-btn.active { background: #0f172a; border-color: #0f172a; color: #fff; }
    .msm-page-btn:disabled { opacity: 0.4; cursor: not-allowed; }

    @media (max-width: 1024px) {
        .msm-filter-grid { grid-template-columns: repeat(2, 1fr); }
        .msm-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 640px) {
        .msm-top-controls, .msm-filter-grid, .msm-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
<main class="msm-page">
    <div class="mn-container">
        <div class="msm-crumb">
            <a href="{{ route('store.slug', $store->slug) }}">{{ __('Accueil') }}</a>
            <span>/</span>
            <a href="{{ route('store.motos', $store->slug) }}">{{ __('Véhicules') }}</a>
            @if (isset($activeBrand) && $activeBrand)
                <span>/</span>
                <span style="color:#0f172a;font-weight:700;">{{ $activeBrand->name }}</span>
            @endif
        </div>

        <div class="msm-kicker">{{ __('LE CATALOGUE') }} {{ strtoupper($store->name) }}</div>
        <h1 class="msm-title" id="msmPageHeading">{{ $pageHeading }}</h1>
        <p class="msm-lead">
            {{ __('Trouvez votre prochain véhicule par marque, modèle et budget. Retrouvez tous nos modèles, leurs photos et fiches techniques détaillées.') }}
        </p>

        {{-- Model Quick Pills (Image 3 -> links straight to Modèle Familles Image 5 OR filters in-place) --}}
        @if ($pillModels->count() > 0)
        <div class="msm-pills" id="msmModelPills">
            @foreach ($pillModels as $pm)
                <a href="{{ route('store.model.view', [$store->slug, $pm->id]) }}"
                   class="msm-pill {{ (string)$selectedModelId === (string)$pm->id ? 'active' : '' }}"
                   data-pill-brand="{{ optional($pm->brand)->id }}">
                    {{ $pm->name }}
                </a>
            @endforeach
        </div>
        @endif

        {{-- Search & Sort Row --}}
        <div class="msm-top-controls">
            <div>
                <label class="msm-ctrl-lbl">{{ __('Rechercher un modèle') }}</label>
                <input type="text" id="msmSearch" class="msm-input" value="{{ $searchQuery }}" placeholder="Ribeiro, C50, SH, Daytona...">
            </div>
            <div>
                <label class="msm-ctrl-lbl">{{ __('Trier par') }}</label>
                <select id="msmSort" class="msm-select">
                    <option value="featured">{{ __('Notre sélection') }}</option>
                    <option value="alpha">{{ __('Marque et modèle') }}</option>
                    <option value="price_asc">{{ __('Prix croissant') }}</option>
                    <option value="price_desc">{{ __('Prix décroissant') }}</option>
                </select>
            </div>
        </div>

        {{-- Affiner la recherche Card (Exact Image 3 Layout) --}}
        <div class="msm-filter-panel">
            <div class="msm-filter-panel-title">{{ __('Affiner la recherche') }}</div>
            <div class="msm-filter-grid">
                <div>
                    <label class="msm-ctrl-lbl">{{ __('Marque') }}</label>
                    <select id="msmBrand" class="msm-select">
                        <option value="">{{ __('Toutes les marques') }}</option>
                        @foreach ($brands as $b)
                            @php $bCnt = $b->categories->sum(fn($c) => $c->variants->count()); @endphp
                            <option value="{{ $b->id }}" data-name="{{ $b->name }}" {{ (string)$selectedBrandId === (string)$b->id ? 'selected' : '' }}>
                                {{ $b->name }} ({{ $bCnt }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="msm-ctrl-lbl">{{ __('Modèle') }}</label>
                    <select id="msmModel" class="msm-select">
                        <option value="">{{ __('Tous les modèles') }}</option>
                        @foreach ($brands as $b)
                            @foreach ($b->categories as $c)
                                <option value="{{ $c->id }}" data-brand="{{ $b->id }}" data-name="{{ $c->name }}" {{ (string)$selectedModelId === (string)$c->id ? 'selected' : '' }}>
                                    {{ $c->name }} ({{ $c->variants->count() }})
                                </option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="msm-ctrl-lbl">{{ __('Permis / Catégorie') }}</label>
                    <select id="msmPermit" class="msm-select">
                        <option value="">{{ __('Tous les types') }}</option>
                        @foreach ($allPermits as $perm)
                            <option value="{{ strtolower($perm) }}">{{ $perm }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="msm-ctrl-lbl">{{ __('Disponibilité') }}</label>
                    <select id="msmStock" class="msm-select">
                        <option value="">{{ __('Tous les véhicules') }}</option>
                        <option value="instock">{{ __('En stock uniquement') }}</option>
                    </select>
                </div>
                <div>
                    <label class="msm-ctrl-lbl">{{ __('Budget maximum (DH)') }}</label>
                    <input type="number" id="msmBudget" class="msm-input" placeholder="{{ __('Sans limite') }}" min="0" step="500">
                </div>
            </div>
            <div class="msm-filter-foot">
                <button type="button" id="msmResetBtn" class="msm-reset-link">{{ __('Réinitialiser les filtres') }}</button>
                <span>{{ __('Le budget s\'applique aux tarifs renseignés en dirhams.') }}</span>
            </div>
        </div>

        {{-- Active Filter Chips --}}
        <div class="msm-active-chips" id="msmActiveChips"></div>

        {{-- Results Count Bar --}}
        <div class="msm-results-bar">
            <div id="msmResultsText"></div>
            <div>{{ __('Photos et fiches détaillées') }}</div>
        </div>

        {{-- Vehicles 3-Column Grid --}}
        <div class="msm-grid" id="msmGrid">
            @foreach ($motos as $idx => $moto)
                @php
                    $d = $moto->motoDetail ?? null;
                    $cat = $moto->category;
                    $brand = $cat ? $cat->brand : null;
                    $thumb = ($d && !empty($d->hero_image)) ? ($moto_media_url . $d->hero_image) : (!empty($moto->image) ? $variant_img_url . $moto->image : null);
                    $numPrice = (float) ($moto->price ?: ($d && !empty($d->display_price) ? preg_replace('/[^0-9.]/', '', str_replace(',', '.', $d->display_price)) : 0));
                    $priceTxt = ($d && !empty($d->display_price))
                        ? $d->display_price
                        : ($numPrice > 0 ? 'À partir de ' . number_format($numPrice, 0, ',', '.') . ' DH' : __('Prix sur demande'));
                    $availQty = $moto->available_quantity;
                    $searchTxt = strtolower(trim(($brand->name ?? '') . ' ' . ($cat->name ?? '') . ' ' . $moto->name . ' ' . ($d->cylindree ?? '') . ' ' . ($d->permit_label ?? '')));
                @endphp
                <a href="{{ route('store.moto.detail', [$store->slug, $moto->id]) }}"
                   class="msm-card"
                   data-idx="{{ $idx }}"
                   data-brand="{{ $brand->id ?? '' }}"
                   data-brand-name="{{ $brand->name ?? '' }}"
                   data-model="{{ $cat->id ?? '' }}"
                   data-model-name="{{ $cat->name ?? '' }}"
                   data-name="{{ strtolower($moto->name) }}"
                   data-permit="{{ strtolower($d->permit_label ?? '') }}"
                   data-stock="{{ $availQty > 0 ? '1' : '0' }}"
                   data-price="{{ $numPrice }}"
                   data-search="{{ $searchTxt }}">
                    <div class="msm-card-img">
                        <span class="msm-card-year">{{ ($d && !empty($d->badge_label)) ? $d->badge_label : date('Y') }}</span>
                        @if ($thumb)
                            <img src="{{ $thumb }}" alt="{{ $moto->name }}">
                        @else
                            <i class="fas fa-motorcycle" style="font-size: 56px; color: #cbd5e1;"></i>
                        @endif
                    </div>
                    <div class="msm-card-body">
                        <div class="msm-card-brand">{{ $brand->name ?? $store->name }}</div>
                        <div class="msm-card-name">{{ $moto->name }}</div>
                        <div class="msm-card-model">{{ $cat->name ?? '' }}@if($d && !empty($d->cylindree)) • {{ $d->cylindree }}@endif</div>
                        @if ($d && !empty($d->colors) && is_array($d->colors))
                            <div class="msm-card-swatches">
                                @foreach ($d->colors as $col)
                                    <span class="msm-card-swatch" style="background: {{ $col['hex'] ?? '#111' }};" title="{{ $col['name'] ?? '' }}"></span>
                                @endforeach
                            </div>
                        @endif
                        <div class="msm-card-foot">
                            <span class="msm-card-price">{{ $priceTxt }}</span>
                            <span class="msm-card-link">{{ __('Découvrir') }} →</span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        <div id="msmEmpty" style="display:none;text-align:center;padding:64px 20px;color:#64748b;">
            <i class="fas fa-search" style="font-size:36px;opacity:0.35;margin-bottom:12px;"></i>
            <p style="margin:0;font-size:15px;">{{ __('Aucun véhicule ne correspond à vos critères.') }}</p>
        </div>

        <div class="msm-pagination" id="msmPagination"></div>
    </div>
</main>

<script>
(function() {
    const grid       = document.getElementById('msmGrid');
    const allCards   = Array.from(grid.querySelectorAll('.msm-card'));
    const brandSel   = document.getElementById('msmBrand');
    const modelSel   = document.getElementById('msmModel');
    const permitSel  = document.getElementById('msmPermit');
    const stockSel   = document.getElementById('msmStock');
    const budgetInp  = document.getElementById('msmBudget');
    const searchInp  = document.getElementById('msmSearch');
    const sortSel    = document.getElementById('msmSort');
    const chipsWrap  = document.getElementById('msmActiveChips');
    const resultsTxt = document.getElementById('msmResultsText');
    const pagWrap    = document.getElementById('msmPagination');
    const emptyEl    = document.getElementById('msmEmpty');
    const headingEl  = document.getElementById('msmPageHeading');

    const perPage = 12;
    let currentPage = 1;
    let matchedCards = [];

    function syncModelDropdown() {
        const b = brandSel.value;
        Array.from(modelSel.options).forEach((opt, i) => {
            if (i === 0) return;
            const ok = !b || opt.dataset.brand === b;
            opt.style.display = ok ? '' : 'none';
            if (!ok && opt.selected) modelSel.value = '';
        });
        document.querySelectorAll('#msmModelPills .msm-pill').forEach(p => {
            p.style.display = (!b || p.dataset.pillBrand === b) ? 'inline-flex' : 'none';
        });
    }

    function renderChips() {
        const chips = [];
        if (brandSel.value) {
            const lbl = brandSel.options[brandSel.selectedIndex]?.dataset.name || '';
            chips.push({ label: lbl, clear: () => { brandSel.value = ''; syncModelDropdown(); applyAll(); } });
            headingEl.textContent = lbl;
        } else {
            headingEl.textContent = '{{ __("Véhicules") }}';
        }
        if (modelSel.value) {
            const lbl = modelSel.options[modelSel.selectedIndex]?.dataset.name || '';
            chips.push({ label: lbl, clear: () => { modelSel.value = ''; applyAll(); } });
        }
        if (permitSel.value) {
            chips.push({ label: permitSel.options[permitSel.selectedIndex].text, clear: () => { permitSel.value = ''; applyAll(); } });
        }
        if (stockSel.value === 'instock') {
            chips.push({ label: '{{ __("En stock") }}', clear: () => { stockSel.value = ''; applyAll(); } });
        }
        if (budgetInp.value) {
            chips.push({ label: `≤ ${Number(budgetInp.value).toLocaleString('fr-FR')} DH`, clear: () => { budgetInp.value = ''; applyAll(); } });
        }
        chipsWrap.innerHTML = '';
        chips.forEach(c => {
            const span = document.createElement('span');
            span.className = 'msm-chip';
            span.innerHTML = `${c.label} <button type="button">&times;</button>`;
            span.querySelector('button').addEventListener('click', c.clear);
            chipsWrap.appendChild(span);
        });
    }

    function renderPage() {
        allCards.forEach(c => { c.style.display = 'none'; });
        const total = matchedCards.length;
        const totalPages = Math.max(1, Math.ceil(total / perPage));
        if (currentPage > totalPages) currentPage = totalPages;

        const start = (currentPage - 1) * perPage;
        const end   = start + perPage;
        matchedCards.slice(start, end).forEach(c => {
            grid.appendChild(c);
            c.style.display = 'flex';
        });

        if (total === 0) {
            resultsTxt.textContent = '0 {{ __("véhicule") }}';
            emptyEl.style.display = 'block';
            pagWrap.innerHTML = '';
            return;
        }
        emptyEl.style.display = 'none';
        resultsTxt.textContent = `${start + 1}–${Math.min(end, total)} {{ __("sur") }} ${total} {{ __("véhicules") }}`;

        if (totalPages <= 1) { pagWrap.innerHTML = ''; return; }
        let html = `<button class="msm-page-btn" data-p="${currentPage - 1}" ${currentPage <= 1 ? 'disabled' : ''}>←</button>`;
        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || Math.abs(p - currentPage) <= 1) {
                html += `<button class="msm-page-btn ${p === currentPage ? 'active' : ''}" data-p="${p}">${p}</button>`;
            } else if (Math.abs(p - currentPage) === 2) {
                html += `<span style="padding:0 4px;color:#94a3b8;">…</span>`;
            }
        }
        html += `<button class="msm-page-btn" data-p="${currentPage + 1}" ${currentPage >= totalPages ? 'disabled' : ''}>→</button>`;
        pagWrap.innerHTML = html;
        pagWrap.querySelectorAll('.msm-page-btn[data-p]').forEach(btn => {
            btn.addEventListener('click', () => {
                const target = parseInt(btn.dataset.p, 10);
                if (target >= 1 && target <= totalPages) {
                    currentPage = target;
                    renderPage();
                    window.scrollTo({ top: 240, behavior: 'smooth' });
                }
            });
        });
    }

    function applyAll() {
        const b = brandSel.value;
        const m = modelSel.value;
        const perm = permitSel.value;
        const st = stockSel.value;
        const maxB = parseFloat(budgetInp.value) || 0;
        const q = (searchInp.value || '').trim().toLowerCase();
        const sort = sortSel.value;

        matchedCards = allCards.filter(card => {
            if (b && card.dataset.brand !== b) return false;
            if (m && card.dataset.model !== m) return false;
            if (perm && card.dataset.permit !== perm) return false;
            if (st === 'instock' && card.dataset.stock !== '1') return false;
            const p = parseFloat(card.dataset.price || '0');
            if (maxB > 0 && (p <= 0 || p > maxB)) return false;
            if (q && !(card.dataset.search || '').includes(q)) return false;
            return true;
        });

        matchedCards.sort((a, bCard) => {
            if (sort === 'alpha') {
                return (a.dataset.brandName + a.dataset.name).localeCompare(bCard.dataset.brandName + bCard.dataset.name);
            }
            if (sort === 'price_asc') {
                const pa = parseFloat(a.dataset.price) || 999999999;
                const pb = parseFloat(bCard.dataset.price) || 999999999;
                return pa - pb;
            }
            if (sort === 'price_desc') {
                return (parseFloat(bCard.dataset.price) || 0) - (parseFloat(a.dataset.price) || 0);
            }
            return parseInt(a.dataset.idx, 10) - parseInt(bCard.dataset.idx, 10);
        });

        currentPage = 1;
        renderChips();
        renderPage();
    }

    brandSel.addEventListener('change', () => { syncModelDropdown(); applyAll(); });
    [modelSel, permitSel, stockSel, sortSel].forEach(el => el.addEventListener('change', applyAll));
    [searchInp, budgetInp].forEach(el => el.addEventListener('input', applyAll));
    document.getElementById('msmResetBtn').addEventListener('click', () => {
        brandSel.value = '';
        modelSel.value = '';
        permitSel.value = '';
        stockSel.value = '';
        budgetInp.value = '';
        searchInp.value = '';
        sortSel.value = 'featured';
        syncModelDropdown();
        applyAll();
    });

    syncModelDropdown();
    applyAll();
})();
</script>
@endsection
