@extends('storefront.layout.theme10')

@section('page-title', $model->name . ' - ' . ($brand ? $brand->name . ' - ' : '') . $store->name)

@php
    $variant_img_url = rtrim(\App\Models\Utility::get_file('uploads/family_image/'), '/') . '/';
    $moto_media_url  = rtrim(\App\Models\Utility::get_file('uploads/moto_details/'), '/') . '/';

    // Distinct cylindrées & permits across this model's families
    $cylList = collect();
    $permList = collect();
    foreach ($families as $f) {
        $fd = $f->motoDetail ?? null;
        if ($fd && !empty($fd->cylindree)) $cylList->push($fd->cylindree);
        if ($fd && !empty($fd->permit_label)) $permList->push($fd->permit_label);
    }
    $cylList  = $cylList->unique()->values();
    $permList = $permList->unique()->values();
@endphp

@push('css-page')
<style>
    /* ── QJMOTOR FAMILLE SHOWCASE BANNER (IMAGE 5) ── */
    .qj-model-hero {
        position: relative;
        background:
            radial-gradient(ellipse at 70% 35%, rgba(255, 90, 0, 0.55) 0%, transparent 55%),
            radial-gradient(ellipse at 25% 70%, rgba(220, 38, 38, 0.45) 0%, transparent 55%),
            linear-gradient(180deg, #0b0d12 0%, #171923 62%, #ffffff 100%);
        padding: 54px 0 70px;
        text-align: center;
    }
    .qj-crumb {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: rgba(255,255,255,0.7);
        margin-bottom: 14px;
    }
    .qj-crumb a { color: rgba(255,255,255,0.75); text-decoration: none; }
    .qj-crumb a:hover { color: #fff; }
    .qj-model-title {
        font-size: clamp(2.6rem, 5.5vw, 4.4rem);
        font-weight: 900;
        color: #fff;
        margin: 0 0 12px;
        letter-spacing: 0.04em;
    }
    .qj-title-rule {
        width: 48px;
        height: 3px;
        background: #fff;
        margin: 0 auto 24px;
    }
    .qj-dropdown-bar {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 24px;
    }
    .qj-dropdown-bar select {
        background: #fff;
        color: #111827;
        border: none;
        border-radius: 3px;
        padding: 11px 22px;
        font-family: 'Barlow Condensed', sans-serif;
        font-size: 15px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        min-width: 175px;
        box-shadow: 0 8px 24px rgba(0,0,0,0.22);
        cursor: pointer;
    }
    .qj-model-desc {
        max-width: 680px;
        margin: 0 auto;
        font-size: 14px;
        line-height: 1.65;
        color: #1f2937;
        font-weight: 500;
        background: rgba(255,255,255,0.78);
        backdrop-filter: blur(6px);
        padding: 12px 20px;
        border-radius: 8px;
    }

    /* ── 3-COLUMN STUDIO FAMILLE CARDS (IMAGE 5) ── */
    .qj-families-sec { padding: 36px 0 88px; background: #fff; }
    .qj-families-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 36px 28px;
    }
    .qj-fam-card {
        text-decoration: none;
        color: inherit;
        display: flex;
        flex-direction: column;
        padding: 16px 16px 20px;
        border-radius: 12px;
        border: 1.5px solid transparent;
        transition: all 0.22s ease;
    }
    .qj-fam-card:hover {
        border-color: var(--mn-accent);
        box-shadow: 0 20px 42px rgba(10, 11, 13, 0.09);
        transform: translateY(-5px);
    }
    .qj-fam-img {
        height: 225px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 10px;
        margin-bottom: 14px;
    }
    .qj-fam-img img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        transition: transform 0.28s ease;
    }
    .qj-fam-card:hover .qj-fam-img img { transform: scale(1.07); }
    .qj-fam-name {
        font-family: 'Barlow Condensed', sans-serif;
        font-size: 26px;
        font-weight: 900;
        text-transform: uppercase;
        color: #0a0b0d;
        margin: 0 0 10px;
    }
    .qj-fam-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 10px;
    }
    .qj-pill-red {
        background: var(--mn-accent);
        color: #fff;
        font-size: 11.5px;
        font-weight: 800;
        padding: 4px 12px;
        border-radius: 999px;
    }
    .qj-pill-outline {
        background: #fff;
        color: var(--mn-accent);
        border: 1.5px solid rgba(255, 90, 0, 0.55);
        font-size: 11.5px;
        font-weight: 800;
        padding: 3px 12px;
        border-radius: 999px;
    }
    .qj-fam-swatches {
        display: flex;
        gap: 7px;
        align-items: center;
        margin-top: 4px;
    }
    .qj-fam-dot {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        border: 1.5px solid rgba(0,0,0,0.22);
    }

    @media (max-width: 991px) {
        .qj-families-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 576px) {
        .qj-families-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
<main>
    <section class="qj-model-hero">
        <div class="mn-container">
            <div class="qj-crumb">
                <a href="{{ route('store.slug', $store->slug) }}">{{ __('Accueil') }}</a>
                <span> / </span>
                @if ($brand)
                    <a href="{{ route('store.brand.view', [$store->slug, $brand->id]) }}">{{ $brand->name }}</a>
                    <span> / </span>
                @endif
                <span style="color:#fff;">{{ $model->name }}</span>
            </div>

            <h1 class="mn-display qj-model-title">{{ $model->name }}</h1>
            <div class="qj-title-rule"></div>

            <div class="qj-dropdown-bar">
                <select id="qjSwitchModel" onchange="if(this.value) window.location.href=this.value;">
                    @foreach ($siblingModels as $sm)
                        <option value="{{ route('store.model.view', [$store->slug, $sm->id]) }}" {{ $sm->id === $model->id ? 'selected' : '' }}>
                            {{ strtoupper($sm->name) }}
                        </option>
                    @endforeach
                </select>

                <select id="qjFilterCyl">
                    <option value="">{{ __('CYLINDRÉE') }}</option>
                    @foreach ($cylList as $cyl)
                        <option value="{{ strtolower($cyl) }}">{{ strtoupper($cyl) }}</option>
                    @endforeach
                </select>

                <select id="qjFilterPermit">
                    <option value="">{{ __('TYPE DE PERMIS') }}</option>
                    @foreach ($permList as $pm)
                        <option value="{{ strtolower($pm) }}">{{ strtoupper($pm) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="qj-model-desc">
                {{ __('Découvrez la gamme') }} <strong>{{ $brand ? $brand->name . ' ' : '' }}{{ $model->name }}</strong> {{ __('disponible chez') }} {{ $store->name }}.
                {{ __('Cliquez sur une version pour voir sa présentation, ses photos, sa vidéo, son financement et sa fiche technique complète.') }}
            </div>
        </div>
    </section>

    <section class="qj-families-sec">
        <div class="mn-container">
            <div class="qj-families-grid" id="qjFamiliesGrid">
                @forelse ($families as $fam)
                    @php
                        $fd = $fam->motoDetail ?? null;
                        $thumb = ($fd && !empty($fd->hero_image)) ? ($moto_media_url . $fd->hero_image) : (!empty($fam->image) ? $variant_img_url . $fam->image : null);
                        $priceTxt = ($fd && !empty($fd->display_price))
                            ? $fd->display_price
                            : ($fam->price > 0 ? number_format($fam->price, 0, ',', ' ') . ' MAD' : '');
                    @endphp
                    <a href="{{ route('store.moto.detail', [$store->slug, $fam->id]) }}"
                       class="qj-fam-card"
                       data-cyl="{{ strtolower($fd->cylindree ?? '') }}"
                       data-permit="{{ strtolower($fd->permit_label ?? '') }}">
                        <div class="qj-fam-img">
                            @if ($thumb)
                                <img src="{{ $thumb }}" alt="{{ $fam->name }}">
                            @else
                                <i class="fas fa-motorcycle" style="font-size: 72px; color: #d1d5db;"></i>
                            @endif
                        </div>
                        <h3 class="qj-fam-name">{{ $fam->name }}</h3>
                        <div class="qj-fam-pills">
                            <span class="qj-pill-red">{{ $model->name }}</span>
                            @if ($fd && !empty($fd->permit_label))
                                <span class="qj-pill-outline">{{ $fd->permit_label }}</span>
                            @elseif ($fam->available_quantity > 0)
                                <span class="qj-pill-outline">{{ __('En stock') }} ({{ $fam->available_quantity }})</span>
                            @endif
                            @if ($fd && !empty($fd->cylindree))
                                <span class="qj-pill-outline">{{ strtoupper($fd->cylindree) }}</span>
                            @elseif ($priceTxt)
                                <span class="qj-pill-outline">{{ $priceTxt }}</span>
                            @endif
                        </div>
                        @if ($fd && !empty($fd->colors) && is_array($fd->colors))
                            <div class="qj-fam-swatches">
                                @foreach ($fd->colors as $col)
                                    <span class="qj-fam-dot" style="background: {{ $col['hex'] ?? '#111' }};" title="{{ $col['name'] ?? '' }}"></span>
                                @endforeach
                            </div>
                        @endif
                    </a>
                @empty
                    <div style="grid-column: 1 / -1; text-align:center; padding: 60px; color: #64748b;">
                        {{ __('Aucune famille disponible dans ce modèle pour le moment.') }}
                    </div>
                @endforelse
            </div>
        </div>
    </section>
</main>

<script>
(function() {
    const cylSel  = document.getElementById('qjFilterCyl');
    const permSel = document.getElementById('qjFilterPermit');
    const cards   = Array.from(document.querySelectorAll('#qjFamiliesGrid .qj-fam-card'));

    function filterFam() {
        const c = cylSel.value;
        const p = permSel.value;
        cards.forEach(card => {
            const okC = !c || card.dataset.cyl === c;
            const okP = !p || card.dataset.permit === p;
            card.style.display = (okC && okP) ? 'flex' : 'none';
        });
    }
    cylSel.addEventListener('change', filterFam);
    permSel.addEventListener('change', filterFam);
})();
</script>
@endsection
