@extends('storefront.layout.theme10')

@section('page-title', $store->name)

@php
    $brand_logo_url  = rtrim(\App\Models\Utility::get_file('uploads/brand_image/'), '/') . '/';
    $cat_img_url     = rtrim(\App\Models\Utility::get_file('uploads/category_image/'), '/') . '/';
    $variant_img_url = rtrim(\App\Models\Utility::get_file('uploads/family_image/'), '/') . '/';
    $moto_media_url  = rtrim(\App\Models\Utility::get_file('uploads/moto_details/'), '/') . '/';
    $theme_img_base  = rtrim(\App\Models\Utility::get_file('uploads/'), '/') . '/';

    $defaultStoreLang = \App\Services\MobinardoThemeContent::normalizeLang($store->lang ?: 'fr');
    $currLang = \App\Services\MobinardoThemeContent::normalizeLang(request()->query('lang', session()->get('lang', $defaultStoreLang)));
    $mn = \App\Services\MobinardoThemeContent::defaultContent($currLang);

    // Theme10 localized dashboard JSON (edited from /my-store/edit-products/theme10?edit_lang=fr|en|ar)
    $rawTheme = Utility::getStoreThemeSetting($store->id, $store->theme_dir ?: 'theme10');
    $t10 = [];
    if (!empty($rawTheme['dashboard_' . $currLang])) {
        $t10 = json_decode($rawTheme['dashboard_' . $currLang], true);
    } elseif ($currLang === $defaultStoreLang && !empty($rawTheme['dashboard'])) {
        $t10 = json_decode($rawTheme['dashboard'], true);
    }
    if (empty($t10)) {
        $jp = storage_path('uploads/theme10/theme10.json');
        $t10 = file_exists($jp) ? json_decode(file_get_contents($jp), true) : [];
    }
    $t10 = \App\Services\MobinardoThemeContent::hydrateThemeJson($t10, $currLang);
    $t10Flat = Utility::demoStoreThemeSetting($store->id, $store->theme_dir ?: 'theme10');

    $tf = function ($sIdx, $fIdx, $fallback = '') use ($t10) {
        $v = $t10[$sIdx]['inner-list'][$fIdx]['field_default_text'] ?? '';
        return trim((string)$v) !== '' ? $v : $fallback;
    };
    $tOn = function ($sIdx) use ($t10) {
        return ($t10[$sIdx]['section_enable'] ?? 'on') === 'on';
    };

    $heroTitle = $tf(0, 0, $mn['hero_title']);
    $heroSub   = $tf(0, 1, $mn['hero_sub']);
    $heroBtn   = $tf(0, 2, $mn['hero_btn']);
    $heroBgRel = $tf(0, 3, '');
    $heroBgUrl = ($heroBgRel && file_exists(public_path('storage/uploads/' . $heroBgRel)))
        ? ($theme_img_base . $heroBgRel)
        : asset('assets/storefront/background-1.png');

    // Hero Video (custom upload/AI video > YouTube/Vimeo/MP4 URL > built-in hero-cinema.mp4 > 3-frame AI reel)
    $heroVideoEnabled = ($t10Flat['enable_hero_video'] ?? 'on') === 'on';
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
        } elseif (file_exists(public_path('assets/storefront/hero-cinema.mp4'))) {
            $heroVideoMp4 = asset('assets/storefront/hero-cinema.mp4');
        }
    }
    // White-label AI cinematic hero scenes (poster + fallback motion reel)
    $aiHeroFrames = [];
    foreach (['hero-frame-1.jpg', 'hero-frame-2.jpg', 'hero-frame-3.jpg'] as $hf) {
        if (file_exists(public_path('assets/storefront/' . $hf))) {
            $aiHeroFrames[] = asset('assets/storefront/' . $hf);
        } elseif (file_exists(public_path('media/storefront/' . $hf))) {
            $aiHeroFrames[] = asset('media/storefront/' . $hf);
        }
    }
    if (empty($aiHeroFrames)) {
        $aiHeroFrames[] = $heroBgUrl;
    }
    $hasHeroVideo = $heroVideoEnabled;

    // Collect all Modèles (ProductCategorie) with representative image
    $allModels = collect();
    $totalVehiclesCount = 0;
    foreach ($brands as $b) {
        foreach ($b->categories as $cat) {
            $cat->setRelation('brand', $b);
            $totalVehiclesCount += $cat->variants->count();
            $repImg = !empty($cat->categorie_img) ? ($cat_img_url . $cat->categorie_img) : null;
            if (!$repImg) {
                foreach ($cat->variants as $v) {
                    $vd = $v->motoDetail ?? null;
                    if ($vd && !empty($vd->hero_image)) { $repImg = $moto_media_url . $vd->hero_image; break; }
                    if (!empty($v->image)) { $repImg = $variant_img_url . $v->image; break; }
                }
            }
            $cat->rep_image = $repImg ?: asset('assets/storefront/category-2.jpeg');
            $allModels->push($cat);
        }
    }

    // Hero featured studio moto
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
        ['val' => $t10Flat['stat_1_val'] ?? (string)max(1, $totalVehiclesCount), 'lbl' => $t10Flat['stat_1_lbl_' . $currLang] ?? ($t10Flat['stat_1_lbl'] ?? $mn['stat_1_lbl'])],
        ['val' => $t10Flat['stat_2_val'] ?? (string)$brands->count(),            'lbl' => $t10Flat['stat_2_lbl_' . $currLang] ?? ($t10Flat['stat_2_lbl'] ?? $mn['stat_2_lbl'])],
        ['val' => $t10Flat['stat_3_val'] ?? '150+',                              'lbl' => $t10Flat['stat_3_lbl_' . $currLang] ?? ($t10Flat['stat_3_lbl'] ?? $mn['stat_3_lbl'])],
        ['val' => $t10Flat['stat_4_val'] ?? '100%',                              'lbl' => $t10Flat['stat_4_lbl_' . $currLang] ?? ($t10Flat['stat_4_lbl'] ?? $mn['stat_4_lbl'])],
    ];

    $aboutTitle = $tf(4, 0, $mn['about_title']);
    $aboutText  = $tf(4, 1, $mn['about_text']);
    $aboutBtn   = $tf(4, 2, $mn['about_btn']);
    $testTitle  = $tf(5, 0, $mn['testimonial_title']);
    $ctaTitle   = $tf(6, 1, $mn['cta_title']);
    $ctaText    = $tf(6, 2, $mn['cta_text']);
    $newsTitle  = $tf(7, 0, $mn['news_title']);
    $newsBtn    = $tf(7, 1, $mn['news_btn']);
    $waDigits   = preg_replace('/[^0-9]/', '', $t10Flat['store_whatsapp'] ?? ($store->whatsapp_number ?? '+212664351312')) ?: '212664351312';
@endphp

@push('css-page')
<style>
    /* ── HERO VIDEO / QJMOTOR CINEMA MODE ── */
    .mn-hero-video {
        position: relative;
        height: clamp(500px, 75vh, 740px);
        display: flex;
        align-items: center;
        background: var(--mn-black);
        color: #fff;
        overflow: hidden;
    }
    .mn-hero-media { position: absolute; inset: 0; z-index: 0; overflow: hidden; }
    .mn-hero-media video { width: 100%; height: 100%; object-fit: cover; opacity: 0.96; }
    .mn-hero-media iframe {
        position: absolute; top: 50%; left: 50%;
        width: 120vw; height: 120vh; min-width: 177.77vh; min-height: 56.25vw;
        transform: translate(-50%, -50%); border: 0; opacity: 0.95; pointer-events: none;
    }
    /* AI Cinematic Motion Reel (smooth Ken Burns tracking shot) */
    .mn-ai-reel-slide {
        position: absolute; inset: 0;
        background-size: cover; background-position: center center;
        opacity: 0; transform: scale(1.06) translate3d(0, 0, 0);
        transition: opacity 1.4s ease-in-out;
        will-change: transform, opacity;
    }
    .mn-ai-reel-slide.active {
        opacity: 1;
        animation: mnKenBurnsTrack 8s ease-out forwards;
    }
    .mn-ai-reel-slide:nth-child(even).active {
        animation: mnKenBurnsPan 8s ease-out forwards;
    }
    @keyframes mnKenBurnsTrack {
        0%   { transform: scale(1.12) translate3d(-1.5%, 0.6%, 0); }
        100% { transform: scale(1.01) translate3d(1.2%, -0.4%, 0); }
    }
    @keyframes mnKenBurnsPan {
        0%   { transform: scale(1.02) translate3d(1.6%, -0.5%, 0); }
        100% { transform: scale(1.12) translate3d(-1.4%, 0.5%, 0); }
    }
    .mn-hero-overlay {
        position: absolute; inset: 0; z-index: 1; pointer-events: none;
        background:
            linear-gradient(90deg, rgba(10,11,13,0.48) 0%, rgba(10,11,13,0.14) 45%, rgba(10,11,13,0.08) 100%),
            linear-gradient(180deg, rgba(10,11,13,0.12) 0%, transparent 25%, transparent 72%, rgba(10,11,13,0.42) 100%);
    }
    /* QJMOTOR-inspired mid-left chamfered CTA button */
    .mn-hero-qj-cta {
        display: inline-flex; align-items: center; gap: 12px;
        background: var(--mn-accent); color: #fff; text-decoration: none;
        font-family: 'Barlow Condensed', 'Inter', sans-serif;
        font-size: 16px; font-weight: 800; letter-spacing: 0.1em; text-transform: uppercase;
        padding: 15px 30px;
        clip-path: polygon(0 0, 100% 0, 100% calc(100% - 11px), calc(100% - 11px) 100%, 0 100%);
        box-shadow: 0 14px 34px rgba(255, 90, 0, 0.36);
        transition: transform 0.2s ease, background 0.2s ease;
    }
    .mn-hero-qj-cta:hover { background: var(--mn-accent-hover); color: #fff; transform: translateX(4px); }
    [dir="rtl"] .mn-hero-qj-cta {
        clip-path: polygon(0 0, 100% 0, 100% 100%, 11px 100%, 0 calc(100% - 11px));
    }
    /* Right-edge floating diamond quick actions (QJMOTOR style) */
    .mn-hero-diamonds {
        position: absolute; right: 20px; top: 58%; transform: translateY(-50%);
        z-index: 4; display: flex; flex-direction: column; gap: 18px;
    }
    [dir="rtl"] .mn-hero-diamonds { right: auto; left: 20px; }
    .mn-hero-diamond-btn {
        width: 40px; height: 40px; background: var(--mn-accent); color: #fff;
        border: 2px solid rgba(255,255,255,0.85);
        transform: rotate(45deg);
        display: flex; align-items: center; justify-content: center;
        text-decoration: none; cursor: pointer;
        box-shadow: 0 8px 20px rgba(0,0,0,0.3);
        transition: transform 0.22s ease, background 0.22s ease;
    }
    .mn-hero-diamond-btn i { transform: rotate(-45deg); font-size: 14px; }
    .mn-hero-diamond-btn:hover { background: #111827; color: #fff; transform: rotate(45deg) scale(1.1); }
    /* Subtle bottom-left reel progress indicators */
    .mn-reel-bars {
        position: absolute; bottom: 22px; left: 28px; z-index: 4;
        display: flex; align-items: center; gap: 8px;
    }
    [dir="rtl"] .mn-reel-bars { left: auto; right: 28px; }
    .mn-reel-bar {
        width: 34px; height: 3px; border-radius: 2px; border: 0; padding: 0;
        background: rgba(255,255,255,0.35); cursor: pointer; transition: all 0.25s;
    }
    .mn-reel-bar.active { width: 56px; background: var(--mn-accent); }

    /* ── HERO EDITORIAL SPLIT MODE ── */
    .mn-hero-editorial {
        background: linear-gradient(135deg, #f3f6fb 0%, #ffffff 55%, #fff7f0 100%);
        padding: 64px 0 72px;
        border-bottom: 1px solid #e5e7eb;
    }
    .mn-hero-split { display: grid; grid-template-columns: 1.05fr 1fr; gap: 48px; align-items: center; }
    .mn-hero-kicker { font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.14em; color: var(--mn-accent); margin-bottom: 12px; }
    .mn-hero-editorial h1 { font-size: clamp(2.2rem, 4vw, 3.4rem); font-weight: 900; color: #0f172a; line-height: 1.1; margin: 0 0 16px; }
    .mn-hero-lead { font-size: 15.5px; line-height: 1.7; color: #475569; margin: 0 0 24px; max-width: 530px; }
    .mn-hero-brand-pills { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }
    .mn-hero-pill-dark {
        background: #0f172a; color: #fff; padding: 10px 18px; border-radius: 999px;
        font-size: 13px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: all .2s;
    }
    .mn-hero-pill-dark:hover { background: var(--mn-accent); color: #fff; transform: translateY(-1px); }
    .mn-hero-pill-light {
        background: #fff; color: #0f172a; border: 1px solid #cbd5e1; padding: 10px 18px; border-radius: 999px;
        font-size: 13px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: all .2s;
    }
    .mn-hero-pill-light:hover { border-color: var(--mn-accent); color: var(--mn-accent); }
    .mn-hero-mini-stats { display: flex; gap: 36px; margin-top: 28px; padding-top: 22px; border-top: 1px solid #e2e8f0; }
    .mn-hero-mini-stats .val { font-size: 24px; font-weight: 800; color: #0f172a; line-height: 1.1; }
    .mn-hero-mini-stats .lbl { font-size: 12px; color: #64748b; margin-top: 3px; }
    .mn-hero-showcase-card {
        background: #fff; border-radius: 22px; border: 1px solid #e5e7eb; padding: 24px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.08); text-decoration: none; color: inherit; display: block; transition: transform .25s ease;
    }
    .mn-hero-showcase-card:hover { transform: translateY(-4px); }
    .mn-hero-showcase-img { height: 285px; display: flex; align-items: center; justify-content: center; margin-bottom: 16px; border-radius: 14px; overflow: hidden; background: #f8fafc; }
    .mn-hero-showcase-img img { width: 100%; height: 100%; object-fit: cover; }
    .mn-hero-showcase-img img.contain-fit { object-fit: contain; padding: 14px; }

    /* ── NOS MARQUES (Clean Cards) ── */
    .mn-marques-sec { padding: 72px 0; background: #fff; }
    .mn-section-kicker { font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.14em; color: #64748b; margin-bottom: 6px; }
    .mn-section-head { display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 32px; }
    .mn-section-head h2 { font-size: clamp(1.75rem, 3vw, 2.35rem); font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.02em; }
    .mn-marques-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
    .mn-marque-card {
        background: #fff; border: 1.5px solid #e5e7eb; border-radius: 16px; padding: 32px 20px 22px;
        text-align: center; text-decoration: none; color: #0f172a; display: flex; flex-direction: column;
        align-items: center; justify-content: space-between; min-height: 175px; transition: all 0.22s ease;
    }
    .mn-marque-card:hover { border-color: var(--mn-accent); transform: translateY(-5px); box-shadow: 0 18px 38px rgba(15, 23, 42, 0.08); }
    .mn-marque-card-logo { height: 74px; display: flex; align-items: center; justify-content: center; margin-bottom: 14px; }
    .mn-marque-card-logo img { max-height: 70px; max-width: 150px; object-fit: contain; transition: transform 0.22s; }
    .mn-marque-card:hover .mn-marque-card-logo img { transform: scale(1.06); }
    .mn-marque-card-label { font-size: 13.5px; font-weight: 700; color: #1e293b; }
    .mn-marque-card-meta { font-size: 11.5px; color: #94a3b8; margin-top: 3px; }

    /* ── LA GAMME MODÈLES STRIP ── */
    .mn-gamme-sec { padding: 64px 0 76px; background: #f8fafc; border-top: 1px solid #eef0f4; }
    .mn-eyebrow-red { display: inline-flex; align-items: center; gap: 8px; font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.14em; color: var(--mn-accent); margin-bottom: 8px; }
    .mn-eyebrow-red::before { content: ''; width: 20px; height: 2px; background: var(--mn-accent); }
    .mn-gamme-strip { display: grid; grid-template-columns: repeat(auto-fill, minmax(175px, 1fr)); gap: 14px; margin-top: 24px; }
    .mn-model-tile {
        position: relative; height: 220px; overflow: hidden; background: linear-gradient(155deg, #1f2937 0%, #0a0b0d 100%);
        text-decoration: none; display: flex; align-items: flex-end; padding: 16px;
        clip-path: polygon(0 0, 100% 0, 100% calc(100% - 14px), calc(100% - 14px) 100%, 0 100%);
        transition: transform 0.24s ease, box-shadow 0.24s ease;
    }
    .mn-model-tile:hover { transform: translateY(-6px); box-shadow: 0 20px 36px rgba(10, 11, 13, 0.22); }
    .mn-model-tile img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform 0.35s ease; }
    .mn-model-tile:hover img { transform: scale(1.08); }
    .mn-model-tile::after { content: ''; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(10,11,13,0.08) 25%, rgba(10,11,13,0.88) 100%); }
    .mn-model-tile-info { position: relative; z-index: 2; width: 100%; }
    .mn-model-tile-brand { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.12em; color: var(--mn-accent); margin-bottom: 2px; }
    .mn-model-tile-name { font-family: 'Barlow Condensed', sans-serif; font-size: 22px; font-weight: 900; text-transform: uppercase; color: #fff; line-height: 1.05; }

    /* ── 3 UNIVERS MOBI-NARDO (Motos / Jouets / Accessoires from mobi-nardo.com) ── */
    .mn-univers-sec { padding: 76px 0; background: #fff; }
    .mn-univers-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
    .mn-univ-card {
        background: #fff; border: 1px solid #e5e7eb; border-radius: 16px; overflow: hidden;
        display: flex; flex-direction: column; transition: all .24s ease;
    }
    .mn-univ-card:hover { border-color: var(--mn-accent); transform: translateY(-5px); box-shadow: 0 20px 44px rgba(15, 23, 42, 0.09); }
    .mn-univ-img { height: 220px; position: relative; overflow: hidden; background: #0f172a; }
    .mn-univ-img img { width: 100%; height: 100%; object-fit: cover; transition: transform .35s ease; }
    .mn-univ-card:hover .mn-univ-img img { transform: scale(1.06); }
    .mn-univ-tag {
        position: absolute; top: 14px; left: 14px; background: var(--mn-accent); color: #fff;
        font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; padding: 4px 10px; border-radius: 4px;
    }
    .mn-univ-body { padding: 22px; display: flex; flex-direction: column; flex: 1; }
    .mn-univ-body h3 { font-size: 19px; font-weight: 800; color: #0f172a; margin: 0 0 10px; line-height: 1.25; }
    .mn-univ-body p { font-size: 13.5px; color: #64748b; line-height: 1.65; margin: 0 0 16px; }
    .mn-univ-pts { list-style: none; padding: 0; margin: 0 0 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 6px 10px; }
    .mn-univ-pts li { font-size: 12px; font-weight: 600; color: #334155; display: flex; align-items: center; gap: 6px; }
    .mn-univ-pts li i { color: var(--mn-accent); font-size: 11px; }

    /* ── À PROPOS + STATS DARK BAND ── */
    .mn-about-sec { background: var(--mn-black); color: #fff; padding: 76px 0; border-top: 3px solid var(--mn-accent); }
    .mn-about-grid { display: grid; grid-template-columns: 1fr 1.25fr; gap: 48px; align-items: center; }
    .mn-pillars-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .mn-pillar-box {
        background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.09);
        border-radius: 10px; padding: 20px; transition: border-color .2s;
    }
    .mn-pillar-box:hover { border-color: var(--mn-accent); }
    .mn-pillar-box h5 { font-size: 15px; font-weight: 800; color: #fff; margin: 0 0 6px; }
    .mn-pillar-box p { font-size: 13px; color: rgba(255,255,255,0.68); margin: 0; line-height: 1.55; }
    .mn-stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 24px; margin-top: 48px; padding-top: 36px; border-top: 1px solid rgba(255,255,255,0.1); }
    .mn-stat-item { border-inline-start: 2px solid rgba(255,90,0,0.65); padding-inline-start: 18px; }
    .mn-stat-val { font-family: 'Barlow Condensed', sans-serif; font-size: clamp(2.1rem, 3.6vw, 3.2rem); font-weight: 900; line-height: 1; margin-bottom: 6px; }
    .mn-stat-lbl { font-size: 12px; color: rgba(255,255,255,0.65); text-transform: uppercase; letter-spacing: 0.06em; font-weight: 600; }

    /* ── VÉHICULES À DÉCOUVRIR ── */
    .mn-discover-sec { padding: 76px 0; background: #fff; }
    .mn-discover-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
    .mn-veh-card {
        background: #fff; border: 1px solid #e5e7eb; border-radius: 16px; overflow: hidden;
        text-decoration: none; color: inherit; display: flex; flex-direction: column; transition: all 0.22s ease;
    }
    .mn-veh-card:hover { border-color: var(--mn-accent); transform: translateY(-5px); box-shadow: 0 20px 42px rgba(15, 23, 42, 0.08); }
    .mn-veh-img { position: relative; height: 220px; background: #f8fafc; display: flex; align-items: center; justify-content: center; padding: 18px; }
    .mn-veh-img img { max-width: 100%; max-height: 100%; object-fit: contain; transition: transform .28s ease; }
    .mn-veh-card:hover .mn-veh-img img { transform: scale(1.06); }
    .mn-veh-year { position: absolute; top: 12px; left: 12px; background: #fff; color: #0f172a; font-size: 11px; font-weight: 800; padding: 3px 9px; border-radius: 999px; border: 1px solid #e5e7eb; }
    .mn-veh-body { padding: 20px; display: flex; flex-direction: column; flex: 1; }
    .mn-veh-brand { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.09em; color: #64748b; }
    .mn-veh-name { font-size: 19px; font-weight: 800; color: #0f172a; margin: 4px 0 4px; }
    .mn-veh-cat { font-size: 13px; color: #64748b; margin-bottom: 16px; }
    .mn-veh-foot { margin-top: auto; padding-top: 14px; border-top: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; font-size: 13.5px; }
    .mn-veh-price { font-weight: 800; color: #0f172a; }
    .mn-veh-cta { font-weight: 700; color: var(--mn-accent); }

    /* ── TESTIMONIAL + CTA BANNER ── */
    .mn-cta-band {
        background: linear-gradient(125deg, #0f172a 0%, #1e1b18 65%, #7c2d12 100%);
        color: #fff; padding: 64px 0;
    }
    .mn-cta-band-grid { display: grid; grid-template-columns: 1.3fr 0.7fr; gap: 36px; align-items: center; }

    .mn-newsletter { background: #f8fafc; padding: 56px 0; text-align: center; border-top: 1px solid #e5e7eb; }
    .mn-newsletter-form { display: flex; max-width: 460px; margin: 20px auto 0; gap: 8px; }
    .mn-newsletter-form input { flex: 1; padding: 12px 16px; border: 1.5px solid #d1d5db; border-radius: 6px; font-size: 14px; }

    @media (max-width: 1024px) {
        .mn-marques-grid { grid-template-columns: repeat(2, 1fr); }
        .mn-univers-grid, .mn-discover-grid { grid-template-columns: repeat(2, 1fr); }
        .mn-hero-split, .mn-about-grid, .mn-cta-band-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
        .mn-stats-grid, .mn-marques-grid, .mn-univers-grid, .mn-discover-grid, .mn-pillars-grid { grid-template-columns: 1fr; }
        .mn-newsletter-form { flex-direction: column; }
    }
</style>
@endpush

@section('content')
<main>
    {{-- ══════════ 1. HERO (Video when enabled in theme10 admin, else Clean Editorial Split) ══════════ --}}
    @if ($tOn(0))
        @if ($hasHeroVideo)
        <section class="mn-hero-video">
            <div class="mn-hero-media">
                @if ($heroVideoMp4)
                    <video autoplay muted loop playsinline poster="{{ $aiHeroFrames[0] ?? $heroBgUrl }}">
                        <source src="{{ $heroVideoMp4 }}" type="{{ str_ends_with(strtolower($heroVideoMp4), '.webm') ? 'video/webm' : 'video/mp4' }}">
                    </video>
                @elseif ($heroVideoEmbed)
                    <iframe src="{{ $heroVideoEmbed }}" allow="autoplay; encrypted-media" allowfullscreen></iframe>
                @else
                    @foreach ($aiHeroFrames as $fi => $fUrl)
                        <div class="mn-ai-reel-slide {{ $fi === 0 ? 'active' : '' }}"
                             style="background-image:url('{{ $fUrl }}');"></div>
                    @endforeach
                @endif
            </div>
            <div class="mn-hero-overlay"></div>

            <div class="mn-container" style="position:relative;z-index:3;">
                <div style="max-width:560px;">
                    <a href="{{ route('store.motos', $store->slug) }}" class="mn-hero-qj-cta">
                        {{ ($mn['hero_cta_discover'] ?? "Découvrir l'univers") . ' ' . strtoupper($store->name) }}
                    </a>
                </div>
            </div>

            {{-- Floating right-edge diamond quick actions (QJMOTOR style) --}}
            <div class="mn-hero-diamonds">
                <a href="#contact-footer" class="mn-hero-diamond-btn" title="{{ $mn['nav_contact'] }}">
                    <i class="fas fa-map-marker-alt"></i>
                </a>
                <button type="button" class="mn-hero-diamond-btn" title="{{ $mn['btn_testride'] }}" onclick="mnOpenTestRide('')">
                    <i class="fas fa-motorcycle"></i>
                </button>
            </div>

            @if (empty($heroVideoMp4) && empty($heroVideoEmbed) && count($aiHeroFrames) > 1)
                <div class="mn-reel-bars" id="mnReelBars">
                    @foreach ($aiHeroFrames as $fi => $fUrl)
                        <button type="button" class="mn-reel-bar {{ $fi === 0 ? 'active' : '' }}" data-slide="{{ $fi }}" aria-label="Scene {{ $fi + 1 }}"></button>
                    @endforeach
                </div>
                <script>
                    (function () {
                        const slides = document.querySelectorAll('.mn-hero-video .mn-ai-reel-slide');
                        const bars   = document.querySelectorAll('#mnReelBars .mn-reel-bar');
                        if (slides.length < 2) return;
                        let idx = 0, timer = null;
                        function showSlide(n) {
                            idx = (n + slides.length) % slides.length;
                            slides.forEach((s, i) => {
                                s.classList.remove('active');
                                void s.offsetWidth;
                                if (i === idx) s.classList.add('active');
                            });
                            bars.forEach((b, i) => b.classList.toggle('active', i === idx));
                        }
                        function start() {
                            clearInterval(timer);
                            timer = setInterval(() => showSlide(idx + 1), 6500);
                        }
                        bars.forEach(b => b.addEventListener('click', () => { showSlide(parseInt(b.dataset.slide, 10)); start(); }));
                        start();
                    })();
                </script>
            @endif
        </section>
        @else
        <section class="mn-hero-editorial">
            <div class="mn-container">
                <div class="mn-hero-split">
                    <div>
                        <div class="mn-hero-kicker">MOBI-NARDO • {{ $mn['univers_kicker'] }}</div>
                        <h1>{{ $heroTitle }}</h1>
                        <p class="mn-hero-lead">{{ $heroSub }}</p>

                        <div class="mn-hero-brand-pills">
                            <a href="{{ route('store.motos', $store->slug) }}" class="mn-hero-pill-dark">
                                {{ $heroBtn }} <i class="fas fa-arrow-right" style="font-size:11px;"></i>
                            </a>
                            @foreach ($brands->take(2) as $hb)
                                <a href="{{ route('store.brand.view', [$store->slug, $hb->id]) }}" class="mn-hero-pill-light">
                                    {{ $hb->name }}
                                </a>
                            @endforeach
                        </div>

                        <div class="mn-hero-mini-stats">
                            <div>
                                <div class="val">{{ $totalVehiclesCount }}</div>
                                <div class="lbl">{{ $mn['stat_1_lbl'] }}</div>
                            </div>
                            <div>
                                <div class="val">{{ $brands->count() }}</div>
                                <div class="lbl">{{ $mn['stat_2_lbl'] }}</div>
                            </div>
                            <div>
                                <div class="val">100%</div>
                                <div class="lbl">{{ $mn['stat_4_lbl'] }}</div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <a href="{{ $heroMoto ? route('store.moto.detail', [$store->slug, $heroMoto->id]) : route('store.motos', $store->slug) }}" class="mn-hero-showcase-card">
                            <div class="mn-hero-showcase-img">
                                @if ($heroMotoImg)
                                    <img src="{{ $heroMotoImg }}" alt="{{ $heroMoto->name }}" class="contain-fit">
                                @else
                                    <img src="{{ asset('assets/storefront/background-1.png') }}" alt="{{ $store->name }}">
                                @endif
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid #f1f5f9;padding-top:14px;">
                                <strong style="color:#0f172a;font-size:15px;">
                                    {{ $heroMoto ? (optional(optional($heroMoto->category)->brand)->name . ' — ' . $heroMoto->name) : 'Mobi-Nardo Moto' }}
                                </strong>
                                <span style="color:var(--mn-accent);font-weight:700;font-size:13px;">{{ $mn['btn_discover'] }} →</span>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </section>
        @endif
    @endif

    {{-- ══════════ 2. NOS MARQUES ══════════ --}}
    <section class="mn-marques-sec" id="marques">
        <div class="mn-container">
            <div class="mn-section-head">
                <div>
                    <div class="mn-section-kicker">{{ $mn['brands_kicker'] }}</div>
                    <h2>{{ $mn['brands_title'] }}</h2>
                </div>
                <a href="{{ route('store.motos', $store->slug) }}" style="color:var(--mn-accent);font-weight:700;font-size:14px;text-decoration:none;">
                    {{ $mn['brands_link'] }} →
                </a>
            </div>

            <div class="mn-marques-grid">
                @forelse ($brands as $brand)
                    @php $bVariantsCount = $brand->categories->sum(fn($c) => $c->variants->count()); @endphp
                    <a href="{{ route('store.brand.view', [$store->slug, $brand->id]) }}" class="mn-marque-card">
                        <div class="mn-marque-card-logo">
                            <img src="{{ $brand->brand_img ? ($brand_logo_url . $brand->brand_img) : asset('assets/storefront/category-2.jpeg') }}"
                                 alt="{{ $brand->name }}"
                                 onerror="this.onerror=null;this.src='{{ asset('assets/storefront/category-2.jpeg') }}';">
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

    {{-- ══════════ 3. LA GAMME — MODÈLES STRIP ══════════ --}}
    @if ($allModels->count() > 0)
    <section class="mn-gamme-sec" id="modeles">
        <div class="mn-container">
            <div class="mn-section-head" style="margin-bottom: 12px;">
                <div>
                    <div class="mn-eyebrow-red">{{ $mn['gamme_kicker'] }}</div>
                    <h2 class="mn-display" style="font-size:clamp(2rem,3.4vw,2.9rem);font-weight:900;">
                        {{ $mn['gamme_title'] }}
                    </h2>
                </div>
                <a href="{{ route('store.motos', $store->slug) }}" class="mn-btn mn-btn-outline-dark">
                    {{ $mn['btn_all_cat'] }} →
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

    {{-- ══════════ 4. 3 UNIVERS MOBI-NARDO (Motos / Gadgets & Jouets / Accessoires) ══════════ --}}
    <section class="mn-univers-sec" id="univers">
        <div class="mn-container">
            <div class="mn-section-head">
                <div>
                    <div class="mn-section-kicker">{{ $mn['univers_kicker'] }}</div>
                    <h2>{{ $mn['univers_title'] }}</h2>
                    <p style="color:#64748b;margin:6px 0 0;font-size:14.5px;max-width:680px;">{{ $mn['univers_sub'] }}</p>
                </div>
            </div>

            <div class="mn-univers-grid">
                @foreach ($mn['univers'] as $uIdx => $uv)
                    <div class="mn-univ-card">
                        <div class="mn-univ-img">
                            <span class="mn-univ-tag">{{ $uv['tag'] }}</span>
                            <img src="{{ asset($uv['image']) }}" alt="{{ $uv['title'] }}">
                        </div>
                        <div class="mn-univ-body">
                            <h3>{{ $uv['title'] }}</h3>
                            <p>{{ $uv['desc'] }}</p>
                            <ul class="mn-univ-pts">
                                @foreach ($uv['points'] as $pt)
                                    <li><i class="fas fa-check-circle"></i><span>{{ $pt }}</span></li>
                                @endforeach
                            </ul>
                            <a href="{{ route('store.motos', $store->slug) }}" class="mn-btn mn-btn-dark" style="margin-top:auto;">
                                {{ $uv['btn'] }} <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ══════════ 5. À PROPOS DE MOBINARDO + CHIFFRES CLÉS ══════════ --}}
    <section class="mn-about-sec" id="apropos">
        <div class="mn-container">
            <div class="mn-about-grid">
                <div>
                    <div class="mn-eyebrow-red">{{ $mn['about_kicker'] }}</div>
                    <h2 class="mn-display" style="font-size:clamp(2rem,3.4vw,3rem);font-weight:900;margin:0 0 16px;color:#fff;">
                        {{ $aboutTitle }}
                    </h2>
                    <p style="color:rgba(255,255,255,0.75);font-size:15px;line-height:1.75;margin:0 0 24px;">
                        {{ $aboutText }}
                    </p>
                    <div style="display:flex;gap:12px;flex-wrap:wrap;">
                        <a href="https://wa.me/{{ $waDigits }}" target="_blank" class="mn-btn mn-btn-accent">
                            <i class="fab fa-whatsapp"></i> {{ $aboutBtn }}
                        </a>
                        <button type="button" class="mn-btn mn-btn-outline-light" onclick="mnOpenTestRide('')">
                            {{ $mn['btn_testride'] }}
                        </button>
                    </div>
                </div>
                <div class="mn-pillars-grid">
                    @foreach ($mn['about_pillars'] as $pil)
                        <div class="mn-pillar-box">
                            <h5><i class="fas fa-check" style="color:var(--mn-accent);margin-inline-end:8px;"></i>{{ $pil['title'] }}</h5>
                            <p>{{ $pil['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($statsEnabled)
            <div class="mn-stats-grid" id="chiffres">
                @foreach ($statsItems as $st)
                    <div class="mn-stat-item">
                        <div class="mn-stat-val">{{ $st['val'] }}</div>
                        <div class="mn-stat-lbl">{{ $st['lbl'] }}</div>
                    </div>
                @endforeach
            </div>
            @endif
        </div>
    </section>

    {{-- ══════════ 6. VÉHICULES À DÉCOUVRIR ══════════ --}}
    <section class="mn-discover-sec" id="a-la-une">
        <div class="mn-container">
            <div class="mn-section-head">
                <div>
                    <div class="mn-section-kicker">{{ $mn['featured_kicker'] }}</div>
                    <h2>{{ $mn['featured_title'] }}</h2>
                    <p style="color:#64748b;margin:6px 0 0;font-size:14.5px;max-width:640px;">{{ $mn['featured_sub'] }}</p>
                </div>
                <a href="{{ route('store.motos', $store->slug) }}" class="mn-btn mn-btn-outline-dark" style="border-radius:999px;">
                    {{ $mn['btn_all_cat'] }} →
                </a>
            </div>

            <div class="mn-discover-grid">
                @foreach ($featuredMotos->take(6) as $moto)
                    @php
                        $d = $moto->motoDetail ?? null;
                        $thumb = ($d && !empty($d->hero_image)) ? ($moto_media_url . $d->hero_image) : (!empty($moto->image) ? $variant_img_url . $moto->image : null);
                        $priceTxt = ($d && !empty($d->display_price))
                            ? $d->display_price
                            : ($moto->price > 0 ? number_format($moto->price, 0, ',', ' ') . ' DH' : __('Prix sur demande'));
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
                                <span class="mn-veh-cta">{{ $mn['btn_discover'] }} →</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ══════════ 7. TÉMOIGNAGE + PRÊT À VIVRE L'AVENTURE MOBINARDO CTA ══════════ --}}
    <section class="mn-cta-band">
        <div class="mn-container">
            <div class="mn-cta-band-grid">
                <div>
                    <div class="mn-eyebrow-red">{{ $testTitle }}</div>
                    <blockquote style="font-size:19px;font-style:italic;color:rgba(255,255,255,0.92);margin:0 0 28px;border-inline-start:3px solid var(--mn-accent);padding-inline-start:16px;">
                        {{ $mn['testimonial_quote'] }}
                    </blockquote>
                    <h2 class="mn-display" style="font-size:clamp(2rem,3.4vw,3rem);font-weight:900;margin:0 0 12px;color:#fff;">
                        {{ $ctaTitle }}
                    </h2>
                    <p style="color:rgba(255,255,255,0.75);font-size:14.5px;line-height:1.65;margin:0 0 24px;max-width:560px;">
                        {{ $ctaText }}
                    </p>
                    <div style="display:flex;flex-wrap:wrap;gap:12px;">
                        <a href="{{ route('store.motos', $store->slug) }}" class="mn-btn mn-btn-accent" style="padding:13px 26px;">
                            {{ $mn['cta_btn'] }} <i class="fas fa-arrow-right"></i>
                        </a>
                        <a href="https://wa.me/{{ $waDigits }}" target="_blank" class="mn-btn mn-btn-outline-light" style="padding:13px 22px;">
                            <i class="fab fa-whatsapp"></i> +212 664351312
                        </a>
                    </div>
                </div>
                <div style="text-align:center;">
                    <img src="{{ asset('assets/storefront/cta_image.png') }}" alt="{{ $store->name }}" style="max-width:100%;max-height:260px;object-fit:contain;filter:drop-shadow(0 14px 32px rgba(0,0,0,0.45));">
                </div>
            </div>
        </div>
    </section>

    {{-- ══════════ 8. NEWSLETTER ══════════ --}}
    @if ($tOn(7))
    <section class="mn-newsletter">
        <div class="mn-container">
            <div class="mn-section-kicker">Newsletter</div>
            <h3 style="font-size:1.75rem;font-weight:800;color:#0f172a;margin:0 0 6px;">{{ $newsTitle }}</h3>
            <form class="mn-newsletter-form" onsubmit="event.preventDefault(); alert('Merci pour votre inscription !'); this.reset();">
                <input type="email" placeholder="info@mobi-nardo.ma" required>
                <button type="submit" class="mn-btn mn-btn-dark">{{ $newsBtn }}</button>
            </form>
        </div>
    </section>
    @endif
</main>
@endsection
