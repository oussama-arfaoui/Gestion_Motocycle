@php
$brand_logo = rtrim(\App\Models\Utility::get_file('uploads/brand_image/'), '/');
$category_img_base = rtrim(\App\Models\Utility::get_file('uploads/category_image/'), '/');
$family_img_base = rtrim(\App\Models\Utility::get_file('uploads/family_image/'), '/');
$default_brand_fallback = asset('assets/storefront/category-2.jpeg');
$canCreate = \Auth::user()->type === 'Owner' || \Auth::user()->can('Create Brand') || \Auth::user()->can('Manage Brands') || \Auth::user()->can('Manage Products');
$canEdit   = \Auth::user()->type === 'Owner' || \Auth::user()->can('Edit Brand')   || \Auth::user()->can('Manage Brands') || \Auth::user()->can('Manage Products');
$canDelete = \Auth::user()->type === 'Owner' || \Auth::user()->can('Delete Brand') || \Auth::user()->can('Manage Brands') || \Auth::user()->can('Manage Products');
@endphp
@extends('layouts.admin')

@section('page-title')
    {{ __('Boutique') }}
@endsection

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{__('Tableau de bord')}}</a></li>
<li class="breadcrumb-item active" aria-current="page">{{__('Boutique')}}</li>
@endsection

@section('content')
<!-- Professional Header with Stats -->
<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h2 class="fw-bold mb-2">{{ __('Catalogue des Marques') }}</h2>
                <p class="text-muted mb-0">{{ __('Gérez votre catalogue : Marque → Modèle → Famille → Numéro de châssis') }}</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#exportStockModal">
                    <i class="ti ti-file-export me-1"></i> {{ __('Exporter') }}
                </button>
                @if($canCreate)
                <button class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#importStockModal">
                    <i class="ti ti-file-import me-1"></i> {{ __('Importer') }}
                </button>
                @endif
                @if($canDelete)
                <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#clearStockModal">
                    <i class="ti ti-trash-x me-1"></i> {{ __('Vider Stock') }}
                </button>
                @endif
                <button class="btn btn-outline-primary" onclick="analyzeAllStock()">
                    <i class="ti ti-chart-bar me-1"></i> {{ __('Analyser Stock') }}
                </button>
                @if($canCreate)
                <a href="#" class="btn btn-primary"
                   data-ajax-popup="true"
                   data-size="md"
                   data-url="{{ route('brands.create') }}"
                   data-title="{{ __('Ajouter une marque') }}">
                    <i class="ti ti-plus me-1"></i> {{ __('Nouvelle Marque') }}
                </a>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Stats Cards -->
@if (session('import_report'))
@php
    $rep = session('import_report');
    $invCnt = $rep['invoiced_count'] ?? 0;
    $exCnt  = $rep['existing_count'] ?? 0;
    $empCnt = $rep['empty_count'] ?? 0;
    $activeImpTab = $invCnt > 0 ? 'invoiced' : ($exCnt > 0 ? 'existing' : ($empCnt > 0 ? 'empty' : 'imported'));
@endphp
<div class="row mb-4" id="importReportCard">
    <div class="col-12">
        <div class="card border {{ $invCnt > 0 ? 'border-danger' : 'border-info' }} shadow-sm">
            <div class="card-header bg-light d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <strong class="text-dark"><i class="ti ti-report-analytics {{ $invCnt > 0 ? 'text-danger' : 'text-info' }} me-1"></i>{{ __('Rapport d\'importation') }}</strong>
                    <span class="text-muted small">({{ $rep['file_name'] ?? '' }})</span>
                    <span class="badge bg-success">{{ __('Importés') }} : {{ $rep['imported_count'] ?? 0 }}</span>
                    @if ($invCnt > 0)
                        <span class="badge bg-danger"><i class="ti ti-alert-triangle me-1"></i>{{ __('Déjà facturés (Commandes)') }} : {{ $invCnt }}</span>
                    @endif
                    <span class="badge bg-warning text-dark">{{ __('Déjà en stock') }} : {{ $exCnt }}</span>
                    <span class="badge bg-secondary">{{ __('Sans châssis / Vides') }} : {{ $empCnt }}</span>
                    @if (!empty($rep['invalid_dates']))
                        <span class="badge bg-danger">{{ __('Dates invalides') }} : {{ $rep['invalid_dates'] }}</span>
                    @endif
                </div>
                <button type="button" class="btn-close" onclick="document.getElementById('importReportCard').remove()" aria-label="Close"></button>
            </div>
            <div class="card-body p-3">
                @if ($invCnt > 0)
                    <div class="alert alert-danger py-2 px-3 small mb-3">
                        <i class="ti ti-alert-triangle me-1"></i>
                        <strong>{{ __('Attention :') }}</strong> {{ __(':count numéro(s) de châssis de ce fichier sont DÉJÀ facturés dans /chassis-orders et n\'ont PAS été ajoutés au stock.', ['count' => $invCnt]) }}
                    </div>
                @endif
                <ul class="nav nav-tabs nav-tabs-sm mb-3" role="tablist">
                    @if ($invCnt > 0)
                    <li class="nav-item">
                        <a class="nav-link text-danger fw-bold {{ $activeImpTab === 'invoiced' ? 'active' : '' }}" data-bs-toggle="tab" href="#impTabInvoiced" role="tab">
                            <i class="ti ti-file-invoice me-1"></i>{{ __('Déjà facturés (Bloqués)') }} ({{ $invCnt }})
                        </a>
                    </li>
                    @endif
                    <li class="nav-item">
                        <a class="nav-link {{ $activeImpTab === 'existing' ? 'active' : '' }}" data-bs-toggle="tab" href="#impTabExisting" role="tab">
                            <i class="ti ti-alert-circle text-warning me-1"></i>{{ __('Déjà en stock') }} ({{ $exCnt }})
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $activeImpTab === 'empty' ? 'active' : '' }}" data-bs-toggle="tab" href="#impTabEmpty" role="tab">
                            <i class="ti ti-file-off text-secondary me-1"></i>{{ __('Lignes sans châssis') }} ({{ $empCnt }})
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $activeImpTab === 'imported' ? 'active' : '' }}" data-bs-toggle="tab" href="#impTabImported" role="tab">
                            <i class="ti ti-circle-check text-success me-1"></i>{{ __('Nouveaux importés') }} ({{ $rep['imported_count'] ?? 0 }})
                        </a>
                    </li>
                    @if (!empty($rep['invalid_date_rows']))
                    <li class="nav-item">
                        <a class="nav-link text-danger" data-bs-toggle="tab" href="#impTabBadDates" role="tab">
                            <i class="ti ti-calendar-off me-1"></i>{{ __('Dates non reconnues') }} ({{ count($rep['invalid_date_rows']) }})
                        </a>
                    </li>
                    @endif
                </ul>

                <div class="tab-content">
                    {{-- Already Invoiced in /chassis-orders (Blocked) --}}
                    @if ($invCnt > 0)
                    <div class="tab-pane fade {{ $activeImpTab === 'invoiced' ? 'show active' : '' }}" id="impTabInvoiced">
                        <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                            <table class="table table-sm table-bordered table-hover mb-0 align-middle">
                                <thead class="table-danger sticky-top">
                                    <tr>
                                        <th style="width:75px;">{{ __('Ligne') }}</th>
                                        <th>{{ __('Numéro de châssis') }}</th>
                                        <th>{{ __('N° Facture') }}</th>
                                        <th>{{ __('Client') }}</th>
                                        <th style="width:110px;">{{ __('Statut') }}</th>
                                        <th style="width:110px;">{{ __('Date Facture') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rep['invoiced_rows'] as $iv)
                                        <tr>
                                            <td><span class="badge bg-light text-dark border">#{{ $iv['row'] }}</span></td>
                                            <td class="fw-bold font-monospace text-danger">{{ $iv['chassis'] }}</td>
                                            <td><span class="badge bg-dark">{{ $iv['order_number'] }}</span></td>
                                            <td class="small fw-semibold">{{ $iv['customer_name'] }}</td>
                                            <td><span class="badge {{ $iv['status'] === __('Validée') ? 'bg-success' : 'bg-warning text-dark' }}">{{ $iv['status'] }}</span></td>
                                            <td class="small">{{ $iv['order_date'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    {{-- Existing / Skipped duplicates in stock --}}
                    <div class="tab-pane fade {{ $activeImpTab === 'existing' ? 'show active' : '' }}" id="impTabExisting">
                        @if (!empty($rep['existing_rows']))
                            <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                <table class="table table-sm table-bordered table-hover mb-0 align-middle">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th style="width:80px;">{{ __('Ligne') }}</th>
                                            <th>{{ __('Numéro de châssis') }}</th>
                                            <th>{{ __('Marque / Modèle / Famille') }}</th>
                                            <th style="width:110px;">{{ __('Date') }}</th>
                                            <th>{{ __('Raison') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($rep['existing_rows'] as $er)
                                            <tr>
                                                <td><span class="badge bg-light text-dark border">#{{ $er['row'] }}</span></td>
                                                <td class="fw-bold font-monospace">{{ $er['chassis'] }}</td>
                                                <td class="small">{{ $er['brand'] }} → {{ $er['model'] }} → {{ $er['family'] }}</td>
                                                <td class="small">{{ $er['date'] }}</td>
                                                <td class="small text-warning-emphasis">{{ $er['reason'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-muted small">{{ __('Aucun numéro de châssis ignoré.') }}</div>
                        @endif
                    </div>

                    {{-- Empty / non-chassis lines (e.g. TOTAL row) --}}
                    <div class="tab-pane fade {{ $activeImpTab === 'empty' ? 'show active' : '' }}" id="impTabEmpty">
                        @if (!empty($rep['empty_rows']))
                            <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                                <table class="table table-sm table-bordered mb-0 align-middle">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th style="width:80px;">{{ __('Ligne') }}</th>
                                            <th>{{ __('Contenu de la ligne') }}</th>
                                            <th>{{ __('Raison') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($rep['empty_rows'] as $em)
                                            <tr>
                                                <td><span class="badge bg-light text-dark border">#{{ $em['row'] }}</span></td>
                                                <td class="small font-monospace">{{ $em['preview'] }}</td>
                                                <td class="small text-muted">{{ $em['reason'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-muted small">{{ __('Aucune ligne vide ou sans châssis.') }}</div>
                        @endif
                    </div>

                    {{-- Newly imported rows --}}
                    <div class="tab-pane fade {{ $activeImpTab === 'imported' ? 'show active' : '' }}" id="impTabImported">
                        @if (!empty($rep['imported_rows']))
                            <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                <table class="table table-sm table-bordered table-hover mb-0 align-middle">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th style="width:80px;">{{ __('Ligne') }}</th>
                                            <th>{{ __('Numéro de châssis') }}</th>
                                            <th>{{ __('Marque / Modèle / Famille') }}</th>
                                            <th style="width:110px;">{{ __('Date') }}</th>
                                            <th style="width:110px;">{{ __('Lieu') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($rep['imported_rows'] as $ir)
                                            <tr>
                                                <td><span class="badge bg-light text-dark border">#{{ $ir['row'] }}</span></td>
                                                <td class="fw-bold font-monospace text-success">{{ $ir['chassis'] }}</td>
                                                <td class="small">{{ $ir['brand'] }} → {{ $ir['model'] }} → {{ $ir['family'] }}</td>
                                                <td class="small">{{ $ir['date'] }}</td>
                                                <td><span class="badge {{ $ir['location'] === 'SHOW-ROOM' ? 'bg-success' : 'bg-secondary' }}">{{ $ir['location'] }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-muted small">{{ __('Aucun nouveau numéro de châssis importé.') }}</div>
                        @endif
                    </div>

                    @if (!empty($rep['invalid_date_rows']))
                    <div class="tab-pane fade" id="impTabBadDates">
                        <div class="table-responsive" style="max-height: 240px; overflow-y: auto;">
                            <table class="table table-sm table-bordered mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:80px;">{{ __('Ligne') }}</th>
                                        <th>{{ __('Numéro de châssis') }}</th>
                                        <th>{{ __('Date brute non reconnue') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rep['invalid_date_rows'] as $bd)
                                        <tr>
                                            <td><span class="badge bg-light text-dark border">#{{ $bd['row'] }}</span></td>
                                            <td class="font-monospace">{{ $bd['chassis'] }}</td>
                                            <td class="text-danger">{{ $bd['raw_date'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card border-0 shadow-sm h-100 kpi-card kpi-card-stock">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div>
                    <div class="kpi-label">{{ __('Stock Total Moto') }}</div>
                    <h2 class="kpi-value mb-1" id="total-stock">-</h2>
                    <div class="kpi-sub">
                        {{ __('Show-Room') }}: <strong id="total-showroom">0</strong> • {{ __('Dépôt') }}: <strong id="total-depot">0</strong>
                    </div>
                </div>
                <div class="kpi-icon-box">
                    <i class="ti ti-motorbike"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card border-0 shadow-sm h-100 kpi-card kpi-card-brands">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div>
                    <div class="kpi-label">{{ __('Total Marques') }}</div>
                    <h2 class="kpi-value mb-0" id="total-brands">{{ $brands->count() }}</h2>
                    <div class="kpi-sub">{{ __('Catalogue actif') }}</div>
                </div>
                <div class="kpi-icon-box">
                    <i class="ti ti-building"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card border-0 shadow-sm h-100 kpi-card kpi-card-models">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div>
                    <div class="kpi-label">{{ __('Total Modèles') }}</div>
                    <h2 class="kpi-value mb-0" id="total-models">-</h2>
                    <div class="kpi-sub">{{ __('Modèles enregistrés') }}</div>
                </div>
                <div class="kpi-icon-box">
                    <i class="ti ti-car"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card border-0 shadow-sm h-100 kpi-card kpi-card-families">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div>
                    <div class="kpi-label">{{ __('Total Familles') }}</div>
                    <h2 class="kpi-value mb-0" id="total-families">-</h2>
                    <div class="kpi-sub">{{ __('Familles / Variantes') }}</div>
                </div>
                <div class="kpi-icon-box">
                    <i class="ti ti-folders"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card border-0 shadow-sm bg-light">
            <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2 small fw-semibold">
                    <span class="badge bg-primary px-2 py-1">{{ __('Marque') }} : <span id="chain-brands">{{ $brands->count() }}</span></span>
                    <i class="ti ti-arrow-right text-muted"></i>
                    <span class="badge bg-success px-2 py-1">{{ __('Modèle') }} : <span id="chain-models">0</span></span>
                    <i class="ti ti-arrow-right text-muted"></i>
                    <span class="badge bg-info px-2 py-1">{{ __('Famille') }} : <span id="chain-families">0</span></span>
                    <i class="ti ti-arrow-right text-muted"></i>
                    <span class="badge bg-warning text-dark px-2 py-1">{{ __('Numéro de châssis / REF') }} : <span id="chain-stock">0</span></span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-1" id="yearQuickPills">
                    <span class="small text-muted me-1"><i class="ti ti-calendar me-1"></i>{{ __('Année') }} :</span>
                    <button type="button" class="btn btn-xs btn-primary py-0 px-2 year-pill-btn active" data-year="all">{{ __('Toutes') }}</button>
                </div>
            </div>
        </div>
    </div>
    {{-- Collapsible Group-by-Year Breakdown Table --}}
    <div class="col-12 mt-2 d-none" id="groupByYearPanel">
        <div class="card border border-primary shadow-sm">
            <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                <strong class="small text-dark"><i class="ti ti-calendar-stats text-primary me-1"></i>{{ __('Stock groupé par année') }}</strong>
                <button type="button" class="btn-close btn-sm" onclick="document.getElementById('groupByYearPanel').classList.add('d-none')" aria-label="Close"></button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">{{ __('Année') }}</th>
                                <th class="text-center">{{ __('Stock Total Moto') }}</th>
                                <th class="text-center">{{ __('Show-Room') }}</th>
                                <th class="text-center">{{ __('Dépôt') }}</th>
                                <th class="text-center">{{ __('Marques') }}</th>
                                <th class="text-center">{{ __('Modèles') }}</th>
                                <th class="text-center">{{ __('Familles') }}</th>
                                <th class="text-end pe-3">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody id="groupByYearTbody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Search and Filters -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">{{ __('Recherche rapide') }}</label>
                        <div class="position-relative">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="ti ti-search text-muted"></i>
                                </span>
                                <input type="text" class="form-control border-start-0" id="quickSearch" autocomplete="off"
                                       placeholder="{{ __('Marque, modèle, famille ou N° châssis...') }}">
                                <button type="button" class="btn btn-outline-secondary d-none" id="quickSearchClearBtn" title="{{ __('Effacer') }}">
                                    <i class="ti ti-x"></i>
                                </button>
                            </div>
                            <div id="quickSearchDropdown" class="shadow-lg border rounded-3 bg-white position-absolute start-0 end-0 mt-1 d-none"
                                 style="z-index: 1055; max-height: 360px; overflow-y: auto;"></div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">{{ __('Année') }}</label>
                        <select class="form-select" id="filterYear">
                            <option value="all">{{ __('Toutes les années') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">{{ __('Filtrer par') }}</label>
                        <select class="form-select" id="filterType">
                            <option value="all">{{ __('Tout afficher') }}</option>
                            <option value="with-stock">{{ __('Avec stock') }}</option>
                            <option value="without-stock">{{ __('Sans stock') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">{{ __('Trier par') }}</label>
                        <select class="form-select" id="sortBy">
                            <option value="name">{{ __('Nom (A-Z)') }}</option>
                            <option value="name-desc">{{ __('Nom (Z-A)') }}</option>
                            <option value="stock">{{ __('Stock (croissant)') }}</option>
                            <option value="stock-desc">{{ __('Stock (décroissant)') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-outline-primary w-100" id="toggleGroupByYearBtn">
                            <i class="ti ti-calendar-stats me-1"></i>{{ __('Par année') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Navigation Breadcrumb -->
<div class="row mb-3">
    <div class="col-12">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button id="back-btn" type="button" class="btn btn-dark btn-sm fw-semibold align-items-center gap-1" onclick="goBack()" style="display: none; border-radius: 8px; padding: 6px 14px;">
                        <i class="ti ti-arrow-left"></i>
                        <span id="back-btn-label">{{ __('Retour') }}</span>
                    </button>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 bg-transparent px-1 py-1 align-items-center" id="breadcrumb-nav">
                            <li class="breadcrumb-item active" aria-current="page">
                                <span class="brand-crumb-active">
                                    <i class="ti ti-building me-1"></i>{{ __('Marques') }}
                                </span>
                            </li>
                        </ol>
                    </nav>
                </div>
                <span class="small text-muted d-none d-md-inline" id="hierarchy-hint">
                    {{ __('Marque → Modèle → Famille → Numéro de châssis') }}
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <!-- Content Container -->
                <div id="hierarchy-content">
                    <!-- Brands Level -->
                    <div id="brands-level" class="hierarchy-level">
                        @if ($brands->isEmpty())
                            <div class="text-center py-5">
                                <div class="mb-4">
                                    <i class="ti ti-building text-muted" style="font-size: 5rem;"></i>
                                </div>
                                <h4 class="text-muted mb-2">{{ __('Aucune marque trouvée') }}</h4>
                                <p class="text-muted mb-4">{{ __('Commencez par ajouter votre première marque pour gérer votre catalogue') }}</p>
                                @if($canCreate)
                                <a href="#" class="btn btn-primary btn-lg"
                                   data-ajax-popup="true"
                                   data-url="{{ route('brands.create') }}"
                                   data-title="{{ __('Ajouter une marque') }}">
                                    <i class="ti ti-plus me-2"></i>{{ __('Ajouter votre première marque') }}
                                </a>
                                @endif
                            </div>
                        @else
                            <div class="p-4">
                                <div class="row g-4" id="brands-grid">
                                    @foreach ($brands as $brand)
                                        @php
                                            $initModelsCount   = $brand->categories->count();
                                            $initFamiliesCount = $brand->categories->sum(fn($c) => $c->variants->count());
                                            $initStockCount    = $brand->categories->sum(fn($c) => $c->variants->sum(fn($v) => $v->chassisNumbers->count()));
                                        @endphp
                                        <div class="col-xl-3 col-lg-4 col-md-6">
                                            <div class="card shadow-sm h-100 brand-card" data-brand-id="{{ $brand->id }}" style="cursor:pointer;"
                                                 onclick="if(!event.target.closest('.brand-card-actions') && !event.target.closest('button') && !event.target.closest('a')){ handleDrillDown(this.querySelector('.drill-down-btn')); }">
                                                @if($canEdit || $canDelete)
                                                <div class="dropdown brand-card-actions" onclick="event.stopPropagation();">
                                                    <button class="btn btn-sm brand-dots-btn" data-bs-toggle="dropdown" aria-label="Actions">
                                                        <i class="ti ti-dots-vertical"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                        @if($canEdit)
                                                        <li>
                                                            <a href="#!" class="dropdown-item"
                                                               data-url="{{ route('brands.edit', $brand->id) }}"
                                                               data-ajax-popup="true"
                                                               data-title="{{ __('Modifier la marque') }}">
                                                                <i class="ti ti-edit me-2"></i>{{ __('Modifier') }}
                                                            </a>
                                                        </li>
                                                        @endif
                                                        @if($canEdit && $canDelete)<li><hr class="dropdown-divider"></li>@endif
                                                        @if($canDelete)
                                                        <li>
                                                            <a href="#!" class="dropdown-item text-danger bs-pass-para"
                                                               data-title="{{ __('Supprimer la marque') }}"
                                                               data-confirm="{{ __('Êtes-vous sûr?') }}"
                                                               data-text="{{ __('Cette action ne peut pas être annulée. Voulez-vous continuer?') }}"
                                                               data-confirm-yes="delete-form-{{ $brand->id }}">
                                                                <i class="ti ti-trash me-2"></i>{{ __('Supprimer') }}
                                                            </a>
                                                            {!! Form::open(['method' => 'DELETE', 'route' => ['brands.destroy', $brand->id], 'id' => 'delete-form-' . $brand->id]) !!}
                                                            {!! Form::close() !!}
                                                        </li>
                                                        @endif
                                                    </ul>
                                                </div>
                                                @endif

                                                <div class="card-body d-flex flex-column text-center p-3">
                                                    <div class="brand-logo-stage">
                                                        <img src="{{ $brand->brand_img ? ($brand_logo . '/' . $brand->brand_img) : $default_brand_fallback }}"
                                                             alt="{{ $brand->name }}"
                                                             onerror="this.onerror=null;this.src='{{ $default_brand_fallback }}';"
                                                             class="brand-logo-img">
                                                    </div>

                                                    <h5 class="card-title fw-bold mb-1 text-truncate" title="{{ $brand->name }}">{{ $brand->name }}</h5>
                                                    <div class="mb-3">
                                                        <span class="brand-type-pill">{{ __('Marque') }}</span>
                                                    </div>

                                                    <div class="brand-stats-pill d-flex justify-content-between align-items-center mb-3 mt-auto">
                                                        <div class="text-center flex-fill">
                                                            <div class="brand-stat-num text-primary" id="brand-models-{{ $brand->id }}">{{ $initModelsCount }}</div>
                                                            <div class="brand-stat-lbl">{{ __('Modèle') }}</div>
                                                        </div>
                                                        <i class="ti ti-arrow-right text-muted opacity-50" style="font-size: 11px;"></i>
                                                        <div class="text-center flex-fill">
                                                            <div class="brand-stat-num text-info" id="brand-families-{{ $brand->id }}">{{ $initFamiliesCount }}</div>
                                                            <div class="brand-stat-lbl">{{ __('Famille') }}</div>
                                                        </div>
                                                        <i class="ti ti-arrow-right text-muted opacity-50" style="font-size: 11px;"></i>
                                                        <div class="text-center flex-fill">
                                                            <div class="brand-stat-num text-success" id="brand-stock-{{ $brand->id }}">{{ $initStockCount }}</div>
                                                            <div class="brand-stat-lbl">{{ __('Châssis / REF') }}</div>
                                                        </div>
                                                    </div>

                                                    <button class="btn btn-primary w-100 drill-down-btn brand-view-btn"
                                                            data-level="models"
                                                            data-brand-id="{{ $brand->id }}"
                                                            data-brand-name="{{ $brand->name }}"
                                                            onclick="handleDrillDown(this)">
                                                        {{ __('Voir les modèles') }} <i class="ti ti-arrow-right ms-1"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="row mt-4">
                                    <div class="col-12" id="brands-pagination-bar"></div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- Models Level (Hidden by default) -->
                    <div id="models-level" class="hierarchy-level" style="display: none;">
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">{{ __('Chargement...') }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Families Level (Hidden by default) -->
                    <div id="families-level" class="hierarchy-level" style="display: none;">
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">{{ __('Chargement...') }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Products Level (Hidden by default) -->
                    <div id="products-level" class="hierarchy-level" style="display: none;">
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">{{ __('Chargement...') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal for adding/editing items -->
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">{{ __('Ajouter') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addItemForm">
                    <input type="hidden" id="itemId" name="item_id">
                    <input type="hidden" id="parentId" name="parent_id">
                    <input type="hidden" id="parentType" name="parent_type">
                    <input type="hidden" id="actionType" name="action_type">
                    
                    <div id="nameField" class="mb-3">
                        <label for="itemName" class="form-label">{{ __('Nom') }}</label>
                        <input type="text" class="form-control" id="itemName" name="name" required>
                    </div>
                    
                    <div id="priceField" class="mb-3" style="display: none;">
                        <label for="itemPrice" class="form-label fw-semibold">
                            {{ __('Prix de vente') }} <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-primary text-white">
                                <i class="ti ti-currency-dirham me-1"></i> MAD
                            </span>
                            <input type="number" class="form-control" id="itemPrice" name="price"
                                   min="0" step="1" placeholder="{{ __('Ex: 35000') }}">
                        </div>
                        <small class="text-muted">{{ __('Saisissez le prix catalogue de cette famille de produit') }}</small>
                    </div>

                    <div id="trackingTypeField" class="mb-3" style="display: none;">
                        <label class="form-label fw-semibold">{{ __('Type de suivi des produits') }}</label>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <div class="form-check border rounded p-2 h-100">
                                    <input class="form-check-input" type="radio" name="tracking_type" id="tracking_chassis" value="chassis" checked>
                                    <label class="form-check-label" for="tracking_chassis">
                                        <strong>{{ __('Numéro de châssis') }}</strong><br>
                                        <small class="text-muted">{{ __('Unique — ex: moto, chaque pièce a un numéro différent') }}</small>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check border rounded p-2 h-100">
                                    <input class="form-check-input" type="radio" name="tracking_type" id="tracking_ref" value="ref">
                                    <label class="form-check-label" for="tracking_ref">
                                        <strong>{{ __('Référence') }}</strong><br>
                                        <small class="text-muted">{{ __('Identique — ex: huile, accessoire, même référence pour tous') }}</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="referenceField" class="mb-3" style="display: none;">
                        <label for="itemReference" class="form-label fw-semibold" id="referenceLabel">{{ __('Référence du produit') }}</label>
                        <input type="text" class="form-control" id="itemReference" name="reference" placeholder="{{ __('Ex: HUILE-10W40, CASQUE-XL...') }}">
                        <small class="text-muted" id="referenceHelp">{{ __('Cette référence sera utilisée pour toutes les pièces de cette famille (code-barres / QR).') }}</small>
                    </div>

                    <div id="quantityField" class="mb-3" style="display: none;">
                        <label for="quantity" class="form-label">{{ __('Quantité') }}</label>
                        <input type="number" class="form-control" id="quantity" name="quantity" min="1">
                    </div>
                    
                    <div id="imageField" class="mb-3" style="display: none;">
                        <label for="familyImage" class="form-label">{{ __('Image') }}</label>
                        <input type="file" class="form-control" id="familyImage" name="image" accept="image/*">
                        <div id="imagePreview" class="mt-2" style="display: none;">
                            <img src="" alt="{{ __('Preview') }}" style="max-width: 200px; max-height: 200px; border-radius: 8px;">
                        </div>
                    </div>
                    
                    <div id="chassisField" style="display: none;">
                        <label class="form-label" id="chassisFieldLabel">{{ __('Numéros de châssis') }}</label>
                        <div class="mb-3">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-outline-primary" onclick="showChassisInputs()">
                                    <i class="ti ti-pencil me-2"></i>{{ __('Ajouter manuellement') }}
                                </button>
                                <button type="button" class="btn btn-outline-success" onclick="showScanModal()">
                                    <i class="ti ti-scan me-2"></i>{{ __('Scanner') }}
                                </button>
                            </div>
                        </div>
                        <div id="chassisInputsContainer" style="display: none;">
                            <div class="mb-2">
                                <small class="text-muted">{{ __('Ajoutez les numéros de châssis avec dates optionnelles') }}</small>
                            </div>
                            <div id="chassisNumbersContainer">
                                <div class="input-group mb-2 chassis-input-row">
                                    <input type="text" class="form-control chassis-number" placeholder="{{ __('Numéro de châssis') }}">
                                    <input type="date" class="form-control chassis-date" placeholder="{{ __('Date') }}">
                                    <div class="form-control d-flex gap-3 p-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="location_0" id="location_0_depot" value="DEPOT" checked>
                                            <label class="form-check-label" for="location_0_depot">{{ __('DEPOT') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="location_0" id="location_0_showroom" value="SHOW-ROOM">
                                            <label class="form-check-label" for="location_0_showroom">{{ __('SHOW-ROOM') }}</label>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-outline-secondary" onclick="addChassisInput()">
                                        <i class="ti ti-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
                <button type="button" class="btn btn-primary" onclick="saveItem()">{{ __('Enregistrer') }}</button>
            </div>
        </div>
    </div>
</div>

<!-- Print Labels Modal -->
<div class="modal fade" id="printModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-printer me-2"></i>{{ __('Imprimer des étiquettes') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="printFamilyId">
                <input type="hidden" id="printChassisId">
                <p class="text-muted small mb-2" id="printContextLabel"></p>
                <label class="form-label fw-semibold">{{ __('Type d\'impression') }}</label>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="card border w-100 print-template-card text-center p-3 mb-2" style="cursor:pointer;">
                            <input class="form-check-input d-none" type="radio" name="print_template" value="1" checked>
                            <i class="ti ti-barcode" style="font-size:2rem;"></i>
                            <div class="fw-semibold mt-2">{{ __('Modèle 1') }}</div>
                            <small class="text-muted d-block">{{ __('Code-barres') }}</small>
                        </label>
                        <div class="d-flex gap-1 align-items-center justify-content-center">
                            <input type="number" class="form-control form-control-sm text-center print-w" data-tpl="1" value="50" min="10" max="300" title="{{ __('Largeur (mm)') }}" style="width:64px;">
                            <span class="text-muted small">×</span>
                            <input type="number" class="form-control form-control-sm text-center print-h" data-tpl="1" value="25" min="10" max="300" title="{{ __('Hauteur (mm)') }}" style="width:64px;">
                            <span class="text-muted small">mm</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="card border w-100 print-template-card text-center p-3 mb-2" style="cursor:pointer;">
                            <input class="form-check-input d-none" type="radio" name="print_template" value="2">
                            <i class="ti ti-qrcode" style="font-size:2rem;"></i>
                            <div class="fw-semibold mt-2">{{ __('Modèle 2') }}</div>
                            <small class="text-muted d-block">{{ __('QR Code') }}</small>
                        </label>
                        <div class="d-flex gap-1 align-items-center justify-content-center">
                            <input type="number" class="form-control form-control-sm text-center print-w" data-tpl="2" value="50" min="10" max="300" title="{{ __('Largeur (mm)') }}" style="width:64px;">
                            <span class="text-muted small">×</span>
                            <input type="number" class="form-control form-control-sm text-center print-h" data-tpl="2" value="25" min="10" max="300" title="{{ __('Hauteur (mm)') }}" style="width:64px;">
                            <span class="text-muted small">mm</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="card border w-100 print-template-card text-center p-3 mb-2" style="cursor:pointer;">
                            <input class="form-check-input d-none" type="radio" name="print_template" value="3">
                            <i class="ti ti-layout-grid" style="font-size:2rem;"></i>
                            <div class="fw-semibold mt-2">{{ __('Modèle 3') }}</div>
                            <small class="text-muted d-block">{{ __('QR + Code-barres') }}</small>
                        </label>
                        <div class="d-flex gap-1 align-items-center justify-content-center">
                            <input type="number" class="form-control form-control-sm text-center print-w" data-tpl="3" value="58" min="10" max="300" title="{{ __('Largeur (mm)') }}" style="width:64px;">
                            <span class="text-muted small">×</span>
                            <input type="number" class="form-control form-control-sm text-center print-h" data-tpl="3" value="40" min="10" max="300" title="{{ __('Hauteur (mm)') }}" style="width:64px;">
                            <span class="text-muted small">mm</span>
                        </div>
                    </div>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="radio" name="print_orientation" id="orient_portrait" value="portrait" checked>
                    <label class="form-check-label" for="orient_portrait">{{ __('Vertical (portrait)') }}</label>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="radio" name="print_orientation" id="orient_landscape" value="landscape">
                    <label class="form-check-label" for="orient_landscape">{{ __('Horizontal (paysage)') }}</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="printWithPrice" checked>
                    <label class="form-check-label" for="printWithPrice">{{ __('Inclure le prix de vente') }}</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
                <button type="button" class="btn btn-primary" onclick="doPrint()">
                    <i class="ti ti-printer me-2"></i>{{ __('Imprimer') }}
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Simplified Scan Modal -->
<div class="modal fade" id="scanModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Scanner les numéros de châssis') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">{{ __('Numéro de châssis') }}</label>
                    <input type="text" class="form-control" id="scanInput" placeholder="{{ __('Scannez le code ici') }}" autocomplete="off">
                </div>
                
                <div class="mb-3">
                    <div id="scannedList" class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                        <div class="text-muted text-center">{{ __('Aucun numéro scanné') }}</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
                <button type="button" class="btn btn-primary" onclick="finishScanning()">
                    <i class="ti ti-check me-2"></i>{{ __('Terminer') }}
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Time and Location Modal (shown after scanning) -->
<div class="modal fade" id="timeLocationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Définir la date et le lieu') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">{{ __('Date') }}</label>
                    <input type="date" class="form-control" id="globalDate">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">{{ __('Lieu') }}</label>
                    <div class="d-flex gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="globalLocation" id="globalLocationDepot" value="DEPOT" checked>
                            <label class="form-check-label" for="globalLocationDepot">{{ __('DEPOT') }}</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="globalLocation" id="globalLocationShowroom" value="SHOW-ROOM">
                            <label class="form-check-label" for="globalLocationShowroom">{{ __('SHOW-ROOM') }}</label>
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <h6>{{ __('Numéros scannés') }}:</h6>
                    <div id="finalScannedList" class="border rounded p-3" style="max-height: 150px; overflow-y: auto;">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
                <button type="button" class="btn btn-primary" onclick="saveScannedChassis()">
                    <i class="ti ti-check me-2"></i>{{ __('Enregistrer') }}
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Stock Analysis Modal -->
<div class="modal fade" id="stockAnalysisModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Analyse Complète du Stock') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="stockAnalysisContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">{{ __('Analyse en cours...') }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Fermer') }}</button>
            </div>
        </div>
    </div>
</div>

<!-- Export Stock Modal -->
<div class="modal fade" id="exportStockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('brands.export') }}" method="GET">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="ti ti-file-export me-2"></i>{{ __('Exporter le stock') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">{{ __('Exporte le stock (Marque → Modèle → Famille → Numéro de châssis). Laissez les dates vides pour tout exporter.') }}</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="from_date" class="form-label fw-semibold">{{ __('Date début') }}</label>
                            <input type="date" class="form-control" id="from_date" name="from_date">
                        </div>
                        <div class="col-md-6">
                            <label for="to_date" class="form-label fw-semibold">{{ __('Date fin') }}</label>
                            <input type="date" class="form-control" id="to_date" name="to_date">
                        </div>
                    </div>
                    <small class="text-muted d-block mt-2">{{ __('Le filtre s\'applique sur la date des numéros de châssis.') }}</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
                    <button type="submit" class="btn btn-success">
                        <i class="ti ti-download me-1"></i>{{ __('Télécharger (XLSX)') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($canCreate)
<!-- Import Stock Modal -->
<div class="modal fade" id="importStockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('brands.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="ti ti-file-import me-2"></i>{{ __('Importer le stock') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info d-flex align-items-start gap-2">
                        <i class="ti ti-info-circle mt-1"></i>
                        <div>
                            <div class="fw-semibold mb-1">{{ __('Format attendu') }}</div>
                            <div class="small mb-2">{{ __('Colonnes : Marque, Modèle, Famille, Numéro de châssis, Date, Lieu (DEPOT / SHOW-ROOM).') }}</div>
                            <div class="small text-muted mb-2">
                                <i class="ti ti-shield-check text-success me-1"></i>{{ __('Ajoute uniquement les nouveaux numéros de châssis (aucun doublon, les dates existantes ne sont jamais écrasées). Les lignes groupées et les colonnes supplémentaires sont gérées automatiquement.') }}
                            </div>
                            <a href="{{ route('brands.template') }}" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-download me-1"></i>{{ __('Télécharger le modèle') }}
                            </a>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label for="import_file" class="form-label fw-semibold">{{ __('Fichier à importer') }} <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" id="import_file" name="import_file" accept=".xlsx,.xls,.csv" required>
                        <small class="text-muted">{{ __('Formats acceptés : XLSX, XLS, CSV.') }}</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
                    <button type="submit" class="btn btn-info text-white">
                        <i class="ti ti-upload me-1"></i>{{ __('Importer') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if($canDelete)
<!-- Clear Stock Modal (Keep ONLY Brands & Orders) -->
<div class="modal fade" id="clearStockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('brands.clear_stock') }}" method="POST">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title text-white"><i class="ti ti-alert-triangle me-2"></i>{{ __('Vider tout le stock (garder les marques)') }}</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning small">
                        <strong>{{ __('Attention :') }}</strong> {{ __('Cette action va supprimer tous les Modèles, Familles et Numéros de châssis actuellement en stock afin de repartir à zéro avec votre fichier Modele_Import_Stock.') }}
                        <br><span class="text-success fw-semibold">{{ __('✔ Toutes vos Marques (et logos) ainsi que l\'historique des Commandes sont conservés.') }}</span>
                    </div>
                    <div class="mb-3">
                        <label for="clearStockPinInput" class="form-label fw-semibold">
                            <i class="ti ti-lock me-1 text-danger"></i>{{ __('Mot de passe / Code PIN administrateur') }} <span class="text-danger">*</span>
                        </label>
                        <input type="password" class="form-control" id="clearStockPinInput" name="pin" placeholder="••••" required autocomplete="new-password">
                    </div>
                    <div class="mb-2">
                        <label for="clearStockConfirmInput" class="form-label fw-semibold">{{ __('Tapez VIDER pour confirmer') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="clearStockConfirmInput" name="confirm_text" placeholder="VIDER" required autocomplete="off">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="ti ti-trash-x me-1"></i>{{ __('Vider le stock maintenant') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Brand image cropper modal -->
<div class="modal fade" id="brandCropModal" tabindex="-1" aria-labelledby="brandCropModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="brandCropModalLabel">{{ __('Rogner l\'image de la marque') }}</h5>
                <button type="button" class="btn-close" onclick="cancelBrandCrop()" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div style="max-height:55vh; overflow:hidden;">
                    <img id="brandCropperImage" src="">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cancelBrandCrop()">{{ __('Annuler') }}</button>
                <button type="button" class="btn btn-primary" onclick="confirmBrandCrop()">
                    <i class="ti ti-crop me-1"></i> {{ __('Rogner & Utiliser') }}
                </button>
            </div>
        </div>
    </div>
</div>

@include('brand.partials.moto_details_modal')
@endsection

@push('css')
<link rel="stylesheet" href="{{ asset('custom/libs/cropperjs/cropper.min.css') }}">
<style>
    .print-template-card { transition: all 0.15s ease-in-out; }
    .print-template-card:hover { border-color: #0d6efd !important; }
    .print-template-card.selected {
        border-color: #0d6efd !important;
        box-shadow: 0 0 0 2px rgba(13,110,253,.25);
        background-color: rgba(13,110,253,.05);
    }
    #brandCropperImage { max-width: 100%; display: block; }

    /* High-Contrast KPI Gradient Cards */
    .kpi-card {
        border-radius: 14px !important;
        color: #ffffff !important;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(15, 23, 42, 0.14) !important;
    }
    .kpi-card-stock    { background: linear-gradient(135deg, #ff5a00 0%, #f59e0b 100%) !important; }
    .kpi-card-brands   { background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%) !important; }
    .kpi-card-models   { background: linear-gradient(135deg, #059669 0%, #10b981 100%) !important; }
    .kpi-card-families { background: linear-gradient(135deg, #0284c7 0%, #06b6d4 100%) !important; }
    .kpi-label {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: rgba(255, 255, 255, 0.9) !important;
        margin-bottom: 4px;
    }
    .kpi-value {
        font-size: 2rem;
        font-weight: 800;
        line-height: 1.1;
        color: #ffffff !important;
    }
    .kpi-sub {
        font-size: 11.5px;
        color: rgba(255, 255, 255, 0.85) !important;
        margin-top: 4px;
    }
    .kpi-icon-box {
        width: 52px;
        height: 52px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.75rem;
        color: #ffffff !important;
        flex-shrink: 0;
    }

    /* Centered Premium Brand Cards */
    .brand-card {
        position: relative;
        border: 1px solid #e9edf4 !important;
        border-radius: 16px !important;
        background: #ffffff;
        transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    }
    .brand-card:hover {
        transform: translateY(-4px);
        border-color: #ff5a00 !important;
        box-shadow: 0 14px 30px rgba(15, 23, 42, 0.08) !important;
    }
    .brand-card-actions {
        position: absolute;
        top: 12px;
        right: 12px;
        z-index: 3;
    }
    .brand-dots-btn {
        width: 30px;
        height: 30px;
        padding: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.92);
        border: 1px solid #e5e7eb;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.16s ease;
    }
    .brand-dots-btn:hover {
        background: #ff5a00;
        border-color: #ff5a00;
        color: #fff;
    }
    .brand-logo-stage {
        height: 112px;
        background: linear-gradient(180deg, #fbfcfe 0%, #f4f6fa 100%);
        border: 1px solid #eef1f6;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 14px 22px;
        margin-bottom: 14px;
    }
    .brand-logo-img {
        max-width: 100%;
        max-height: 80px;
        width: auto;
        height: auto;
        object-fit: contain;
        transition: transform 0.22s ease;
    }
    .brand-card:hover .brand-logo-img {
        transform: scale(1.06);
    }
    .brand-type-pill {
        display: inline-block;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
        background: #f1f5f9;
        padding: 2px 10px;
        border-radius: 999px;
    }
    .brand-stats-pill {
        background: #f8fafc;
        border: 1px solid #edf2f7;
        border-radius: 12px;
        padding: 10px 8px;
    }
    .brand-stat-num {
        font-size: 16px;
        font-weight: 800;
        line-height: 1.15;
    }
    .brand-stat-lbl {
        font-size: 10.5px;
        font-weight: 600;
        color: #64748b;
        margin-top: 2px;
    }
    .brand-view-btn {
        border-radius: 10px !important;
        font-weight: 600;
        padding: 9px 14px;
    }
    .hierarchy-row-clickable {
        transition: background-color 0.16s ease, border-color 0.16s ease;
    }
    .hierarchy-row-clickable:hover {
        background-color: #fff7f2;
    }
    .hierarchy-row-main {
        cursor: pointer;
    }
    /* Clear Pill Breadcrumb Navigation */
    #breadcrumb-nav .breadcrumb-item + .breadcrumb-item::before {
        content: "›";
        font-size: 16px;
        font-weight: 700;
        color: #94a3b8;
        padding: 0 6px;
    }
    .brand-crumb-link {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 10px;
        border-radius: 8px;
        background: #f1f5f9;
        color: #334155 !important;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.16s ease;
    }
    .brand-crumb-link:hover {
        background: #ff5a00;
        color: #ffffff !important;
    }
    .brand-crumb-active {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 12px;
        border-radius: 8px;
        background: rgba(255, 90, 0, 0.12);
        color: #ff5a00;
        font-size: 13px;
        font-weight: 700;
    }
    .qs-result-item {
        cursor: pointer;
        transition: background-color 0.14s ease;
    }
    .qs-result-item:hover {
        background-color: #fff7f2;
    }
    .chassis-highlight-flash {
        background-color: #fef3c7 !important;
        border-left: 4px solid #ff5a00 !important;
        transition: background-color 0.6s ease;
    }
    #brandCropModal .modal-body { max-height: 60vh; overflow: hidden; }
</style>
@endpush

@push('script-page')
<script src="{{ asset('custom/libs/cropperjs/cropper.min.js') }}"></script>
<script>
let currentLevel = 'brands';
let currentBrandId = null;
let currentModelId = null;
let currentFamilyId = null;
let currentFamilyTracking = 'chassis';
let scannedChassisNumbers = [];

function showNotification(message, type = 'success') {
    // Remove existing notifications
    document.querySelectorAll('.toast-notification').forEach(el => el.remove());
    
    const toast = document.createElement('div');
    toast.className = `toast-notification alert alert-${type} alert-dismissible fade show shadow`;
    toast.setAttribute('role', 'alert');
    toast.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 99999; min-width: 300px; max-width: 500px; animation: slideIn 0.3s ease-out;';
    toast.innerHTML = `
        <div class="d-flex align-items-center">
            <i class="ti ${type === 'success' ? 'ti-check' : 'ti-alert-circle'} me-2" style="font-size: 20px;"></i>
            <span>${message}</span>
        </div>
        <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
    `;
    document.body.appendChild(toast);
    
    // Auto-remove after 4 seconds
    setTimeout(() => {
        if (toast.parentElement) {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.3s';
            setTimeout(() => toast.remove(), 300);
        }
    }, 4000);
}

function addChassisInput() {
    const container = document.getElementById('chassisNumbersContainer');
    const inputCount = container.children.length;
    const inputGroup = document.createElement('div');
    inputGroup.className = 'input-group mb-2 chassis-input-row';
    inputGroup.innerHTML = `
        <input type="text" class="form-control chassis-number" placeholder="{{ __('Numéro de châssis') }}">
        <input type="date" class="form-control chassis-date" placeholder="{{ __('Date') }}">
        <div class="form-control d-flex gap-3 p-2">
            <div class="form-check">
                <input class="form-check-input" type="radio" name="location_${inputCount}" id="location_${inputCount}_depot" value="DEPOT" checked>
                <label class="form-check-label" for="location_${inputCount}_depot">{{ __('DEPOT') }}</label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="radio" name="location_${inputCount}" id="location_${inputCount}_showroom" value="SHOW-ROOM">
                <label class="form-check-label" for="location_${inputCount}_showroom">{{ __('SHOW-ROOM') }}</label>
            </div>
        </div>
        <button type="button" class="btn btn-outline-danger" onclick="this.parentElement.remove()">
            <i class="ti ti-minus"></i>
        </button>
    `;
    container.appendChild(inputGroup);
}

function showChassisInputs() {
    document.getElementById('chassisInputsContainer').style.display = 'block';
}

function showScanModal() {
    // Clear previous scans
    scannedChassisNumbers = [];
    document.getElementById('scannedList').innerHTML = '<div class="text-muted text-center">{{ __("Aucun numéro scanné") }}</div>';
    
    // Show scan modal
    const modal = new bootstrap.Modal(document.getElementById('scanModal'));
    modal.show();
    
    // Focus on scan input
    setTimeout(() => {
        document.getElementById('scanInput').focus();
    }, 500);
}

function processScan() {
    const scanInput = document.getElementById('scanInput');
    const scannedValue = scanInput.value.trim();
    
    if (scannedValue) {
        // Check if already scanned
        if (!scannedChassisNumbers.some(item => item === scannedValue)) {
            scannedChassisNumbers.push(scannedValue);
            
            // Update scanned list
            const scannedList = document.getElementById('scannedList');
            if (scannedChassisNumbers.length === 1) {
                scannedList.innerHTML = '';
            }
            
            const itemDiv = document.createElement('div');
            itemDiv.className = 'd-flex justify-content-between align-items-center mb-2';
            itemDiv.innerHTML = `
                <span>${scannedValue}</span>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeScannedItem('${scannedValue}', this)">
                    <i class="ti ti-x"></i>
                </button>
            `;
            scannedList.appendChild(itemDiv);
        }
        
        // Clear input and focus again for next scan
        scanInput.value = '';
        scanInput.focus();
    }
}

function removeScannedItem(value, button) {
    // Remove from array
    scannedChassisNumbers = scannedChassisNumbers.filter(item => item !== value);
    
    // Remove from DOM
    button.parentElement.remove();
    
    // Show empty message if no items
    if (scannedChassisNumbers.length === 0) {
        document.getElementById('scannedList').innerHTML = '<div class="text-muted text-center">{{ __("Aucun numéro scanné") }}</div>';
    }
}

function finishScanning() {
    if (scannedChassisNumbers.length === 0) {
        alert('{{ __("Veuillez scanner au moins un numéro de châssis") }}');
        return;
    }
    
    // Close scan modal
    bootstrap.Modal.getInstance(document.getElementById('scanModal')).hide();
    
    // Show time/location modal
    const timeLocationModal = new bootstrap.Modal(document.getElementById('timeLocationModal'));
    timeLocationModal.show();
    
    // Set current date as default
    const now = new Date();
    const currentDate = now.toISOString().slice(0, 10);
    document.getElementById('globalDate').value = currentDate;
    
    // Show scanned numbers in final list
    const finalList = document.getElementById('finalScannedList');
    finalList.innerHTML = scannedChassisNumbers.map(number => 
        `<div class="mb-1">${number}</div>`
    ).join('');
}

function saveScannedChassis() {
    const date = document.getElementById('globalDate').value;
    const locationRadio = document.querySelector('input[name="globalLocation"]:checked');
    const location = locationRadio ? locationRadio.value : 'DEPOT';
    
    if (!date) {
        alert('{{ __("Veuillez définir la date") }}');
        return;
    }
    
    // Close time/location modal
    bootstrap.Modal.getInstance(document.getElementById('timeLocationModal')).hide();
    
    // Show chassis inputs
    showChassisInputs();
    
    // Transfer to chassis inputs
    const container = document.getElementById('chassisNumbersContainer');
    container.innerHTML = '';
    
    scannedChassisNumbers.forEach((number, index) => {
        const inputGroup = document.createElement('div');
        inputGroup.className = 'input-group mb-2 chassis-input-row';
        inputGroup.innerHTML = `
            <input type="text" class="form-control chassis-number" value="${number}" placeholder="{{ __('Numéro de châssis') }}">
            <input type="date" class="form-control chassis-date" value="${date}" placeholder="{{ __('Date') }}">
            <div class="form-control d-flex gap-3 p-2">
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="location_${index}" id="location_${index}_depot" value="DEPOT" ${location === 'DEPOT' ? 'checked' : ''}>
                    <label class="form-check-label" for="location_${index}_depot">{{ __('DEPOT') }}</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="location_${index}" id="location_${index}_showroom" value="SHOW-ROOM" ${location === 'SHOW-ROOM' ? 'checked' : ''}>
                    <label class="form-check-label" for="location_${index}_showroom">{{ __('SHOW-ROOM') }}</label>
                </div>
            </div>
            <button type="button" class="btn btn-outline-danger" onclick="this.parentElement.remove()">
                <i class="ti ti-minus"></i>
            </button>
        `;
        container.appendChild(inputGroup);
    });
    
    // Add one empty input for manual entry
    addChassisInput();
}

function editChassis(id, chassisNumber, date, location) {
    // Set form data for editing
    document.getElementById('itemId').value = id;
    document.getElementById('parentId').value = currentFamilyId;
    document.getElementById('parentType').value = 'chassis_edit';
    document.getElementById('actionType').value = 'chassis_edit';
    
    // Set modal title
    document.getElementById('modalTitle').textContent = '{{ __("Modifier le numéro de châssis") }}';
    
    // Show only chassis field
    document.getElementById('nameField').style.display = 'none';
    document.getElementById('quantityField').style.display = 'none';
    document.getElementById('imageField').style.display = 'none';
    document.getElementById('chassisField').style.display = 'block';
    document.getElementById('chassisInputsContainer').style.display = 'block';
    
    const depotChecked = (!location || location === 'DEPOT') ? 'checked' : '';
    const showroomChecked = (location === 'SHOW-ROOM') ? 'checked' : '';
    
    // Populate with existing data
    const container = document.getElementById('chassisNumbersContainer');
    container.innerHTML = `
        <div class="input-group mb-2 chassis-input-row">
            <input type="text" class="form-control chassis-number" value="${chassisNumber}" placeholder="{{ __('Numéro de châssis') }}">
            <input type="date" class="form-control chassis-date" value="${date || ''}" placeholder="{{ __('Date') }}">
            <div class="form-control d-flex gap-3 p-2">
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="location_0" id="location_0_depot" value="DEPOT" ${depotChecked}>
                    <label class="form-check-label" for="location_0_depot">{{ __('DEPOT') }}</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="location_0" id="location_0_showroom" value="SHOW-ROOM" ${showroomChecked}>
                    <label class="form-check-label" for="location_0_showroom">{{ __('SHOW-ROOM') }}</label>
                </div>
            </div>
        </div>
    `;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('addItemModal'));
    modal.show();
}

function deleteChassis(id) {
    if (confirm('{{ __("Êtes-vous sûr de vouloir supprimer ce numéro de châssis?") }}')) {
        fetch(`/chassis/${id}/delete`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                loadProducts(currentFamilyId);
            } else {
                showNotification(data.message || '{{ __("Une erreur est survenue") }}', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('{{ __("Une erreur est survenue") }}', 'danger');
        });
    }
}

// Handle Enter key in scan input
document.addEventListener('DOMContentLoaded', function() {
    document.addEventListener('keypress', function(e) {
        if (e.target.id === 'scanInput' && e.key === 'Enter') {
            e.preventDefault();
            processScan();
        }
    });
});

function saveItem() {
    console.log('=== saveItem() START ===');
    
    const form = document.getElementById('addItemForm');
    if (!form) {
        console.error('Form not found!');
        alert('{{ __("Formulaire non trouvé") }}');
        return;
    }
    
    const formData = new FormData(form);
    const actionType = formData.get('action_type');
    const itemId = formData.get('item_id');
    
    console.log('Action Type:', actionType);
    console.log('Item ID:', itemId);
    
    try {
        if (actionType === 'chassis') {
            const chassisInputs = document.querySelectorAll('.chassis-input-row');
            const chassisNumbers = [];
            
            console.log('Found chassis inputs:', chassisInputs.length);
            
            chassisInputs.forEach((row, index) => {
                const numberInput = row.querySelector('.chassis-number');
                const dateInput = row.querySelector('.chassis-date');
                const locationRadio = row.querySelector('input[type="radio"]:checked');
                
                // Get location value, default to DEPOT if not selected
                const location = locationRadio ? locationRadio.value : 'DEPOT';
                
                console.log(`Row ${index}:`, {
                    number: numberInput ? numberInput.value : 'null',
                    date: dateInput ? dateInput.value : 'null',
                    location: location,
                    locationRadio: locationRadio ? locationRadio.value : 'none'
                });
                
                if (numberInput && numberInput.value.trim()) {
                    chassisNumbers.push({
                        number: numberInput.value.trim(),
                        date: dateInput && dateInput.value ? dateInput.value : null,
                        location: location
                    });
                }
            });
            
            console.log('Chassis numbers to send:', chassisNumbers);
            
            if (chassisNumbers.length === 0) {
                alert('{{ __("Veuillez ajouter au moins un numéro de châssis") }}');
                return;
            }
            
            // Clear existing chassis data from form
            formData.delete('name');
            formData.delete('quantity');
            
            // Add chassis numbers with simplified structure
            chassisNumbers.forEach((chassis, index) => {
                formData.append(`chassis_numbers[${index}][number]`, chassis.number);
                formData.append(`chassis_numbers[${index}][date]`, chassis.date || '');
                formData.append(`chassis_numbers[${index}][location]`, chassis.location || 'DEPOT');
                console.log(`Adding chassis ${index}:`, {
                    number: chassis.number,
                    date: chassis.date || '',
                    location: chassis.location || 'DEPOT'
                });
            });
            
            console.log('FormData entries:');
            for (let pair of formData.entries()) {
                console.log(pair[0], pair[1]);
            }
        }
        
        // Handle chassis edit (single chassis update)
        if (actionType === 'chassis_edit' && itemId) {
            const row = document.querySelector('.chassis-input-row');
            const numberInput = row.querySelector('.chassis-number');
            const dateInput = row.querySelector('.chassis-date');
            const locationRadio = row.querySelector('input[type="radio"]:checked');
            
            const updateData = {
                chassis_number: numberInput.value.trim(),
                date: dateInput ? dateInput.value : null,
                location: locationRadio ? locationRadio.value : 'DEPOT'
            };
            
            console.log('Updating chassis:', itemId, updateData);
            
            const csrfToken = document.querySelector('meta[name="csrf-token"]');
            fetch(`/chassis/${itemId}/update`, {
                method: 'POST',
                body: JSON.stringify(updateData),
                headers: {
                    'X-CSRF-TOKEN': csrfToken.getAttribute('content'),
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('addItemModal')).hide();
                    showNotification(data.message, 'success');
                    loadProducts(currentFamilyId);
                } else {
                    showNotification(data.message || '{{ __("Une erreur est survenue") }}', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('{{ __("Une erreur est survenue: ") }}' + error.message, 'danger');
            });
            return;
        }
        
        // Determine the correct URL
        let url = '/hierarchy-store';
        let method = 'POST';
        
        if (itemId && (actionType === 'model' || actionType === 'family')) {
            switch(actionType) {
                case 'model':
                    url = `/models/${itemId}/update`;
                    break;
                case 'family':
                    url = `/families/${itemId}/update`;
                    break;
            }
        }
        
        // Get CSRF token
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (!csrfToken) {
            console.error('CSRF token not found!');
            showNotification('{{ __("Jeton CSRF non trouvé") }}', 'danger');
            return;
        }
        
        console.log('Sending to:', url, 'Method:', method, 'ActionType:', actionType, 'ItemId:', itemId);
        console.log('FormData entries:');
        for (let pair of formData.entries()) {
            console.log('  ', pair[0], ':', pair[1]);
        }
        
        fetch(url, {
            method: method,
            body: formData,
            headers: {
                'X-CSRF-TOKEN': csrfToken.getAttribute('content'),
                'Accept': 'application/json'
            }
        })
        .then(async response => {
            console.log('Response status:', response.status);
            
            // Always try to read response body
            const text = await response.text();
            console.log('Response body:', text);
            
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('Response is not JSON:', text.substring(0, 500));
                throw new Error('{{ __("Réponse invalide du serveur (status: ") }}' + response.status + ')');
            }
            
            return data;
        })
        .then(data => {
            console.log('Parsed data:', data);
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('addItemModal')).hide();
                showNotification(data.message, 'success');
                // Refresh current level
                if (currentLevel === 'models') loadModels(currentBrandId);
                else if (currentLevel === 'families') loadFamilies(currentModelId);
                else if (currentLevel === 'products') loadProducts(currentFamilyId);
            } else {
                // Show actual server error message
                const errorMsg = data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : '{{ __("Une erreur est survenue") }}');
                console.error('Server error:', errorMsg);
                showNotification(errorMsg, 'danger');
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            showNotification(error.message || '{{ __("Une erreur est survenue") }}', 'danger');
        });
        
    } catch (error) {
        console.error('JavaScript error:', error);
        showNotification('{{ __("Erreur JavaScript: ") }}' + error.message, 'danger');
    }
}

let currentBrandName = '';
let currentModelName = '';
let currentFamilyName = '';

function updateBreadcrumb(levels) {
    const breadcrumb = document.getElementById('breadcrumb-nav');
    const backBtn = document.getElementById('back-btn');
    const backBtnLabel = document.getElementById('back-btn-label');
    breadcrumb.innerHTML = '';
    
    // Show/hide back button with clear parent label
    if (levels.length > 1) {
        backBtn.style.display = 'inline-flex';
        const parentLevel = levels[levels.length - 2];
        if (backBtnLabel && parentLevel) {
            backBtnLabel.textContent = '{{ __("Retour") }} · ' + parentLevel.name;
        }
    } else {
        backBtn.style.display = 'none';
    }
    
    levels.forEach((level, index) => {
        const li = document.createElement('li');
        li.className = 'breadcrumb-item';
        
        if (index === levels.length - 1) {
            li.className += ' active';
            li.setAttribute('aria-current', 'page');
            const span = document.createElement('span');
            span.className = 'brand-crumb-active';
            span.textContent = level.name;
            li.appendChild(span);
        } else {
            const a = document.createElement('a');
            a.href = '#';
            a.className = 'breadcrumb-link brand-crumb-link';
            a.setAttribute('data-level', level.level);
            a.innerHTML = (index === 0 ? '<i class="ti ti-building"></i> ' : '') + level.name;
            a.onclick = (e) => {
                e.preventDefault();
                navigateToLevel(level.level, level.data);
            };
            li.appendChild(a);
        }
        
        breadcrumb.appendChild(li);
    });
}

function showLevel(levelId) {
    document.querySelectorAll('.hierarchy-level').forEach(el => {
        el.style.display = 'none';
    });
    document.getElementById(levelId).style.display = 'block';
}

function goBack() {
    if (currentLevel === 'models') {
        navigateToLevel('brands');
    } else if (currentLevel === 'families') {
        navigateToLevel('models', { brandId: currentBrandId });
    } else if (currentLevel === 'products') {
        navigateToLevel('families', { modelId: currentModelId });
    }
}

function navigateToLevel(level, data) {
    const mainAddBtn = document.getElementById('main-add-btn');
    
    if (level === 'brands') {
        currentLevel = 'brands';
        currentBrandId = null;
        currentModelId = null;
        currentFamilyId = null;
        currentBrandName = '';
        currentModelName = '';
        currentFamilyName = '';
        showLevel('brands-level');
        updateBreadcrumb([
            { name: '{{ __("Marques") }}', level: 'brands' }
        ]);
        if (mainAddBtn) mainAddBtn.style.display = 'block';
    } else if (level === 'models') {
        const bid = (data && data.brandId) ? data.brandId : currentBrandId;
        currentModelId = null;
        currentFamilyId = null;
        currentModelName = '';
        currentFamilyName = '';
        loadModels(bid);
        updateBreadcrumb([
            { name: '{{ __("Marques") }}', level: 'brands' },
            { name: currentBrandName || '{{ __("Modèles") }}', level: 'models', data: { brandId: bid } }
        ]);
        if (mainAddBtn) mainAddBtn.style.display = 'none';
    } else if (level === 'families') {
        const mid = (data && data.modelId) ? data.modelId : currentModelId;
        currentFamilyId = null;
        currentFamilyName = '';
        loadFamilies(mid);
        updateBreadcrumb([
            { name: '{{ __("Marques") }}', level: 'brands' },
            { name: currentBrandName || '{{ __("Modèles") }}', level: 'models', data: { brandId: currentBrandId } },
            { name: currentModelName || '{{ __("Familles") }}', level: 'families', data: { modelId: mid } }
        ]);
        if (mainAddBtn) mainAddBtn.style.display = 'none';
    }
}

function loadModels(brandId) {
    console.log('Loading models for brand:', brandId);
    currentLevel = 'models';
    currentBrandId = brandId;
    
    const yq = (window.currentSelectedYear && window.currentSelectedYear !== 'all') ? `?year=${encodeURIComponent(window.currentSelectedYear)}` : '';
    fetch(`/brands/${brandId}/models${yq}`, {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        }
    })
        .then(response => {
            console.log('Response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Models data:', data);
            const container = document.getElementById('models-level');
            if (data.models && data.models.length > 0) {
                let html = '<div class="mb-3"><button class="btn btn-primary btn-sm" onclick="showAddModal(\'model\', ' + brandId + ')"><i class="ti ti-plus me-2"></i>{{ __("Ajouter un modèle") }}</button></div>';
                html += '<div class="list-group">';
                data.models.forEach(model => {
                    const modelImgSrc = model.categorie_img
                        ? `{{ $category_img_base }}/${model.categorie_img}`
                        : `{{ $default_brand_fallback }}`;
                    const famCount   = model.families_count ?? 0;
                    const stkCount   = model.stock_count ?? 0;
                    const srCount    = model.qty_showroom ?? 0;
                    const dpCount    = model.qty_depot ?? 0;
                    const safeName   = (model.name || '').replace(/"/g, '&quot;');
                    html += `
                        <div class="list-group-item hierarchy-row-clickable d-flex justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center flex-grow-1 hierarchy-row-main"
                                 data-level="families"
                                 data-model-id="${model.id}"
                                 data-model-name="${safeName}"
                                 onclick="handleDrillDown(this)">
                                <img src="${modelImgSrc}" alt="${safeName}"
                                     onerror="this.onerror=null;this.src='{{ $default_brand_fallback }}';"
                                     style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px; margin-right: 12px; flex-shrink: 0;">
                                <div>
                                    <h6 class="mb-1 fw-bold">${model.name}</h6>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <small class="text-muted">{{ __('Modèle') }}</small>
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info-subtle">${famCount} {{ __('Famille(s)') }}</span>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">${stkCount} {{ __('Châssis / REF') }}</span>
                                        <small class="text-muted">({{ __('SHOW-ROOM') }}: <strong class="text-success">${srCount}</strong> • {{ __('DEPOT') }}: <strong>${dpCount}</strong>)</small>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex gap-2 flex-shrink-0">
                                 <button class="btn btn-sm btn-outline-primary drill-down-btn" 
                                        data-level="families"
                                        data-model-id="${model.id}"
                                        data-model-name="${safeName}"
                                        onclick="handleDrillDown(this)">
                                    <i class="ti ti-arrow-right"></i>
                                </button>
                                <button class="btn btn-sm btn-icon bg-info text-white" 
                                        onclick="editModel(${model.id})"
                                        data-bs-toggle="tooltip" 
                                        data-bs-placement="top" 
                                        title="{{ __('Edit') }}">
                                    <i class="ti ti-pencil f-16"></i>
                                </button>
                                <button class="btn btn-sm btn-icon bg-danger text-white" 
                                        onclick="deleteModel(${model.id})"
                                        data-bs-toggle="tooltip" 
                                        data-bs-placement="top" 
                                        title="{{ __('Delete') }}">
                                    <i class="ti ti-trash f-16"></i>
                                </button>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                container.innerHTML = html;
                paginateHierarchyList('models-level', 10);
            } else {
                container.innerHTML = `
                    <div class="text-center py-5">
                        <i class="ti ti-package text-muted" style="font-size: 3rem;"></i>
                        <h5 class="mt-3 text-muted">{{ __('Aucun modèle trouvé') }}</h5>
                        <button class="btn btn-primary" onclick="showAddModal('model', ${brandId})">
                            <i class="ti ti-plus me-2"></i>{{ __('Ajouter un modèle') }}
                        </button>
                    </div>
                `;
            }
            showLevel('models-level');
        })
        .catch(error => {
            console.error('Error loading models:', error);
            const container = document.getElementById('models-level');
            container.innerHTML = `
                <div class="text-center py-5">
                    <i class="ti ti-alert-triangle text-danger" style="font-size: 3rem;"></i>
                    <h5 class="mt-3 text-danger">{{ __('Erreur de chargement') }}</h5>
                    <p class="text-muted">${error.message}</p>
                </div>
            `;
            showLevel('models-level');
        });
}

function loadFamilies(modelId) {
    console.log('Loading families for model:', modelId);
    currentLevel = 'families';
    currentModelId = modelId;
    
    const yq = (window.currentSelectedYear && window.currentSelectedYear !== 'all') ? `?year=${encodeURIComponent(window.currentSelectedYear)}` : '';
    fetch(`/models/${modelId}/families${yq}`, {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        }
    })
        .then(response => response.json())
        .then(data => {
            console.log('Families data:', data);
            const container = document.getElementById('families-level');
            if (data.families && data.families.length > 0) {
                let html = '<div class="mb-3"><button class="btn btn-primary btn-sm" onclick="showAddModal(\'family\', ' + modelId + ')"><i class="ti ti-plus me-2"></i>{{ __("Ajouter une famille") }}</button></div>';
                html += '<div class="list-group">';
                data.families.forEach(family => {
                    const safeFamName = (family.name || '').replace(/"/g, '&quot;');
                    html += `
                        <div class="list-group-item hierarchy-row-clickable">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center flex-grow-1 hierarchy-row-main"
                                     data-level="products"
                                     data-family-id="${family.id}"
                                     data-family-name="${safeFamName}"
                                     onclick="handleDrillDown(this)">
                                    ${(() => {
                                        const imagePath = family.image
                                            ? `{{ $family_img_base }}/${family.image}`
                                            : `{{ $default_brand_fallback }}`;
                                        return `<img src="${imagePath}" alt="${safeFamName}"
                                            style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px; margin-right: 12px; flex-shrink: 0;"
                                            onerror="this.onerror=null;this.src='{{ $default_brand_fallback }}';">`;
                                    })()}
                                    <div>
                                        <h6 class="mb-0 fw-bold">${family.name}</h6>
                                        <small class="text-muted">{{ __('Famille') }} • {{ __('Quantité') }}: <strong>${family.quantity || 0}</strong></small><br>
                                        <small class="text-success">{{ __('SHOW-ROOM') }}: ${family.qty_showroom || 0}</small> - 
                                        <small class="text-secondary">{{ __('DEPOT') }}: ${family.qty_depot || 0}</small>
                                    </div>
                                </div>
                                <div class="d-flex gap-2 flex-shrink-0">
                                    <button class="btn btn-sm btn-outline-warning drill-down-btn" 
                                            data-level="products"
                                            data-family-id="${family.id}"
                                            data-family-name="${family.name}"
                                            onclick="handleDrillDown(this)">
                                        <i class="ti ti-arrow-right"></i>
                                    </button>
                                    <button class="btn btn-sm btn-icon bg-dark text-white" 
                                            onclick="openPrintModal(${family.id}, null, '${(family.tracking_type || 'chassis')}')"
                                            data-bs-toggle="tooltip" 
                                            data-bs-placement="top" 
                                            title="{{ __('Imprimer') }}">
                                        <i class="ti ti-printer f-16"></i>
                                    </button>
                                    <button class="btn btn-sm btn-icon bg-info text-white" 
                                            onclick="editFamily(${family.id})"
                                            data-bs-toggle="tooltip" 
                                            data-bs-placement="top" 
                                            title="{{ __('Edit') }}">
                                        <i class="ti ti-pencil f-16"></i>
                                    </button>
                                    <button class="btn btn-sm btn-icon bg-danger text-white" 
                                            onclick="deleteFamily(${family.id})"
                                            data-bs-toggle="tooltip" 
                                            data-bs-placement="top" 
                                            title="{{ __('Delete') }}">
                                        <i class="ti ti-trash f-16"></i>
                                    </button>
                                    <button class="btn btn-sm btn-icon ${family.has_moto_details ? 'bg-success' : 'bg-primary'} text-white"
                                            onclick="openMotoDetailsModal(${family.id}, '${(family.name || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '&quot;')}')"
                                            data-bs-toggle="tooltip"
                                            data-bs-placement="top"
                                            title="{{ __('Détails Moto (Vitrine)') }}">
                                        <i class="ti ti-motorbike f-16"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                container.innerHTML = html;
                paginateHierarchyList('families-level', 10);
            } else {
                container.innerHTML = `
                    <div class="text-center py-5">
                        <i class="ti ti-folders text-muted" style="font-size: 3rem;"></i>
                        <h5 class="mt-3 text-muted">{{ __('Aucune famille trouvée') }}</h5>
                        <button class="btn btn-primary" onclick="showAddModal('family', ${modelId})">
                            <i class="ti ti-plus me-2"></i>{{ __('Ajouter une famille') }}
                        </button>
                    </div>
                `;
            }
            showLevel('families-level');
        });
}

function loadProducts(familyId, highlightChassis = null) {
    console.log('Loading products for family:', familyId);
    currentLevel = 'products';
    currentFamilyId = familyId;
    
    const yq = (window.currentSelectedYear && window.currentSelectedYear !== 'all') ? `?year=${encodeURIComponent(window.currentSelectedYear)}` : '';
    fetch(`/families/${familyId}/products${yq}`, {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        }
    })
        .then(response => response.json())
        .then(data => {
            console.log('Products data:', data);
            currentFamilyTracking = data.tracking_type || 'chassis';
            const codeLabel = currentFamilyTracking === 'ref' ? '{{ __('Réf') }}' : '{{ __('Numéro de châssis') }}';
            const container = document.getElementById('products-level');
            if (data.products && data.products.length > 0) {
                // Afficher les compteurs de manière simple
                let countersHtml = '';
                if (data.counters) {
                    countersHtml = `
                        <div class="alert alert-info mb-3">
                            <div class="row text-center">
                                <div class="col-md-4">
                                    <h5 class="mb-0">${data.counters.total}</h5>
                                    <small class="text-muted">{{ __('Quantité totale') }}</small>
                                </div>
                                <div class="col-md-4">
                                    <h5 class="mb-0 text-warning">${data.counters.showroom}</h5>
                                    <small class="text-muted">{{ __('Show Room') }}</small>
                                </div>
                                <div class="col-md-4">
                                    <h5 class="mb-0 text-info">${data.counters.depot}</h5>
                                    <small class="text-muted">{{ __('Dépôt') }}</small>
                                </div>
                            </div>
                        </div>
                    `;
                }
                
                let html = '<div class="mb-3 d-flex gap-2 flex-wrap">';
                html += '<button class="btn btn-primary btn-sm" onclick="showAddModal(\'chassis\', ' + familyId + ')"><i class="ti ti-plus me-2"></i>{{ __("Ajouter des numéros de châssis") }}</button>';
                html += '<button class="btn btn-dark btn-sm" onclick="openPrintModal(' + familyId + ', null, \'' + currentFamilyTracking + '\')"><i class="ti ti-printer me-2"></i>{{ __("Imprimer (tout)") }}</button>';
                html += '</div>';
                html += countersHtml;
                html += '<div class="list-group">';
                data.products.forEach(product => {
                    const normCh = String(product.chassis_number || '').trim().toLowerCase();
                    html += `
                        <div class="list-group-item" data-chassis-key="${normCh.replace(/"/g, '&quot;')}">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <i class="ti ti-box me-2 text-info"></i>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0">${product.name}</h6>
                                        <small class="text-muted">{{ __('Produit') }}</small>
                                    </div>
                                    <div class="ms-3">
                                        <span class="badge bg-primary me-2">${codeLabel}: ${product.chassis_number}</span>
                                        ${product.date ? `<span class="badge bg-secondary me-2">${product.date}</span>` : ''}
                                        ${product.location ? `<span class="badge bg-warning text-dark">${product.location}</span>` : ''}
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-sm btn-icon bg-dark text-white" 
                                            onclick="openPrintModal(${familyId}, ${product.id}, '${currentFamilyTracking}')"
                                            data-bs-toggle="tooltip" 
                                            data-bs-placement="top" 
                                            title="{{ __('Imprimer') }}">
                                        <i class="ti ti-printer f-16"></i>
                                    </button>
                                    <button class="btn btn-sm btn-icon bg-info text-white" 
                                            data-chassis-id="${product.id}"
                                            data-chassis-number="${encodeURIComponent(product.chassis_number)}"
                                            data-chassis-date="${product.date || ''}"
                                            data-chassis-location="${product.location || 'DEPOT'}"
                                            onclick="editChassis(this.dataset.chassisId, decodeURIComponent(this.dataset.chassisNumber), this.dataset.chassisDate, this.dataset.chassisLocation)"
                                            data-bs-toggle="tooltip" 
                                            data-bs-placement="top" 
                                            title="{{ __('Edit') }}">
                                        <i class="ti ti-pencil f-16"></i>
                                    </button>
                                    <button class="btn btn-sm btn-icon bg-danger text-white" 
                                            onclick="deleteChassis(${product.id})"
                                            data-bs-toggle="tooltip" 
                                            data-bs-placement="top" 
                                            title="{{ __('Delete') }}">
                                        <i class="ti ti-trash f-16"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                html += `
                    <div class="mt-3">
                        <button class="btn btn-primary" onclick="showAddModal('chassis', ${familyId})">
                            <i class="ti ti-plus me-2"></i>{{ __('Ajouter des numéros de châssis') }}
                        </button>
                    </div>
                `;
                container.innerHTML = html;
                paginateHierarchyList('products-level', 15, highlightChassis);
            } else {
                container.innerHTML = `
                    <div class="text-center py-5">
                        <i class="ti ti-box text-muted" style="font-size: 3rem;"></i>
                        <h5 class="mt-3 text-muted">{{ __('Aucun produit trouvé') }}</h5>
                        <button class="btn btn-primary" onclick="showAddModal('chassis', ${familyId})">
                            <i class="ti ti-plus me-2"></i>{{ __('Ajouter des numéros de châssis') }}
                        </button>
                    </div>
                `;
            }
            showLevel('products-level');
        });
}

function handleDrillDown(button) {
    console.log('Drill down button clicked!', button);
    const level = button.dataset.level;
    const mainAddBtn = document.getElementById('main-add-btn');
    console.log('Button dataset:', button.dataset);
    
    // Hide main add button when drilling down
    if (mainAddBtn) mainAddBtn.style.display = 'none';
    
    if (level === 'models') {
        currentBrandName = button.dataset.brandName || '';
        currentModelName = '';
        currentFamilyName = '';
        loadModels(button.dataset.brandId);
        updateBreadcrumb([
            { name: '{{ __("Marques") }}', level: 'brands' },
            { name: currentBrandName, level: 'models', data: { brandId: button.dataset.brandId } }
        ]);
    } else if (level === 'families') {
        currentModelName = button.dataset.modelName || '';
        currentFamilyName = '';
        loadFamilies(button.dataset.modelId);
        updateBreadcrumb([
            { name: '{{ __("Marques") }}', level: 'brands' },
            { name: currentBrandName || '{{ __("Modèles") }}', level: 'models', data: { brandId: currentBrandId } },
            { name: currentModelName, level: 'families', data: { modelId: button.dataset.modelId } }
        ]);
    } else if (level === 'products') {
        currentFamilyName = button.dataset.familyName || '';
        loadProducts(button.dataset.familyId);
        updateBreadcrumb([
            { name: '{{ __("Marques") }}', level: 'brands' },
            { name: currentBrandName || '{{ __("Modèles") }}', level: 'models', data: { brandId: currentBrandId } },
            { name: currentModelName || '{{ __("Familles") }}', level: 'families', data: { modelId: currentModelId } },
            { name: currentFamilyName, level: 'products', data: { familyId: button.dataset.familyId } }
        ]);
    }
}

function showAddModal(type, parentId, itemId = null) {
    const modal = new bootstrap.Modal(document.getElementById('addItemModal'));
    const title = document.getElementById('modalTitle');
    const nameField = document.getElementById('nameField');
    const quantityField = document.getElementById('quantityField');
    const imageField = document.getElementById('imageField');
    const chassisField = document.getElementById('chassisField');
    const itemIdField = document.getElementById('itemId');
    const imageInput = document.getElementById('familyImage');
    const imagePreview = document.getElementById('imagePreview');
    
    // Reset form
    document.getElementById('addItemForm').reset();
    document.getElementById('chassisInputsContainer').style.display = 'none';
    document.getElementById('chassisNumbersContainer').innerHTML = '';
    document.getElementById('trackingTypeField').style.display = 'none';
    document.getElementById('tracking_chassis').checked = true;
    document.getElementById('referenceField').style.display = 'none';
    document.getElementById('itemReference').value = '';
    imagePreview.style.display = 'none';
    
    itemIdField.value = itemId || '';
    document.getElementById('parentId').value = parentId;
    document.getElementById('actionType').value = type;
    
    // Set modal title based on whether we're editing or creating
    if (itemId) {
        // Edit mode
        switch(type) {
            case 'model':
                title.textContent = '{{ __("Modifier le modèle") }}';
                break;
            case 'family':
                title.textContent = '{{ __("Modifier la famille") }}';
                break;
            case 'chassis':
                title.textContent = '{{ __("Modifier les numéros de châssis") }}';
                break;
        }
    } else {
        // Create mode
        switch(type) {
            case 'model':
                title.textContent = '{{ __("Ajouter un modèle") }}';
                break;
            case 'family':
                title.textContent = '{{ __("Ajouter une famille") }}';
                break;
            case 'chassis':
                title.textContent = '{{ __("Ajouter des numéros de châssis") }}';
                break;
        }
    }
    
    // Image preview handler (shared for model & family)
    const DEFAULT_FALLBACK_IMG = `{{ $default_brand_fallback }}`;
    imageInput.onchange = function(e) {
        const file = e.target.files[0];
        const img = imagePreview.querySelector('img');
        if (file) {
            const reader = new FileReader();
            reader.onload = function(ev) {
                img.src = ev.target.result;
                imagePreview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        } else {
            img.src = DEFAULT_FALLBACK_IMG;
            imagePreview.style.display = 'block';
        }
    };

    switch(type) {
        case 'model':
            nameField.style.display = 'block';
            document.getElementById('priceField').style.display = 'none';
            quantityField.style.display = 'none';
            imageField.style.display = 'block';
            chassisField.style.display = 'none';
            // Default preview image when empty
            {
                const mImg = imagePreview.querySelector('img');
                mImg.onerror = function() { this.onerror = null; this.src = DEFAULT_FALLBACK_IMG; };
                mImg.src = DEFAULT_FALLBACK_IMG;
                imagePreview.style.display = 'block';
            }
            // Champ référence (par défaut, héritée par les familles)
            document.getElementById('referenceField').style.display = 'block';
            document.getElementById('referenceLabel').textContent = '{{ __("Référence par défaut") }}';
            document.getElementById('referenceHelp').textContent = '{{ __("Optionnel — héritée par les familles de type « référence » de ce modèle.") }}';
            // Load model data if editing
            if (itemId) {
                fetch(`/models/${itemId}/edit`, {
                    headers: { 'Accept': 'application/json' }
                })
                    .then(response => {
                        console.log('Edit model response status:', response.status);
                        return response.json();
                    })
                    .then(data => {
                        console.log('Edit model data:', data);
                        if (data.model) {
                            document.getElementById('itemName').value = data.model.name;
                            document.getElementById('itemReference').value = data.model.reference || '';
                            const img = imagePreview.querySelector('img');
                            img.onerror = function() { this.onerror = null; this.src = DEFAULT_FALLBACK_IMG; };
                            img.src = data.model.categorie_img
                                ? `{{ $category_img_base }}/${data.model.categorie_img}`
                                : DEFAULT_FALLBACK_IMG;
                            imagePreview.style.display = 'block';
                        }
                    })
                    .catch(error => {
                        console.error('Error loading model:', error);
                        showNotification('{{ __("Erreur lors du chargement du modèle") }}', 'danger');
                    });
            }
            break;
        case 'family':
            nameField.style.display = 'block';
            document.getElementById('priceField').style.display = 'block';
            document.getElementById('trackingTypeField').style.display = 'block';
            quantityField.style.display = 'block';
            imageField.style.display = 'block';
            chassisField.style.display = 'none';
            // Default preview image when empty
            {
                const fImg = imagePreview.querySelector('img');
                fImg.onerror = function() { this.onerror = null; this.src = DEFAULT_FALLBACK_IMG; };
                fImg.src = DEFAULT_FALLBACK_IMG;
                imagePreview.style.display = 'block';
            }
            // Libellés du champ référence (contexte famille)
            document.getElementById('referenceLabel').textContent = '{{ __("Référence du produit") }}';
            document.getElementById('referenceHelp').textContent = '{{ __("Laissez vide pour hériter de la référence du modèle / de la marque.") }}';
            // Load family data if editing
            if (itemId) {
                fetch(`/families/${itemId}/edit`, {
                    headers: { 'Accept': 'application/json' }
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.family) {
                            document.getElementById('itemName').value = data.family.name;
                            document.getElementById('itemPrice').value = data.family.price || '';
                            document.getElementById('quantity').value = data.family.quantity;
                            if ((data.family.tracking_type || 'chassis') === 'ref') {
                                document.getElementById('tracking_ref').checked = true;
                                document.getElementById('referenceField').style.display = 'block';
                            } else {
                                document.getElementById('tracking_chassis').checked = true;
                                document.getElementById('referenceField').style.display = 'none';
                            }
                            document.getElementById('itemReference').value = data.family.reference || '';
                            const img = imagePreview.querySelector('img');
                            img.onerror = function() { this.onerror = null; this.src = DEFAULT_FALLBACK_IMG; };
                            img.src = data.family.image
                                ? `{{ $family_img_base }}/${data.family.image}`
                                : DEFAULT_FALLBACK_IMG;
                            imagePreview.style.display = 'block';
                        }
                    })
                    .catch(error => {
                        console.error('Error loading family:', error);
                        showNotification('{{ __("Erreur lors du chargement de la famille") }}', 'danger');
                    });
            }
            break;
        case 'chassis':
            nameField.style.display = 'none';
            quantityField.style.display = 'none';
            imageField.style.display = 'none';
            chassisField.style.display = 'block';
            // Adapter le libellé selon le type de suivi de la famille
            const chassisLabel = document.getElementById('chassisFieldLabel');
            if (chassisLabel) {
                chassisLabel.textContent = (currentFamilyTracking === 'ref')
                    ? `{{ __('Références') }}`
                    : `{{ __('Numéros de châssis') }}`;
            }
            // Show chassis inputs by default
            showChassisInputs();
            break;
    }
    
    modal.show();
}

// Edit and Delete Functions
function editModel(id) {
    showAddModal('model', null, id);
}

function editFamily(id) {
    showAddModal('family', null, id);
}

// ---- Impression des étiquettes (QR / code-barres) ----
function openPrintModal(familyId, chassisId, trackingType) {
    document.getElementById('printFamilyId').value = familyId;
    document.getElementById('printChassisId').value = chassisId || '';

    const label = document.getElementById('printContextLabel');
    if (chassisId) {
        label.textContent = (trackingType === 'ref')
            ? `{{ __("Impression d'une seule étiquette (référence sélectionnée)") }}`
            : `{{ __("Impression d'une seule étiquette (numéro de châssis sélectionné)") }}`;
    } else if (trackingType === 'ref') {
        label.textContent = `{{ __("Impression de l'étiquette de référence de cette famille") }}`;
    } else {
        label.textContent = `{{ __("Impression de toutes les étiquettes (un ticket par numéro de châssis)") }}`;
    }

    const modal = new bootstrap.Modal(document.getElementById('printModal'));
    modal.show();
}

function doPrint() {
    const familyId = document.getElementById('printFamilyId').value;
    const chassisId = document.getElementById('printChassisId').value;
    const template = document.querySelector('input[name="print_template"]:checked').value;
    const withPrice = document.getElementById('printWithPrice').checked ? 1 : 0;
    const orientation = document.querySelector('input[name="print_orientation"]:checked').value;
    const w = document.querySelector(`.print-w[data-tpl="${template}"]`).value || '';
    const h = document.querySelector(`.print-h[data-tpl="${template}"]`).value || '';

    if (!familyId) {
        showNotification(`{{ __("Famille introuvable pour l'impression") }}`, 'danger');
        return;
    }

    let url = `/families/${familyId}/print?template=${template}&price=${withPrice}&w=${w}&h=${h}&orientation=${orientation}`;
    if (chassisId) {
        url += `&chassis=${chassisId}`;
    }

    const modalEl = document.getElementById('printModal');
    const instance = bootstrap.Modal.getInstance(modalEl);
    if (instance) instance.hide();

    window.open(url, '_blank');
}

function deleteModel(id) {
    if (confirm('{{ __("Êtes-vous sûr de vouloir supprimer ce modèle?") }}')) {
        fetch(`/models/${id}/delete`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                loadModels(currentBrandId);
            } else {
                showNotification(data.message || '{{ __("Erreur lors de la suppression") }}', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('{{ __("Erreur lors de la suppression") }}', 'danger');
        });
    }
}

function deleteFamily(id) {
    if (confirm('{{ __("Êtes-vous sûr de vouloir supprimer cette famille?") }}')) {
        fetch(`/families/${id}/delete`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                loadFamilies(currentModelId);
            } else {
                showNotification(data.message || '{{ __("Erreur lors de la suppression") }}', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('{{ __("Erreur lors de la suppression") }}', 'danger');
        });
    }
}

// Chassis Functions
function showChassisInputs() {
    const container = document.getElementById('chassisInputsContainer');
    container.style.display = 'block';
    
    // Add first row if empty
    const numbersContainer = document.getElementById('chassisNumbersContainer');
    if (numbersContainer.children.length === 0) {
        addChassisInput();
    }
}

function showScanModal() {
    const scanModal = new bootstrap.Modal(document.getElementById('scanModal'));
    scannedChassisNumbers = [];
    updateScannedList();
    scanModal.show();
    
    // Focus on scan input
    setTimeout(() => {
        document.getElementById('scanInput').focus();
    }, 500);
}

function addChassisInput() {
    const container = document.getElementById('chassisNumbersContainer');
    const index = container.children.length;
    
    const row = document.createElement('div');
    row.className = 'input-group mb-2 chassis-input-row';
    row.innerHTML = `
        <input type="text" class="form-control chassis-number" placeholder="{{ __('Numéro de châssis') }}">
        <input type="date" class="form-control chassis-date" placeholder="{{ __('Date') }}">
        <div class="form-control d-flex gap-3 p-2">
            <div class="form-check">
                <input class="form-check-input" type="radio" name="location_${index}" id="location_${index}_depot" value="DEPOT" checked>
                <label class="form-check-label" for="location_${index}_depot">{{ __('DEPOT') }}</label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="radio" name="location_${index}" id="location_${index}_showroom" value="SHOW-ROOM">
                <label class="form-check-label" for="location_${index}_showroom">{{ __('SHOW-ROOM') }}</label>
            </div>
        </div>
        <button type="button" class="btn btn-outline-secondary" onclick="addChassisInput()">
            <i class="ti ti-plus"></i>
        </button>
        <button type="button" class="btn btn-outline-danger" onclick="removeChassisInput(this)">
            <i class="ti ti-minus"></i>
        </button>
    `;
    
    container.appendChild(row);
}

function removeChassisInput(button) {
    const container = document.getElementById('chassisNumbersContainer');
    if (container.children.length > 1) {
        button.closest('.chassis-input-row').remove();
    }
}

function updateScannedList() {
    const listContainer = document.getElementById('scannedList');
    if (scannedChassisNumbers.length === 0) {
        listContainer.innerHTML = '<div class="text-muted text-center">{{ __("Aucun numéro scanné") }}</div>';
    } else {
        let html = '';
        scannedChassisNumbers.forEach((chassis, index) => {
            html += `
                <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                    <span><strong>${chassis.number}</strong></span>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeScannedChassis(${index})">
                        <i class="ti ti-trash"></i>
                    </button>
                </div>
            `;
        });
        listContainer.innerHTML = html;
    }
}

function removeScannedChassis(index) {
    scannedChassisNumbers.splice(index, 1);
    updateScannedList();
}

function finishScanning() {
    if (scannedChassisNumbers.length === 0) {
        alert('{{ __("Veuillez scanner au moins un numéro de châssis") }}');
        return;
    }
    
    // Hide scan modal and show time/location modal
    bootstrap.Modal.getInstance(document.getElementById('scanModal')).hide();
    
    const timeLocationModal = new bootstrap.Modal(document.getElementById('timeLocationModal'));
    
    // Update final scanned list
    const finalList = document.getElementById('finalScannedList');
    let html = '';
    scannedChassisNumbers.forEach(chassis => {
        html += `<div class="mb-1"><strong>${chassis.number}</strong></div>`;
    });
    finalList.innerHTML = html;
    
    // Set today's date as default
    document.getElementById('globalDate').value = new Date().toISOString().split('T')[0];
    
    timeLocationModal.show();
}

function saveScannedChassis() {
    const globalDate = document.getElementById('globalDate').value;
    const globalLocation = document.querySelector('input[name="globalLocation"]:checked').value;
    
    if (scannedChassisNumbers.length === 0) {
        alert('{{ __("Aucun numéro scanné à enregistrer") }}');
        return;
    }
    
    // Prepare chassis data with same structure as manual input
    const chassisData = scannedChassisNumbers.map(chassis => ({
        number: chassis.number,
        date: globalDate,
        location: globalLocation
    }));
    
    // Get current family ID from the modal
    const parentId = document.getElementById('parentId').value;
    
    // Send to server using same endpoint as manual input
    const formData = new FormData();
    formData.append('action_type', 'chassis');
    formData.append('parent_id', parentId);
    
    chassisData.forEach((chassis, index) => {
        formData.append(`chassis_numbers[${index}][number]`, chassis.number);
        formData.append(`chassis_numbers[${index}][date]`, chassis.date);
        formData.append(`chassis_numbers[${index}][location]`, chassis.location);
    });
    
    const csrfToken = document.querySelector('meta[name="csrf-token"]');
    fetch('/hierarchy-store', {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-TOKEN': csrfToken.getAttribute('content'),
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Close all modals
            bootstrap.Modal.getInstance(document.getElementById('timeLocationModal')).hide();
            bootstrap.Modal.getInstance(document.getElementById('addItemModal')).hide();
            
            showNotification(data.message, 'success');
            loadProducts(currentFamilyId);
        } else {
            showNotification(data.message || '{{ __("Une erreur est survenue") }}', 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('{{ __("Une erreur est survenue: ") }}' + error.message, 'danger');
    });
}

// Scan input handler
document.addEventListener('DOMContentLoaded', function() {
    const scanInput = document.getElementById('scanInput');
    if (scanInput) {
        scanInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const value = this.value.trim();
                
                if (value && !scannedChassisNumbers.find(c => c.number === value)) {
                    scannedChassisNumbers.push({ number: value });
                    updateScannedList();
                    this.value = '';
                } else if (scannedChassisNumbers.find(c => c.number === value)) {
                    showNotification('{{ __("Ce numéro de châssis a déjà été scanné") }}', 'warning');
                }
            }
        });
    }
});

// Stock Analysis Function
function analyzeAllStock() {
    const modal = new bootstrap.Modal(document.getElementById('stockAnalysisModal'));
    const content = document.getElementById('stockAnalysisContent');
    
    // Reset content with loader
    content.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">{{ __('Analyse en cours...') }}</span>
            </div>
        </div>
    `;
    
    modal.show();
    
    // Fetch stock analysis
    fetch('/stock/analyze', {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayStockAnalysis(data.analysis);
        } else {
            content.innerHTML = `
                <div class="alert alert-danger">
                    <i class="ti ti-alert-circle me-2"></i>
                    {{ __('Erreur lors de l\'analyse : ') }} ${data.message}
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        content.innerHTML = `
            <div class="alert alert-danger">
                <i class="ti ti-alert-circle me-2"></i>
                {{ __('Erreur de connexion : ') }} ${error.message}
            </div>
        `;
    });
}

function displayStockAnalysis(analysis) {
    const content = document.getElementById('stockAnalysisContent');
    
    let html = `
        <!-- Résumé Global -->
        <div class="alert alert-primary mb-4">
            <h6 class="alert-heading">{{ __('Résumé Global du Stock') }}</h6>
            <div class="row text-center">
                <div class="col-md-4">
                    <h4 class="mb-0">${analysis.total_global}</h4>
                    <small class="text-muted">{{ __('Total Global') }}</small>
                </div>
                <div class="col-md-4">
                    <h4 class="mb-0 text-warning">${analysis.showroom_global}</h4>
                    <small class="text-muted">{{ __('Show Room') }}</small>
                </div>
                <div class="col-md-4">
                    <h4 class="mb-0 text-info">${analysis.depot_global}</h4>
                    <small class="text-muted">{{ __('Dépôt') }}</small>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Par Marque -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">{{ __('Stock par Marque') }}</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>{{ __('Marque') }}</th>
                                        <th class="text-center">{{ __('Total') }}</th>
                                        <th class="text-center">{{ __('Showroom') }}</th>
                                        <th class="text-center">{{ __('Dépôt') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
    `;
    
    // Ajouter les marques
    for (const [brandName, data] of Object.entries(analysis.by_brand)) {
        html += `
            <tr>
                <td><strong>${brandName}</strong></td>
                <td class="text-center">${data.total}</td>
                <td class="text-center text-warning">${data.showroom}</td>
                <td class="text-center text-info">${data.depot}</td>
            </tr>
        `;
    }
    
    html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Par Famille -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">{{ __('Stock par Famille') }}</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>{{ __('Famille') }}</th>
                                        <th class="text-center">{{ __('Total') }}</th>
                                        <th class="text-center">{{ __('Showroom') }}</th>
                                        <th class="text-center">{{ __('Dépôt') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
    `;
    
    // Ajouter les familles (limitées aux 10 premières)
    const families = Object.entries(analysis.by_family).slice(0, 10);
    for (const [familyName, data] of families) {
        html += `
            <tr>
                <td><strong>${familyName}</strong></td>
                <td class="text-center">${data.total}</td>
                <td class="text-center text-warning">${data.showroom}</td>
                <td class="text-center text-info">${data.depot}</td>
            </tr>
        `;
    }
    
    html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Alertes si incohérences -->
        ${analysis.showroom_global + analysis.depot_global !== analysis.total_global ? 
            `<div class="alert alert-warning mt-3">
                <i class="ti ti-alert-triangle me-2"></i>
                {{ __('Attention : Incohérence détectée dans les compteurs globaux !') }}
            </div>` : ''
        }
    `;
    
    content.innerHTML = html;
}

function validateBrandImage(input) {
    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    const errorDiv = document.getElementById('brand-img-error');
    const preview = document.getElementById('brandPreview');
    const file = input.files[0];

    if (!file) return;

    const ext = file.name.split('.').pop().toLowerCase();
    if (!allowedTypes.includes(file.type) || !allowedExtensions.includes(ext)) {
        errorDiv.textContent = 'Format non accepté ! Utilisez seulement : JPG, JPEG, PNG ou WEBP';
        errorDiv.style.display = 'block';
        input.value = '';
        if (preview) preview.src = '';
        return;
    }

    if (file.size > 2 * 1024 * 1024) {
        errorDiv.textContent = 'Image trop grande ! Maximum 2MB autorisé';
        errorDiv.style.display = 'block';
        input.value = '';
        if (preview) preview.src = '';
        return;
    }

    errorDiv.style.display = 'none';
    // Show a preview immediately without opening the cropper
    if (preview) preview.src = URL.createObjectURL(file);
}

// ── Brand image cropping ──
let brandCropper = null;
let brandCropTargetInput = null;

function openBrandCropper(input, file) {
    brandCropTargetInput = input;
    const cropImg = document.getElementById('brandCropperImage');
    const reader = new FileReader();
    reader.onload = function (e) {
        cropImg.src = e.target.result;
        const modalEl = document.getElementById('brandCropModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
        $(modalEl).off('shown.bs.modal').on('shown.bs.modal', function () {
            if (brandCropper) {
                brandCropper.destroy();
                brandCropper = null;
            }
            brandCropper = new Cropper(cropImg, {
                viewMode: 1,
                dragMode: 'move',
                aspectRatio: NaN,
                autoCropArea: 1,
                background: false,
                responsive: true,
                guides: true,
            });
        });
    };
    reader.readAsDataURL(file);
}

function cancelBrandCrop() {
    if (brandCropper) {
        brandCropper.destroy();
        brandCropper = null;
    }
    if (brandCropTargetInput) {
        brandCropTargetInput.value = '';
        brandCropTargetInput = null;
    }
    const preview = document.getElementById('brandPreview');
    if (preview) preview.src = '';
    const modalEl = document.getElementById('brandCropModal');
    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
}

function confirmBrandCrop() {
    if (!brandCropper || !brandCropTargetInput) return;

    const originalFile = brandCropTargetInput.files[0];
    const mime = (originalFile && originalFile.type) ? originalFile.type : 'image/jpeg';
    const ext = originalFile ? (originalFile.name.split('.').pop() || 'jpg') : 'jpg';
    const canvas = brandCropper.getCroppedCanvas({ imageSmoothingQuality: 'high' });

    function applyCroppedFile(blob, finalMime, finalExt) {
        const croppedFile = new File([blob], 'brand_' + Date.now() + '.' + finalExt, { type: finalMime });

        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(croppedFile);
        brandCropTargetInput.files = dataTransfer.files;

        const preview = document.getElementById('brandPreview');
        if (preview) preview.src = URL.createObjectURL(croppedFile);

        brandCropper.destroy();
        brandCropper = null;

        const modalEl = document.getElementById('brandCropModal');
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    }

    canvas.toBlob(function (blob) {
        if (blob) {
            applyCroppedFile(blob, mime, ext);
            return;
        }
        // Fallback for browsers that can't encode the original mime (e.g. webp)
        canvas.toBlob(function (fallbackBlob) {
            if (fallbackBlob) {
                applyCroppedFile(fallbackBlob, 'image/png', 'png');
            } else {
                const errorDiv = document.getElementById('brand-img-error');
                if (errorDiv) {
                    errorDiv.textContent = "Le rognage a échoué. Réessayez avec une autre image.";
                    errorDiv.style.display = 'block';
                }
            }
        }, 'image/png');
    }, mime, 0.92);
}

// Selected year filter state ('all' | '2026' | 'none')
window.currentSelectedYear = 'all';

function selectStockYear(year) {
    window.currentSelectedYear = year || 'all';
    const yrSel = document.getElementById('filterYear');
    if (yrSel && yrSel.value !== window.currentSelectedYear) {
        yrSel.value = window.currentSelectedYear;
    }
    loadBrandStats(window.currentSelectedYear);

    // If user is currently drilled into a sub-level, refresh it for that year
    if (currentLevel === 'models' && currentBrandId) {
        loadModels(currentBrandId);
    } else if (currentLevel === 'families' && currentModelId) {
        loadFamilies(currentModelId);
    } else if (currentLevel === 'products' && currentFamilyId) {
        loadProducts(currentFamilyId);
    }
}

function renderYearControls(byYear, selectedYear) {
    const yrSel   = document.getElementById('filterYear');
    const pillsEl = document.getElementById('yearQuickPills');
    const tbody   = document.getElementById('groupByYearTbody');

    const totalAllStock = (byYear || []).reduce((acc, r) => acc + (r.stock || 0), 0);

    if (yrSel) {
        let opts = `<option value="all" ${selectedYear === 'all' ? 'selected' : ''}>{{ __('Toutes les années') }} (${totalAllStock})</option>`;
        (byYear || []).forEach(r => {
            const lbl = r.year === 'none' ? '{{ __("Sans date") }}' : r.year;
            opts += `<option value="${r.year}" ${selectedYear === r.year ? 'selected' : ''}>${lbl} (${r.stock})</option>`;
        });
        yrSel.innerHTML = opts;
    }

    if (pillsEl) {
        let html = `<span class="small text-muted me-1"><i class="ti ti-calendar me-1"></i>{{ __('Année') }} :</span>`;
        html += `<button type="button" class="btn btn-sm py-0 px-2 ${selectedYear === 'all' ? 'btn-primary' : 'btn-outline-secondary'}" onclick="selectStockYear('all')">{{ __('Toutes') }} (${totalAllStock})</button>`;
        (byYear || []).forEach(r => {
            const lbl = r.year === 'none' ? '{{ __("Sans date") }}' : r.year;
            html += `<button type="button" class="btn btn-sm py-0 px-2 ${selectedYear === r.year ? 'btn-primary' : 'btn-outline-primary'}" onclick="selectStockYear('${r.year}')">${lbl} <span class="badge ${selectedYear === r.year ? 'bg-white text-primary' : 'bg-primary text-white'} ms-1">${r.stock}</span></button>`;
        });
        pillsEl.innerHTML = html;
    }

    if (tbody) {
        if (!byYear || byYear.length === 0) {
            tbody.innerHTML = `<tr><td colspan="8" class="text-center text-muted py-3">{{ __('Aucune donnée de stock disponible.') }}</td></tr>`;
        } else {
            tbody.innerHTML = byYear.map(r => {
                const lbl = r.year === 'none' ? '{{ __("Sans date") }}' : r.year;
                const isAct = selectedYear === r.year;
                return `
                    <tr class="${isAct ? 'table-primary' : ''}">
                        <td class="ps-3 fw-bold"><i class="ti ti-calendar me-1 text-primary"></i>${lbl}</td>
                        <td class="text-center"><span class="badge bg-warning text-dark px-2">${r.stock}</span></td>
                        <td class="text-center text-success fw-semibold">${r.showroom}</td>
                        <td class="text-center text-secondary fw-semibold">${r.depot}</td>
                        <td class="text-center fw-semibold">${r.brands}</td>
                        <td class="text-center fw-semibold">${r.models}</td>
                        <td class="text-center fw-semibold">${r.families}</td>
                        <td class="text-end pe-3">
                            <button type="button" class="btn btn-sm ${isAct ? 'btn-secondary' : 'btn-outline-primary'} py-0 px-2"
                                    onclick="selectStockYear('${isAct ? 'all' : r.year}')">
                                ${isAct ? '{{ __("Réinitialiser") }}' : '{{ __("Filtrer") }}'}
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }
    }
}

// Load brand statistics (supports optional year filter)
async function loadBrandStats(year = null) {
    try {
        const yr = year !== null ? year : (window.currentSelectedYear || 'all');
        const url = '{{ route('api.brand.stats') }}' + (yr && yr !== 'all' ? `?year=${encodeURIComponent(yr)}` : '');
        const response = await fetch(url, {
            headers: { 'Accept': 'application/json' }
        });
        const stats = await response.json();

        renderYearControls(stats.by_year || [], stats.selected_year || 'all');
        
        // Update global stats
        const tBrands   = stats.total_brands ?? {{ $brands->count() }};
        const tModels   = stats.total_models || 0;
        const tFamilies = stats.total_families || 0;
        const tStock    = stats.total_stock || 0;

        if (document.getElementById('total-brands')) document.getElementById('total-brands').textContent = tBrands;
        document.getElementById('total-models').textContent = tModels;
        document.getElementById('total-families').textContent = tFamilies;
        document.getElementById('total-stock').textContent = tStock;
        if (document.getElementById('total-showroom')) document.getElementById('total-showroom').textContent = stats.total_showroom || 0;
        if (document.getElementById('total-depot')) document.getElementById('total-depot').textContent = stats.total_depot || 0;

        if (document.getElementById('chain-brands')) document.getElementById('chain-brands').textContent = tBrands;
        if (document.getElementById('chain-models')) document.getElementById('chain-models').textContent = tModels;
        if (document.getElementById('chain-families')) document.getElementById('chain-families').textContent = tFamilies;
        if (document.getElementById('chain-stock')) document.getElementById('chain-stock').textContent = tStock;
        
        // Update ALL individual brand cards (including off-screen paginated cards in window.allBrandCols!)
        if (stats.brands) {
            const statsById = {};
            stats.brands.forEach(b => { statsById[String(b.id)] = b; });
            window.brandStatsMap = statsById;

            const targets = (Array.isArray(window.allBrandCols) && window.allBrandCols.length > 0)
                ? window.allBrandCols
                : Array.from(document.querySelectorAll('#brands-grid > div'));

            targets.forEach(col => {
                const card = col.querySelector('.brand-card');
                if (!card) return;
                const bid = String(card.dataset.brandId || '');
                const b = statsById[bid] || { models_count: 0, families_count: 0, total_stock: 0 };
                const modelsEl   = col.querySelector(`#brand-models-${bid}`);
                const familiesEl = col.querySelector(`#brand-families-${bid}`);
                const stockEl    = col.querySelector(`#brand-stock-${bid}`);
                if (modelsEl) modelsEl.textContent = b.models_count ?? 0;
                if (familiesEl) familiesEl.textContent = b.families_count ?? 0;
                if (stockEl) stockEl.textContent = b.total_stock ?? 0;
            });
        }
        if (typeof window.applyBrandsFilterAndPagination === 'function') {
            window.applyBrandsFilterAndPagination(false);
        }
    } catch (error) {
        console.error('Error loading brand stats:', error);
    }
}

// Shared col-12 pagination renderer (Bootstrap pagination-sm + range + per-page)
function buildPaginationBarHtml(totalItems, currentPage, perPage, pageOptions) {
    const effectivePerPage = perPage === 'all' ? Math.max(1, totalItems) : parseInt(perPage, 10);
    const totalPages = Math.max(1, Math.ceil(totalItems / effectivePerPage));
    const safePage = Math.min(Math.max(1, currentPage), totalPages);
    const startIdx = totalItems === 0 ? 0 : ((safePage - 1) * effectivePerPage) + 1;
    const endIdx = Math.min(totalItems, safePage * effectivePerPage);

    let pagesHtml = '';
    pagesHtml += `<li class="page-item ${safePage <= 1 ? 'disabled' : ''}">
        <a class="page-link" href="#" data-page="${safePage - 1}" aria-label="Previous">&laquo;</a>
    </li>`;

    const maxButtons = 5;
    let startPage = Math.max(1, safePage - Math.floor(maxButtons / 2));
    let endPage = Math.min(totalPages, startPage + maxButtons - 1);
    if (endPage - startPage + 1 < maxButtons) {
        startPage = Math.max(1, endPage - maxButtons + 1);
    }

    if (startPage > 1) {
        pagesHtml += `<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>`;
        if (startPage > 2) pagesHtml += `<li class="page-item disabled"><span class="page-link">…</span></li>`;
    }
    for (let p = startPage; p <= endPage; p++) {
        pagesHtml += `<li class="page-item ${p === safePage ? 'active' : ''}">
            <a class="page-link" href="#" data-page="${p}">${p}</a>
        </li>`;
    }
    if (endPage < totalPages) {
        if (endPage < totalPages - 1) pagesHtml += `<li class="page-item disabled"><span class="page-link">…</span></li>`;
        pagesHtml += `<li class="page-item"><a class="page-link" href="#" data-page="${totalPages}">${totalPages}</a></li>`;
    }

    pagesHtml += `<li class="page-item ${safePage >= totalPages ? 'disabled' : ''}">
        <a class="page-link" href="#" data-page="${safePage + 1}" aria-label="Next">&raquo;</a>
    </li>`;

    const optsHtml = pageOptions.map(opt => {
        const val = opt === 'all' ? 'all' : String(opt);
        const lbl = opt === 'all' ? '{{ __("Tout") }}' : `${opt} / {{ __("page") }}`;
        return `<option value="${val}" ${String(perPage) === val ? 'selected' : ''}>${lbl}</option>`;
    }).join('');

    return `
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 border-top">
            <div class="small text-muted">
                {{ __('Affichage') }} <strong>${startIdx}</strong>–<strong>${endIdx}</strong> {{ __('sur') }} <strong>${totalItems}</strong>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <select class="form-select form-select-sm pagination-per-page" style="width: auto; min-width: 110px;">
                    ${optsHtml}
                </select>
                <nav aria-label="Pagination">
                    <ul class="pagination pagination-sm mb-0">
                        ${pagesHtml}
                    </ul>
                </nav>
            </div>
        </div>
    `;
}

// Reusable col-12 pagination for Modèles, Familles, and Produits/Châssis lists
function paginateHierarchyList(containerId, defaultPerPage = 10, highlightChassis = null) {
    const container = document.getElementById(containerId);
    if (!container) return;
    const listGroup = container.querySelector('.list-group');
    if (!listGroup) return;

    const items = Array.from(listGroup.children).filter(el => el.classList.contains('list-group-item'));
    if (items.length === 0) return;

    let currentPage = 1;
    let perPage = defaultPerPage;
    let matchedEl = null;

    if (highlightChassis) {
        const targetKey = String(highlightChassis).trim().toLowerCase();
        const matchIdx = items.findIndex(el => (el.dataset.chassisKey || '') === targetKey);
        if (matchIdx >= 0) {
            currentPage = Math.floor(matchIdx / defaultPerPage) + 1;
            matchedEl = items[matchIdx];
        }
    }

    const barWrap = document.createElement('div');
    barWrap.className = 'row mt-3';
    barWrap.innerHTML = '<div class="col-12 list-pagination-bar"></div>';
    listGroup.insertAdjacentElement('afterend', barWrap);
    const barCol = barWrap.querySelector('.list-pagination-bar');

    function render() {
        const effPerPage = perPage === 'all' ? items.length : parseInt(perPage, 10);
        const totalPages = Math.max(1, Math.ceil(items.length / effPerPage));
        if (currentPage > totalPages) currentPage = totalPages;
        const start = (currentPage - 1) * effPerPage;
        const end = start + effPerPage;

        items.forEach((item, idx) => {
            item.style.display = (idx >= start && idx < end) ? '' : 'none';
        });

        barCol.innerHTML = buildPaginationBarHtml(items.length, currentPage, perPage, [10, 20, 50, 'all']);
        barCol.querySelectorAll('.page-link[data-page]').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const target = parseInt(this.dataset.page, 10);
                if (!isNaN(target) && target >= 1 && target <= totalPages) {
                    currentPage = target;
                    render();
                }
            });
        });
        const sel = barCol.querySelector('.pagination-per-page');
        if (sel) {
            sel.addEventListener('change', function() {
                perPage = this.value === 'all' ? 'all' : parseInt(this.value, 10);
                currentPage = 1;
                render();
            });
        }
    }

    render();

    if (matchedEl) {
        matchedEl.classList.add('chassis-highlight-flash');
        setTimeout(() => {
            matchedEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 120);
    }
}

// Jump straight into a chassis number's Family from Quick Search
function jumpToChassisFamily(item) {
    const dropdown = document.getElementById('quickSearchDropdown');
    if (dropdown) dropdown.classList.add('d-none');

    // Reset year filter to 'all' if active so the chassis is guaranteed visible
    if (window.currentSelectedYear && window.currentSelectedYear !== 'all') {
        window.currentSelectedYear = 'all';
        const yrSel = document.getElementById('filterYear');
        if (yrSel) yrSel.value = 'all';
        loadBrandStats('all');
    }

    currentBrandId    = item.brand_id;
    currentBrandName  = item.brand_name || '';
    currentModelId    = item.model_id;
    currentModelName  = item.model_name || '';
    currentFamilyId   = item.family_id;
    currentFamilyName = item.family_name || '';

    const mainAddBtn = document.getElementById('main-add-btn');
    if (mainAddBtn) mainAddBtn.style.display = 'none';

    updateBreadcrumb([
        { name: '{{ __("Marques") }}', level: 'brands' },
        { name: currentBrandName || '{{ __("Modèles") }}', level: 'models', data: { brandId: currentBrandId } },
        { name: currentModelName || '{{ __("Familles") }}', level: 'families', data: { modelId: currentModelId } },
        { name: currentFamilyName || '{{ __("Famille") }}', level: 'products', data: { familyId: currentFamilyId } }
    ]);

    loadProducts(item.family_id, item.chassis_number);
}

// Live Chassis Quick Search dropdown under #quickSearch
function setupChassisQuickSearch() {
    const input    = document.getElementById('quickSearch');
    const dropdown = document.getElementById('quickSearchDropdown');
    const clearBtn = document.getElementById('quickSearchClearBtn');
    if (!input || !dropdown) return;

    let debounceTimer = null;

    function escH(s) {
        return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function runSearch(q) {
        if (q.length < 2) {
            dropdown.classList.add('d-none');
            dropdown.innerHTML = '';
            return;
        }
        dropdown.innerHTML = `<div class="p-3 text-center text-muted small"><span class="spinner-border spinner-border-sm text-primary me-2"></span>{{ __('Recherche châssis...') }}</div>`;
        dropdown.classList.remove('d-none');

        fetch(`{{ route('brands.search-chassis') }}?q=${encodeURIComponent(q)}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => {
            const stockRows = data.results || [];
            const invRows   = data.invoiced || [];

            if (stockRows.length === 0 && invRows.length === 0) {
                dropdown.innerHTML = `<div class="p-3 text-center text-muted small"><i class="ti ti-search-off me-1"></i>{{ __('Aucun châssis ou famille trouvé pour') }} "<strong>${escH(q)}</strong>"</div>`;
                return;
            }

            let html = '';
            if (stockRows.length > 0) {
                html += `<div class="px-3 py-1 bg-light border-bottom small fw-bold text-muted">{{ __('En stock — cliquez pour ouvrir la famille') }} (${stockRows.length})</div>`;
                stockRows.forEach((item, idx) => {
                    const locBadge = (item.location || '').toUpperCase() === 'SHOW-ROOM'
                        ? '<span class="badge bg-success ms-1">SHOW-ROOM</span>'
                        : '<span class="badge bg-secondary ms-1">DEPOT</span>';
                    html += `
                        <div class="px-3 py-2 border-bottom qs-result-item d-flex justify-content-between align-items-center gap-2" data-qs-idx="${idx}">
                            <div class="min-w-0">
                                <div class="fw-bold font-monospace text-primary small">
                                    <i class="ti ti-barcode me-1"></i>${escH(item.chassis_number)} ${locBadge}
                                    ${item.date ? `<span class="text-muted fw-normal ms-1">(${escH(item.date)})</span>` : ''}
                                </div>
                                <div class="small text-dark text-truncate">
                                    <strong>${escH(item.brand_name)}</strong> → ${escH(item.model_name)} → <span class="text-info fw-semibold">${escH(item.family_name)}</span>
                                </div>
                            </div>
                            <span class="btn btn-xs btn-outline-primary py-0 px-2 flex-shrink-0"><i class="ti ti-arrow-right"></i></span>
                        </div>
                    `;
                });
            }

            if (invRows.length > 0) {
                html += `<div class="px-3 py-1 bg-danger bg-opacity-10 border-bottom small fw-bold text-danger">{{ __('Déjà facturé (/chassis-orders)') }}</div>`;
                invRows.forEach(iv => {
                    html += `
                        <div class="px-3 py-2 border-bottom bg-light small">
                            <span class="fw-bold font-monospace text-danger">${escH(iv.chassis_number)}</span>
                            <span class="badge bg-dark ms-1">${escH(iv.order_number)}</span>
                            <span class="text-muted ms-1">${escH(iv.customer_name || '')}</span>
                        </div>
                    `;
                });
            }

            dropdown.innerHTML = html;
            dropdown.querySelectorAll('.qs-result-item').forEach(el => {
                el.addEventListener('click', function() {
                    const idx = parseInt(this.dataset.qsIdx, 10);
                    if (stockRows[idx]) jumpToChassisFamily(stockRows[idx]);
                });
            });
        })
        .catch(() => {
            dropdown.classList.add('d-none');
        });
    }

    input.addEventListener('input', function() {
        const val = this.value.trim();
        if (clearBtn) clearBtn.classList.toggle('d-none', val.length === 0);
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => runSearch(val), 240);
    });

    input.addEventListener('focus', function() {
        if (this.value.trim().length >= 2 && dropdown.innerHTML.trim() !== '') {
            dropdown.classList.remove('d-none');
        }
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            input.value = '';
            clearBtn.classList.add('d-none');
            dropdown.classList.add('d-none');
            dropdown.innerHTML = '';
            if (typeof window.applyBrandsFilterAndPagination === 'function') {
                window.applyBrandsFilterAndPagination(true);
            }
            input.focus();
        });
    }

    document.addEventListener('click', function(e) {
        if (!input.contains(e.target) && !dropdown.contains(e.target) && (!clearBtn || !clearBtn.contains(e.target))) {
            dropdown.classList.add('d-none');
        }
    });
}

// Search, filter, sort & col-12 pagination for Marques grid
function setupSearchAndFilters() {
    const searchInput = document.getElementById('quickSearch');
    const filterSelect = document.getElementById('filterType');
    const sortSelect = document.getElementById('sortBy');
    const brandsGrid = document.getElementById('brands-grid');
    const paginationBar = document.getElementById('brands-pagination-bar');
    if (!brandsGrid) return;

    // Cache original column wrappers globally so stats updates ALWAYS reach page 2, 3, etc.
    const allBrandCols = Array.from(brandsGrid.children).filter(el => el.querySelector('.brand-card'));
    window.allBrandCols = allBrandCols;
    let currentPage = 1;
    let perPage = 8;

    function filterAndSort(resetPage = true) {
        if (resetPage) currentPage = 1;
        const searchTerm = (searchInput ? searchInput.value : '').toLowerCase().trim();
        const filterType = filterSelect ? filterSelect.value : 'all';
        const sortBy = sortSelect ? sortSelect.value : 'name';

        const brandsArray = allBrandCols.map(col => {
            const card = col.querySelector('.brand-card');
            const brandId = card.dataset.brandId;
            const name = (card.querySelector('.card-title')?.textContent || '').toLowerCase();
            const models = parseInt(card.querySelector('[id^="brand-models-"]')?.textContent) || 0;
            const stock = parseInt(card.querySelector('[id^="brand-stock-"]')?.textContent) || 0;
            return { col, card, brandId, name, models, stock };
        });

        let filtered = brandsArray.filter(brand => {
            const matchesSearch = brand.name.includes(searchTerm);
            if (filterType === 'with-stock') return matchesSearch && brand.stock > 0;
            if (filterType === 'without-stock') return matchesSearch && brand.stock === 0;
            return matchesSearch;
        });

        filtered.sort((a, b) => {
            switch (sortBy) {
                case 'name': return a.name.localeCompare(b.name);
                case 'name-desc': return b.name.localeCompare(a.name);
                case 'stock': return a.stock - b.stock;
                case 'stock-desc': return b.stock - a.stock;
                default: return 0;
            }
        });

        brandsGrid.innerHTML = '';
        if (filtered.length === 0) {
            brandsGrid.innerHTML = `
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="ti ti-search text-muted" style="font-size: 3rem;"></i>
                        <h4 class="text-muted mt-3">{{ __('Aucun résultat trouvé') }}</h4>
                        <p class="text-muted">{{ __('Essayez de modifier vos critères de recherche') }}</p>
                    </div>
                </div>
            `;
            if (paginationBar) paginationBar.innerHTML = '';
            return;
        }

        const effPerPage = perPage === 'all' ? filtered.length : parseInt(perPage, 10);
        const totalPages = Math.max(1, Math.ceil(filtered.length / effPerPage));
        if (currentPage > totalPages) currentPage = totalPages;

        const start = (currentPage - 1) * effPerPage;
        const pageItems = filtered.slice(start, start + effPerPage);
        pageItems.forEach(brand => brandsGrid.appendChild(brand.col));

        if (paginationBar) {
            paginationBar.innerHTML = buildPaginationBarHtml(filtered.length, currentPage, perPage, [8, 12, 24, 'all']);
            paginationBar.querySelectorAll('.page-link[data-page]').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const target = parseInt(this.dataset.page, 10);
                    if (!isNaN(target) && target >= 1 && target <= totalPages) {
                        currentPage = target;
                        filterAndSort(false);
                    }
                });
            });
            const sel = paginationBar.querySelector('.pagination-per-page');
            if (sel) {
                sel.addEventListener('change', function() {
                    perPage = this.value === 'all' ? 'all' : parseInt(this.value, 10);
                    currentPage = 1;
                    filterAndSort(false);
                });
            }
        }
    }

    window.applyBrandsFilterAndPagination = filterAndSort;
    if (searchInput) searchInput.addEventListener('input', () => filterAndSort(true));
    if (filterSelect) filterSelect.addEventListener('change', () => filterAndSort(true));
    if (sortSelect) sortSelect.addEventListener('change', () => filterAndSort(true));

    // Initial paginated render
    filterAndSort(true);
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    console.log('Page loaded, setting up plus buttons');
    console.log('handleDrillDown function exists:', typeof handleDrillDown);
    
    // Add onclick handlers to all existing drill-down buttons
    const buttons = document.querySelectorAll('.drill-down-btn');
    console.log('Found buttons:', buttons.length);
    
    buttons.forEach(button => {
        console.log('Setting up button:', button);
        button.onclick = function() {
            console.log('Button clicked via onclick!');
            handleDrillDown(this);
        };
    });
    
    // Load brand statistics
    loadBrandStats();
    
    // Setup search and filters
    setupSearchAndFilters();
    setupChassisQuickSearch();

    // Year dropdown & Group-by-Year toggle
    const filterYearEl = document.getElementById('filterYear');
    if (filterYearEl) {
        filterYearEl.addEventListener('change', function() {
            selectStockYear(this.value);
        });
    }
    const groupByYearBtn = document.getElementById('toggleGroupByYearBtn');
    const groupByYearPanel = document.getElementById('groupByYearPanel');
    if (groupByYearBtn && groupByYearPanel) {
        groupByYearBtn.addEventListener('click', function() {
            groupByYearPanel.classList.toggle('d-none');
            this.classList.toggle('btn-primary', !groupByYearPanel.classList.contains('d-none'));
            this.classList.toggle('btn-outline-primary', groupByYearPanel.classList.contains('d-none'));
        });
    }

    // Print template card selection highlight
    function refreshPrintCards() {
        document.querySelectorAll('input[name="print_template"]').forEach(input => {
            const card = input.closest('.print-template-card');
            if (card) card.classList.toggle('selected', input.checked);
        });
    }
    document.querySelectorAll('input[name="print_template"]').forEach(input => {
        input.addEventListener('change', refreshPrintCards);
    });
    const printModalEl = document.getElementById('printModal');
    if (printModalEl) {
        printModalEl.addEventListener('shown.bs.modal', refreshPrintCards);
    }

    // Toggle du champ "Référence" selon le type de suivi
    document.querySelectorAll('input[name="tracking_type"]').forEach(input => {
        input.addEventListener('change', function () {
            const refField = document.getElementById('referenceField');
            if (refField) {
                refField.style.display = this.value === 'ref' ? 'block' : 'none';
            }
        });
    });
});
</script>
@endpush
