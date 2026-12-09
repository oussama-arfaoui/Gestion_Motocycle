@php
    $curEditLang = $editLang ?? 'fr';
    $curBaseLang = $baseLang ?? 'fr';
    $curDefaultLang = $defaultLang ?? 'fr';
    $langItems = [
        'fr' => ['code' => 'FR', 'label' => 'Français'],
        'en' => ['code' => 'EN', 'label' => 'English'],
        'ar' => ['code' => 'AR', 'label' => 'العربية'],
    ];
@endphp
<div class="col-12 d-flex flex-wrap align-items-center justify-content-end gap-2 mb-3">
    <div class="d-inline-flex align-items-center bg-light border rounded p-1 gap-1" title="{{ __('Choisir la version linguistique à modifier') }}">
        <span class="px-2 small fw-semibold text-muted d-none d-md-inline">
            <i class="ti ti-world me-1"></i>{{ __('Langue') }}:
        </span>
        @foreach ($langItems as $lCode => $lInfo)
            <a href="{{ route('store.editproducts', [$store->slug, $theme]) }}?edit_lang={{ $lCode }}"
               class="btn btn-sm theme-lang-switch-btn {{ $curEditLang === $lCode ? 'btn-primary text-white' : 'btn-light text-dark' }}"
               data-lang="{{ $lCode }}"
               title="{{ $lInfo['label'] }}{{ $curDefaultLang === $lCode ? ' (' . __('Par défaut') . ')' : '' }}">
                <span class="fw-bold">{{ $lInfo['code'] }}</span>
                @if ($curDefaultLang === $lCode)
                    <i class="ti ti-star-filled ms-1" style="font-size: 11px;"></i>
                @endif
            </a>
        @endforeach
    </div>

    @if ($curEditLang !== $curBaseLang)
        <button type="button"
                class="btn mb-0 btn-outline-dark theme-auto-translate-btn"
                data-source-lang="{{ $curBaseLang }}"
                data-target-lang="{{ $curEditLang }}"
                title="{{ __('Traduire automatiquement depuis la langue de base') }} ({{ strtoupper($curBaseLang) }} → {{ strtoupper($curEditLang) }})">
            <i class="ti ti-language me-1"></i>
            {{ __('Auto-Traduction') }} ({{ strtoupper($curBaseLang) }} → {{ strtoupper($curEditLang) }})
        </button>
    @else
        <button type="button"
                class="btn mb-0 btn-outline-secondary theme-auto-translate-btn"
                data-source-lang="{{ $curBaseLang }}"
                data-target-lang="{{ $curEditLang === 'fr' ? 'en' : 'fr' }}"
                disabled
                title="{{ __('Sélectionnez une autre langue (FR / EN / AR) pour traduire depuis') }} {{ strtoupper($curBaseLang) }}">
            <i class="ti ti-language me-1"></i>
            {{ __('Auto-Traduction') }} ({{ __('Base') }}: {{ strtoupper($curBaseLang) }})
        </button>
    @endif

    <button type="submit" class="btn mb-0 btn-primary submit_all">
        <i data-feather="check-circle" class="me-2"></i>{{ __('Save Changes') }}
    </button>
</div>
