@extends('storefront.layout.theme10')

@section('page-title', $variant->name . ' - ' . $store->name)

@php
    $moto_media_url  = rtrim(\App\Models\Utility::get_file('uploads/moto_details/'), '/') . '/';
    $variant_img_url = rtrim(\App\Models\Utility::get_file('uploads/family_image/'), '/') . '/';
    $d = $detail;

    // Build photo gallery list (Hero + gallery + family image fallback)
    $allImages = [];
    if ($d && !empty($d->hero_image)) {
        $allImages[] = $moto_media_url . $d->hero_image;
    }
    if ($d && !empty($d->gallery_images) && is_array($d->gallery_images)) {
        foreach ($d->gallery_images as $gi) {
            if ($gi) $allImages[] = $moto_media_url . $gi;
        }
    }
    if (empty($allImages) && !empty($variant->image)) {
        $allImages[] = $variant_img_url . $variant->image;
    }
    $mainPhoto = $allImages[0] ?? null;

    // Display price & numeric price for financing simulator
    $displayPrice = ($d && !empty($d->display_price))
        ? $d->display_price
        : ($variant->price > 0 ? number_format($variant->price, 0, ',', ' ') . ' MAD' : __('Sur demande'));
    $numericPrice = (float) ($variant->price ?: preg_replace('/[^0-9.]/', '', str_replace(',', '.', (string)$displayPrice)));

    // Key 4 metrics
    $keySpecs = [
        ['val' => ($d && !empty($d->cylindree)) ? $d->cylindree : '—', 'lbl' => __('Cylindrée')],
        ['val' => ($d && !empty($d->puissance)) ? $d->puissance : '—', 'lbl' => __('Puissance')],
        ['val' => ($d && !empty($d->couple))    ? $d->couple    : '—', 'lbl' => __('Couple')],
        ['val' => ($d && !empty($d->poids))     ? $d->poids     : '—', 'lbl' => __('Poids')],
    ];
    $hasAnyKeySpec = collect($keySpecs)->contains(fn($s) => $s['val'] !== '—');

    // Highlights
    $highlights = ($d && !empty($d->highlights) && is_array($d->highlights)) ? $d->highlights : [];
    $colors     = ($d && !empty($d->colors) && is_array($d->colors)) ? $d->colors : [];

    // Film / Video
    $filmMp4   = ($d && !empty($d->video_file)) ? ($moto_media_url . $d->video_file) : '';
    $filmEmbed = '';
    if ($d && !empty($d->video_url)) {
        $vu = $d->video_url;
        if (preg_match('/\.(mp4|webm|ogg)(\?|$)/i', $vu)) {
            $filmMp4 = $vu;
        } elseif (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([\w-]+)~', $vu, $ym)) {
            $filmEmbed = 'https://www.youtube.com/embed/' . $ym[1];
        } elseif (preg_match('~vimeo\.com/(\d+)~', $vu, $vm)) {
            $filmEmbed = 'https://player.vimeo.com/video/' . $vm[1];
        }
    }
    $hasFilm = !empty($filmMp4) || !empty($filmEmbed);

    // Detail sections ("Dans le détail" — 01/06..06/06)
    $detailSections = [];
    if ($d && !empty($d->detail_sections) && is_array($d->detail_sections)) {
        foreach ($d->detail_sections as $sec) {
            if (!empty($sec['title']) && (!empty($sec['description']) || !empty($sec['image']))) {
                $detailSections[] = $sec;
            }
        }
    }

    // Technical Specifications ("Fiche technique")
    $specCatMeta = [
        'moteur'       => __('Moteur'),
        'partie_cycle' => __('Partie-cycle'),
        'dimensions'   => __('Dimensions'),
        'equipements'  => __('Équipements'),
    ];
    $specsGrouped = [];
    $totalSpecsCount = 0;
    if ($d && !empty($d->specs) && is_array($d->specs)) {
        foreach ($specCatMeta as $catKey => $catLabel) {
            $rows = [];
            foreach (($d->specs[$catKey] ?? []) as $row) {
                if (!empty($row['label']) && trim((string)($row['value'] ?? '')) !== '') {
                    $rows[] = $row;
                    $totalSpecsCount++;
                }
            }
            if (!empty($rows)) {
                $specsGrouped[$catKey] = ['label' => $catLabel, 'rows' => $rows];
            }
        }
    }

    $manualPdfUrl = ($d && !empty($d->manual_pdf)) ? ($moto_media_url . $d->manual_pdf) : '';
    $showFinancing = $d && $d->enable_financing;
    $t10Flat = Utility::demoStoreThemeSetting($store->id, $store->theme_dir ?: 'theme10');
    $waDigits = preg_replace('/[^0-9]/', '', $t10Flat['store_whatsapp'] ?? ($store->whatsapp_number ?? '+212664351312')) ?: '212664351312';
@endphp

@push('css-page')
<style>
    /* ── HERO SPLIT (QJMOTOR Screenshot 5) ── */
    .md-hero {
        background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
        padding: 36px 0 48px;
        border-bottom: 1px solid #e5e7eb;
    }
    .md-breadcrumb {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--mn-muted);
        margin-bottom: 24px;
    }
    .md-breadcrumb a { color: var(--mn-muted); text-decoration: none; }
    .md-breadcrumb a:hover { color: var(--mn-accent); }
    .md-hero-grid {
        display: grid;
        grid-template-columns: 1fr 1.35fr;
        gap: 40px;
        align-items: center;
    }
    .md-hero-title {
        font-size: clamp(2.4rem, 4.5vw, 3.8rem);
        font-weight: 900;
        margin: 8px 0 12px;
        color: var(--mn-black);
    }
    .md-price-big {
        font-family: 'Barlow Condensed', sans-serif;
        font-size: 2.3rem;
        font-weight: 900;
        color: var(--mn-accent);
        margin: 12px 0 20px;
    }
    .md-gallery-stage {
        background: #fff;
        border-radius: 14px;
        border: 1px solid #eef0f4;
        padding: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 360px;
        box-shadow: 0 16px 40px rgba(10, 11, 13, 0.06);
    }
    .md-gallery-stage img {
        max-width: 100%;
        max-height: 390px;
        object-fit: contain;
    }
    .md-thumbs {
        display: flex;
        gap: 10px;
        margin-top: 14px;
        overflow-x: auto;
        padding-bottom: 4px;
    }
    .md-thumb-btn {
        width: 78px;
        height: 58px;
        border-radius: 8px;
        border: 2px solid #e5e7eb;
        background: #fff;
        padding: 4px;
        cursor: pointer;
        flex-shrink: 0;
        transition: border-color 0.18s;
    }
    .md-thumb-btn.active, .md-thumb-btn:hover { border-color: var(--mn-accent); }
    .md-thumb-btn img { width: 100%; height: 100%; object-fit: cover; border-radius: 4px; }

    /* ── STICKY SECTION ANCHOR NAV ── */
    .md-subnav {
        position: sticky;
        top: 74px;
        z-index: 1010;
        background: #fff;
        border-bottom: 1px solid #e5e7eb;
        box-shadow: 0 4px 14px rgba(0,0,0,0.04);
    }
    .md-subnav-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        min-height: 54px;
        overflow-x: auto;
    }
    .md-subnav-links {
        display: flex;
        gap: 24px;
        align-items: center;
        white-space: nowrap;
    }
    .md-subnav-links a {
        color: #374151;
        text-decoration: none;
        font-size: 12.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        padding: 16px 0;
        border-bottom: 2.5px solid transparent;
        transition: all 0.18s;
    }
    .md-subnav-links a:hover, .md-subnav-links a.active {
        color: var(--mn-accent);
        border-bottom-color: var(--mn-accent);
    }

    /* ── 4-METRIC BLACK BAR ── */
    .md-metrics-bar {
        background: var(--mn-black);
        color: #fff;
        padding: 36px 0;
    }
    .md-metrics-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 24px;
    }
    .md-metric-box {
        border-left: 2px solid rgba(255,90,0,0.65);
        padding-left: 18px;
    }
    .md-metric-val {
        font-family: 'Barlow Condensed', sans-serif;
        font-size: clamp(1.7rem, 2.8vw, 2.5rem);
        font-weight: 900;
        color: #fff;
        line-height: 1.1;
    }
    .md-metric-lbl {
        font-size: 12px;
        color: rgba(255,255,255,0.6);
        text-transform: uppercase;
        letter-spacing: 0.07em;
        margin-top: 4px;
    }

    /* ── PRESENTATION SECTION ── */
    .md-sec { padding: 76px 0; }
    .md-pres-grid {
        display: grid;
        grid-template-columns: 1fr 1.2fr;
        gap: 48px;
        align-items: start;
    }
    .md-highlights-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-top: 32px;
    }
    .md-hl-chip {
        display: flex;
        align-items: center;
        gap: 10px;
        background: var(--mn-light);
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        padding: 12px 14px;
        font-size: 13px;
        font-weight: 600;
        color: var(--mn-black);
    }
    .md-hl-chip i { color: var(--mn-accent); flex-shrink: 0; }

    /* ── FINANCEMENT LOA ── */
    .md-fin-sec {
        background: var(--mn-light);
        padding: 64px 0;
        border-top: 1px solid #e5e7eb;
        border-bottom: 1px solid #e5e7eb;
    }
    .md-fin-card {
        background: #fff;
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        padding: 36px 40px;
        display: grid;
        grid-template-columns: 1.2fr 1fr;
        gap: 36px;
        align-items: center;
        box-shadow: 0 12px 30px rgba(0,0,0,0.05);
    }
    .md-fin-price {
        font-family: 'Barlow Condensed', sans-serif;
        font-size: 3rem;
        font-weight: 900;
        color: var(--mn-accent);
        line-height: 1;
    }

    /* ── FILM SECTION ── */
    .md-film-sec { background: #0f1115; padding: 64px 0; color: #fff; }
    .md-video-frame {
        position: relative;
        width: 100%;
        padding-top: 52%;
        border-radius: 12px;
        overflow: hidden;
        background: #000;
        box-shadow: 0 24px 60px rgba(0,0,0,0.45);
    }
    .md-video-frame iframe,
    .md-video-frame video {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        border: 0;
        object-fit: cover;
    }

    /* ── DANS LE DÉTAIL (DARK 01/06 SHOWCASE) ── */
    .md-details-sec {
        background: var(--mn-black);
        color: #fff;
        padding: 84px 0;
    }
    .md-detail-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 48px;
        align-items: center;
        padding: 40px 0;
        border-bottom: 1px solid rgba(255,255,255,0.08);
    }
    .md-detail-row:last-child { border-bottom: none; }
    .md-detail-row.rev .md-detail-media { order: 2; }
    .md-detail-media img {
        width: 100%;
        max-height: 360px;
        object-fit: cover;
        border-radius: 10px;
        border: 1px solid rgba(255,255,255,0.1);
    }
    .md-detail-counter {
        font-family: 'Barlow Condensed', sans-serif;
        font-size: 16px;
        font-weight: 800;
        color: var(--mn-accent);
        letter-spacing: 0.1em;
        margin-bottom: 8px;
    }
    .md-detail-row h3 {
        font-family: 'Barlow Condensed', sans-serif;
        font-size: 2rem;
        font-weight: 900;
        text-transform: uppercase;
        color: #fff;
        margin: 0 0 14px;
    }
    .md-detail-row p {
        color: rgba(255,255,255,0.75);
        font-size: 14.5px;
        line-height: 1.75;
        margin: 0;
    }

    /* ── FICHE TECHNIQUE (CARACTÉRISTIQUES) ── */
    .md-specs-sec { padding: 80px 0; background: #fff; }
    .md-specs-layout {
        display: grid;
        grid-template-columns: 240px 1fr;
        gap: 40px;
        align-items: start;
        margin-top: 32px;
    }
    .md-spec-nav {
        display: flex;
        flex-direction: column;
        gap: 6px;
        position: sticky;
        top: 145px;
    }
    .md-spec-tab {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 11px 16px;
        border-radius: 6px;
        border: 1px solid #e5e7eb;
        background: #fff;
        color: #374151;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.18s;
    }
    .md-spec-tab:hover { border-color: var(--mn-accent); color: var(--mn-accent); }
    .md-spec-tab.active {
        background: var(--mn-black);
        border-color: var(--mn-black);
        color: #fff;
    }
    .md-spec-tab .cnt {
        font-size: 11px;
        padding: 2px 7px;
        border-radius: 999px;
        background: rgba(15,23,42,0.08);
    }
    .md-spec-tab.active .cnt { background: var(--mn-accent); color: #fff; }

    .md-spec-group { margin-bottom: 32px; }
    .md-spec-group-title {
        font-family: 'Barlow Condensed', sans-serif;
        font-size: 20px;
        font-weight: 900;
        text-transform: uppercase;
        color: var(--mn-black);
        padding-bottom: 10px;
        border-bottom: 2px solid var(--mn-black);
        margin-bottom: 4px;
    }
    .md-spec-row {
        display: grid;
        grid-template-columns: 240px 1fr;
        gap: 16px;
        padding: 12px 6px;
        border-bottom: 1px solid #eef0f4;
        font-size: 13.5px;
    }
    .md-spec-row .lbl { font-weight: 700; color: #4b5563; }
    .md-spec-row .val { color: var(--mn-black); font-weight: 500; }

    /* ── RELATED & TEST RIDE BANNER ── */
    .md-testride-banner {
        background: linear-gradient(120deg, var(--mn-black) 0%, #1c1010 65%, #7c2d12 100%);
        color: #fff;
        padding: 64px 0;
    }
    .md-related-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-top: 28px;
    }

    @media (max-width: 991px) {
        .md-hero-grid, .md-pres-grid, .md-fin-card, .md-detail-row, .md-specs-layout {
            grid-template-columns: 1fr;
        }
        .md-detail-row.rev .md-detail-media { order: 0; }
        .md-metrics-grid { grid-template-columns: repeat(2, 1fr); }
        .md-highlights-grid { grid-template-columns: repeat(2, 1fr); }
        .md-related-grid { grid-template-columns: repeat(2, 1fr); }
        .md-spec-nav { flex-direction: row; flex-wrap: wrap; position: static; }
    }
    @media (max-width: 576px) {
        .md-highlights-grid, .md-related-grid, .md-spec-row { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
<main>
    {{-- ══════════ 1. HERO SPLIT ══════════ --}}
    <section class="md-hero">
        <div class="mn-container">
            <div class="md-breadcrumb">
                <a href="{{ route('store.slug', $store->slug) }}">{{ __('Accueil') }}</a>
                <span>/</span>
                <a href="{{ route('store.motos', $store->slug) }}">{{ __('Motos') }}</a>
                @if ($brand)
                    <span>/</span>
                    <a href="{{ route('store.brand.view', [$store->slug, $brand->id]) }}">{{ $brand->name }}</a>
                @endif
                @if ($model)
                    <span>/</span>
                    <a href="{{ route('store.model.view', [$store->slug, $model->id]) }}">{{ $model->name }}</a>
                @endif
                <span>/</span>
                <span style="color: var(--mn-black);">{{ $variant->name }}</span>
            </div>

            <div class="md-hero-grid">
                <div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px;">
                        @if ($brand)
                            <span style="background:var(--mn-black);color:#fff;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;padding:4px 10px;border-radius:3px;">{{ $brand->name }}</span>
                        @endif
                        @if ($d && !empty($d->badge_label))
                            <span style="background:var(--mn-accent);color:#fff;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;padding:4px 10px;border-radius:3px;">{{ $d->badge_label }}</span>
                        @endif
                        @if ($d && !empty($d->permit_label))
                            <span style="background:#f3f4f6;color:#111827;font-size:11px;font-weight:700;padding:4px 10px;border-radius:3px;border:1px solid #e5e7eb;">{{ $d->permit_label }}</span>
                        @endif
                    </div>

                    <h1 class="mn-display md-hero-title">{{ $variant->name }}</h1>
                    @if ($model)
                        <div style="font-size: 14px; color: var(--mn-muted); font-weight: 600;">{{ __('Modèle') }} : {{ $model->name }}</div>
                    @endif

                    <div class="md-price-big">{{ $displayPrice }}</div>

                    @if (!empty($colors))
                        <div style="margin-bottom: 22px;">
                            <div style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--mn-muted); margin-bottom: 8px;">
                                {{ __('Coloris disponibles') }} : <span id="mdSelectedColorName" style="color: var(--mn-black);">{{ $colors[0]['name'] ?? '' }}</span>
                            </div>
                            <div style="display:flex; gap:10px;">
                                @foreach ($colors as $ci => $col)
                                    <button type="button"
                                            onclick="document.getElementById('mdSelectedColorName').textContent='{{ addslashes($col['name'] ?? '') }}'; document.querySelectorAll('.md-color-dot').forEach(b=>b.style.outline='none'); this.style.outline='2px solid var(--mn-accent)'; this.style.outlineOffset='2px';"
                                            class="md-color-dot"
                                            title="{{ $col['name'] ?? '' }}"
                                            style="width:26px;height:26px;border-radius:50%;background:{{ $col['hex'] ?? '#111' }};border:2px solid #fff;box-shadow:0 0 0 1px rgba(0,0,0,0.25);cursor:pointer;{{ $ci===0 ? 'outline:2px solid var(--mn-accent);outline-offset:2px;' : '' }}"></button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div style="display:flex; flex-wrap:wrap; gap:10px;">
                        <button type="button" class="mn-btn mn-btn-accent" style="padding: 13px 26px;" onclick="mnOpenTestRide('{{ addslashes($variant->name) }}')">
                            <i class="fas fa-motorcycle"></i> {{ __('Demander un essai') }}
                        </button>
                        <a href="https://wa.me/{{ $waDigits }}?text={{ urlencode('Bonjour, je suis intéressé par la moto ' . $variant->name . ' (' . $displayPrice . ').') }}"
                           target="_blank" class="mn-btn mn-btn-dark" style="padding: 13px 22px;">
                            <i class="fab fa-whatsapp"></i> {{ __('Contacter') }}
                        </a>
                    </div>
                </div>

                <div>
                    <div class="md-gallery-stage">
                        @if ($mainPhoto)
                            <img id="mdMainGalleryImg" src="{{ $mainPhoto }}" alt="{{ $variant->name }}">
                        @else
                            <i class="fas fa-motorcycle" style="font-size: 100px; color: #d1d5db;"></i>
                        @endif
                    </div>
                    @if (count($allImages) > 1)
                        <div class="md-thumbs">
                            @foreach ($allImages as $ti => $imgUrl)
                                <button type="button" class="md-thumb-btn {{ $ti === 0 ? 'active' : '' }}"
                                        onclick="document.getElementById('mdMainGalleryImg').src='{{ $imgUrl }}'; document.querySelectorAll('.md-thumb-btn').forEach(b=>b.classList.remove('active')); this.classList.add('active');">
                                    <img src="{{ $imgUrl }}" alt="{{ $variant->name }}">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ══════════ 2. STICKY ANCHOR SUB-NAV ══════════ --}}
    <div class="md-subnav">
        <div class="mn-container">
            <div class="md-subnav-inner">
                <div class="md-subnav-links">
                    <a href="#presentation" class="active">{{ __('Présentation') }}</a>
                    @if ($showFinancing)
                        <a href="#financement">{{ __('Financement') }}</a>
                    @endif
                    @if ($hasFilm)
                        <a href="#film">{{ __('Film') }}</a>
                    @endif
                    @if (!empty($detailSections))
                        <a href="#details">{{ __('Détails') }}</a>
                    @endif
                    @if (!empty($specsGrouped) || $manualPdfUrl)
                        <a href="#caracteristiques">{{ __('Caractéristiques') }}</a>
                    @endif
                </div>
                <div style="display:flex; align-items:center; gap:14px; flex-shrink:0;">
                    <strong class="mn-display" style="font-size: 20px; color: var(--mn-black);">{{ $displayPrice }}</strong>
                    <button type="button" class="mn-btn mn-btn-accent" style="padding: 8px 16px; font-size: 11.5px;" onclick="mnOpenTestRide('{{ addslashes($variant->name) }}')">
                        {{ __('Demander un essai') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════ 3. 4-METRIC BLACK BAR ══════════ --}}
    @if ($hasAnyKeySpec)
    <section class="md-metrics-bar">
        <div class="mn-container">
            <div class="md-metrics-grid">
                @foreach ($keySpecs as $ks)
                    <div class="md-metric-box">
                        <div class="md-metric-val">{{ $ks['val'] }}</div>
                        <div class="md-metric-lbl">{{ $ks['lbl'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- ══════════ 4. PRÉSENTATION ══════════ --}}
    <section class="md-sec" id="presentation">
        <div class="mn-container">
            <div class="md-pres-grid">
                <div>
                    <div class="mn-eyebrow">{{ __('Présentation') }}</div>
                    <h2 class="mn-display" style="font-size: clamp(2rem, 3.4vw, 2.9rem); font-weight: 900; margin: 0 0 16px;">
                        {{ ($d && !empty($d->tagline)) ? $d->tagline : ('Découvrez la ' . $variant->name) }}
                    </h2>
                    @if (!empty($specsGrouped))
                        <a href="#caracteristiques" class="mn-btn mn-btn-outline-dark" style="margin-top: 12px;">
                            {{ __('Toutes les caractéristiques') }} <i class="fas fa-arrow-down"></i>
                        </a>
                    @endif
                </div>
                <div>
                    <p style="font-size: 15.5px; line-height: 1.8; color: #374151; margin: 0;">
                        {!! nl2br(e(($d && !empty($d->presentation_text)) ? $d->presentation_text : ('La ' . $variant->name . ' combine style affirmé, fiabilité au quotidien et plaisir de conduite. Venez la découvrir en showroom chez ' . $store->name . '.'))) !!}
                    </p>
                </div>
            </div>

            @if (!empty($highlights))
                <div class="md-highlights-grid">
                    @foreach ($highlights as $hl)
                        <div class="md-hl-chip">
                            <i class="fas fa-check-circle"></i>
                            <span>{{ $hl }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- ══════════ 5. FINANCEMENT / LOA ══════════ --}}
    @if ($showFinancing)
    <section class="md-fin-sec" id="financement">
        <div class="mn-container">
            <div class="md-fin-card">
                <div>
                    <div class="mn-eyebrow">{{ __('Financement') }}</div>
                    <h2 class="mn-display" style="font-size: 2.3rem; font-weight: 900; margin: 0 0 12px;">
                        {{ $d->financing_title ?: ('Roulez en ' . $variant->name . ' en LOA') }}
                    </h2>
                    @if (!empty($d->financing_subtitle))
                        <p style="color: #4b5563; font-size: 14.5px; line-height: 1.65; margin: 0 0 14px;">{{ $d->financing_subtitle }}</p>
                    @endif
                    @if (!empty($d->financing_note))
                        <div style="font-size: 12px; color: var(--mn-muted); font-style: italic;">{{ $d->financing_note }}</div>
                    @endif
                </div>
                <div style="background: var(--mn-light); border-radius: 10px; padding: 26px; border: 1px solid #e5e7eb;">
                    <div class="md-fin-price">{{ $d->financing_monthly_price ?: 'Sur étude' }}</div>
                    @if (!empty($d->financing_duration))
                        <div style="font-size: 13px; color: #4b5563; margin: 8px 0 20px;">{{ $d->financing_duration }}</div>
                    @endif
                    <div style="display:flex; flex-wrap:wrap; gap:10px;">
                        <button type="button" class="mn-btn mn-btn-accent" onclick="document.getElementById('mnLoaModal').classList.add('open')">
                            {{ __('Simuler mon financement') }}
                        </button>
                        <a href="https://wa.me/{{ $waDigits }}?text={{ urlencode('Bonjour, je souhaite un devis financement pour ' . $variant->name) }}" target="_blank" class="mn-btn mn-btn-outline-dark">
                            {{ __('Voir en showroom') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif

    {{-- ══════════ 6. FILM / VIDÉO ══════════ --}}
    @if ($hasFilm)
    <section class="md-film-sec" id="film">
        <div class="mn-container">
            <div class="mn-eyebrow">{{ __('Film') }}</div>
            <h2 class="mn-display" style="font-size: 2.3rem; font-weight: 900; margin: 0 0 24px; color:#fff;">
                {{ $variant->name }} <span style="color: var(--mn-accent);">{{ __('en action') }}</span>
            </h2>
            <div class="md-video-frame">
                @if ($filmMp4)
                    <video controls playsinline poster="{{ $mainPhoto ?? '' }}">
                        <source src="{{ $filmMp4 }}" type="video/mp4">
                    </video>
                @elseif ($filmEmbed)
                    <iframe src="{{ $filmEmbed }}" allow="autoplay; encrypted-media; fullscreen" allowfullscreen></iframe>
                @endif
            </div>
        </div>
    </section>
    @endif

    {{-- ══════════ 7. DANS LE DÉTAIL (01 / 06 .. 06 / 06) ══════════ --}}
    @if (!empty($detailSections))
    <section class="md-details-sec" id="details">
        <div class="mn-container">
            <div class="mn-eyebrow">{{ __('Dans le détail') }}</div>
            <h2 class="mn-display" style="font-size: clamp(2rem, 3.5vw, 3rem); font-weight: 900; margin: 0 0 20px; color:#fff;">
                {{ __('Les détails') }}
            </h2>

            @php $secTotal = str_pad((string)count($detailSections), 2, '0', STR_PAD_LEFT); @endphp
            @foreach ($detailSections as $si => $sec)
                @php
                    $secNum = str_pad((string)($si + 1), 2, '0', STR_PAD_LEFT);
                    $secImg = !empty($sec['image']) ? ($moto_media_url . $sec['image']) : $mainPhoto;
                @endphp
                <div class="md-detail-row {{ $si % 2 === 1 ? 'rev' : '' }}">
                    <div class="md-detail-media">
                        @if ($secImg)
                            <img src="{{ $secImg }}" alt="{{ $sec['title'] }}">
                        @endif
                    </div>
                    <div>
                        <div class="md-detail-counter">{{ $secNum }} / {{ $secTotal }}</div>
                        <h3>{{ $sec['title'] }}</h3>
                        <p>{!! nl2br(e($sec['description'] ?? '')) !!}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    {{-- ══════════ 8. FICHE TECHNIQUE (CARACTÉRISTIQUES + PDF) ══════════ --}}
    @if (!empty($specsGrouped) || $manualPdfUrl)
    <section class="md-specs-sec" id="caracteristiques">
        <div class="mn-container">
            <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:16px;">
                <div>
                    <div class="mn-eyebrow">{{ __('Fiche technique') }}</div>
                    <h2 class="mn-display" style="font-size: clamp(2rem, 3.4vw, 2.9rem); font-weight: 900; margin: 0;">
                        {{ __('Caractéristiques techniques de la') }} <span style="color: var(--mn-accent);">{{ $variant->name }}</span>
                    </h2>
                </div>
                @if ($manualPdfUrl)
                    <a href="{{ $manualPdfUrl }}" target="_blank" class="mn-btn mn-btn-dark">
                        <i class="fas fa-file-pdf" style="color: var(--mn-accent);"></i> {{ __('Manuel utilisateur (PDF)') }}
                    </a>
                @endif
            </div>

            @if (!empty($specsGrouped))
            <div class="md-specs-layout">
                <div class="md-spec-nav" id="mdSpecFilterNav">
                    <button type="button" class="md-spec-tab active" data-spec-filter="all">
                        <span>{{ __('Tout') }}</span>
                        <span class="cnt">{{ $totalSpecsCount }}</span>
                    </button>
                    @foreach ($specsGrouped as $catKey => $grp)
                        <button type="button" class="md-spec-tab" data-spec-filter="{{ $catKey }}">
                            <span>{{ $grp['label'] }}</span>
                            <span class="cnt">{{ count($grp['rows']) }}</span>
                        </button>
                    @endforeach
                </div>

                <div>
                    @foreach ($specsGrouped as $catKey => $grp)
                        <div class="md-spec-group" data-spec-group="{{ $catKey }}">
                            <div class="md-spec-group-title">{{ $grp['label'] }}</div>
                            @foreach ($grp['rows'] as $row)
                                <div class="md-spec-row">
                                    <div class="lbl">{{ $row['label'] }}</div>
                                    <div class="val">{{ $row['value'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </section>
    @endif

    {{-- ══════════ 9. ESSAI CHEZ VOTRE REVENDEUR ══════════ --}}
    <section class="md-testride-banner">
        <div class="mn-container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:24px;">
            <div>
                <div class="mn-eyebrow">{{ __('Essai chez votre revendeur') }}</div>
                <h2 class="mn-display" style="font-size: clamp(2rem, 3.5vw, 3rem); font-weight: 900; margin: 0 0 8px; color:#fff;">
                    {{ __('Essai de la') }} <span style="color: var(--mn-accent);">{{ $variant->name }}</span>
                </h2>
                <p style="color: rgba(255,255,255,0.75); margin: 0;">
                    {{ __('Réservez votre essai en showroom ou demandez une offre personnalisée.') }}
                </p>
            </div>
            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                <button type="button" class="mn-btn mn-btn-accent" style="padding: 14px 28px;" onclick="mnOpenTestRide('{{ addslashes($variant->name) }}')">
                    <i class="fas fa-motorcycle"></i> {{ __('Demander un essai') }}
                </button>
                <a href="{{ route('store.motos', $store->slug) }}" class="mn-btn mn-btn-outline-light" style="padding: 14px 24px;">
                    {{ __('Toute la gamme') }}
                </a>
            </div>
        </div>
    </section>

    {{-- ══════════ 10. AUTRES MODÈLES DE LA GAMME ══════════ --}}
    @if ($relatedMotos->count() > 0)
    <section style="padding: 72px 0; background: var(--mn-light);">
        <div class="mn-container">
            <div class="mn-eyebrow">{{ __('Découvrir aussi') }}</div>
            <h2 class="mn-display" style="font-size: 2.2rem; font-weight: 900; margin: 0;">
                {{ __('Autres modèles') }} <span style="color: var(--mn-accent);">{{ $brand ? $brand->name : $store->name }}</span>
            </h2>
            <div class="md-related-grid">
                @foreach ($relatedMotos as $rm)
                    @php
                        $rd = $rm->motoDetail ?? null;
                        $rImg = ($rd && !empty($rd->hero_image)) ? ($moto_media_url . $rd->hero_image) : (!empty($rm->image) ? $variant_img_url . $rm->image : null);
                        $rPrice = ($rd && !empty($rd->display_price)) ? $rd->display_price : ($rm->price > 0 ? number_format($rm->price, 0, ',', ' ') . ' MAD' : __('Sur demande'));
                    @endphp
                    <a href="{{ route('store.moto.detail', [$store->slug, $rm->id]) }}"
                       style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:16px;text-decoration:none;color:inherit;display:flex;flex-direction:column;transition:all .2s;"
                       onmouseover="this.style.borderColor='#ff5a00';this.style.transform='translateY(-4px)'"
                       onmouseout="this.style.borderColor='#e5e7eb';this.style.transform='none'">
                        <div style="height:150px;display:flex;align-items:center;justify-content:center;margin-bottom:12px;">
                            @if ($rImg)
                                <img src="{{ $rImg }}" alt="{{ $rm->name }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                            @else
                                <i class="fas fa-motorcycle" style="font-size:44px;color:#d1d5db;"></i>
                            @endif
                        </div>
                        <div class="mn-display" style="font-size:20px;font-weight:800;color:var(--mn-black);margin-bottom:6px;">{{ $rm->name }}</div>
                        <span style="align-self:flex-start;background:var(--mn-accent);color:#fff;font-size:11.5px;font-weight:800;padding:3px 9px;border-radius:3px;">{{ $rPrice }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif
</main>

{{-- ── INTERACTIVE FINANCING SIMULATOR MODAL ── --}}
@if ($showFinancing)
<div class="mn-modal-backdrop" id="mnLoaModal" onclick="if(event.target===this) this.classList.remove('open')">
    <div class="mn-modal-box">
        <div class="mn-modal-head">
            <div>
                <div class="mn-display" style="font-size: 22px; font-weight: 800; color:#fff;">{{ __('Simulateur de financement') }}</div>
                <div style="font-size: 12px; color: rgba(255,255,255,0.65);">{{ $variant->name }} — {{ $displayPrice }}</div>
            </div>
            <button type="button" onclick="document.getElementById('mnLoaModal').classList.remove('open')" style="background:none;border:none;color:#fff;font-size:22px;cursor:pointer;">&times;</button>
        </div>
        <div class="mn-modal-body">
            <div class="mn-field">
                <label>{{ __('Prix du véhicule') }}</label>
                <input type="number" id="mnSimPrice" value="{{ $numericPrice > 0 ? $numericPrice : 12000 }}" min="0" step="100">
            </div>
            <div class="mn-field">
                <label>{{ __('Apport initial') }}</label>
                <input type="number" id="mnSimDown" value="{{ $numericPrice > 0 ? round($numericPrice * 0.2) : 2000 }}" min="0" step="100">
            </div>
            <div class="mn-field">
                <label>{{ __('Durée (mois)') }}</label>
                <select id="mnSimMonths">
                    <option value="12">12 mois</option>
                    <option value="24">24 mois</option>
                    <option value="36" selected>36 mois</option>
                    <option value="48">48 mois</option>
                    <option value="60">60 mois</option>
                </select>
            </div>
            <div style="background:var(--mn-light);border-radius:8px;padding:16px;text-align:center;margin:16px 0;">
                <div style="font-size:12px;color:var(--mn-muted);text-transform:uppercase;font-weight:700;">{{ __('Mensualité estimée') }}</div>
                <div class="mn-display" id="mnSimResult" style="font-size:2.4rem;font-weight:900;color:var(--mn-accent);">—</div>
            </div>
            <button type="button" class="mn-btn mn-btn-accent" style="width:100%;" onclick="document.getElementById('mnLoaModal').classList.remove('open'); mnOpenTestRide('{{ addslashes($variant->name) }} (Financement)');">
                {{ __('Recevoir une offre personnalisée') }}
            </button>
        </div>
    </div>
</div>
@endif

<script>
(function() {
    // Fiche technique filter tabs
    document.querySelectorAll('#mdSpecFilterNav .md-spec-tab').forEach(tab => {
        tab.addEventListener('click', function() {
            const filter = this.dataset.specFilter;
            document.querySelectorAll('#mdSpecFilterNav .md-spec-tab').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            document.querySelectorAll('[data-spec-group]').forEach(grp => {
                grp.style.display = (filter === 'all' || grp.dataset.specGroup === filter) ? 'block' : 'none';
            });
        });
    });

    // Financing quick simulator
    function recalcLoa() {
        const p = parseFloat(document.getElementById('mnSimPrice')?.value || 0);
        const d = parseFloat(document.getElementById('mnSimDown')?.value || 0);
        const m = parseInt(document.getElementById('mnSimMonths')?.value || 36, 10);
        const res = document.getElementById('mnSimResult');
        if (!res) return;
        const principal = Math.max(0, p - d);
        const monthly = m > 0 ? (principal * 1.08) / m : 0;
        res.textContent = monthly.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' / mois';
    }
    ['mnSimPrice', 'mnSimDown', 'mnSimMonths'].forEach(id => {
        document.getElementById(id)?.addEventListener('input', recalcLoa);
        document.getElementById(id)?.addEventListener('change', recalcLoa);
    });
    recalcLoa();
})();
</script>
@endsection
