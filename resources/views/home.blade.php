@php
    $logo         = \App\Models\Utility::get_file('uploads/logo/');
    $profile      = \App\Models\Utility::get_file('uploads/profile/');
    $brand_logo   = rtrim(\App\Models\Utility::get_file('uploads/brand_image/'), '/');
    $brandFallback= asset('assets/storefront/category-2.jpeg');
    $setting      = \App\Models\Utility::settings();
    $company_logo = \App\Models\Utility::getValByName('company_logo');
    $fmtMad       = fn($v) => number_format((float) $v, 2, ',', ' ') . ' MAD';
@endphp

@extends('layouts.admin')

@section('page-title')
    {{ __('Tableau de bord') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Accueil') }}</a></li>
@endsection

@push('css')
<style>
    .dash-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 65%, #334155 100%);
        border-radius: 16px;
        color: #fff;
        padding: 22px 26px;
        position: relative;
        overflow: hidden;
    }
    .dash-hero::after {
        content: '';
        position: absolute;
        right: -40px;
        top: -40px;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(255,115,0,0.28) 0%, rgba(255,115,0,0) 70%);
        pointer-events: none;
    }
    .dash-hero-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        white-space: nowrap;
    }
    .dash-hero-btn:hover { transform: translateY(-1px); }
    .dash-hero-btn-orange {
        background: linear-gradient(135deg, #ff7300 0%, #ff9500 100%);
        color: #fff;
        box-shadow: 0 4px 14px rgba(255, 115, 0, 0.35);
    }
    .dash-hero-btn-orange:hover { color: #fff; }
    .dash-hero-btn-glass {
        background: rgba(255, 255, 255, 0.11);
        color: #fff;
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
    .dash-hero-btn-glass:hover { background: rgba(255, 255, 255, 0.2); color: #fff; }

    /* Gradient KPI Cards (harmonized with /brands & /chassis-orders) */
    .dash-kpi-card {
        border-radius: 14px;
        border: none;
        color: #fff;
        overflow: hidden;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        text-decoration: none;
        display: block;
        height: 100%;
    }
    .dash-kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 14px 28px rgba(15, 23, 42, 0.16) !important;
        color: #fff;
    }
    .dash-kpi-stock   { background: linear-gradient(135deg, #ff7300 0%, #f59e0b 100%); }
    .dash-kpi-revenue { background: linear-gradient(135deg, #059669 0%, #10b981 100%); }
    .dash-kpi-orders  { background: linear-gradient(135deg, #1e293b 0%, #334155 100%); }
    .dash-kpi-finance { background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%); }
    .dash-kpi-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        opacity: 0.9;
    }
    .dash-kpi-val {
        font-size: 1.65rem;
        font-weight: 800;
        line-height: 1.15;
        margin: 4px 0;
        color: #fff !important;
    }
    .dash-kpi-sub {
        font-size: 11.5px;
        opacity: 0.92;
    }
    .dash-kpi-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.18);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        color: #fff;
        flex-shrink: 0;
    }

    /* Secondary mini metrics bar */
    .dash-mini-strip {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 16px;
    }
    .dash-mini-item {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .dash-mini-dot {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }

    /* Cards & Tables */
    .dash-panel {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .dash-panel-header {
        padding: 14px 18px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        background: #fff;
    }
    .dash-panel-title {
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .dash-brand-thumb {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        object-fit: contain;
        padding: 3px;
        flex-shrink: 0;
    }
    .dash-order-num {
        font-family: 'SF Mono', Monaco, Consolas, monospace;
        font-weight: 700;
        font-size: 12px;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        color: #1e293b;
        padding: 2px 7px;
        border-radius: 6px;
        display: inline-block;
    }
    .dash-chart-toggle .btn {
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 8px;
    }
</style>
@endpush

@section('content')
@if (\Auth::user()->type == 'super admin')

{{-- ══════════ SUPER ADMIN DASHBOARD (PRESERVED) ══════════ --}}
<div class="row">
    <div class="col-12">
        <div class="row">
            <div class="col-lg-4 col-6">
                <div class="card">
                    <div class="card-body">
                        <div class="theme-avtar bg-primary"><i class="fas fa-cube"></i></div>
                        <h6 class="mb-3 mt-4">{{ __('Total Store') }}</h6>
                        <h3 class="mb-0">{{ $user->total_user }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-6">
                <div class="card">
                    <div class="card-body">
                        <div class="theme-avtar bg-warning"><i class="fas fa-cart-plus"></i></div>
                        <h6 class="mb-3 mt-4">{{ __('Total Orders') }}</h6>
                        <h3 class="mb-0">{{ $user->total_orders }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-6">
                <div class="card">
                    <div class="card-body">
                        <div class="theme-avtar bg-danger"><i class="fas fa-shopping-bag"></i></div>
                        <h6 class="mb-3 mt-4">{{ __('Total Plans') }}</h6>
                        <h3 class="mb-0">{{ $user['total_plan'] }}</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card">
            <div class="card-header"><h5>{{ __('Recent Orders') }}</h5></div>
            <div class="card-body">
                <div id="plan_order" data-color="primary" data-height="230"></div>
            </div>
        </div>
    </div>
</div>

@else
{{-- ══════════ STORE OWNER DEALERSHIP DASHBOARD (SYNCED WITH /brands, /chassis-orders, /flux-financier) ══════════ --}}

<!-- Row 1: Executive Greeting & Quick Navigation -->
<div class="dash-hero mb-4 shadow-sm">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 position-relative" style="z-index:1;">
        <div>
            <div class="text-warning fw-bold text-uppercase" style="font-size:11px;letter-spacing:1px;">
                <span id="greetings">{{ __('Bonjour') }},</span> {{ Auth::user()->name }}
            </div>
            <h3 class="text-white fw-bold mb-1 mt-1">{{ $store_id->name ?? config('app.name') }} — {{ __('Vue Globale en Temps Réel') }}</h3>
            <p class="mb-0" style="color:#cbd5e1;font-size:13px;">
                {{ __('Synchronisé en direct avec le Stock (/brands), les Commandes & Factures (/chassis-orders) et la Trésorerie (/flux-financier).') }}
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('pos.index') }}" class="dash-hero-btn dash-hero-btn-orange">
                <i class="ti ti-device-desktop-analytics"></i>{{ __('Nouvelle Vente (POS)') }}
            </a>
            <a href="{{ route('chassis-orders.index') }}" class="dash-hero-btn dash-hero-btn-glass">
                <i class="ti ti-file-invoice"></i>{{ __('Commandes') }}
                @if($dashboardData['orders_pending'] > 0)
                    <span class="badge bg-warning text-dark ms-1">{{ $dashboardData['orders_pending'] }}</span>
                @endif
            </a>
            <a href="{{ route('brands.index') }}" class="dash-hero-btn dash-hero-btn-glass">
                <i class="ti ti-motorbike"></i>{{ __('Stock & Marques') }}
            </a>
            <a href="{{ route('flux-financier.index') }}" class="dash-hero-btn dash-hero-btn-glass">
                <i class="ti ti-cash"></i>{{ __('Flux Financier') }}
            </a>
            @if(!empty($store_id['store_url']))
            <a href="{{ $store_id['store_url'] }}" target="_blank" class="dash-hero-btn dash-hero-btn-glass">
                <i class="ti ti-world"></i>{{ __('Vitrine') }}
            </a>
            @endif
        </div>
    </div>
</div>

<!-- Row 2: 4 Primary Gradient KPI Cards -->
<div class="row g-3 mb-3">
    <div class="col-xl-3 col-md-6">
        <a href="{{ route('brands.index') }}" class="card dash-kpi-card dash-kpi-stock shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div>
                    <div class="dash-kpi-label">{{ __('Stock Total Moto') }}</div>
                    <div class="dash-kpi-val">{{ number_format($dashboardData['stock_total'], 0, ',', ' ') }}</div>
                    <div class="dash-kpi-sub">
                        Show-Room: <strong>{{ $dashboardData['stock_showroom'] }}</strong> • Dépôt: <strong>{{ $dashboardData['stock_depot'] }}</strong>
                    </div>
                </div>
                <div class="dash-kpi-icon"><i class="ti ti-motorbike"></i></div>
            </div>
        </a>
    </div>
    <div class="col-xl-3 col-md-6">
        <a href="{{ route('chassis-orders.index') }}" class="card dash-kpi-card dash-kpi-revenue shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div>
                    <div class="dash-kpi-label">{{ __("Chiffre d'Affaires Validé") }}</div>
                    <div class="dash-kpi-val" style="font-size:1.35rem;">{{ $fmtMad($dashboardData['revenue_validated']) }}</div>
                    <div class="dash-kpi-sub">
                        {{ __('Ce mois:') }} <strong>{{ $fmtMad($dashboardData['revenue_month']) }}</strong> ({{ $dashboardData['sales_month_count'] }})
                    </div>
                </div>
                <div class="dash-kpi-icon"><i class="ti ti-chart-line"></i></div>
            </div>
        </a>
    </div>
    <div class="col-xl-3 col-md-6">
        <a href="{{ route('chassis-orders.index') }}" class="card dash-kpi-card dash-kpi-orders shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div>
                    <div class="dash-kpi-label">{{ __('Commandes (/chassis-orders)') }}</div>
                    <div class="dash-kpi-val">{{ number_format($dashboardData['orders_normal'], 0, ',', ' ') }}</div>
                    <div class="dash-kpi-sub">
                        {{ __('Validées:') }} <strong>{{ $dashboardData['orders_validated'] }}</strong> •
                        {{ __('En attente:') }} <strong class="text-warning">{{ $dashboardData['orders_pending'] }}</strong> •
                        {{ __('Avoirs:') }} <strong>{{ $dashboardData['orders_avoir'] }}</strong>
                    </div>
                </div>
                <div class="dash-kpi-icon"><i class="ti ti-file-invoice"></i></div>
            </div>
        </a>
    </div>
    <div class="col-xl-3 col-md-6">
        <a href="{{ route('flux-financier.index') }}" class="card dash-kpi-card dash-kpi-finance shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div>
                    <div class="dash-kpi-label">{{ __('Crédits Clients & Avoirs') }}</div>
                    <div class="dash-kpi-val" style="font-size:1.35rem;">{{ $fmtMad($dashboardData['client_debt_total']) }}</div>
                    <div class="dash-kpi-sub">
                        {{ $dashboardData['client_debt_count'] }} {{ __('client(s) avec reste dû') }} • {{ __('Avoirs:') }} {{ $dashboardData['orders_avoir'] }}
                    </div>
                </div>
                <div class="dash-kpi-icon"><i class="ti ti-wallet"></i></div>
            </div>
        </a>
    </div>
</div>

<!-- Secondary Live Strip: Catalogue Hierarchy + Treasury Balances -->
<div class="dash-mini-strip mb-4 shadow-sm">
    <div class="row g-3 align-items-center">
        <div class="col-lg-2 col-md-4 col-6">
            <div class="dash-mini-item">
                <div class="dash-mini-dot bg-warning-subtle text-warning"><i class="ti ti-award"></i></div>
                <div>
                    <div class="text-muted" style="font-size:11px;">{{ __('Catalogue (/brands)') }}</div>
                    <div class="fw-bold text-dark" style="font-size:13px;">{{ $dashboardData['total_brands'] }} M • {{ $dashboardData['total_models'] }} Mod • {{ $dashboardData['total_families'] }} Fam</div>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <div class="dash-mini-item">
                <div class="dash-mini-dot bg-success-subtle text-success"><i class="ti ti-calendar-event"></i></div>
                <div>
                    <div class="text-muted" style="font-size:11px;">{{ __("Ventes Aujourd'hui") }}</div>
                    <div class="fw-bold text-success" style="font-size:13px;">{{ $fmtMad($dashboardData['revenue_today']) }} ({{ $dashboardData['sales_today_count'] }})</div>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <div class="dash-mini-item">
                <div class="dash-mini-dot bg-success-subtle text-success"><i class="ti ti-cash"></i></div>
                <div>
                    <div class="text-muted" style="font-size:11px;">{{ __('Caisse (Espèces)') }}</div>
                    <div class="fw-bold text-dark" style="font-size:13px;">{{ $fmtMad($dashboardData['caisse']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-6">
            <div class="dash-mini-item">
                <div class="dash-mini-dot bg-secondary-subtle text-dark"><i class="ti ti-lock"></i></div>
                <div>
                    <div class="text-muted" style="font-size:11px;">{{ __('Coffre-Fort') }}</div>
                    <div class="fw-bold text-dark" style="font-size:13px;">{{ $fmtMad($dashboardData['coffre']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12">
            <div class="dash-mini-item">
                <div class="dash-mini-dot bg-info-subtle text-info"><i class="ti ti-building-bank"></i></div>
                <div>
                    <div class="text-muted" style="font-size:11px;">{{ __('Banque (Vir. / Chèque / CB)') }}</div>
                    <div class="fw-bold text-primary" style="font-size:13px;">{{ $fmtMad($dashboardData['banque']) }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 3: Charts (Sales Trend + Stock by Brand Donut) -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="dash-panel h-100">
            <div class="dash-panel-header">
                <h5 class="dash-panel-title">
                    <i class="ti ti-chart-bar text-primary"></i>
                    <span>{{ __('Évolution des Ventes Validées (/chassis-orders)') }}</span>
                </h5>
                <div class="btn-group dash-chart-toggle" role="group">
                    <button type="button" class="btn btn-primary active" id="btnChartMonthly" onclick="switchSalesChart('monthly')">{{ __('12 mois') }}</button>
                    <button type="button" class="btn btn-outline-primary" id="btnChartDaily" onclick="switchSalesChart('daily')">{{ __('14 jours') }}</button>
                </div>
            </div>
            <div class="p-3">
                <div id="chassisSalesChart" style="min-height: 295px;"></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="dash-panel h-100 d-flex flex-column">
            <div class="dash-panel-header">
                <h5 class="dash-panel-title">
                    <i class="ti ti-chart-donut text-warning"></i>
                    <span>{{ __('Stock par Marque (/brands)') }}</span>
                </h5>
                <a href="{{ route('brands.index') }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:11px;">{{ __('Voir stock') }}</a>
            </div>
            <div class="p-3 flex-grow-1 d-flex flex-column justify-content-between">
                @if(!empty($brandChartData['series']))
                    <div id="brandStockDonut" style="min-height: 235px;"></div>
                @else
                    <div class="text-center text-muted py-5">
                        <i class="ti ti-package-off" style="font-size:2.2rem;"></i>
                        <div class="mt-2 small">{{ __('Aucun châssis en stock actuellement.') }}</div>
                    </div>
                @endif

                @php
                    $srPct = $dashboardData['stock_total'] > 0 ? round(($dashboardData['stock_showroom'] / $dashboardData['stock_total']) * 100) : 0;
                    $dpPct = 100 - $srPct;
                @endphp
                <div class="mt-3 pt-2 border-top">
                    <div class="d-flex justify-content-between small fw-semibold mb-1">
                        <span class="text-success"><i class="ti ti-building-store me-1"></i>Show-Room: {{ $dashboardData['stock_showroom'] }} ({{ $srPct }}%)</span>
                        <span class="text-secondary"><i class="ti ti-building-warehouse me-1"></i>Dépôt: {{ $dashboardData['stock_depot'] }} ({{ $dpPct }}%)</span>
                    </div>
                    <div class="progress" style="height: 8px; border-radius: 999px;">
                        <div class="progress-bar bg-success" style="width: {{ $srPct }}%;"></div>
                        <div class="progress-bar bg-secondary" style="width: {{ $dpPct }}%;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 4: Recent Orders (/chassis-orders) + Live Stock by Brand (/brands) -->
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="dash-panel h-100">
            <div class="dash-panel-header">
                <h5 class="dash-panel-title">
                    <i class="ti ti-receipt text-primary"></i>
                    <span>{{ __('Dernières Commandes (/chassis-orders)') }}</span>
                </h5>
                <a href="{{ route('chassis-orders.index') }}" class="btn btn-sm btn-primary py-1 px-3" style="font-size:12px;">
                    {{ __('Toutes les commandes') }} <i class="ti ti-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size:12.5px;">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('N°') }}</th>
                            <th>{{ __('Client') }}</th>
                            <th>{{ __('Moto / Châssis') }}</th>
                            <th class="text-end">{{ __('Total') }}</th>
                            <th class="text-center">{{ __('Statut') }}</th>
                            <th class="text-end">{{ __('Facture') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentChassisOrders as $ord)
                            @php
                                $firstItem = $ord->items->first();
                                $h = $firstItem ? $firstItem->resolveHierarchy($knownBrands ?? []) : null;
                                $vLabel = $h ? implode(' → ', array_filter([$h['brand'], $h['model'], $h['family']])) : '—';
                            @endphp
                            <tr>
                                <td>
                                    <span class="dash-order-num">{{ $ord->order_number }}</span>
                                    <div class="text-muted" style="font-size:10.5px;">{{ $ord->created_at ? $ord->created_at->format('d/m/Y') : '' }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $ord->customer_name ?: '—' }}</div>
                                    @if($ord->doc_number)
                                        <small class="text-muted">{{ $ord->doc_type ?: 'CIN' }}: {{ $ord->doc_number }}</small>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark" style="font-size:11.5px;">{{ \Illuminate\Support\Str::limit($vLabel, 34) }}</div>
                                    @if($firstItem && $firstItem->chassis_number)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" style="font-size:10px;">
                                            {{ $firstItem->chassis_number }}
                                        </span>
                                    @endif
                                    @if($ord->items->count() > 1)
                                        <span class="badge bg-light text-dark border" style="font-size:10px;">+{{ $ord->items->count() - 1 }}</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold text-nowrap">{{ $fmtMad($ord->total_price) }}</td>
                                <td class="text-center">
                                    @if($ord->is_avoir)
                                        <span class="badge" style="background:#7c3aed;">{{ __('Avoir') }}</span>
                                    @elseif($ord->status === 'validated')
                                        <span class="badge bg-success">{{ __('Validée') }}</span>
                                    @elseif($ord->status === 'pending')
                                        <span class="badge bg-warning text-dark">{{ __('En attente') }}</span>
                                    @else
                                        <span class="badge bg-danger">{{ __('Rejetée') }}</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if($ord->status === 'validated')
                                        <a href="{{ route('chassis-orders.invoice', $ord->id) }}" target="_blank" class="btn btn-sm btn-outline-warning py-0 px-2" title="{{ __('Facture Archivage') }}">
                                            <i class="ti ti-file-invoice"></i>
                                        </a>
                                        <a href="{{ route('chassis-orders.invoice', $ord->id) . '?simple=1' }}" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2" title="{{ __('Facture Client') }}">
                                            <i class="ti ti-file-text"></i>
                                        </a>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">{{ __('Aucune commande enregistrée.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="dash-panel h-100">
            <div class="dash-panel-header">
                <h5 class="dash-panel-title">
                    <i class="ti ti-motorbike text-warning"></i>
                    <span>{{ __('Stock Actuel par Marque (/brands)') }}</span>
                </h5>
                <a href="{{ route('brands.index') }}" class="btn btn-sm btn-outline-warning text-dark py-1 px-3" style="font-size:12px;">
                    {{ __('Gérer le stock') }} <i class="ti ti-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="table-responsive" style="max-height: 460px; overflow-y: auto;">
                <table class="table table-hover align-middle mb-0" style="font-size:12.5px;">
                    <thead class="table-light sticky-top">
                        <tr>
                            <th>{{ __('Marque') }}</th>
                            <th class="text-center">{{ __('Mod.') }}</th>
                            <th class="text-center">{{ __('Fam.') }}</th>
                            <th class="text-center">{{ __('SR / Dép.') }}</th>
                            <th class="text-end">{{ __('Stock') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($brandStockRows as $br)
                            @php
                                $bImg = !empty($br->brand_img) ? ($brand_logo . '/' . $br->brand_img) : $brandFallback;
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $bImg }}" onerror="this.src='{{ $brandFallback }}'" alt="{{ $br->name }}" class="dash-brand-thumb">
                                        <span class="fw-bold text-dark">{{ $br->name }}</span>
                                    </div>
                                </td>
                                <td class="text-center"><span class="badge bg-light text-dark border">{{ $br->models_count }}</span></td>
                                <td class="text-center"><span class="badge bg-info-subtle text-info border border-info-subtle">{{ $br->families_count }}</span></td>
                                <td class="text-center text-nowrap">
                                    <small class="text-success fw-semibold">{{ $br->showroom_count }}</small>
                                    <span class="text-muted">/</span>
                                    <small class="text-secondary fw-semibold">{{ $br->depot_count }}</small>
                                </td>
                                <td class="text-end">
                                    <span class="badge {{ $br->stock_count > 0 ? 'bg-success' : 'bg-secondary' }}" style="font-size:12px;min-width:34px;">
                                        {{ $br->stock_count }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">{{ __('Aucune marque enregistrée.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Row 5: Top Sold Models + Store QR & Share Card -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="dash-panel h-100">
            <div class="dash-panel-header">
                <h5 class="dash-panel-title">
                    <i class="ti ti-trophy text-warning"></i>
                    <span>{{ __('Top Motos Vendues (Commandes Validées)') }}</span>
                </h5>
                <span class="badge bg-light text-dark border">{{ __('Basé sur') }} {{ $dashboardData['orders_validated'] }} {{ __('factures validées') }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size:13px;">
                    <thead class="table-light">
                        <tr>
                            <th style="width:45px;">#</th>
                            <th>{{ __('Marque → Modèle → Famille') }}</th>
                            <th class="text-center">{{ __('Unités Vendues') }}</th>
                            <th class="text-end">{{ __("Chiffre d'Affaires") }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topSoldModels as $idx => $tm)
                            <tr>
                                <td>
                                    <span class="badge {{ $idx < 3 ? 'bg-warning text-dark' : 'bg-light text-dark border' }}">{{ $idx + 1 }}</span>
                                </td>
                                <td class="fw-semibold text-dark">{{ $tm['label'] }}</td>
                                <td class="text-center">
                                    <span class="badge bg-primary rounded-pill px-3">{{ $tm['units'] }}</span>
                                </td>
                                <td class="text-end fw-bold text-success">{{ $fmtMad($tm['revenue']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">{{ __('Aucune vente validée enregistrée.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="dash-panel h-100">
            <div class="dash-panel-header">
                <h5 class="dash-panel-title">
                    <i class="ti ti-qrcode text-primary"></i>
                    <span>{{ __('Vitrine en Ligne & QR Code') }}</span>
                </h5>
            </div>
            <div class="p-3 text-center d-flex flex-column align-items-center justify-content-center">
                @if(!empty($store_id['store_url']))
                    <div class="p-2 bg-white border rounded-3 shadow-sm mb-3">
                        {!! QrCode::size(150)->generate($store_id['store_url']) !!}
                    </div>
                    <div class="d-flex gap-2 w-100 mb-2">
                        <a href="{{ $store_id['store_url'] }}" target="_blank" class="btn btn-primary btn-sm flex-grow-1 fw-bold">
                            <i class="ti ti-external-link me-1"></i>{{ __('Visiter le Store') }}
                        </a>
                        <a href="#!" class="btn btn-outline-secondary btn-sm cp_link" data-link="{{ $store_id['store_url'] }}" title="{{ __('Copier le lien') }}">
                            <i class="ti ti-copy"></i>
                        </a>
                    </div>
                    <small class="text-muted text-break" style="font-size:11px;">{{ $store_id['store_url'] }}</small>
                @endif
            </div>
        </div>
    </div>
</div>

@endif
@endsection

@push('script-page')
<script>
    (function() {
        var timezone = '{{ !empty($setting['timezone']) ? $setting['timezone'] : 'Africa/Casablanca' }}';
        try {
            let today = new Date(new Date().toLocaleString("en-US", { timeZone: timezone }));
            var curHr = today.getHours();
            var target = document.getElementById("greetings");
            if (target) {
                target.innerHTML = curHr < 18 ? "{{ __('Bonjour') }}," : "{{ __('Bonsoir') }},";
            }
        } catch (e) {}
    })();
</script>

@if (\Auth::user()->type == 'super admin')
<script>
    (function() {
        var options = {
            chart: { height: 250, type: 'area', toolbar: { show: false } },
            dataLabels: { enabled: false },
            stroke: { width: 2, curve: 'smooth' },
            series: [{ name: "{{ __('Order') }}", data: {!! json_encode($chartData['data']) !!} }],
            xaxis: { axisBorder: { show: false }, type: "MMM", categories: {!! json_encode($chartData['label']) !!}, title: { text: '{{ __("Days") }}' } },
            colors: ['#e83e8c'],
            grid: { strokeDashArray: 4 },
            legend: { show: false },
            yaxis: { tickAmount: 3, title: { text: '{{ __("Amount") }}' } }
        };
        new ApexCharts(document.querySelector("#plan_order"), options).render();
    })();
</script>
@else
<script>
    $(document).ready(function() {
        $('.cp_link').on('click', function(e) {
            e.preventDefault();
            var value = $(this).attr('data-link');
            if (navigator.clipboard) {
                navigator.clipboard.writeText(value);
            } else {
                var $temp = $("<input>");
                $("body").append($temp);
                $temp.val(value).select();
                document.execCommand("copy");
                $temp.remove();
            }
            show_toastr('Success', '{{ __("Lien copié !") }}', 'success');
        });
    });

    // ── Sales Revenue & Order Count Chart (/chassis-orders) ──
    const SALES_CHART_DATA = @json($salesChartData);
    let chassisSalesChartInstance = null;

    function renderSalesChart(mode) {
        const labels  = mode === 'daily' ? SALES_CHART_DATA.daily_labels  : SALES_CHART_DATA.monthly_labels;
        const revenue = mode === 'daily' ? SALES_CHART_DATA.daily_revenue : SALES_CHART_DATA.monthly_revenue;
        const counts  = mode === 'daily' ? SALES_CHART_DATA.daily_count   : SALES_CHART_DATA.monthly_count;

        const options = {
            chart: {
                height: 295,
                type: 'line',
                toolbar: { show: false },
                fontFamily: 'inherit',
            },
            stroke: {
                width: [0, 3],
                curve: 'smooth',
            },
            plotOptions: {
                bar: { borderRadius: 6, columnWidth: '48%' }
            },
            dataLabels: { enabled: false },
            series: [
                { name: "{{ __('CA Validé (MAD)') }}", type: 'column', data: revenue },
                { name: "{{ __('Commandes') }}",       type: 'line',   data: counts  }
            ],
            colors: ['#ff7300', '#1e293b'],
            xaxis: { categories: labels },
            yaxis: [
                {
                    title: { text: 'MAD' },
                    labels: {
                        formatter: val => Number(val || 0).toLocaleString('fr-FR', { maximumFractionDigits: 0 })
                    }
                },
                {
                    opposite: true,
                    title: { text: '{{ __("Commandes") }}' },
                    labels: { formatter: val => Math.round(val || 0) }
                }
            ],
            tooltip: {
                shared: true,
                intersect: false,
                y: [
                    { formatter: val => Number(val || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MAD' },
                    { formatter: val => Math.round(val || 0) + ' {{ __("commande(s)") }}' }
                ]
            },
            grid: { strokeDashArray: 4 },
            legend: { position: 'top', horizontalAlign: 'right' }
        };

        const el = document.querySelector('#chassisSalesChart');
        if (!el) return;
        if (chassisSalesChartInstance) {
            chassisSalesChartInstance.destroy();
        }
        chassisSalesChartInstance = new ApexCharts(el, options);
        chassisSalesChartInstance.render();
    }

    window.switchSalesChart = function(mode) {
        const mBtn = document.getElementById('btnChartMonthly');
        const dBtn = document.getElementById('btnChartDaily');
        if (mode === 'daily') {
            dBtn.className = 'btn btn-primary active';
            mBtn.className = 'btn btn-outline-primary';
        } else {
            mBtn.className = 'btn btn-primary active';
            dBtn.className = 'btn btn-outline-primary';
        }
        renderSalesChart(mode);
    };

    renderSalesChart('monthly');

    // ── Brand Stock Distribution Donut (/brands) ──
    const BRAND_CHART_DATA = @json($brandChartData);
    (function() {
        const el = document.querySelector('#brandStockDonut');
        if (!el || !BRAND_CHART_DATA.series || !BRAND_CHART_DATA.series.length) return;
        const options = {
            chart: { height: 245, type: 'donut', fontFamily: 'inherit' },
            series: BRAND_CHART_DATA.series,
            labels: BRAND_CHART_DATA.labels,
            colors: ['#ff7300', '#1e293b', '#10b981', '#0ea5e9', '#7c3aed', '#f59e0b', '#ef4444', '#64748b'],
            legend: { position: 'bottom', fontSize: '12px' },
            dataLabels: { enabled: true, formatter: (val) => Math.round(val) + '%' },
            plotOptions: {
                pie: {
                    donut: {
                        size: '62%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Stock Total',
                                formatter: () => '{{ $dashboardData["stock_total"] }}'
                            }
                        }
                    }
                }
            }
        };
        new ApexCharts(el, options).render();
    })();
</script>
@endif
@endpush
