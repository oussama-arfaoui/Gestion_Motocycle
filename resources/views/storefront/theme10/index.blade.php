@extends('storefront.layout.theme10')

@section('page-title', $store->name)

@php
    $brand_logo_url  = rtrim(\App\Models\Utility::get_file('uploads/brand_image/'), '/') . '/';
    $variant_img_url = rtrim(\App\Models\Utility::get_file('uploads/family_image/'), '/') . '/';
    $moto_media_url  = rtrim(\App\Models\Utility::get_file('uploads/moto_details/'), '/') . '/';
    $theme_img_base  = rtrim(\App\Models\Utility::get_file('uploads/'), '/') . '/';

    // Theme10 dashboard JSON (edited from /my-store/edit-products/theme10)
    $rawTheme = Utility::getStoreThemeSetting($store->id, $store->theme_dir ?: 'theme10');
    $t10 = !empty($rawTheme['dashboard']) ? json_decode($rawTheme['dashboard'], true) : [];
    if (empty($t10)) {
        $jp = storage_path('uploads/theme10/theme10.json');
        $t10 = file_exists($jp) ? json_decode(file_get_contents($jp), true) : [];
    }
    $t10Flat = Utility::demoStoreThemeSetting($store->id, $store->theme_dir ?: 'theme10');

    $tf = function ($sIdx, $fIdx, $fallback = '') use ($t10) {
        $v = $t10[$sIdx]['inner-list'][$fIdx]['field_default_text'] ?? '';
        return trim((string)$v) !== '' ? $v : $fallback;
    };
    $tOn = function ($sIdx) use ($t10) {
        return ($t10[$sIdx]['section_enable'] ?? 'on') === 'on';
    };

    $heroTitle = $tf(0, 0, $store->name);
    $heroSub   = $tf(0, 1, $store->tagline ?? 'Découvrez nos marques, modèles et familles de motos avec photos, tarifs et fiches techniques détaillées.');
    $heroBtn   = $tf(0, 2, 'Explorer le catalogue');
    $heroBgRel = $tf(0, 3, '');
    $heroBgUrl = ($heroBgRel && file_exists(public_path('storage/uploads/' . $heroBgRel))) ? ($theme_img_base . $heroBgRel) : '';

    // Hero Video (MP4 upload or YouTube/Vimeo URL from theme10 admin)
    $heroVideoEnabled = ($t10Flat['enable_hero_video'] ?? 'off') === 'on';
    $heroVideoFile    = $t10Flat['hero_video_file'] ?? '';
    $heroVideoUrl     = trim((string)($t10Flat['hero_video_url'] ?? ''));
    $heroVideoMp4     = '';
    $heroVideoEmbed   = '';
    if ($heroVideoEnabled) {
        if ($heroVideoFile && file_exists(public_path('storage/uploads/theme10/video/' . $heroVideoFile))) {
            $heroVideoMp4 = rtrim(\App\Models\Utility::get_file('uploads/theme10/video/'), '/') . '/' . $heroVideoFile;
        } elseif ($heroVideoUrl !== '') {
            if (preg_match('/\.(mp4|webm|ogg)(\?|$)/i', $heroVideoUrl)) {
                $heroVideoMp4 = $heroVideoUrl;
            } elseif (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([\w-]+)~', $heroVideoUrl, $ym)) {
                $heroVideoEmbed = 'https://www.youtube.com/embed/' . $ym[1] . '?autoplay=1&mute=1&loop=1&playlist=' . $ym[1] . '&controls=0&showinfo=0&rel=0&playsinline=1';
            } elseif (preg_match('~vimeo\.com/(\d+)~', $heroVideoUrl, $vm)) {
                $heroVideoEmbed = 'https://player.vimeo.com/video/' . $vm[1] . '?background=1&autoplay=1&loop=1&muted=1';
            }
        }
    }
    $hasHeroVideo = !empty($heroVideoMp4) || !empty($heroVideoEmbed);

    // Collect all Modèles (ProductCategorie) with a representative image from their families
    $allModels = collect();
    $totalVehiclesCount = 0;
    foreach ($brands as $b) {
        foreach ($b->categories as $cat) {
            $cat->setRelation('brand', $b);
            $totalVehiclesCount += $cat->variants->count();
            $repImg = null;
            foreach ($cat->variants as $v) {
                $vd = $v->motoDetail ?? null;
                if ($vd && !empty($vd->hero_image)) { $repImg = $moto_media_url . $vd->hero_image; break; }
                if (!empty($v->image)) { $repImg = $variant_img_url . $v->image; break; }
            }
            $cat->rep_image = $repImg;
            $allModels->push($cat);
        }
    }

    // Hero featured studio moto (for editorial split when video is off)
    $heroMoto = $featuredMotos->first();
    $heroMotoImg = null;
    if ($heroMoto) {
        $hd = $heroMoto->motoDetail ?? null;
        if ($hd && !empty($hd->hero_image)) $heroMotoImg = $moto_media_url . $hd->hero_image;
        elseif (!empty($heroMoto->image)) $heroMotoImg = $variant_img_url . $heroMoto->image;
    }

    // Stats ("La Marque en Chiffres")
    $statsEnabled = ($t10Flat['enable_brand_stats'] ?? 'on') === 'on';
    $statsItems = [
        ['val' => $t10Flat['stat_1_val'] ?? (string)max(1, $totalVehiclesCount), 'lbl' => $t10Flat['stat_1_lbl'] ?? 'Modèles & familles'],
        ['val' => $t10Flat['stat_2_val'] ?? (string)$brands->count(),            'lbl' => $t10Flat['stat_2_lbl'] ?? 'Marques partenaires'],
        ['val' => $t10Flat['stat_3_val'] ?? '150+',                              'lbl' => $t10Flat['stat_3_lbl'] ?? 'Motos livrées'],
        ['val' => $t10Flat['stat_4_val'] ?? '100%',                              'lbl' => $t10Flat['stat_4_lbl'] ?? 'Garantie & SAV'],
    ];

    $newsTitle = $tf(7, 0, 'Restez informé de nos arrivages et offres exclusives');
    $newsBtn   = $tf(7, 1, "S'inscrire");
    $waDigits  = preg_replace('/[^0-9]/', '', $t10Flat['store_whatsapp'] ?? ($store->whatsapp_number ?? '+212664351312')) ?: '212664351312';
@endphp

@push('css-page')
<style>
    /* ── HERO VIDEO MODE (QJMOTOR Style) ── */
    .mn-hero-video {
        position: relative;
        min-height: 78vh;
        display: flex;
        align-items: center;
        background: var(--mn-black);
        color: #fff;
        overflow: hidden;
    }
    .mn-hero-media { position: absolute; inset: 0; z-index: 0; overflow: hidden; }
    .mn-hero-media video, .mn-hero-media img { width: 100%; height: 100%; object-fit: cover; opacity: 0.55; }
    .mn-hero-media iframe {
        position: absolute; top: 50%; left: 50%;
        width: 120vw; height: 120vh; min-width: 177.77vh; min-height: 56.25vw;
        transform: translate(-50%, -50%); border: 0; opacity: 0.55; pointer-events: none;
    }
    .mn-hero-overlay {
        position: absolute; inset: 0; z-index: 1;
        background: linear-gradient(95deg, rgba(10,11,13,0.92) 0%, rgba(10,11,13,0.58) 55%, rgba(255,90,0,0.18) 100%);
    }

    /* ── HERO EDITORIAL SPLIT MODE (Motorsports Maroc Image 1 Style) ── */
    .mn-hero-editorial {
        background: linear-gradient(135deg, #f3f6fb 0%, #ffffff 55%, #fff7f0 100%);
        padding: 64px 0 72px;
        border-bottom: 1px solid #e5e7eb;
    }
    .mn-hero-split {
        display: grid;
        grid-template-columns: 1.05fr 1fr;
        gap: 48px;
        align-items: center;
    }
    .mn-hero-kicker {
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.14em;
        color: #475569;
        margin-bottom: 12px;
    }
    .mn-hero-editorial h1 {
        font-size: clamp(2.4rem, 4.4vw, 3.6rem);
        font-weight: 900;
        color: #0f172a;
        line-height: 1.08;
        margin: 0 0 16px;
    }
    .mn-hero-editorial h1 span { color: var(--mn-accent); }
    .mn-hero-lead {
        font-size: 15.5px;
        line-height: 1.7;
        color: #475569;
        margin: 0 0 24px;
        max-width: 520px;
    }
    .mn-hero-brand-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 16px;
    }
    .mn-hero-pill-dark {
        background: #0f172a;
        color: #fff;
        padding: 10px 18px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all .2s;
    }
    .mn-hero-pill-dark:hover { background: var(--mn-accent); color: #fff; transform: translateY(-1px); }
    .mn-hero-pill-light {
        background: #fff;
        color: #0f172a;
        border: 1px solid #cbd5e1;
        padding: 10px 18px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all .2s;
    }
    .mn-hero-pill-light:hover { border-color: var(--mn-accent); color: var(--mn-accent); }
    .mn-hero-mini-stats {
        display: flex;
        gap: 36px;
        margin-top: 28px;
        padding-top: 22px;
        border-top: 1px solid #e2e8f0;
    }
    .mn-hero-mini-stats .val { font-size: 24px; font-weight: 800; color: #0f172a; line-height: 1.1; }
    .mn-hero-mini-stats .lbl { font-size: 12px; color: #64748b; margin-top: 3px; }
    .mn-hero-showcase-card {
        background: #fff;
        border-radius: 22px;
        border: 1px solid #e5e7eb;
        padding: 28px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.08);
        text-decoration: none;
        color: inherit;
        display: block;
        transition: transform .25s ease, box-shadow .25s ease;
    }
    .mn-hero-showcase-card:hover { transform: translateY(-4px); box-shadow: 0 28px 64px rgba(15, 23, 42, 0.12); }
    .mn-hero-showcase-img {
        height: 280px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 16px;
    }
    .mn-hero-showcase-img img { max-width: 100%; max-height: 100%; object-fit: contain; }

    /* ── IMAGE 2: NOS MARQUES CARDS (Clean Motorsports Maroc Style) ── */
    .mn-marques-sec { padding: 72px 0; background: #fff; }
    .mn-section-kicker {
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.14em;
        color: #64748b;
        margin-bottom: 6px;
    }
    .mn-section-head {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 32px;
    }
    .mn-section-head h2 {
        font-size: clamp(1.75rem, 3vw, 2.35rem);
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.02em;
    }
    .mn-marques-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
    }
    .mn-marque-card {
        background: #fff;
        border: 1.5px solid #e5e7eb;
        border-radius: 16px;
        padding: 34px 20px 22px;
        text-align: center;
        text-decoration: none;
        color: #0f172a;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
        min-height: 175px;
        transition: all 0.22s ease;
    }
    .mn-marque-card:hover {
        border-color: var(--mn-accent);
        transform: translateY(-5px);
        box-shadow: 0 18px 38px rgba(15, 23, 42, 0.08);
    }
    .mn-marque-card-logo {
        height: 76px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 16px;
    }
    .mn-marque-card-logo img {
        max-height: 72px;
        max-width: 150px;
        object-fit: contain;
        transition: transform 0.22s;
    }
    .mn-marque-card:hover .mn-marque-card-logo img { transform: scale(1.06); }
    .mn-marque-card-label {
        font-size: 13.5px;
        font-weight: 700;
        color: #1e293b;
    }
    .mn-marque-card-meta {
        font-size: 11.5px;
        color: #94a3b8;
        margin-top: 3px;
    }

    /* ── IMAGE 4: LA GAMME — MODÈLES VISUAL STRIP (QJMOTOR Style) ── */
    .mn-gamme-sec { padding: 64px 0 76px; background: #f8fafc; border-top: 1px solid #eef0f4; }
    .mn-eyebrow-red {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.14em;
        color: var(--mn-accent);
        margin-bottom: 8px;
    }
    .mn-eyebrow-red::before { content: ''; width: 20px; height: 2px; background: var(--mn-accent); }
    .mn-gamme-strip {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
        gap: 14px;
        margin-top: 24px;
    }
    .mn-model-tile {
        position: relative;
        height: 225px;
        border-radius: 6px;
        overflow: hidden;
        background: linear-gradient(155deg, #1f2937 0%, #0a0b0d 100%);
        text-decoration: none;
        display: flex;
        align-items: flex-end;
        padding: 16px;
        transition: transform 0.24s ease, box-shadow 0.24s ease;
    }
    .mn-model-tile:hover {
        transform: translateY(-6px);
        box-shadow: 0 20px 36px rgba(10, 11, 13, 0.22);
    }
    .mn-model-tile img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.35s ease;
    }
    .mn-model-tile:hover img { transform: scale(1.08); }
    .mn-model-tile::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(10,11,13,0.08) 25%, rgba(10,11,13,0.88) 100%);
    }
    .mn-model-tile-info {
        position: relative;
        z-index: 2;
        width: 100%;
    }
    .mn-model-tile-brand {
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.12em;
        color: var(--mn-accent);
        margin-bottom: 2px;
    }
    .mn-model-tile-name {
        font-family: 'Barlow Condensed', sans-serif;
        font-size: 22px;
        font-weight: 900;
        text-transform: uppercase;
        color: #fff;
        line-height: 1.05;
    }

    /* ── STATS DARK BAR ── */
    .mn-stats-sec { background: var(--mn-black); color: #fff; padding: 62px 0; border-top: 3px solid var(--mn-accent); }
    .mn-stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 24px; margin-top: 24px; }
    .mn-stat-item { border-left: 2px solid rgba(255,90,0,0.55); padding-left: 18px; }
    .mn-stat-val { font-family: 'Barlow Condensed', sans-serif; font-size: clamp(2.2rem, 3.8vw, 3.4rem); font-weight: 900; line-height: 1; margin-bottom: 6px; }
    .mn-stat-lbl { font-size: 12.5px; color: rgba(255,255,255,0.62); text-transform: uppercase; letter-spacing: 0.06em; font-weight: 600; }

    /* ── VÉHICULES À DÉCOUVRIR (Image 1 Bottom 3-Col Clean Cards) ── */
    .mn-discover-sec { padding: 76px 0; background: #fff; }
    .mn-discover-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
    .mn-veh-card {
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
    .mn-veh-card:hover { border-color: var(--mn-accent); transform: translateY(-5px); box-shadow: 0 20px 42px rgba(15, 23, 42, 0.08); }
    .mn-veh-img {
        position: relative;
        height: 225px;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 18px;
    }
    .mn-veh-img img { max-width: 100%; max-height: 100%; object-fit: contain; transition: transform .28s ease; }
    .mn-veh-card:hover .mn-veh-img img { transform: scale(1.06); }
    .mn-veh-year {
        position: absolute;
        top: 12px; left: 12px;
        background: #fff;
        color: #0f172a;
        font-size: 11px;
        font-weight: 800;
        padding: 3px 9px;
        border-radius: 999px;
        border: 1px solid #e5e7eb;
    }
    .mn-veh-body { padding: 20px; display: flex; flex-direction: column; flex: 1; }
    .mn-veh-brand { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.09em; color: #64748b; }
    .mn-veh-name { font-size: 19px; font-weight: 800; color: #0f172a; margin: 4px 0 4px; }
    .mn-veh-cat { font-size: 13px; color: #64748b; margin-bottom: 16px; }
    .mn-veh-foot {
        margin-top: auto;
        padding-top: 14px;
        border-top: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 13.5px;
    }
    .mn-veh-price { font-weight: 800; color: #0f172a; }
    .mn-veh-cta { font-weight: 700; color: var(--mn-accent); }

    /* ── NEWSLETTER ── */
    .mn-newsletter { background: #f8fafc; padding: 60px 0; text-align: center; border-top: 1px solid #e5e7eb; }
    .mn-newsletter-form { display: flex; max-width: 460px; margin: 20px auto 0; gap: 8px; }
    .mn-newsletter-form input { flex: 1; padding: 12px 16px; border: 1.5px solid #d1d5db; border-radius: 6px; font-size: 14px; }

    @media (max-width: 1024px) {
        .mn-marques-grid { grid-template-columns: repeat(2, 1fr); }
        .mn-discover-grid { grid-template-columns: repeat(2, 1fr); }
        .mn-hero-split { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
        .mn-stats-grid, .mn-marques-grid, .mn-discover-grid { grid-template-columns: 1fr; }
        .mn-newsletter-form { flex-direction: column; }
    }
</style>
@endpush

@section('content')
<main>
    {{-- ══════════ 1. HERO (Video when enabled in theme10 admin, else Clean Editorial Split like Image 1) ══════════ --}}
    @if ($tOn(0))
        @if ($hasHeroVideo)
        <section class="mn-hero-video">
            <div class="mn-hero-media">
                @if ($heroVideoMp4)
                    <video autoplay muted loop playsinline poster="{{ $heroBgUrl }}">
                        <source src="{{ $heroVideoMp4 }}" type="video/mp4">
                    </video>
                @elseif ($heroVideoEmbed)
                    <iframe src="{{ $heroVideoEmbed }}" allow="autoplay; encrypted-media" allowfullscreen></iframe>
                @endif
            </div>
            <div class="mn-hero-overlay"></div>
            <div class="mn-container" style="position:relative;z-index:2;padding:96px 24px;">
                <div style="max-width:680px;">
                    <div class="mn-eyebrow-red">{{ strtoupper($store->name) }} • NOS MARQUES</div>
                    <h1 class="mn-display" style="font-size:clamp(2.6rem,5.4vw,4.5rem);font-weight:900;margin:0 0 18px;color:#fff;">{{ $heroTitle }}</h1>
                    <p style="font-size:16px;line-height:1.7;color:rgba(255,255,255,0.82);margin:0 0 28px;">{{ $heroSub }}</p>
                    <div style="display:flex;flex-wrap:wrap;gap:12px;">
                        <a href="{{ route('store.motos', $store->slug) }}" class="mn-btn mn-btn-accent" style="padding:14px 28px;">
                            {{ $heroBtn }} <i class="fas fa-arrow-right"></i>
                        </a>
                        <button type="button" class="mn-btn mn-btn-outline-light" style="padding:14px 26px;" onclick="mnOpenTestRide('')">
                            <i class="fas fa-motorcycle"></i> {{ __('Demander un essai') }}
                        </button>
                    </div>
                </div>
            </div>
        </section>
        @else
        <section class="mn-hero-editorial">
            <div class="mn-container">
                <div class="mn-hero-split">
                    <div>
                        <div class="mn-hero-kicker">{{ strtoupper($store->name) }} • {{ __('NOS MARQUES') }}</div>
                        <h1>{{ $heroTitle }} <span>{{ __('au Maroc.') }}</span></h1>
                        <p class="mn-hero-lead">{{ $heroSub }}</p>

                        <div class="mn-hero-brand-pills">
                            @foreach ($brands->take(3) as $bi => $hb)
                                <a href="{{ route('store.brand.view', [$store->slug, $hb->id]) }}"
                                   class="{{ $bi === 0 ? 'mn-hero-pill-dark' : 'mn-hero-pill-light' }}">
                                    {{ $hb->name }} <i class="fas fa-arrow-right" style="font-size:11px;"></i>
                                </a>
                            @endforeach
                        </div>
                        <a href="{{ route('store.motos', $store->slug) }}" style="color:var(--mn-accent);font-weight:700;font-size:13.5px;text-decoration:none;">
                            {{ __('Explorer tout le catalogue') }} →
                        </a>

                        <div class="mn-hero-mini-stats">
                            <div>
                                <div class="val">{{ $totalVehiclesCount }}</div>
                                <div class="lbl">{{ __('véhicules au catalogue') }}</div>
                            </div>
                            <div>
                                <div class="val">{{ $brands->count() }}</div>
                                <div class="lbl">{{ __('marques à découvrir') }}</div>
                            </div>
                            <div>
                                <div class="val">100%</div>
                                <div class="lbl">{{ __('garantie & showroom') }}</div>
                            </div>
                        </div>
                    </div>

                    <div>
                        @if ($heroMoto)
                            <a href="{{ route('store.moto.detail', [$store->slug, $heroMoto->id]) }}" class="mn-hero-showcase-card">
                                <div class="mn-hero-showcase-img">
                                    @if ($heroMotoImg)
                                        <img src="{{ $heroMotoImg }}" alt="{{ $heroMoto->name }}">
                                    @elseif ($heroBgUrl)
                                        <img src="{{ $heroBgUrl }}" alt="{{ $store->name }}">
                                    @else
                                        <i class="fas fa-motorcycle" style="font-size: 96px; color: #cbd5e1;"></i>
                                    @endif
                                </div>
                                <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid #f1f5f9;padding-top:14px;">
                                    <div>
                                        <strong style="color:#0f172a;font-size:15px;">{{ optional(optional($heroMoto->category)->brand)->name }} — {{ $heroMoto->name }}</strong>
                                    </div>
                                    <span style="color:var(--mn-accent);font-weight:700;font-size:13px;">{{ __('Découvrir') }} →</span>
                                </div>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
        @endif
    @endif

    {{-- ══════════ 2. MARQUES (Image 1 & Image 2 — Clean Brand Cards) ══════════ --}}
    <section class="mn-marques-sec" id="marques">
        <div class="mn-container">
            <div class="mn-section-head">
                <div>
                    <div class="mn-section-kicker">{{ __('Des marques de référence') }}</div>
                    <h2>{{ __('Nos marques') }}</h2>
                </div>
                <a href="{{ route('store.motos', $store->slug) }}" style="color:var(--mn-accent);font-weight:700;font-size:14px;text-decoration:none;">
                    {{ __('Découvrir les gammes') }} →
                </a>
            </div>

            <div class="mn-marques-grid">
                @forelse ($brands as $brand)
                    @php
                        $bVariantsCount = $brand->categories->sum(fn($c) => $c->variants->count());
                    @endphp
                    <a href="{{ route('store.brand.view', [$store->slug, $brand->id]) }}" class="mn-marque-card">
                        <div class="mn-marque-card-logo">
                            @if ($brand->brand_img)
                                <img src="{{ $brand_logo_url . $brand->brand_img }}" alt="{{ $brand->name }}"
                                     onerror="this.style.display='none';">
                            @else
                                <i class="fas fa-motorcycle" style="font-size: 42px; color: var(--mn-accent);"></i>
                            @endif
                        </div>
                        <div>
                            <div class="mn-marque-card-label">{{ $brand->name }}</div>
                            <div class="mn-marque-card-meta">{{ $brand->categories->count() }} {{ __('modèle(s)') }} • {{ $bVariantsCount }} {{ __('famille(s)') }}</div>
                        </div>
                    </a>
                @empty
                    <p style="color:var(--mn-muted);">{{ __('Aucune marque disponible.') }}</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- ══════════ 3. LA GAMME — MODÈLES STRIP (Image 4 — QJMOTOR Visual Model Cards) ══════════ --}}
    @if ($allModels->count() > 0)
    <section class="mn-gamme-sec" id="modeles">
        <div class="mn-container">
            <div class="mn-section-head" style="margin-bottom: 12px;">
                <div>
                    <div class="mn-eyebrow-red">{{ __('La Gamme') }}</div>
                    <h2 class="mn-display" style="font-size:clamp(2rem,3.4vw,2.9rem);font-weight:900;">
                        {{ __('Motos, Scooters') }} <span style="color:var(--mn-accent);">{{ __('& Modèles') }}</span>
                    </h2>
                </div>
                <a href="{{ route('store.motos', $store->slug) }}" class="mn-btn mn-btn-outline-dark">
                    {{ __('Tout le catalogue') }} →
                </a>
            </div>

            <div class="mn-gamme-strip">
                @foreach ($allModels->take(14) as $mod)
                    <a href="{{ route('store.model.view', [$store->slug, $mod->id]) }}" class="mn-model-tile">
                        @if ($mod->rep_image)
                            <img src="{{ $mod->rep_image }}" alt="{{ $mod->name }}">
                        @endif
                        <div class="mn-model-tile-info">
                            <div class="mn-model-tile-brand">{{ optional($mod->brand)->name }}</div>
                            <div class="mn-model-tile-name">{{ $mod->name }}</div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- ══════════ 4. LA MARQUE EN CHIFFRES ══════════ --}}
    @if ($statsEnabled)
    <section class="mn-stats-sec" id="chiffres">
        <div class="mn-container">
            <div class="mn-eyebrow-red">{{ __('Performance & Confiance') }}</div>
            <h2 class="mn-display" style="font-size:clamp(1.85rem,3vw,2.6rem);font-weight:900;margin:0;color:#fff;">
                {{ strtoupper($store->name) }} <span style="color:var(--mn-accent);">{{ __('en chiffres') }}</span>
            </h2>
            <div class="mn-stats-grid">
                @foreach ($statsItems as $st)
                    <div class="mn-stat-item">
                        <div class="mn-stat-val">{{ $st['val'] }}</div>
                        <div class="mn-stat-lbl">{{ $st['lbl'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- ══════════ 5. VÉHICULES À DÉCOUVRIR (Image 1 Bottom Clean 3-Column Showcase) ══════════ --}}
    <section class="mn-discover-sec" id="a-la-une">
        <div class="mn-container">
            <div class="mn-section-head">
                <div>
                    <div class="mn-section-kicker">{{ __('Sélection') }}</div>
                    <h2>{{ __('Véhicules à découvrir') }}</h2>
                    <p style="color:#64748b;margin:6px 0 0;font-size:14.5px;">{{ __('Photos, caractéristiques et tarifs pour préparer votre essai.') }}</p>
                </div>
                <a href="{{ route('store.motos', $store->slug) }}" class="mn-btn mn-btn-outline-dark" style="border-radius:999px;">
                    {{ __('Tout le catalogue') }} →
                </a>
            </div>

            <div class="mn-discover-grid">
                @foreach ($featuredMotos->take(6) as $moto)
                    @php
                        $d = $moto->motoDetail ?? null;
                        $thumb = ($d && !empty($d->hero_image)) ? ($moto_media_url . $d->hero_image) : (!empty($moto->image) ? $variant_img_url . $moto->image : null);
                        $priceTxt = ($d && !empty($d->display_price))
                            ? $d->display_price
                            : ($moto->price > 0 ? 'À partir de ' . number_format($moto->price, 0, ',', '.') . ' DH' : __('Prix sur demande'));
                    @endphp
                    <a href="{{ route('store.moto.detail', [$store->slug, $moto->id]) }}" class="mn-veh-card">
                        <div class="mn-veh-img">
                            <span class="mn-veh-year">{{ ($d && !empty($d->badge_label)) ? $d->badge_label : date('Y') }}</span>
                            @if ($thumb)
                                <img src="{{ $thumb }}" alt="{{ $moto->name }}">
                            @else
                                <i class="fas fa-motorcycle" style="font-size:58px;color:#cbd5e1;"></i>
                            @endif
                        </div>
                        <div class="mn-veh-body">
                            <div class="mn-veh-brand">{{ optional(optional($moto->category)->brand)->name }}</div>
                            <div class="mn-veh-name">{{ $moto->name }}</div>
                            <div class="mn-veh-cat">{{ optional($moto->category)->name }}</div>
                            <div class="mn-veh-foot">
                                <span class="mn-veh-price">{{ $priceTxt }}</span>
                                <span class="mn-veh-cta">{{ __('Découvrir') }} →</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ══════════ 6. NEWSLETTER ══════════ --}}
    @if ($tOn(7))
    <section class="mn-newsletter">
        <div class="mn-container">
            <div class="mn-section-kicker">{{ __('Newsletter') }}</div>
            <h3 style="font-size:1.75rem;font-weight:800;color:#0f172a;margin:0 0 6px;">{{ $newsTitle }}</h3>
            <form class="mn-newsletter-form" onsubmit="event.preventDefault(); alert('Merci pour votre inscription !'); this.reset();">
                <input type="email" placeholder="{{ __('Votre adresse email...') }}" required>
                <button type="submit" class="mn-btn mn-btn-dark">{{ $newsBtn }}</button>
            </form>
        </div>
    </section>
    @endif
</main>
@endsection
