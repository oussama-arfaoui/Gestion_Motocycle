@php
    $data = DB::table('settings')
        ->where('created_by', '>', 1)
        ->where('store_id', $store->id)
        ->where('name', 'SITE_RTL')
        ->first();
    if (!isset($data)) {
        $data = (object) ['name' => 'SITE_RTL', 'value' => 'off'];
    }
    $defaultStoreLang = \App\Services\MobinardoThemeContent::normalizeLang($store->lang ?: 'fr');
    $currLang = \App\Services\MobinardoThemeContent::normalizeLang(request()->query('lang', session()->get('lang', $defaultStoreLang)));
    if ($currLang === 'ar') {
        $data->value = 'on';
    } else {
        $data->value = 'off';
    }
    $mn = \App\Services\MobinardoThemeContent::defaultContent($currLang);

    $setting = DB::table('settings')
        ->where('name', 'company_favicon')
        ->where('store_id', $store->id)
        ->first();
    $settings = Utility::settings();
    $theme_name = $store->theme_dir ?: 'theme10';
    $allThemeRows = Utility::getStoreThemeSetting($store->id, $theme_name);
    $getStoreThemeSetting1 = $allThemeRows;
    $getStoreThemeSetting = [];

    if (!empty($allThemeRows['dashboard_' . $currLang])) {
        $getStoreThemeSetting = json_decode($allThemeRows['dashboard_' . $currLang], true);
    } elseif ($currLang === $defaultStoreLang && !empty($allThemeRows['dashboard'])) {
        $getStoreThemeSetting = json_decode($allThemeRows['dashboard'], true);
    }
    if (empty($getStoreThemeSetting)) {
        $path = storage_path() . '/uploads/' . $theme_name . '/' . $theme_name . '.json';
        $getStoreThemeSetting = file_exists($path) ? json_decode(file_get_contents($path), true) : [];
    }
    if (is_array($getStoreThemeSetting) && $theme_name === 'theme10') {
        $getStoreThemeSetting = \App\Services\MobinardoThemeContent::hydrateThemeJson($getStoreThemeSetting, $currLang);
    }

    $imgpath    = rtrim(\App\Models\Utility::get_file('uploads/'), '/') . '/';
    $s_logo     = rtrim(\App\Models\Utility::get_file('uploads/store_logo/'), '/') . '/';
    $app_logo   = rtrim(\App\Models\Utility::get_file('uploads/logo/'), '/') . '/';
    $metaImage  = rtrim(\App\Models\Utility::get_file('uploads/metaImage/'), '/') . '/';
    $themeClass = $store->store_theme;
    $storethemesetting1 = Utility::demoStoreThemeSetting($store->id, $theme_name);
    $topBarTitleText = $storethemesetting1['top_bar_title_' . $currLang]
        ?? ($storethemesetting1['top_bar_title'] ?? $mn['top_bar']);

    // Resolve unified brand logos from /settings (Paramètres de marque) + theme10 Footer Logo
    $brandSettingVal = function ($key, $default) use ($store) {
        $row = DB::table('settings')->where('name', $key)->where('store_id', $store->id)->orderByDesc('id')->first();
        if (empty($row) || empty($row->value)) {
            $row = DB::table('settings')->where('name', $key)->orderByDesc('id')->first();
        }
        $val = !empty($row->value) ? $row->value : $default;
        return file_exists(public_path('storage/uploads/logo/' . $val)) ? $val : $default;
    };

    $brandLogoDarkFile  = $brandSettingVal('company_logo_dark', 'logo-dark.png');
    $brandLogoLightFile = $brandSettingVal('company_logo_light', 'logo-light.png');

    $headerLogoUrl = $app_logo . $brandLogoDarkFile . '?v=' . time();

    // Helper to read values from theme10 dashboard JSON safely
    $t10Field = function ($sectionIdx, $fieldIdx, $fallback = '') use ($getStoreThemeSetting) {
        return $getStoreThemeSetting[$sectionIdx]['inner-list'][$fieldIdx]['field_default_text'] ?? $fallback;
    };
    $t10Enabled = function ($sectionIdx) use ($getStoreThemeSetting) {
        return ($getStoreThemeSetting[$sectionIdx]['section_enable'] ?? 'on') === 'on';
    };

    // Store WhatsApp for CTAs
    $waRaw = $storethemesetting1['store_whatsapp'] ?? ($store->whatsapp_number ?? '+212664351312');
    $waDigits = preg_replace('/[^0-9]/', '', $waRaw) ?: '212664351312';

    // Footer logo synced with /settings (Lumière du logo) & theme10 Home-Footer-1 -> Footer Logo
    $footerLogoPath = $t10Field(8, 0, '');
    $isDefaultPlaceholder = ($footerLogoPath === '' || $footerLogoPath === 'theme10/header/footer10.png');
    if (!$isDefaultPlaceholder && file_exists(public_path('storage/uploads/' . $footerLogoPath))) {
        $footerLogoUrl = $imgpath . $footerLogoPath . '?v=' . time();
    } else {
        $footerLogoUrl = $app_logo . $brandLogoLightFile . '?v=' . time();
    }
    $footerDesc     = $t10Field(8, 1, $mn['footer_desc']);
    $footerNote     = $t10Field(15, 0, $mn['footer_note']);
@endphp
<!DOCTYPE html>
<html lang="{{ $currLang }}" dir="{{ $currLang === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    @include('storefront.partials.head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800;900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --mn-black: #0a0b0d;
            --mn-carbon: #14161a;
            --mn-surface: #1b1e24;
            --mn-accent: #ff5a00;
            --mn-accent-hover: #e04d00;
            --mn-red: #dc2626;
            --mn-light: #f5f6f8;
            --mn-border: #e5e7eb;
            --mn-text: #111827;
            --mn-muted: #6b7280;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body.mn-motorsport {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--mn-text);
            background: #ffffff;
            margin: 0;
            overflow-x: hidden;
        }
        .mn-display {
            font-family: 'Barlow Condensed', 'Inter', sans-serif;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            line-height: 1.05;
        }
        .mn-container {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 24px;
        }

        /* ── Top Announce Bar (aligned with theme10 Top Bar Setting) ── */
        .mn-topbar {
            background: var(--mn-accent);
            color: #fff;
            font-size: 12.5px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-align: center;
            padding: 7px 16px;
        }

        /* ── Sticky Motorsport Header ── */
        .mn-header {
            position: sticky;
            top: 0;
            z-index: 1030;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(15, 23, 42, 0.08);
            transition: box-shadow 0.2s ease;
        }
        .mn-header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 74px;
            gap: 24px;
        }
        .mn-brand-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }
        .mn-brand-logo img {
            height: 44px;
            max-width: 185px;
            object-fit: contain;
        }
        .mn-nav {
            display: flex;
            align-items: center;
            gap: 28px;
        }
        .mn-nav a {
            color: #111827;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            position: relative;
            padding: 6px 0;
            transition: color 0.18s;
        }
        .mn-nav a::after {
            content: '';
            position: absolute;
            left: 0; right: 0; bottom: 0;
            height: 2px;
            background: var(--mn-accent);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.2s ease;
        }
        .mn-nav a:hover, .mn-nav a.active {
            color: var(--mn-accent);
        }
        .mn-nav a:hover::after, .mn-nav a.active::after {
            transform: scaleX(1);
        }
        .mn-header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .mn-lang-switcher {
            display: inline-flex;
            align-items: center;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 3px;
            gap: 2px;
        }
        .mn-lang-btn {
            padding: 5px 9px;
            border-radius: 4px;
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            text-decoration: none;
            color: #4b5563;
            transition: all 0.16s;
        }
        .mn-lang-btn:hover { color: var(--mn-accent); }
        .mn-lang-btn.active {
            background: var(--mn-accent);
            color: #fff;
        }
        .mn-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 20px;
            font-size: 12.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            border-radius: 4px;
            border: 1.5px solid transparent;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .mn-btn-chamfer {
            border-radius: 2px;
            clip-path: polygon(0 0, 100% 0, 100% calc(100% - 9px), calc(100% - 9px) 100%, 0 100%);
        }
        [dir="rtl"] .mn-btn-chamfer {
            clip-path: polygon(0 0, 100% 0, 100% 100%, 9px 100%, 0 calc(100% - 9px));
        }
        .mn-btn-accent {
            background: var(--mn-accent);
            color: #fff;
            border-color: var(--mn-accent);
        }
        .mn-btn-accent:hover {
            background: var(--mn-accent-hover);
            border-color: var(--mn-accent-hover);
            color: #fff;
            transform: translateY(-1px);
        }
        .mn-btn-dark {
            background: var(--mn-black);
            color: #fff;
            border-color: var(--mn-black);
        }
        .mn-btn-dark:hover {
            background: #22262e;
            color: #fff;
        }
        .mn-btn-outline-light {
            background: transparent;
            color: #fff;
            border-color: rgba(255,255,255,0.45);
        }
        .mn-btn-outline-light:hover {
            background: #fff;
            color: var(--mn-black);
            border-color: #fff;
        }
        .mn-btn-outline-dark {
            background: transparent;
            color: var(--mn-black);
            border-color: #d1d5db;
        }
        .mn-btn-outline-dark:hover {
            border-color: var(--mn-black);
            background: var(--mn-black);
            color: #fff;
        }
        .mn-mobile-toggle {
            display: none;
            background: var(--mn-black);
            color: #fff;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 6px;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .mn-mobile-drawer {
            display: none;
            background: #fff;
            border-top: 1px solid #e5e7eb;
            padding: 16px 24px 20px;
        }
        .mn-mobile-drawer.open { display: block; }
        .mn-mobile-drawer a {
            display: block;
            padding: 10px 0;
            color: #111827;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: none;
            border-bottom: 1px solid #f1f5f9;
        }

        /* ── Dark Motorsport Footer (aligned with theme10 Pied de page) ── */
        .mn-footer {
            background: var(--mn-black);
            color: rgba(255,255,255,0.72);
            padding: 64px 0 28px;
            font-size: 13.5px;
        }
        .mn-footer-grid {
            display: grid;
            grid-template-columns: 1.6fr 1fr 1fr 1fr;
            gap: 40px;
            padding-bottom: 42px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .mn-footer-logo {
            height: 46px;
            max-width: 200px;
            object-fit: contain;
            margin-bottom: 16px;
        }
        .mn-footer h6 {
            color: #fff;
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 16px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin: 0 0 16px;
        }
        .mn-footer ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .mn-footer ul li {
            margin-bottom: 9px;
        }
        .mn-footer ul a {
            color: rgba(255,255,255,0.68);
            text-decoration: none;
            transition: color 0.18s;
        }
        .mn-footer ul a:hover {
            color: var(--mn-accent);
        }
        .mn-footer-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            padding-top: 22px;
            font-size: 12.5px;
            color: rgba(255,255,255,0.5);
        }
        .mn-socials {
            display: flex;
            gap: 10px;
        }
        .mn-socials a {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: rgba(255,255,255,0.08);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: background 0.2s, transform 0.2s;
        }
        .mn-socials a:hover {
            background: var(--mn-accent);
            transform: translateY(-2px);
        }

        /* ── Test-Ride Modal ── */
        .mn-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(10, 11, 13, 0.75);
            backdrop-filter: blur(4px);
            z-index: 2000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .mn-modal-backdrop.open { display: flex; }
        .mn-modal-box {
            background: #fff;
            border-radius: 12px;
            width: 100%;
            max-width: 480px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(0,0,0,0.35);
        }
        .mn-modal-head {
            background: var(--mn-black);
            color: #fff;
            padding: 20px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .mn-modal-body { padding: 24px; }
        .mn-field { margin-bottom: 14px; }
        .mn-field label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #374151;
            margin-bottom: 6px;
        }
        .mn-field input, .mn-field select, .mn-field textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1.5px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
        }
        .mn-field input:focus, .mn-field select:focus, .mn-field textarea:focus {
            outline: none;
            border-color: var(--mn-accent);
        }

        @media (max-width: 991px) {
            .mn-nav, .mn-header-actions { display: none; }
            .mn-mobile-toggle { display: inline-flex; }
            .mn-footer-grid { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 600px) {
            .mn-footer-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body class="mn-motorsport {{ !empty($themeClass) ? $themeClass : 'theme10-v1' }}">
    @if (($storethemesetting1['enable_top_bar'] ?? 'on') == 'on' && !empty($topBarTitleText))
        <div class="mn-topbar">{{ $topBarTitleText }}</div>
    @endif

    <header class="mn-header">
        <div class="mn-container">
            <div class="mn-header-inner">
                <a href="{{ route('store.slug', $store->slug) }}" class="mn-brand-logo">
                    <img src="{{ $headerLogoUrl }}" alt="{{ $store->name }}"
                         onerror="this.style.display='none';this.nextElementSibling.style.display='inline-block';">
                    <span class="mn-display" style="display:none; font-size:24px; font-weight:900; color:#0a0b0d;">{{ strtoupper($store->name) }}</span>
                </a>

                <nav class="mn-nav">
                    <a href="{{ route('store.motos', $store->slug) }}" class="{{ request()->routeIs('store.motos', 'store.brand.view', 'store.model.view', 'store.moto.detail') ? 'active' : '' }}">{{ $mn['nav_store'] ?? 'Store' }}</a>
                    <a href="{{ route('store.slug', $store->slug) }}#univers">{{ $mn['nav_acc'] }}</a>
                    <a href="{{ route('store.slug', $store->slug) }}#contact-footer">{{ $mn['nav_contact'] }}</a>
                </nav>

                <div class="mn-header-actions">
                    <div class="mn-lang-switcher" aria-label="Language">
                        @foreach (['fr' => 'FR', 'en' => 'EN', 'ar' => 'AR'] as $lc => $ll)
                            <a href="{{ request()->fullUrlWithQuery(['lang' => $lc]) }}"
                               class="mn-lang-btn {{ $currLang === $lc ? 'active' : '' }}">{{ $ll }}</a>
                        @endforeach
                    </div>
                    <button type="button" class="mn-btn mn-btn-accent mn-btn-chamfer" onclick="mnOpenTestRide('')">
                        <i class="fas fa-motorcycle"></i> {{ $mn['btn_testride'] }}
                    </button>
                    <a href="tel:+{{ $waDigits }}" class="mn-btn mn-btn-dark mn-btn-chamfer">
                        <i class="fas fa-phone-alt"></i> {{ $mn['btn_call'] }}
                    </a>
                </div>

                <button type="button" class="mn-mobile-toggle" onclick="document.getElementById('mnMobileDrawer').classList.toggle('open')" aria-label="Menu">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>

        <div class="mn-mobile-drawer" id="mnMobileDrawer">
            <a href="{{ route('store.motos', $store->slug) }}">{{ $mn['nav_store'] ?? 'Store' }}</a>
            <a href="{{ route('store.slug', $store->slug) }}#univers">{{ $mn['nav_acc'] }}</a>
            <a href="{{ route('store.slug', $store->slug) }}#contact-footer">{{ $mn['nav_contact'] }}</a>
            <div style="margin-top: 12px; display:flex; gap:6px;">
                @foreach (['fr' => 'FR', 'en' => 'EN', 'ar' => 'AR'] as $lc => $ll)
                    <a href="{{ request()->fullUrlWithQuery(['lang' => $lc]) }}"
                       class="mn-lang-btn {{ $currLang === $lc ? 'active' : '' }}" style="flex:1;text-align:center;border:1px solid #e5e7eb;padding:8px;">{{ $ll }}</a>
                @endforeach
            </div>
            <div style="margin-top: 12px; display:flex; gap:8px;">
                <button type="button" class="mn-btn mn-btn-accent mn-btn-chamfer" style="flex:1;" onclick="mnOpenTestRide('')">{{ $mn['btn_testride'] }}</button>
                <a href="tel:+{{ $waDigits }}" class="mn-btn mn-btn-dark mn-btn-chamfer" style="flex:1; color:#fff; border:none;">{{ $mn['btn_call'] }}</a>
            </div>
        </div>
    </header>

    @yield('content')

    {{-- ── DARK MOTORSPORT FOOTER (Aligned with #pills-footer & mobi-nardo.com) ── --}}
    <footer class="mn-footer" id="contact-footer">
        <div class="mn-container">
            <div class="mn-footer-grid">
                <div>
                    <img src="{{ $footerLogoUrl }}" alt="{{ $store->name }}" class="mn-footer-logo"
                         onerror="this.style.display='none';">
                    <p style="line-height: 1.7; margin: 0 0 14px;">{{ $footerDesc }}</p>
                    <div style="font-size: 12px; color: var(--mn-accent); font-weight: 600; margin-bottom: 12px;">
                        {{ $mn['footer_tags'] }}
                    </div>
                    <div style="font-size: 12.5px; color: rgba(255,255,255,0.72); margin-bottom: 5px;">
                        <i class="fas fa-envelope" style="color: var(--mn-accent); margin-right: 6px;"></i>
                        {{ $mn['email'] }}
                    </div>
                    <div style="font-size: 12.5px; color: rgba(255,255,255,0.72); margin-bottom: 5px;">
                        <i class="fas fa-phone-alt" style="color: var(--mn-accent); margin-right: 6px;"></i>
                        {{ $waRaw ?: $mn['phone'] }}
                    </div>
                    <div style="font-size: 12.5px; color: rgba(255,255,255,0.72);">
                        <i class="fab fa-whatsapp" style="color: var(--mn-accent); margin-right: 6px;"></i>
                        {{ $waRaw ?: $mn['whatsapp'] }}
                    </div>
                </div>

                {{-- Quick Link Groups (aligned with theme10 Home-Footer-1) --}}
                @php
                    $qlGroups = [
                        ['hdrIdx' => 9,  'listIdx' => 10, 'nameKey' => 'homepage-header-quick-link-name-1', 'urlKey' => 'homepage-header-quick-link-1', 'fallbackTitle' => $mn['ql1_title']],
                        ['hdrIdx' => 11, 'listIdx' => 12, 'nameKey' => 'homepage-header-quick-link-name-2', 'urlKey' => 'homepage-header-quick-link-2', 'fallbackTitle' => $mn['ql2_title']],
                        ['hdrIdx' => 13, 'listIdx' => 14, 'nameKey' => 'homepage-header-quick-link-name-3', 'urlKey' => 'homepage-header-quick-link-3', 'fallbackTitle' => $mn['ql3_title']],
                    ];
                @endphp
                @foreach ($qlGroups as $gIdx => $grp)
                    @php
                        $grpTitle = $t10Field($grp['hdrIdx'], 1, $grp['fallbackTitle']);
                        $grpSec   = $getStoreThemeSetting[$grp['listIdx']] ?? [];
                        $links    = [];
                        if (!empty($grpSec[$grp['nameKey']]) && is_array($grpSec[$grp['nameKey']])) {
                            foreach ($grpSec[$grp['nameKey']] as $li => $label) {
                                $u = $grpSec[$grp['urlKey']][$li] ?? '#';
                                // Skip unmodified placeholder links like Accessories / About us / Status -> #
                                if (!empty($label) && !in_array(strtolower(trim($label)), ['accessories', 'about us', 'status'], true)) {
                                    $links[] = ['label' => $label, 'url' => $u];
                                }
                            }
                        }
                    @endphp
                    <div>
                        <h6>{{ $grpTitle }}</h6>
                        <ul>
                            @if (!empty($links))
                                @foreach ($links as $lk)
                                    <li><a href="{{ $lk['url'] }}">{{ $lk['label'] }}</a></li>
                                @endforeach
                            @elseif ($gIdx === 0)
                                <li><a href="{{ route('store.slug', $store->slug) }}">{{ $mn['nav_home'] }}</a></li>
                                <li><a href="{{ route('store.motos', $store->slug) }}">{{ $mn['btn_all_cat'] }}</a></li>
                                <li><a href="{{ route('store.slug', $store->slug) }}#marques">{{ $mn['nav_brands'] }}</a></li>
                                <li><a href="{{ route('store.slug', $store->slug) }}#apropos">{{ $mn['about_title'] }}</a></li>
                            @elseif ($gIdx === 1)
                                <li><a href="{{ route('store.motos', $store->slug) }}">Mobinardo {{ $mn['nav_motos'] }}</a></li>
                                <li><a href="{{ route('store.slug', $store->slug) }}#univers">Mobinardo {{ $mn['nav_toys'] }}</a></li>
                                <li><a href="{{ route('store.slug', $store->slug) }}#univers">Mobinardo {{ $mn['nav_acc'] }}</a></li>
                            @else
                                <li><a href="#" onclick="mnOpenTestRide(''); return false;">{{ $mn['btn_testride'] }}</a></li>
                                <li><a href="tel:+{{ $waDigits }}">{{ $mn['btn_call'] }} : {{ $waRaw ?: $mn['phone'] }}</a></li>
                                <li><a href="https://wa.me/{{ $waDigits }}" target="_blank">WhatsApp : {{ $waRaw ?: $mn['whatsapp'] }}</a></li>
                                <li><a href="mailto:contact@mobi-nardo.ma">contact@mobi-nardo.ma</a></li>
                            @endif
                        </ul>
                    </div>
                @endforeach
            </div>

            <div class="mn-footer-bottom">
                <div>{{ $footerNote }}</div>
                <div class="mn-socials">
                    @php
                        $socialSec = $getStoreThemeSetting[16] ?? [];
                        $icons = $socialSec['homepage-footer-2-social-icon'] ?? [];
                        $urls  = $socialSec['homepage-footer-2-social-link'] ?? [];
                    @endphp
                    @if (!empty($icons) && is_array($icons))
                        @foreach ($icons as $si => $iconHtml)
                            @if (!empty($urls[$si]))
                                <a href="{{ $urls[$si] }}" target="_blank" rel="noopener">{!! $iconHtml !!}</a>
                            @endif
                        @endforeach
                    @else
                        <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i></a>
                    @endif
                </div>
            </div>
        </div>
    </footer>

    {{-- ── GLOBAL TEST-RIDE MODAL ("Demander un essai") ── --}}
    <div class="mn-modal-backdrop" id="mnTestRideModal" onclick="if(event.target===this) mnCloseTestRide()">
        <div class="mn-modal-box">
            <div class="mn-modal-head">
                <div>
                    <div class="mn-display" style="font-size: 22px; font-weight: 800; color:#fff;">{{ __('Demander un essai') }}</div>
                    <div style="font-size: 12px; color: rgba(255,255,255,0.65);">{{ $store->name }}</div>
                </div>
                <button type="button" onclick="mnCloseTestRide()" style="background:none;border:none;color:#fff;font-size:22px;cursor:pointer;">&times;</button>
            </div>
            <div class="mn-modal-body">
                <form id="mnTestRideForm" onsubmit="mnSubmitTestRide(event)">
                    <div class="mn-field">
                        <label>{{ __('Modèle souhaité') }}</label>
                        <input type="text" id="mnTrMoto" placeholder="ex: Becane Ribeiro, Docker C50..." required>
                    </div>
                    <div class="mn-field">
                        <label>{{ __('Nom complet') }}</label>
                        <input type="text" id="mnTrName" placeholder="Votre nom" required>
                    </div>
                    <div class="mn-field">
                        <label>{{ __('Téléphone') }}</label>
                        <input type="tel" id="mnTrPhone" placeholder="06 XX XX XX XX" required>
                    </div>
                    <div class="mn-field">
                        <label>{{ __('Message / Date souhaitée') }}</label>
                        <textarea id="mnTrNote" rows="2" placeholder="Optionnel : jour souhaité, financement..."></textarea>
                    </div>
                    <button type="submit" class="mn-btn mn-btn-accent" style="width: 100%; padding: 12px;">
                        <i class="fab fa-whatsapp"></i> {{ __('Envoyer ma demande d\'essai') }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        const MN_WHATSAPP = @json($waDigits);
        function mnOpenTestRide(motoName) {
            const input = document.getElementById('mnTrMoto');
            if (input) input.value = motoName || '';
            document.getElementById('mnTestRideModal')?.classList.add('open');
        }
        function mnCloseTestRide() {
            document.getElementById('mnTestRideModal')?.classList.remove('open');
        }
        function mnSubmitTestRide(e) {
            e.preventDefault();
            const moto  = document.getElementById('mnTrMoto').value.trim();
            const name  = document.getElementById('mnTrName').value.trim();
            const phone = document.getElementById('mnTrPhone').value.trim();
            const note  = document.getElementById('mnTrNote').value.trim();
            const msg = `Bonjour, je souhaite demander un essai / informations :\n• Moto : ${moto}\n• Nom : ${name}\n• Téléphone : ${phone}` + (note ? `\n• Message : ${note}` : '');
            window.open(`https://wa.me/${MN_WHATSAPP}?text=${encodeURIComponent(msg)}`, '_blank');
            mnCloseTestRide();
        }
    </script>

    @if (($getStoreThemeSetting[15]['section_enable'] ?? 'off') == 'on' && !empty($getStoreThemeSetting[17]['inner-list'][0]['field_default_text']))
        <script>{!! $getStoreThemeSetting[17]['inner-list'][0]['field_default_text'] !!}</script>
    @endif

    @include('storefront.partials.footer')
</body>
</html>
