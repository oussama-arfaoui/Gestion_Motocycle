@extends('storefront.layout.theme10')

@php
    $pageHeading = isset($activeBrand) && $activeBrand ? $activeBrand->name : __('Véhicules');
@endphp
@section('page-title', $pageHeading . ' - ' . $store->name)

@php
    $brand_logo_url  = rtrim(\App\Models\Utility::get_file('uploads/brand_image/'), '/') . '/';
    $cat_img_url     = rtrim(\App\Models\Utility::get_file('uploads/category_image/'), '/') . '/';
    $variant_img_url = rtrim(\App\Models\Utility::get_file('uploads/family_image/'), '/') . '/';
    $moto_media_url  = rtrim(\App\Models\Utility::get_file('uploads/moto_details/'), '/') . '/';

    // Distinct permits for filter dropdown
    $allPermits = collect();
    foreach ($motos as $m) {
        $md = $m->motoDetail ?? null;
        if ($md && !empty($md->permit_label)) $allPermits->push($md->permit_label);
    }
    $allPermits = $allPermits->unique()->values();

    // All models across all brands with representative photo from their first family (for Image 2 "La Gamme" visual filter cards)
    $allPillModels = collect();
    foreach ($brands as $b) {
        foreach ($b->categories as $c) {
            $c->setRelation('brand', $b);
            $repImg = !empty($c->categorie_img) ? ($cat_img_url . $c->categorie_img) : null;
            if (!$repImg) {
                foreach ($c->variants as $v) {
                    $vd = $v->motoDetail ?? null;
                    if ($vd && !empty($vd->hero_image)) { $repImg = $moto_media_url . $vd->hero_image; break; }
                    if (!empty($v->image)) { $repImg = $variant_img_url . $v->image; break; }
                }
            }
            $c->rep_image = $repImg ?: asset('assets/storefront/category-2.jpeg');
            $allPillModels->push($c);
        }
    }
@endphp

@push('css-page')
<style>
    /* ── CATALOG PAGE WRAPPER ── */
    .msm-page { background: #ffffff; padding: 36px 0 84px; }
    .msm-crumb {
        font-size: 12.5px;
        color: #64748b;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .msm-crumb a { color: #64748b; text-decoration: none; }
    .msm-crumb a:hover { color: var(--mn-accent); }
    .msm-kicker {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.14em;
        color: var(--mn-accent);
        margin-bottom: 6px;
    }
    .msm-kicker::before { content: ''; width: 22px; height: 2px; background: var(--mn-accent); }
    .msm-title {
        font-family: 'Barlow Condensed', sans-serif;
        font-size: clamp(2.2rem, 4.2vw, 3.4rem);
        font-weight: 900;
        text-transform: uppercase;
        color: #0a0b0d;
        margin: 0 0 8px;
        letter-spacing: 0.02em;
    }
    .msm-title span { color: var(--mn-accent); }
    .msm-lead {
        font-size: 14.5px;
        color: #64748b;
        max-width: 680px;
        line-height: 1.65;
        margin: 0 0 24px;
    }

    /* ── IMAGE 2 DESIGN FOR .msm-pills ("LA GAMME" VISUAL MODÈLE FILTER CARDS) ── */
    .msm-pills {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(156px, 1fr));
        gap: 12px;
        margin-bottom: 30px;
    }
    .msm-pill {
        position: relative;
        height: 185px;
        background: linear-gradient(155deg, #1f2430 0%, #0a0b0d 100%);
        color: #fff;
        border: 2.5px solid transparent;
        padding: 14px;
        text-align: left;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        overflow: hidden;
        clip-path: polygon(0 0, 100% 0, 100% calc(100% - 14px), calc(100% - 14px) 100%, 0 100%);
        transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    }
    .msm-pill img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.35s ease;
        z-index: 0;
    }
    .msm-pill::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(10,11,13,0.12) 20%, rgba(10,11,13,0.9) 100%);
        z-index: 1;
        transition: background 0.22s ease;
    }
    .msm-pill:hover {
        transform: translateY(-5px);
        box-shadow: 0 16px 32px rgba(10, 11, 13, 0.22);
    }
    .msm-pill:hover img { transform: scale(1.08); }
    .msm-pill.active {
        transform: translateY(-5px);
        box-shadow: 0 16px 34px rgba(255, 90, 0, 0.32);
    }
    .msm-pill.active::before {
        content: '';
        position: absolute;
        inset: 0;
        border: 3px solid var(--mn-accent);
        z-index: 3;
        pointer-events: none;
    }
    .msm-pill.active::after {
        background: linear-gradient(180deg, rgba(255,90,0,0.12) 15%, rgba(10,11,13,0.92) 100%);
    }
    .msm-pill-content {
        position: relative;
        z-index: 2;
    }
    .msm-pill-count {
        display: inline-block;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        color: var(--mn-accent);
        margin-bottom: 2px;
    }
    .msm-pill-name {
        font-family: 'Barlow Condensed', sans-serif;
        font-size: 21px;
        font-weight: 900;
        text-transform: uppercase;
        color: #fff;
        line-height: 1.05;
        letter-spacing: 0.03em;
    }
    .msm-pill-all {
        background: linear-gradient(145deg, #111827 0%, #ff5a00 165%);
    }

    /* ── SEARCH + SORT + AFFINER LA RECHERCHE ── */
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
        margin-bottom: 16px;
        min-height: 8px;
    }
    .msm-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fff7ed;
        color: #c2410c;
        border: 1px solid #fed7aa;
        border-radius: 999px;
        padding: 4px 12px;
        font-size: 12px;
        font-weight: 700;
    }
    .msm-chip button {
        background: none; border: none; color: #c2410c; cursor: pointer; font-weight: 800; padding: 0; line-height: 1;
    }

    .msm-results-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 24px;
        padding-bottom: 12px;
        border-bottom: 1px solid #eef0f4;
        font-size: 13px;
        color: #64748b;
    }

    /* ── IMAGE 3 STUDIO FAMILLE MOTO CARDS (QJMOTOR SRK STYLE) ── */
    .msm-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 36px 28px;
    }
    .msm-card {
        background: #fff;
        border: 1.5px solid transparent;
        border-radius: 12px;
        padding: 16px 18px 20px;
        text-decoration: none;
        color: inherit;
        display: flex;
        flex-direction: column;
        transition: all 0.22s ease;
    }
    .msm-card:hover {
        border-color: var(--mn-accent);
        transform: translateY(-5px);
        box-shadow: 0 20px 42px rgba(10, 11, 13, 0.09);
    }
    .msm-card-img {
        position: relative;
        height: 225px;
        background: radial-gradient(ellipse at center, #f8fafc 0%, #ffffff 74%);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 12px;
        margin-bottom: 14px;
    }
    .msm-card-img img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        transition: transform .28s ease;
    }
    .msm-card:hover .msm-card-img img { transform: scale(1.07); }
    .msm-card-brand {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #64748b;
        margin-bottom: 2px;
    }
    .msm-card-name {
        font-family: 'Barlow Condensed', sans-serif;
        font-size: 26px;
        font-weight: 900;
        text-transform: uppercase;
        color: #0a0b0d;
        margin: 0 0 10px;
        line-height: 1.08;
    }
    .msm-card-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 10px;
    }
    .msm-badge-solid {
        background: var(--mn-accent);
        color: #fff;
        font-size: 11.5px;
        font-weight: 800;
        padding: 4px 12px;
        border-radius: 999px;
    }
    .msm-badge-outline {
        background: #fff;
        color: var(--mn-accent);
        border: 1.5px solid rgba(255, 90, 0, 0.55);
        font-size: 11.5px;
        font-weight: 800;
        padding: 3px 11px;
        border-radius: 999px;
    }
    .msm-card-bottom {
        margin-top: auto;
        padding-top: 8px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .msm-card-swatches { display: flex; gap: 7px; align-items: center; }
    .msm-card-swatch { width: 16px; height: 16px; border-radius: 50%; border: 1.5px solid rgba(0,0,0,0.22); }
    .msm-card-price { font-size: 13.5px; font-weight: 800; color: #0f172a; }

    /* Pagination */
    .msm-pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 6px;
        margin-top: 44px;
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
        .msm-pills { grid-template-columns: repeat(2, 1fr); }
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

        <div class="msm-kicker">{{ __('LA GAMME') }} • {{ strtoupper($store->name) }}</div>
        <h1 class="msm-title" id="msmPageHeading">{{ $pageHeading }}</h1>
        <p class="msm-lead">
            {{ __('Choisissez un modèle ci-dessous pour filtrer instantanément les familles disponibles, puis cliquez sur une moto pour consulter sa fiche complète.') }}
        </p>

        {{-- ── IMAGE 2 STYLE: .msm-pills AS VISUAL "LA GAMME" MODÈLE FILTER CARDS ── --}}
        @if ($allPillModels->count() > 0)
        <div class="msm-pills" id="msmModelPills">
            <button type="button"
                    class="msm-pill msm-pill-all {{ empty($selectedModelId) ? 'active' : '' }}"
                    data-pill-model=""
                    data-pill-brand="all">
                <div class="msm-pill-content">
                    <div class="msm-pill-count" style="color:rgba(255,255,255,0.8);">{{ __('TOUTE LA GAMME') }}</div>
                    <div class="msm-pill-name">{{ __('TOUS LES MODÈLES') }}</div>
                </div>
            </button>

            @foreach ($allPillModels as $pm)
                <button type="button"
                        class="msm-pill {{ (string)$selectedModelId === (string)$pm->id ? 'active' : '' }}"
                        data-pill-model="{{ $pm->id }}"
                        data-pill-brand="{{ optional($pm->brand)->id }}">
                    @if ($pm->rep_image)
                        <img src="{{ $pm->rep_image }}" alt="{{ $pm->name }}">
                    @endif
                    <div class="msm-pill-content">
                        <div class="msm-pill-count">{{ optional($pm->brand)->name }} • {{ $pm->variants->count() }}</div>
                        <div class="msm-pill-name">{{ $pm->name }}</div>
                    </div>
                </button>
            @endforeach
        </div>
        @endif

        {{-- Search & Sort Row --}}
        <div class="msm-top-controls">
            <div>
                <label class="msm-ctrl-lbl">{{ __('Rechercher un modèle ou une famille') }}</label>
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

        {{-- Affiner la recherche Card --}}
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

        {{-- ── IMAGE 3 STYLE: FAMILLE MOTO CARDS (QJMOTOR SRK STUDIO DESIGN) ── --}}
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
                        : ($numPrice > 0 ? number_format($numPrice, 0, ',', ' ') . ' DH' : __('Prix sur demande'));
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
                        @if ($thumb)
                            <img src="{{ $thumb }}" alt="{{ $moto->name }}">
                        @else
                            <i class="fas fa-motorcycle" style="font-size: 68px; color: #d1d5db;"></i>
                        @endif
                    </div>
                    <div class="msm-card-brand">{{ $brand->name ?? $store->name }}</div>
                    <h3 class="msm-card-name">{{ $moto->name }}</h3>
                    <div class="msm-card-pills">
                        @if ($cat)
                            <span class="msm-badge-solid">{{ $cat->name }}</span>
                        @endif
                        @if ($d && !empty($d->permit_label))
                            <span class="msm-badge-outline">{{ $d->permit_label }}</span>
                        @elseif ($availQty > 0)
                            <span class="msm-badge-outline">{{ __('En stock') }} ({{ $availQty }})</span>
                        @endif
                        @if ($d && !empty($d->cylindree))
                            <span class="msm-badge-outline">{{ strtoupper($d->cylindree) }}</span>
                        @endif
                    </div>
                    <div class="msm-card-bottom">
                        <div class="msm-card-swatches">
                            @if ($d && !empty($d->colors) && is_array($d->colors))
                                @foreach ($d->colors as $col)
                                    <span class="msm-card-swatch" style="background: {{ $col['hex'] ?? '#111' }};" title="{{ $col['name'] ?? '' }}"></span>
                                @endforeach
                            @endif
                        </div>
                        <span class="msm-card-price">{{ $priceTxt }}</span>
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
    const modelPills = Array.from(document.querySelectorAll('#msmModelPills .msm-pill'));

    const perPage = 12;
    let currentPage = 1;
    let matchedCards = [];

    function syncModelDropdownAndPills() {
        const b = brandSel.value;
        Array.from(modelSel.options).forEach((opt, i) => {
            if (i === 0) return;
            const ok = !b || opt.dataset.brand === b;
            opt.style.display = ok ? '' : 'none';
            if (!ok && opt.selected) modelSel.value = '';
        });

        modelPills.forEach(pill => {
            const pb = pill.dataset.pillBrand;
            if (pb === 'all') {
                pill.style.display = 'flex';
            } else {
                pill.style.display = (!b || pb === b) ? 'flex' : 'none';
            }
        });
        highlightActivePill();
    }

    function highlightActivePill() {
        const activeModel = modelSel.value;
        modelPills.forEach(pill => {
            pill.classList.toggle('active', pill.dataset.pillModel === activeModel);
        });
    }

    // Clicking a visual "La Gamme" Modèle card filters Familles live!
    modelPills.forEach(pill => {
        pill.addEventListener('click', function() {
            const targetModel = this.dataset.pillModel;
            if (targetModel === '') {
                modelSel.value = '';
            } else if (modelSel.value === targetModel) {
                // Toggle off if already selected
                modelSel.value = '';
            } else {
                modelSel.value = targetModel;
            }
            highlightActivePill();
            applyAll();
            const resBar = document.querySelector('.msm-results-bar');
            if (resBar && targetModel !== '') {
                resBar.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    });

    function renderChips() {
        const chips = [];
        if (brandSel.value) {
            const lbl = brandSel.options[brandSel.selectedIndex]?.dataset.name || '';
            chips.push({ label: lbl, clear: () => { brandSel.value = ''; syncModelDropdownAndPills(); applyAll(); } });
            headingEl.textContent = lbl;
        } else {
            headingEl.textContent = '{{ __("Véhicules") }}';
        }
        if (modelSel.value) {
            const lbl = modelSel.options[modelSel.selectedIndex]?.dataset.name || '';
            chips.push({ label: lbl, clear: () => { modelSel.value = ''; highlightActivePill(); applyAll(); } });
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
                    window.scrollTo({ top: 340, behavior: 'smooth' });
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
        highlightActivePill();
        renderChips();
        renderPage();
    }

    brandSel.addEventListener('change', () => { syncModelDropdownAndPills(); applyAll(); });
    modelSel.addEventListener('change', () => { highlightActivePill(); applyAll(); });
    [permitSel, stockSel, sortSel].forEach(el => el.addEventListener('change', applyAll));
    [searchInp, budgetInp].forEach(el => el.addEventListener('input', applyAll));
    document.getElementById('msmResetBtn').addEventListener('click', () => {
        brandSel.value = '';
        modelSel.value = '';
        permitSel.value = '';
        stockSel.value = '';
        budgetInp.value = '';
        searchInp.value = '';
        sortSel.value = 'featured';
        syncModelDropdownAndPills();
        applyAll();
    });

    syncModelDropdownAndPills();
    applyAll();
})();
</script>
@endsection
