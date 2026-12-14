@extends('layouts.admin')
@section('page-title', __('Commandes'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Maison') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Commandes') }}</li>
@endsection
@push('css')
<style>
    /* ── High-Contrast KPI Gradient Cards (same design as /brands) ── */
    .kpi-card {
        border: none !important;
        border-radius: 14px !important;
        color: #ffffff !important;
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease, outline 0.15s ease;
    }
    .kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 26px rgba(15, 23, 42, 0.16) !important;
    }
    .kpi-card.active-kpi {
        box-shadow: 0 0 0 3px #0f172a, 0 12px 24px rgba(15, 23, 42, 0.2) !important;
        transform: translateY(-2px);
    }
    .kpi-card-total     { background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%) !important; }
    .kpi-card-pending   { background: linear-gradient(135deg, #ff5a00 0%, #f59e0b 100%) !important; }
    .kpi-card-validated { background: linear-gradient(135deg, #059669 0%, #10b981 100%) !important; }
    .kpi-card-rejected  { background: linear-gradient(135deg, #be123c 0%, #ef4444 100%) !important; }
    .kpi-label {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: rgba(255, 255, 255, 0.92) !important;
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

    /* ── Big Normal vs Facture d'Avoir Mode Tabs ── */
    .order-mode-tabs {
        display: inline-flex;
        gap: 8px;
        background: #f1f5f9;
        padding: 5px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
    }
    .order-mode-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        border-radius: 9px;
        border: none;
        background: transparent;
        color: #475569;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .order-mode-tab:hover {
        background: rgba(255,255,255,0.7);
        color: #0f172a;
    }
    .order-mode-tab.active-normal {
        background: #0f172a;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
    }
    .order-mode-tab.active-avoir {
        background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(124, 58, 237, 0.28);
    }
    .pill-avoir {
        background: #f5f3ff;
        color: #6d28d9;
        border: 1px solid #c4b5fd;
    }
    .pill-avoir .dot { background: #7c3aed; }
    .orders-table tr.order-row.is-avoir-row { border-left: 4px solid #7c3aed !important; }

    /* ── Validation flow ── */
    .flow-bar {
        display: flex;
        align-items: center;
        gap: 0;
        background: #f8f9fa;
        border-radius: 10px;
        padding: 12px 20px;
        border: 1px solid #e9ecef;
    }
    .flow-step {
        display: flex; align-items: center; gap: 8px;
        font-size: 12px; font-weight: 600;
    }
    .flow-dot {
        width: 12px; height: 12px; border-radius: 50%;
        flex-shrink: 0;
    }
    .flow-arrow {
        width: 40px; height: 2px;
        background: #dee2e6;
        flex-shrink: 0;
        position: relative;
        margin: 0 4px;
    }
    .flow-arrow::after {
        content: '';
        position: absolute;
        right: -4px; top: -4px;
        border: 5px solid transparent;
        border-left-color: #dee2e6;
    }


    /* ── Table rows ── */
    .orders-table { border-collapse: separate; border-spacing: 0; }
    .orders-table thead th {
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border: none;
        color: #475569;
        font-weight: 700;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 16px 12px;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    .orders-table tbody tr {
        border-bottom: 1px solid #e2e8f0;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .orders-table tbody tr:hover {
        background: linear-gradient(90deg, #f8fafc 0%, #f1f5f9 100%);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }
    .orders-table tbody td {
        padding: 12px;
        vertical-align: middle;
        border: none;
        line-height: 1.4;
    }
    .orders-table tr.order-row.status-pending   { border-left: 4px solid #f59e0b; }
    .orders-table tr.order-row.status-validated { border-left: 4px solid #10b981; }
    .orders-table tr.order-row.status-rejected  { border-left: 4px solid #ef4444; }

    /* ── Status pill ── */
    .status-pill {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 4px 10px; border-radius: 20px;
        font-size: 11px; font-weight: 700; letter-spacing: .3px;
    }
    .status-pill .dot { width: 7px; height: 7px; border-radius: 50%; }
    .pill-pending   { background: #fff8e7; color: #92600a; border: 1px solid #fbbf24; }
    .pill-pending .dot   { background: #f59e0b; }
    .pill-validated { background: #ecfdf5; color: #065f46; border: 1px solid #6ee7b7; }
    .pill-validated .dot { background: #10b981; }
    .pill-rejected  { background: #fef2f2; color: #991b1b; border: 1px solid #fca5a5; }
    .pill-rejected .dot  { background: #ef4444; }

    /* ── Order number ── */
    .order-num {
        font-family: 'SF Mono', 'Monaco', 'Inconsolata', 'Roboto Mono', monospace;
        font-size: 13px;
        font-weight: 700;
        color: #1e293b;
        letter-spacing: 0.5px;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        padding: 4px 8px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        display: inline-block;
        line-height: 1.2;
    }
    .order-num small { 
        font-size: 9px; 
        color: #64748b; 
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; 
        font-weight: 400;
        display: block;
        margin-top: 1px;
    }

    /* ── Item chips ── */
    .item-chip {
        display: inline-flex; align-items: center; gap: 3px;
        background: linear-gradient(135deg, #f0f4ff 0%, #e0e7ff 100%);
        border: 1px solid #c7d2fe;
        border-radius: 6px; padding: 2px 6px;
        font-size: 10px; font-weight: 600; color: #4338ca;
        margin: 1px 3px 1px 0;
        box-shadow: 0 1px 2px rgba(0,0,0,0.08);
        transition: all 0.2s;
    }
    .item-chip:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(0,0,0,0.12);
    }
    .price-chip {
        display: inline-block;
        background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
        border: 1px solid #bbf7d0;
        border-radius: 6px; padding: 2px 6px;
        font-size: 10.5px; font-weight: 700; color: #166534;
        box-shadow: 0 1px 2px rgba(0,0,0,0.08);
    }

    /* ── Marque → Modèle → Famille hierarchy pills ── */
    .item-hierarchy-path {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        margin-bottom: 5px;
        line-height: 1.25;
    }
    .hier-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 5px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.1px;
    }
    .hier-brand {
        background: #fff3e8;
        color: #c2410c;
        border: 1px solid #fed7aa;
    }
    .hier-model {
        background: #f1f5f9;
        color: #1e293b;
        border: 1px solid #cbd5e1;
    }
    .hier-family {
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
    }
    .hier-sep {
        color: #94a3b8;
        font-size: 11px;
        font-weight: 700;
    }
    .item-chip.clickable-chassis {
        cursor: pointer;
    }
    .item-chip.clickable-chassis:hover {
        background: #e0e7ff;
        border-color: #6366f1;
        color: #312e81;
    }
    .history-count-badge {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%);
        color: #fff;
        border-radius: 999px;
        padding: 2px 7px;
        font-size: 10px;
        font-weight: 700;
        cursor: pointer;
        border: none;
        box-shadow: 0 2px 6px rgba(124, 58, 237, 0.25);
        transition: transform 0.15s;
    }
    .history-count-badge:hover {
        transform: translateY(-1px);
        color: #fff;
    }
    .ch-timeline {
        position: relative;
        padding-left: 26px;
        margin: 0;
    }
    .ch-timeline::before {
        content: '';
        position: absolute;
        left: 9px;
        top: 6px;
        bottom: 6px;
        width: 2px;
        background: #e2e8f0;
    }
    .ch-timeline-item {
        position: relative;
        margin-bottom: 14px;
        padding: 12px 14px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #fff;
    }
    .ch-timeline-dot {
        position: absolute;
        left: -23px;
        top: 15px;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        border: 3px solid #fff;
        box-shadow: 0 0 0 2px #cbd5e1;
    }
    .ch-timeline-dot.dot-sale    { background: #10b981; box-shadow: 0 0 0 2px #a7f3d0; }
    .ch-timeline-dot.dot-avoir   { background: #7c3aed; box-shadow: 0 0 0 2px #ddd6fe; }
    .ch-timeline-dot.dot-return  { background: #f59e0b; box-shadow: 0 0 0 2px #fde68a; }
    .ch-timeline-dot.dot-reject  { background: #ef4444; box-shadow: 0 0 0 2px #fecaca; }

    /* ── Total ── */
    .total-val { 
        font-size: 14px; 
        font-weight: 800; 
        color: #1e293b;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        padding: 4px 8px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        display: inline-block;
        line-height: 1.2;
    }
    .tva-note  { 
        font-size: 10px; 
        color: #64748b; 
        margin-top: 4px;
        font-style: italic;
    }

    /* ── Empty state ── */
    .empty-state { padding: 60px 20px; text-align: center; }
    .empty-state .empty-icon { font-size: 64px; color: #dee2e6; }

    /* ── Compact header pagination & polished 2-row toolbar ── */
    .orders-card-header {
        background: #ffffff;
        border-bottom: 1px solid #f1f5f9 !important;
        padding: 18px 22px 14px !important;
    }
    .orders-header-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 14px;
    }
    .orders-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .orders-header-actions .btn-toolbar-action {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 38px;
        padding: 0 15px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .orders-header-actions .btn-toolbar-action:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.14);
    }
    .orders-filter-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 14px;
    }
    .orders-filter-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        flex: 1 1 420px;
    }
    .orders-search-box {
        position: relative;
        flex: 1 1 240px;
        max-width: 340px;
        min-width: 210px;
    }
    .orders-search-box .search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 15px;
        pointer-events: none;
    }
    .orders-search-box input {
        height: 36px;
        padding-left: 34px;
        padding-right: 30px;
        border-radius: 9px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        font-size: 13px;
        color: #1e293b;
        width: 100%;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .orders-search-box input:focus {
        border-color: #ff7300;
        box-shadow: 0 0 0 3px rgba(255, 115, 0, 0.14);
        outline: none;
    }
    .orders-search-box .search-clear-btn {
        position: absolute;
        right: 6px;
        top: 50%;
        transform: translateY(-50%);
        border: none;
        background: transparent;
        color: #94a3b8;
        padding: 2px 5px;
        cursor: pointer;
        border-radius: 6px;
        display: none;
        line-height: 1;
    }
    .orders-search-box .search-clear-btn:hover { color: #ef4444; background: #fee2e2; }
    .orders-date-box {
        display: inline-flex;
        align-items: center;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        height: 36px;
        padding: 0 6px 0 10px;
        gap: 6px;
    }
    .orders-date-box input[type="date"] {
        border: none;
        background: transparent;
        font-size: 12.5px;
        color: #1e293b;
        padding: 0;
        height: 32px;
        width: 122px;
        outline: none;
    }
    .orders-date-box .btn-clear-date {
        border: none;
        background: #f1f5f9;
        color: #64748b;
        width: 24px;
        height: 24px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        transition: all 0.15s;
    }
    .orders-date-box .btn-clear-date:hover {
        background: #fee2e2;
        color: #dc2626;
    }
    .orders-pagination-toolbar {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-left: auto;
    }
    .orders-per-page-wrap {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: #64748b;
        font-weight: 600;
    }
    .orders-per-page-wrap select {
        height: 34px;
        min-width: 72px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        font-size: 12.5px;
        font-weight: 600;
        color: #1e293b;
        padding: 0 26px 0 10px;
    }
    .orders-pagination-toolbar .pagination {
        margin-bottom: 0;
        gap: 3px;
    }
    .orders-pagination-toolbar .page-link {
        height: 34px;
        min-width: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 9px;
        font-size: 12.5px;
        font-weight: 600;
        border-radius: 8px !important;
        color: #475569;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        transition: all 0.15s;
    }
    .orders-pagination-toolbar .page-link:hover {
        border-color: #ff7300;
        color: #ff7300;
        background: #fff7ed;
    }
    .orders-pagination-toolbar .page-item.active .page-link {
        background-color: #ff7300;
        border-color: #ff7300;
        color: #fff;
        font-weight: 700;
        box-shadow: 0 2px 6px rgba(255, 115, 0, 0.28);
    }
    .orders-pagination-toolbar .page-item.disabled .page-link {
        color: #94a3b8;
        background-color: #f8fafc;
    }
    @media (max-width: 768px) {
        .orders-card-header { padding: 14px !important; }
        .orders-header-top { flex-direction: column; align-items: stretch; }
        .orders-header-actions { justify-content: flex-end; }
        .orders-filter-left { flex: 1 1 100%; }
        .orders-search-box { max-width: 100%; }
        .orders-date-box { width: 100%; justify-content: space-between; }
        .orders-date-box input[type="date"] { width: auto; flex: 1; }
        .orders-pagination-toolbar { width: 100%; justify-content: space-between; margin-left: 0; }
    }
</style>
@endpush
@section('content')

{{-- ── STATS CARDS (same high-contrast gradient design as /brands) ── --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100 kpi-card kpi-card-total filter-stat active-kpi" data-filter="all">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div>
                    <div class="kpi-label">{{ __('Total Commandes') }}</div>
                    <h2 class="kpi-value mb-0">{{ $stats['normal'] }}</h2>
                    <div class="kpi-sub">{{ __('Avoirs') }}: <strong>{{ $stats['avoir'] }}</strong></div>
                </div>
                <div class="kpi-icon-box">
                    <i class="ti ti-clipboard-list"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100 kpi-card kpi-card-pending filter-stat" data-filter="pending">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div>
                    <div class="kpi-label">{{ __('En attente') }}</div>
                    <h2 class="kpi-value mb-0">{{ $stats['pending'] }}</h2>
                    <div class="kpi-sub">{{ __('À valider') }}</div>
                </div>
                <div class="kpi-icon-box">
                    <i class="ti ti-clock"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100 kpi-card kpi-card-validated filter-stat" data-filter="validated">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div>
                    <div class="kpi-label">{{ __('Validées') }}</div>
                    <h2 class="kpi-value mb-0">{{ $stats['validated'] }}</h2>
                    <div class="kpi-sub">{{ __('Factures confirmées') }}</div>
                </div>
                <div class="kpi-icon-box">
                    <i class="ti ti-circle-check"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100 kpi-card kpi-card-rejected filter-stat" data-filter="rejected">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div>
                    <div class="kpi-label">{{ __('Rejetées / Retours') }}</div>
                    <h2 class="kpi-value mb-0">{{ $stats['rejected'] }}</h2>
                    <div class="kpi-sub">{{ __('Annulées ou retournées') }}</div>
                </div>
                <div class="kpi-icon-box">
                    <i class="ti ti-circle-x"></i>
                </div>
            </div>
        </div>
    </div>
</div>


{{-- ── TOTALS WIDGET ── --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; overflow: hidden;">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex gap-2 align-items-center" id="rangeFilters">
                <button class="btn btn-sm btn-outline-primary" data-range="month">{{ __('Ce mois') }}</button>
                <button class="btn btn-sm btn-primary active" data-range="year">{{ __('Cette année') }}</button>
                <button class="btn btn-sm btn-outline-primary" data-range="custom">{{ __('Personnalisé') }}</button>
            </div>
            <div class="d-flex gap-2 align-items-center" id="customRangeInputs" style="display:none !important;">
                <input type="date" id="customStart" class="form-control form-control-sm">
                <span class="text-muted">→</span>
                <input type="date" id="customEnd" class="form-control form-control-sm">
            </div>
            <div class="ms-auto text-end">
                <div class="text-muted small text-uppercase">{{ __('Total des commandes filtrées') }}</div>
                <div class="fw-bold fs-4 text-primary" id="filteredTotal">0,00</div>
                <div class="small text-muted"><span id="filteredCount">0</span> {{ __('commande(s)') }}</div>
            </div>
        </div>
    </div>
</div>

{{-- ── CUSTOMER DEBTS SUMMARY ── --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; overflow: hidden;">
    <div class="card-body p-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-warning bg-opacity-10 text-warning rounded d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                    <i class="ti ti-wallet fs-4"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">{{ __('Argent dû par les clients') }}</h6>
                    <small class="text-muted">{{ __('Cliquez pour voir le détail') }}</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end">
                    <div class="text-muted small">{{ __('Total reste dû') }}</div>
                    <div class="fw-bold fs-4 text-danger" id="chassisDebtSummaryRemaining">0,00 MAD</div>
                </div>
                <button type="button" class="btn btn-warning" id="openChassisDebtModalBtn">
                    <i class="ti ti-list me-1"></i>{{ __('Voir / Gérer') }}
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ── MAIN TABLE CARD ── --}}
<div class="card border-0 shadow-lg" style="border-radius: 16px; overflow: hidden; border: 1px solid #e2e8f0;">
    <div class="card-header orders-card-header">
        {{-- Row 1: Primary Mode Tabs (Left) + Action Buttons (Right) --}}
        <div class="orders-header-top">
            <div class="order-mode-tabs" id="orderModeTabs">
                <button type="button" class="order-mode-tab active-normal" data-mode="normal">
                    <i class="ti ti-file-invoice"></i>
                    <span>{{ __('Commandes Normales') }}</span>
                    <span class="badge bg-light text-dark ms-1">{{ $stats['normal'] }}</span>
                </button>
                <button type="button" class="order-mode-tab" data-mode="avoir">
                    <i class="ti ti-file-minus"></i>
                    <span>{{ __('Factures d\'Avoir') }}</span>
                    <span class="badge bg-secondary text-white ms-1" id="avoirTabBadge">{{ $stats['avoir'] }}</span>
                </button>
            </div>
            <div class="orders-header-actions">
                @if (in_array(Auth::user()->type, ['Owner', 'admin', 'super admin'], true) || Auth::user()->can('Manage Orders') || Auth::user()->can('Create Order'))
                <button class="btn btn-primary btn-toolbar-action" id="openImportOrdersBtn" type="button">
                    <i class="ti ti-file-import"></i>
                    <span>{{ __('Importer Factures') }}</span>
                </button>
                @endif
                <button class="btn btn-success btn-toolbar-action" id="exportFilteredBtn" type="button">
                    <i class="ti ti-file-spreadsheet"></i>
                    <span>{{ __('Exporter') }}</span>
                </button>
            </div>
        </div>

        {{-- Row 2: Search & Date Filters (Left) + Per-Page & Pagination (Right) --}}
        <div class="orders-filter-bar">
            <div class="orders-filter-left">
                <div class="orders-search-box">
                    <i class="ti ti-search search-icon"></i>
                    <input type="text"
                           id="globalSearch"
                           name="global_search_chassis_orders"
                           placeholder="{{ __('N° commande, client, CIN, châssis ou marque...') }}"
                           autocomplete="off"
                           inputmode="search"
                           onfocus="this.removeAttribute('readonly')"
                           readonly>
                    <button type="button" class="search-clear-btn" id="clearGlobalSearch" title="{{ __('Effacer la recherche') }}">
                        <i class="ti ti-x"></i>
                    </button>
                </div>

                <div class="orders-date-box">
                    <i class="ti ti-calendar text-muted" style="font-size:15px;"></i>
                    <input type="date" id="dateFilterStart" title="{{ __('Date début') }}">
                    <span class="text-muted small fw-bold">→</span>
                    <input type="date" id="dateFilterEnd" title="{{ __('Date fin') }}">
                    <button class="btn-clear-date" type="button" id="clearDateFilter" title="{{ __('Réinitialiser les dates') }}">
                        <i class="ti ti-x" style="font-size:13px;"></i>
                    </button>
                </div>
            </div>

            <div class="orders-pagination-toolbar" id="ordersPaginationToolbar">
                <div class="orders-per-page-wrap">
                    <span>{{ __('Afficher') }}</span>
                    <select id="ordersPerPage" class="form-select form-select-sm" title="{{ __('Lignes par page') }}">
                        <option value="15">15</option>
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="all">{{ __('Tous') }}</option>
                    </select>
                </div>
                <nav aria-label="{{ __('Pagination des commandes') }}">
                    <ul class="pagination pagination-sm mb-0" id="ordersPagination"></ul>
                </nav>
            </div>
        </div>
    </div>

    <div class="card-body p-3">
        <div class="table-responsive">
            <table class="table table-hover orders-table mb-0" id="orders-table">
                <thead style="background:#f8f9fa;">
                    <tr>
                        <th>{{ __('N° Commande') }}</th>
                        <th>{{ __('Client') }}</th>
                        <th>{{ __('Articles') }}</th>
                        <th>{{ __('Total') }}</th>
                        <th>{{ __('Statut') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th class="text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @php $ssrNormalIdx = 0; @endphp
                    @forelse($orders as $order)
                        @php
                            $isAvoir = $order->is_avoir;
                            $isReturned = $order->is_returned_to_stock;
                            $hideOnInitialPaint = $isAvoir || ($ssrNormalIdx >= 25);
                            if (!$isAvoir) { $ssrNormalIdx++; }
                            $orderChassisList = $order->items->pluck('chassis_number')->filter()->implode(', ');
                            $resolvedItems = [];
                            $vehicleSearchParts = [];
                            foreach ($order->items as $it) {
                                $h = $it->resolveHierarchy($knownBrands ?? []);
                                $resolvedItems[$it->id] = $h;
                                $vehicleSearchParts[] = trim($h['brand'] . ' ' . $h['model'] . ' ' . $h['family']);
                            }
                            $vehicleSearchStr = strtolower(trim(implode(' ', array_filter($vehicleSearchParts))));
                        @endphp
                        <tr class="order-row status-{{ $order->status }} {{ $isAvoir ? 'is-avoir-row' : '' }}"
                            @if($hideOnInitialPaint) style="display:none;" @endif
                            data-is-avoir="{{ $isAvoir ? '1' : '0' }}"
                            data-status="{{ $order->status }}"
                            data-order-number="{{ $order->order_number }}"
                            data-customer-name="{{ strtolower($order->customer_name ?? '') }}"
                            data-doc-number="{{ strtolower($order->doc_number ?? '') }}"
                            data-chassis="{{ strtolower($order->items->pluck('chassis_number')->implode(' ')) }}"
                            data-vehicle="{{ $vehicleSearchStr }}"
                            data-total="{{ $order->total_price }}"
                            data-date="{{ $order->created_at->format('Y-m-d') }}">
                            <td>
                                <div class="order-num">{{ $order->order_number }}</div>
                                @if($isAvoir && $order->display_credit_note_number)
                                    <div class="mt-1">
                                        <span class="badge" style="background:#7c3aed;font-size:10px;">{{ $order->display_credit_note_number }}</span>
                                    </div>
                                @endif
                                <small class="text-muted d-block">{{ $order->items->count() }} article(s)</small>
                            </td>
                            <td>
                                @if($order->customer_name)
                                    <div class="fw-semibold">{{ $order->customer_name }}</div>
                                    @if($order->customer_phone)
                                        <small class="text-muted d-block"><i class="ti ti-phone" style="font-size:10px;"></i> {{ $order->customer_phone }}</small>
                                    @endif
                                    @if($order->doc_type && $order->doc_number)
                                        <small class="text-muted d-block">
                                            <span class="badge bg-light text-dark border" style="font-size:10px;">{{ $order->doc_type }}</span>
                                            {{ $order->doc_number }}
                                        </small>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @foreach($order->items as $item)
                                    @php
                                        $h = $resolvedItems[$item->id] ?? $item->resolveHierarchy($knownBrands ?? []);
                                        $hierParts = [];
                                        if ($h['brand'] !== '')  $hierParts[] = ['cls' => 'hier-brand',  'label' => 'Marque',  'val' => $h['brand']];
                                        if ($h['model'] !== '')  $hierParts[] = ['cls' => 'hier-model',  'label' => 'Modèle',  'val' => $h['model']];
                                        if ($h['family'] !== '') $hierParts[] = ['cls' => 'hier-family', 'label' => 'Famille', 'val' => $h['family']];
                                    @endphp
                                    <div style="margin-bottom: 6px;">
                                        @if(!empty($hierParts))
                                            <div class="item-hierarchy-path">
                                                @foreach($hierParts as $hpIdx => $hp)
                                                    @if($hpIdx > 0)<span class="hier-sep">→</span>@endif
                                                    <span class="hier-pill {{ $hp['cls'] }}" title="{{ $hp['label'] }}">{{ $hp['val'] }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                        @php
                                            $normChKey = mb_strtolower(preg_replace('/[\x{00A0}\s]+/u', '', trim((string) ($item->chassis_number ?? ''))));
                                            $chOccCount = $normChKey !== '' ? ($chassisOccurrenceMap[$normChKey] ?? 1) : 1;
                                        @endphp
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            @if(!empty($item->chassis_number))
                                                <span class="item-chip clickable-chassis"
                                                      onclick="openChassisHistory(@js($item->chassis_number))"
                                                      title="{{ __('Cliquer pour voir l\'historique complet de ce châssis') }}">
                                                    <i class="ti ti-history me-1" style="font-size:10px;"></i>{{ $item->chassis_number }}
                                                </span>
                                                @if($chOccCount > 1)
                                                    <button type="button" class="history-count-badge"
                                                            onclick="openChassisHistory(@js($item->chassis_number))"
                                                            title="{{ __('Ce châssis apparaît dans :n factures / avoirs — cliquer pour l\'historique', ['n' => $chOccCount]) }}">
                                                        <i class="ti ti-timeline" style="font-size:10px;"></i>{{ $chOccCount }}× {{ __('Historique') }}
                                                    </button>
                                                @endif
                                            @endif
                                            <span class="price-chip">{{ \App\Models\Utility::priceFormat($item->price) }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </td>
                            <td>
                                <div class="total-val">{{ \App\Models\Utility::priceFormat($order->total_price) }}</div>
                                @if(($order->tva ?? 0) > 0)
                                    <div class="tva-note">TVA {{ $order->tva }}%</div>
                                @endif
                                @if(($order->discount ?? 0) > 0)
                                    <div class="tva-note text-danger">- {{ \App\Models\Utility::priceFormat($order->discount) }}</div>
                                @endif
                                @if(($orderDebtMap[$order->id] ?? 0) > 0)
                                    <div class="mt-1">
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:10px;" title="{{ __('Crédit client synchronisé') }}">
                                            <i class="ti ti-wallet me-1"></i>{{ __('Reste dû:') }} {{ number_format($orderDebtMap[$order->id], 2, ',', ' ') }} MAD
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($isAvoir)
                                    <span class="status-pill pill-avoir"><span class="dot"></span>Facture d'Avoir</span>
                                @elseif($isReturned)
                                    <span class="status-pill pill-rejected"><span class="dot"></span>Retour Stock</span>
                                @elseif($order->status == 'pending')
                                    <span class="status-pill pill-pending"><span class="dot"></span>En attente</span>
                                @elseif($order->status == 'validated')
                                    <span class="status-pill pill-validated"><span class="dot"></span>Validée</span>
                                @elseif($order->status == 'rejected')
                                    <span class="status-pill pill-rejected"><span class="dot"></span>Rejetée</span>
                                @endif
                                @if($order->display_return_justification)
                                    <div class="small text-muted mt-1" style="max-width:190px;font-size:11px;line-height:1.25;" title="{{ $order->display_return_justification }}">
                                        <i class="ti ti-note me-1"></i>{{ \Illuminate\Support\Str::limit($order->display_return_justification, 52) }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div style="font-size:13px;">{{ $order->created_at->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $order->created_at->format('H:i') }}</small>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1 flex-wrap">
                                    @if($order->status == 'validated' && (in_array(\Auth::user()->type, ['super admin', 'admin', 'Owner']) || \Auth::user()->can('Validate Orders')))
                                    <a href="{{ route('chassis-orders.invoice', $order->id) }}"
                                       class="btn btn-sm btn-outline-warning" data-bs-toggle="tooltip" title="{{ __('Facture') }}" target="_blank">
                                        <i class="ti ti-file-invoice"></i>
                                    </a>
                                    <a href="{{ route('chassis-orders.invoice', $order->id) . '?simple=1' }}"
                                       class="btn btn-sm btn-outline-success" data-bs-toggle="tooltip" title="{{ __('Facture simple') }}" target="_blank">
                                        <i class="ti ti-file-invoice"></i>
                                    </a>
                                    <button class="btn btn-sm btn-outline-warning edit-validated-order-btn"
                                            data-id="{{ $order->id }}" data-bs-toggle="tooltip" title="{{ __('Modifier') }}">
                                        <i class="ti ti-pencil"></i>
                                    </button>
                                    @endif
                                    @if(!$isReturned && (\Auth::user()->type == 'Owner' || \Auth::user()->can('Validate Orders') || \Auth::user()->can('Manage Orders')))
                                    <button class="btn btn-sm btn-outline-primary return-stock-order-btn"
                                            data-id="{{ $order->id }}"
                                            data-order-number="{{ $order->order_number }}"
                                            data-customer="{{ $order->customer_name ?? '—' }}"
                                            data-chassis="{{ $orderChassisList }}"
                                            data-bs-toggle="tooltip"
                                            title="{{ __('Retour en stock / Facture d\'avoir') }}">
                                        <i class="ti ti-arrow-back-up"></i>
                                    </button>
                                    @endif
                                    <button class="btn btn-sm btn-outline-info view-order-btn"
                                            data-id="{{ $order->id }}" data-bs-toggle="tooltip" title="{{ __('Voir') }}">
                                        <i class="ti ti-eye"></i>
                                    </button>
                                    @if($order->status == 'pending')
                                        @if(\Auth::user()->type == 'Owner' || \Auth::user()->can('Manage Orders') || \Auth::user()->can('Edit Orders') || \Auth::user()->can('Validate Orders'))
                                        <button class="btn btn-sm btn-outline-warning edit-order-btn"
                                                data-id="{{ $order->id }}" data-bs-toggle="tooltip" title="{{ __('Modifier') }}">
                                            <i class="ti ti-pencil"></i>
                                        </button>
                                        @endif
                                        @if(\Auth::user()->type == 'Owner' || \Auth::user()->can('Validate Orders'))
                                        <button class="btn btn-sm btn-outline-success validate-order-btn"
                                                data-id="{{ $order->id }}" data-bs-toggle="tooltip" title="{{ __('Valider') }}">
                                            <i class="ti ti-check"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger reject-order-btn"
                                                data-id="{{ $order->id }}" data-bs-toggle="tooltip" title="{{ __('Rejeter') }}">
                                            <i class="ti ti-x"></i>
                                        </button>
                                        @endif
                                    @endif
                                    @if($order->status != 'validated' && (\Auth::user()->type == 'Owner' || \Auth::user()->can('Delete Orders')))
                                        <button class="btn btn-sm btn-outline-danger delete-order-btn"
                                                data-id="{{ $order->id }}" data-bs-toggle="tooltip" title="{{ __('Supprimer') }}">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <div class="empty-icon"><i class="ti ti-receipt-off"></i></div>
                                    <h6 class="mt-3 text-muted">{{ __('Aucune commande trouvée') }}</h6>
                                    <p class="text-muted small">Les commandes créées depuis le POS apparaîtront ici.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white border-top py-2 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2 orders-pagination-toolbar" id="ordersPaginationFooter">
        <small class="text-muted" id="ordersPaginationInfo"></small>
        <nav aria-label="{{ __('Pagination des commandes') }}">
            <ul class="pagination pagination-sm mb-0" id="ordersPaginationBottom"></ul>
        </nav>
    </div>
</div>

<!-- View Order Modal -->
<div class="modal fade" id="viewOrderModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Détails de la commande') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewOrderBody">
                <div class="text-center py-3">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Order Modal -->
<div class="modal fade" id="editOrderModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Modifier la commande') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="editOrderBody">
                <div class="text-center py-3">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
                <button type="button" class="btn btn-primary" id="saveOrderEdit">{{ __('Enregistrer') }}</button>
            </div>
        </div>
    </div>
</div>

<!-- Customer Debts Modal -->
<div class="modal fade" id="chassisDebtModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="ti ti-wallet me-2"></i>{{ __('Créances clients') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-3">
                        <input type="text" class="form-control" id="chassis_debt_customer_name" placeholder="{{ __('Nom du client') }}">
                    </div>
                    <div class="col-md-3">
                        <input type="text" class="form-control" id="chassis_debt_customer_phone" placeholder="{{ __('Téléphone') }}">
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" id="chassis_debt_doc_type">
                            <option value="CIN">CIN</option>
                            <option value="RC">RC</option>
                            <option value="ICE">ICE</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="text" class="form-control" id="chassis_debt_doc_number" placeholder="{{ __('N° doc') }}">
                    </div>
                    <div class="col-md-2">
                        <input type="number" class="form-control" id="chassis_debt_total_amount" placeholder="{{ __('Montant total') }}" min="0" step="0.01">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-3">
                        <input type="number" class="form-control" id="chassis_debt_paid_amount" placeholder="{{ __('Montant payé') }}" min="0" step="0.01">
                    </div>
                    <div class="col-md-4">
                        <input type="text" class="form-control" id="chassis_debt_order_info" placeholder="{{ __('Commande / Produit') }}">
                    </div>
                    <div class="col-md-3">
                        <input type="text" class="form-control" id="chassis_debt_notes" placeholder="{{ __('Notes') }}">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-success w-100" id="addChassisDebtBtn">
                            <i class="ti ti-plus me-1"></i>{{ __('Ajouter') }}
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="chassisDebtsTable">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Client') }}</th>
                                <th>{{ __('Document') }}</th>
                                <th>{{ __('Commande / Produit') }}</th>
                                <th>{{ __('Total') }}</th>
                                <th>{{ __('Payé') }}</th>
                                <th>{{ __('Reste') }}</th>
                                <th>{{ __('Notes') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody id="chassisDebtsTableBody"></tbody>
                        <tfoot>
                            <tr class="table-warning">
                                <th colspan="3">{{ __('Totaux') }}</th>
                                <th id="chassisDebtsTotalTotal">0</th>
                                <th id="chassisDebtsTotalPaid">0</th>
                                <th id="chassisDebtsTotalRemaining">0</th>
                                <th colspan="2"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div id="chassisDebtsEmpty" class="p-3 text-muted text-center small" style="display:none;">
                    {{ __('Aucune créance enregistrée.') }}
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Fermer') }}</button>
            </div>
        </div>
    </div>
</div>

<!-- PIN Modal -->
<div class="modal fade" id="pinModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Vérification PIN') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">{{ __('Entrez le code PIN pour modifier une commande validée.') }}</p>
                <input type="password" id="editPinInput" class="form-control form-control-lg text-center" maxlength="10" placeholder="PIN" inputmode="numeric">
                <div id="pinError" class="text-danger small mt-2 d-none">{{ __('PIN incorrect') }}</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
                <button type="button" class="btn btn-primary" id="verifyPinBtn">{{ __('Vérifier') }}</button>
            </div>
        </div>
    </div>
</div>
<!-- Import Orders PIN Modal (CHASSIS_EDIT_PIN) -->
<div class="modal fade" id="importOrdersPinModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title text-white"><i class="ti ti-lock me-1"></i>{{ __('Code PIN Import') }}</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">{{ __('Entrez le code PIN administrateur pour accéder à l\'importation des factures.') }}</p>
                <input type="password" id="importOrdersPinInput" class="form-control form-control-lg text-center" maxlength="16" placeholder="••••" autocomplete="new-password">
                <div id="importOrdersPinError" class="text-danger small mt-2 d-none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
                <button type="button" class="btn btn-primary btn-sm" id="verifyImportPinBtn">
                    <i class="ti ti-check me-1"></i>{{ __('Déverrouiller') }}
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Import Invoices Preview & Validation Modal -->
<div class="modal fade" id="importOrdersModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="ti ti-file-import text-primary me-2"></i>{{ __('Importer des Factures (Excel)') }}</h5>
                    <small class="text-muted">
                        {{ __('Dernière facture enregistrée :') }}
                        <span class="order-num ms-1" id="importLastOrderBadge">{{ $lastOrderNumber ?? '—' }}</span>
                    </small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('chassis-orders.import.template') }}" class="btn btn-sm btn-outline-primary">
                        <i class="ti ti-download me-1"></i>{{ __('Télécharger le modèle Excel') }}
                    </a>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 px-3 small mb-3">
                    <strong>{{ __('Format attendu :') }}</strong>
                    <code>DATE | N° FACT | Nom du client | N° CIN | N° CHÂSSIS | FAMILLE | COULEUR | PRIX</code>
                    <br>{{ __('Toutes les nouvelles factures sont importées en statut') }} <span class="badge bg-warning text-dark">{{ __('En attente') }}</span> {{ __('pour validation. Les factures déjà présentes sont automatiquement ignorées.') }}
                </div>

                <div class="row g-2 align-items-end mb-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold small mb-1">{{ __('Fichier Excel / CSV à analyser') }} <span class="text-danger">*</span></label>
                        <input type="file" id="importOrdersFileInput" class="form-control form-control-sm" accept=".xlsx,.xls,.csv">
                    </div>
                    <div class="col-md-4">
                        <button type="button" class="btn btn-sm btn-primary w-100" id="analyzeImportOrdersBtn">
                            <i class="ti ti-scan me-1"></i>{{ __('Analyser & Vérifier le fichier') }}
                        </button>
                    </div>
                </div>

                <div id="importPreviewError" class="alert alert-danger py-2 small d-none"></div>

                <div id="importPreviewSection" class="d-none">
                    {{-- Summary badges --}}
                    <div class="d-flex flex-wrap gap-2 mb-3" id="importSummaryBadges"></div>

                    {{-- Missing sequence alert --}}
                    <div id="importMissingSeqAlert" class="alert alert-warning py-2 px-3 small d-none"></div>

                    {{-- Stock conflict (/brands) extra validation banner --}}
                    <div id="importStockConflictBox" class="alert alert-danger border-danger p-3 small d-none">
                        <div class="fw-bold mb-1">
                            <i class="ti ti-alert-triangle me-1"></i>{{ __('ALERTE STOCK (/brands) : Certains N° de châssis existent encore dans le stock !') }}
                        </div>
                        <p class="mb-2">{{ __('Ces véhicules apparaissent toujours en stock sur /brands. Choisissez comment traiter ces châssis et confirmez cette validation supplémentaire :') }}</p>
                        <div class="d-flex flex-wrap gap-3 mb-2">
                            <label class="form-check-label d-flex align-items-center gap-1" style="cursor:pointer;">
                                <input type="radio" name="import_stock_action" value="keep_warn" class="form-check-input mt-0" checked>
                                <span>{{ __('Importer en « En attente » avec alerte (vérification à la validation)') }}</span>
                            </label>
                            <label class="form-check-label d-flex align-items-center gap-1" style="cursor:pointer;">
                                <input type="radio" name="import_stock_action" value="remove_stock" class="form-check-input mt-0">
                                <span>{{ __('Retirer immédiatement du stock (/brands) à l\'import') }}</span>
                            </label>
                            <label class="form-check-label d-flex align-items-center gap-1" style="cursor:pointer;">
                                <input type="radio" name="import_stock_action" value="skip_stock" class="form-check-input mt-0">
                                <span>{{ __('Ignorer les factures dont le châssis est encore en stock') }}</span>
                            </label>
                        </div>
                        <div class="form-check border-top pt-2 mt-2">
                            <input type="checkbox" class="form-check-input" id="importStockAckCheckbox">
                            <label class="form-check-label fw-bold text-danger" for="importStockAckCheckbox">
                                {{ __('Je confirme avoir vérifié les N° de châssis déjà présents dans le stock (/brands).') }}
                            </label>
                        </div>
                    </div>

                    {{-- Preview table --}}
                    <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                        <table class="table table-sm table-bordered table-hover align-middle mb-0">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th style="width:36px;" class="text-center">
                                        <input type="checkbox" id="importSelectAllRows" class="form-check-input" checked>
                                    </th>
                                    <th style="width:60px;">{{ __('Ligne') }}</th>
                                    <th style="width:95px;">{{ __('Date') }}</th>
                                    <th style="width:100px;">{{ __('N° Fact') }}</th>
                                    <th>{{ __('Client / CIN') }}</th>
                                    <th>{{ __('N° Châssis') }}</th>
                                    <th>{{ __('Famille / Couleur') }}</th>
                                    <th style="width:95px;" class="text-end">{{ __('Prix') }}</th>
                                    <th>{{ __('Vérification & Alertes') }}</th>
                                </tr>
                            </thead>
                            <tbody id="importPreviewTbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <div class="small text-muted" id="importSelectedCounter"></div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('Fermer') }}</button>
                    <button type="button" class="btn btn-success btn-sm d-none" id="confirmImportOrdersBtn">
                        <i class="ti ti-check me-1"></i>{{ __('Importer en statut « En attente »') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Return to Stock / Facture d'Avoir Modal -->
<div class="modal fade" id="returnToStockModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-white mb-0">
                    <i class="ti ti-arrow-back-up me-2 text-warning"></i>{{ __('Retour en stock / Facture d\'Avoir') }}
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="returnOrderId" value="">
                <div class="p-3 rounded bg-light border mb-3 small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">{{ __('Facture :') }}</span>
                        <strong class="order-num" id="returnOrderNumberLabel">—</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">{{ __('Client :') }}</span>
                        <strong id="returnOrderCustomerLabel">—</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">{{ __('Châssis :') }}</span>
                        <strong class="font-monospace text-primary" id="returnOrderChassisLabel">—</strong>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">{{ __('Emplacement de retour dans /brands') }}</label>
                    <select id="returnOrderLocation" class="form-select form-select-sm">
                        <option value="SHOW-ROOM" selected>SHOW-ROOM</option>
                        <option value="DEPOT">DEPOT</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="returnOrderJustification" class="form-label fw-semibold small">
                        {{ __('Justification / Motif du retour') }} <span class="text-danger">*</span>
                    </label>
                    <textarea id="returnOrderJustification" class="form-control" rows="3"
                              placeholder="{{ __('Ex: Annulation client, échange de modèle, erreur de châssis...') }}" required></textarea>
                    <div id="returnOrderError" class="text-danger small mt-1 d-none"></div>
                </div>

                <div class="d-grid gap-2 mt-3">
                    <button type="button" class="btn btn-warning text-dark fw-bold py-2" id="btnSubmitReturnStock">
                        <i class="ti ti-package-import me-1"></i>{{ __('Retour en stock (avec justification)') }}
                    </button>
                    <button type="button" class="btn text-white fw-bold py-2" id="btnSubmitFactureAvoir" style="background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%);">
                        <i class="ti ti-file-minus me-1"></i>{{ __('Retour en stock — Facture d\'Avoir') }}
                    </button>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
            </div>
        </div>
    </div>
</div>

<!-- Chassis Complete Traceability / History Modal -->
<div class="modal fade" id="chassisHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #1e293b 0%, #334155 100%);">
                <h5 class="modal-title text-white fw-bold d-flex align-items-center gap-2">
                    <i class="ti ti-history"></i>
                    <span>{{ __('Historique Complet du Châssis') }}</span>
                    <span class="badge bg-warning text-dark font-monospace" id="chHistNumber">—</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="chHistBody">
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div>{{ __('Chargement de l\'historique...') }}</div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2 d-flex justify-content-between">
                <a href="{{ route('flux-financier.index') }}" class="btn btn-outline-primary btn-sm" id="chHistFluxLink" target="_blank">
                    <i class="ti ti-cash me-1"></i>{{ __('Voir dans Flux Financier') }}
                </a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('Fermer') }}</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('script-page')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    // Defensive: browsers/password managers may autofill login/email into the search box; clear it.
    const globalSearchInput = document.getElementById('globalSearch');
    const clearGlobalSearchBtn = document.getElementById('clearGlobalSearch');
    function syncClearSearchBtn() {
        if (clearGlobalSearchBtn && globalSearchInput) {
            clearGlobalSearchBtn.style.display = globalSearchInput.value.trim() ? 'inline-flex' : 'none';
        }
    }
    clearGlobalSearchBtn?.addEventListener('click', function() {
        if (globalSearchInput) {
            globalSearchInput.value = '';
            syncClearSearchBtn();
            applyFilters();
            globalSearchInput.focus();
        }
    });
    function sanitizeSearchInput() {
        if (globalSearchInput && globalSearchInput.value.includes('@')) {
            globalSearchInput.value = '';
            applyFilters();
        }
        syncClearSearchBtn();
    }
    ['focus','input','change','blur','click'].forEach(evt => globalSearchInput?.addEventListener(evt, sanitizeSearchInput));
    // Remove the temporary readonly attribute after a short delay so user can type
    setTimeout(() => { globalSearchInput?.removeAttribute('readonly'); sanitizeSearchInput(); }, 300);
    sanitizeSearchInput();

    // ── Filter & Modal state ──
    let pendingValidatedEditId = null;
    let lastVerifiedPin = null;
    let editingOrderId = null;
    let deletedItemIds = [];
    const editPin = @json((string) (config('app.chassis_edit_pin') ?: env('CHASSIS_EDIT_PIN', '1234')));
    const chassisOrdersBaseUrl = @json(url('chassis-orders'));

    function escOrderHtml(s) {
        return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    async function fetchOrderJson(id) {
        const res = await fetch(`${chassisOrdersBaseUrl}/${encodeURIComponent(id)}`, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            }
        });
        const raw = await res.text();
        let data = null;
        try {
            data = JSON.parse(raw);
        } catch (e) {
            throw new Error(`Réponse invalide du serveur (HTTP ${res.status}). Vérifiez votre session ou videz le cache des routes.`);
        }
        if (!res.ok || !data || !data.order) {
            throw new Error((data && data.message) ? data.message : `Erreur serveur (HTTP ${res.status})`);
        }
        return data;
    }

    function parseOrderDate(row) {
        return row.dataset.date ? new Date(row.dataset.date + 'T00:00:00') : null;
    }

    function getActiveRange() {
        const activeBtn = document.querySelector('#rangeFilters button.active');
        const range = activeBtn?.dataset.range || 'year';
        const today = new Date();
        today.setHours(0,0,0,0);
        let start = null, end = null;
        if (range === 'month') {
            start = new Date(today.getFullYear(), today.getMonth(), 1);
            end = new Date(today.getFullYear(), today.getMonth() + 1, 0);
        } else if (range === 'year') {
            start = new Date(today.getFullYear(), 0, 1);
            end = new Date(today.getFullYear(), 11, 31);
        } else if (range === 'custom') {
            start = document.getElementById('customStart')?.value ? new Date(document.getElementById('customStart').value + 'T00:00:00') : null;
            end = document.getElementById('customEnd')?.value ? new Date(document.getElementById('customEnd').value + 'T23:59:59') : null;
        }
        return { start, end };
    }

    // ── Pagination state ──
    let filteredOrderRows = [];
    let currentPage = 1;
    let perPage = 25;

    function buildPaginationItems(page, totalPages) {
        if (totalPages <= 1) return [];
        const pages = [];
        const add = (p) => pages.push(p);

        add(1);
        const start = Math.max(2, page - 1);
        const end = Math.min(totalPages - 1, page + 1);
        if (start > 2) add('...');
        for (let i = start; i <= end; i++) add(i);
        if (end < totalPages - 1) add('...');
        if (totalPages > 1) add(totalPages);
        return pages;
    }

    function renderPaginationControls(totalItems, totalPages, startIdx, endIdx) {
        const infoEl = document.getElementById('ordersPaginationInfo');
        const footerEl = document.getElementById('ordersPaginationFooter');
        const containers = [
            document.getElementById('ordersPagination'),
            document.getElementById('ordersPaginationBottom')
        ].filter(Boolean);

        if (totalItems === 0) {
            if (infoEl) infoEl.textContent = '0 {{ __("commande(s)") }}';
            if (footerEl) footerEl.style.display = 'none';
            containers.forEach(ul => { ul.innerHTML = ''; });
            return;
        }

        if (footerEl) footerEl.style.display = 'flex';
        if (infoEl) {
            infoEl.textContent = `${startIdx + 1}–${Math.min(endIdx, totalItems)} / ${totalItems} {{ __("commande(s)") }}`;
        }

        if (totalPages <= 1) {
            containers.forEach(ul => { ul.innerHTML = ''; });
            return;
        }

        const items = buildPaginationItems(currentPage, totalPages);
        let html = `
            <li class="page-item ${currentPage <= 1 ? 'disabled' : ''}">
                <a class="page-link" href="#" data-page="${currentPage - 1}" aria-label="Précédent">&laquo;</a>
            </li>`;
        items.forEach(item => {
            if (item === '...') {
                html += `<li class="page-item disabled"><span class="page-link">&hellip;</span></li>`;
            } else {
                html += `
                    <li class="page-item ${item === currentPage ? 'active' : ''}">
                        <a class="page-link" href="#" data-page="${item}">${item}</a>
                    </li>`;
            }
        });
        html += `
            <li class="page-item ${currentPage >= totalPages ? 'disabled' : ''}">
                <a class="page-link" href="#" data-page="${currentPage + 1}" aria-label="Suivant">&raquo;</a>
            </li>`;

        containers.forEach(ul => {
            ul.innerHTML = html;
            ul.querySelectorAll('a.page-link[data-page]').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const target = parseInt(this.dataset.page, 10);
                    if (!isNaN(target) && target >= 1 && target <= totalPages && target !== currentPage) {
                        currentPage = target;
                        renderPage();
                    }
                });
            });
        });
    }

    function renderPage() {
        const allRows = document.querySelectorAll('#orders-table tbody tr.order-row');
        allRows.forEach(row => { row.style.display = 'none'; });

        const totalItems = filteredOrderRows.length;
        const pageSize = perPage === 'all' ? Math.max(totalItems, 1) : perPage;
        const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIdx = (currentPage - 1) * pageSize;
        const endIdx = startIdx + pageSize;

        filteredOrderRows.slice(startIdx, endIdx).forEach(row => {
            row.style.display = '';
        });

        renderPaginationControls(totalItems, totalPages, startIdx, endIdx);
    }

    document.getElementById('ordersPerPage')?.addEventListener('change', function() {
        perPage = this.value === 'all' ? 'all' : parseInt(this.value, 10);
        currentPage = 1;
        renderPage();
    });

    // ── Apply all filters (Normal vs Avoir mode + KPI status + Date + Search) and update totals ──
    let activeOrderMode = 'normal'; // 'normal' | 'avoir'
    let activeStatusFilter = 'all'; // 'all' | 'pending' | 'validated' | 'rejected'

    function applyFilters() {
        let search = (document.getElementById('globalSearch')?.value || '').trim().toLowerCase();
        // If a browser/password manager autofilled an email, ignore it.
        if (search.includes('@')) search = '';
        const dateStart = document.getElementById('dateFilterStart')?.value ? new Date(document.getElementById('dateFilterStart').value + 'T00:00:00') : null;
        const dateEnd = document.getElementById('dateFilterEnd')?.value ? new Date(document.getElementById('dateFilterEnd').value + 'T23:59:59') : null;
        const range = getActiveRange();

        let visibleCount = 0;
        let visibleTotal = 0;
        filteredOrderRows = [];

        document.querySelectorAll('#orders-table tbody tr.order-row').forEach(row => {
            let show = true;
            const rowIsAvoir = row.dataset.isAvoir === '1';
            const rowStatus  = row.dataset.status || '';
            const rowDate    = parseOrderDate(row);

            // Normal vs Factures d'Avoir separation
            if (activeOrderMode === 'normal' && rowIsAvoir) show = false;
            if (activeOrderMode === 'avoir' && !rowIsAvoir) show = false;

            // KPI status card filter (applied on Normal tab)
            if (show && activeOrderMode === 'normal' && activeStatusFilter !== 'all') {
                if (rowStatus !== activeStatusFilter) show = false;
            }

            // Range filter
            if (show && range.start && range.end && rowDate) {
                if (rowDate < range.start || rowDate > range.end) show = false;
            }

            // Date inputs filter (overrides range if set)
            if (show && dateStart && rowDate && rowDate < dateStart) show = false;
            if (show && dateEnd && rowDate && rowDate > dateEnd) show = false;

            // Text search
            if (show && search) {
                const orderNum = (row.dataset.orderNumber || '').toLowerCase();
                const customer = (row.dataset.customerName || '').toLowerCase();
                const doc = (row.dataset.docNumber || '').toLowerCase();
                const chassis = (row.dataset.chassis || '').toLowerCase();
                const vehicle = (row.dataset.vehicle || '').toLowerCase();
                if (!orderNum.includes(search) && !customer.includes(search) && !doc.includes(search) && !chassis.includes(search) && !vehicle.includes(search)) {
                    show = false;
                }
            }

            if (show) {
                filteredOrderRows.push(row);
                visibleCount++;
                visibleTotal += parseFloat(row.dataset.total || 0);
            }
        });

        currentPage = 1;
        renderPage();

        document.getElementById('filteredCount').textContent = visibleCount;
        document.getElementById('filteredTotal').textContent = visibleTotal.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MAD';
    }

    // Normal vs Facture d'Avoir big tab switcher
    document.querySelectorAll('#orderModeTabs .order-mode-tab').forEach(tabBtn => {
        tabBtn.addEventListener('click', function() {
            activeOrderMode = this.dataset.mode || 'normal';
            document.querySelectorAll('#orderModeTabs .order-mode-tab').forEach(b => {
                b.classList.remove('active-normal', 'active-avoir');
            });
            this.classList.add(activeOrderMode === 'avoir' ? 'active-avoir' : 'active-normal');
            applyFilters();
        });
    });

    // Top KPI card click filter
    document.querySelectorAll('.filter-stat').forEach(card => {
        card.addEventListener('click', function() {
            activeStatusFilter = this.dataset.filter || 'all';
            document.querySelectorAll('.filter-stat').forEach(c => c.classList.remove('active-kpi'));
            this.classList.add('active-kpi');
            if (activeOrderMode !== 'normal') {
                const normalTab = document.querySelector('#orderModeTabs .order-mode-tab[data-mode="normal"]');
                if (normalTab) normalTab.click();
                return;
            }
            applyFilters();
        });
    });

    // Return to Stock / Facture d'Avoir modal handler
    (function() {
        const modalEl   = document.getElementById('returnToStockModal');
        const idInp     = document.getElementById('returnOrderId');
        const numLbl    = document.getElementById('returnOrderNumberLabel');
        const custLbl   = document.getElementById('returnOrderCustomerLabel');
        const chLbl     = document.getElementById('returnOrderChassisLabel');
        const locSel    = document.getElementById('returnOrderLocation');
        const justInp   = document.getElementById('returnOrderJustification');
        const errDiv    = document.getElementById('returnOrderError');
        const btnStock  = document.getElementById('btnSubmitReturnStock');
        const btnAvoir  = document.getElementById('btnSubmitFactureAvoir');
        if (!modalEl) return;

        document.querySelectorAll('.return-stock-order-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                idInp.value = this.dataset.id;
                numLbl.textContent = this.dataset.orderNumber || '—';
                custLbl.textContent = this.dataset.customer || '—';
                chLbl.textContent = this.dataset.chassis || '—';
                justInp.value = '';
                errDiv.classList.add('d-none');
                if (modalEl.parentNode !== document.body) document.body.appendChild(modalEl);
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            });
        });

        function submitReturn(returnType) {
            const orderId = idInp.value;
            const justification = (justInp.value || '').trim();
            if (justification.length < 3) {
                errDiv.textContent = '{{ __("Veuillez saisir une justification (au moins 3 caractères).") }}';
                errDiv.classList.remove('d-none');
                justInp.focus();
                return;
            }
            const confirmMsg = returnType === 'avoir'
                ? '{{ __("Confirmer la création d\'une Facture d\'Avoir et le retour du châssis en stock (/brands) ?") }}'
                : '{{ __("Confirmer le retour de ce véhicule en stock (/brands) avec cette justification ?") }}';
            if (!confirm(confirmMsg)) return;

            errDiv.classList.add('d-none');
            btnStock.disabled = true;
            btnAvoir.disabled = true;

            fetch(`/chassis-orders/${orderId}/return-to-stock`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    return_type: returnType,
                    justification: justification,
                    location: locSel.value || 'SHOW-ROOM'
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                    show_toastr('Success', data.message, 'success');
                    setTimeout(() => location.reload(), 900);
                } else {
                    btnStock.disabled = false;
                    btnAvoir.disabled = false;
                    errDiv.textContent = data.message || '{{ __("Erreur lors de l\'opération.") }}';
                    errDiv.classList.remove('d-none');
                }
            })
            .catch(() => {
                btnStock.disabled = false;
                btnAvoir.disabled = false;
                errDiv.textContent = '{{ __("Erreur réseau.") }}';
                errDiv.classList.remove('d-none');
            });
        }

        btnStock?.addEventListener('click', () => submitReturn('return_stock'));
        btnAvoir?.addEventListener('click', () => submitReturn('avoir'));
    })();

    document.getElementById('dateFilterStart')?.addEventListener('change', applyFilters);
    document.getElementById('dateFilterEnd')?.addEventListener('change', applyFilters);
    document.getElementById('clearDateFilter')?.addEventListener('click', function() {
        document.getElementById('dateFilterStart').value = '';
        document.getElementById('dateFilterEnd').value = '';
        applyFilters();
    });
    document.getElementById('globalSearch')?.addEventListener('input', applyFilters);

    // Range filter buttons
    document.querySelectorAll('#rangeFilters button').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('#rangeFilters button').forEach(b => {
                b.classList.remove('active', 'btn-primary');
                b.classList.add('btn-outline-primary');
            });
            this.classList.remove('btn-outline-primary');
            this.classList.add('active', 'btn-primary');
            const isCustom = this.dataset.range === 'custom';
            document.getElementById('customRangeInputs').style.display = isCustom ? 'flex' : 'none';
            document.getElementById('customRangeInputs').style.setProperty('display', isCustom ? 'flex' : 'none', 'important');
            if (!isCustom) {
                document.getElementById('customStart').value = '';
                document.getElementById('customEnd').value = '';
            }
            applyFilters();
        });
    });
    document.getElementById('customStart')?.addEventListener('change', applyFilters);
    document.getElementById('customEnd')?.addEventListener('change', applyFilters);

    // Export visible rows
    document.getElementById('exportFilteredBtn')?.addEventListener('click', function() {
        const rows = filteredOrderRows;
        if (!rows.length) return show_toastr('Info', '{{ __("Aucune ligne à exporter") }}', 'info');

        const headers = ['N° Commande','Client','CIN','Châssis','Produit','Couleur','Total TTC','Date','Statut'];
        let csv = '\uFEFF' + headers.join(';') + '\n';
        rows.forEach(row => {
            const tds = row.querySelectorAll('td');
            const orderNum = row.dataset.orderNumber;
            const client = (tds[1]?.querySelector('.fw-semibold')?.textContent || '').trim();
            const cin = row.dataset.docNumber;
            const chassis = row.dataset.chassis;
            const product = (tds[2]?.querySelector('div')?.textContent || '').trim();
            const color = (tds[2]?.querySelector('.item-chip')?.textContent || '').trim();
            const total = (tds[3]?.querySelector('.total-val')?.textContent || '').trim();
            const date = (tds[5]?.querySelector('div')?.textContent || '').trim();
            const status = (tds[4]?.querySelector('.status-pill')?.textContent || '').trim();
            csv += [orderNum, client, cin, chassis, product, color, total, date, status].map(v => '"' + (v || '').replace(/"/g, '""') + '"').join(';') + '\n';
        });

        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const range = document.querySelector('#rangeFilters button.active')?.dataset.range || 'all';
        link.href = URL.createObjectURL(blob);
        link.download = 'chassis-orders-' + range + '-' + new Date().toISOString().slice(0,10) + '.csv';
        link.click();
        URL.revokeObjectURL(link.href);
    });

    // PIN-protected edit for validated orders (event delegation for robustness)
    document.querySelector('#orders-table')?.addEventListener('click', function(e) {
        const btn = e.target.closest('.edit-validated-order-btn');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();
        pendingValidatedEditId = btn.dataset.id;
        const pinModalEl = document.getElementById('pinModal');
        if (pinModalEl && pinModalEl.parentNode !== document.body) document.body.appendChild(pinModalEl);
        const pinModal = bootstrap.Modal.getOrCreateInstance(pinModalEl);
        pinModal.show();
        setTimeout(() => document.getElementById('editPinInput')?.focus(), 300);
    });

    document.getElementById('verifyPinBtn')?.addEventListener('click', function() {
        const input = document.getElementById('editPinInput');
        if (input.value === editPin) {
            lastVerifiedPin = input.value;
            document.getElementById('pinError').classList.add('d-none');
            const targetId = pendingValidatedEditId;
            pendingValidatedEditId = null;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('pinModal')).hide();
            input.value = '';
            if (targetId) {
                setTimeout(() => openEditModal(targetId), 150);
            }
        } else {
            document.getElementById('pinError').classList.remove('d-none');
            input.value = '';
            input.focus();
        }
    });

    document.getElementById('editPinInput')?.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') document.getElementById('verifyPinBtn').click();
    });

    function openEditModal(id) {
        editingOrderId = id;
        const modalEl = document.getElementById('editOrderModal');
        const bodyEl  = document.getElementById('editOrderBody');
        if (modalEl && modalEl.parentNode !== document.body) document.body.appendChild(modalEl);

        bodyEl.innerHTML = `<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><div class="small text-muted mt-2">{{ __('Chargement de la commande...') }}</div></div>`;
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();

        fetchOrderJson(editingOrderId)
        .then(data => {
            const order = data.order;
            const debt  = data.debt || null;
            const orderItems = Array.isArray(order.items) ? order.items : [];
            const canEditItemDetails = order.status === 'pending';
            deletedItemIds = [];

            const orderTotalRaw = parseFloat(order.total_price || 0) || 0;
            const orderDiscount = parseFloat(order.discount || 0) || 0;
            const orderNetTotal = Math.max(0, orderTotalRaw - orderDiscount);
            const initialPaid   = debt ? Math.min(orderNetTotal, Math.max(0, parseFloat(debt.paid_amount || 0) || 0)) : orderNetTotal;
            const initialRem    = Math.max(0, orderNetTotal - initialPaid);

            let html = `
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Nom du client') }}</label>
                        <input type="text" class="form-control" id="edit_customer_name" value="${escOrderHtml(order.customer_name || '')}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Téléphone') }}</label>
                        <input type="text" class="form-control" id="edit_customer_phone" value="${escOrderHtml(order.customer_phone || '')}">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Type document') }}</label>
                        <select class="form-select" id="edit_doc_type">
                            <option value="">-</option>
                            <option value="CIN" ${order.doc_type === 'CIN' ? 'selected' : ''}>CIN</option>
                            <option value="RC" ${order.doc_type === 'RC' ? 'selected' : ''}>RC</option>
                            <option value="ICE" ${order.doc_type === 'ICE' ? 'selected' : ''}>ICE</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('N° document') }}</label>
                        <input type="text" class="form-control" id="edit_doc_number" value="${escOrderHtml(order.doc_number || '')}">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Remise') }}</label>
                    <input type="number" class="form-control" id="edit_discount" value="${orderDiscount}" min="0" step="0.01">
                </div>

                <!-- Paiement & Crédit Client (synchronisé avec "Argent dû par les clients") -->
                <div class="p-3 mb-3 rounded-3 border" style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-color: #fcd34d !important;">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <div class="fw-bold text-dark d-flex align-items-center gap-1" style="font-size:13px;">
                            <i class="ti ti-wallet text-warning"></i>
                            <span>{{ __('Paiement & Crédit Client') }}</span>
                            ${debt ? '<span class="badge bg-warning text-dark ms-1">{{ __("Lié au Crédit Client") }}</span>' : ''}
                        </div>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-xs btn-success py-0 px-2" style="font-size:11px;" id="btnEditPayFull">
                                <i class="ti ti-check me-1"></i>{{ __('Payé 100%') }}
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2" style="font-size:11px;" id="btnEditPayNone">
                                <i class="ti ti-clock me-1"></i>{{ __('Tout en crédit') }}
                            </button>
                        </div>
                    </div>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">{{ __('Total Net (MAD)') }}</label>
                            <input type="text" class="form-control form-control-sm fw-bold bg-white" id="edit_net_total_display" value="${orderNetTotal.toFixed(2)}" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1 text-success">{{ __('Montant Payé (MAD)') }}</label>
                            <input type="number" class="form-control form-control-sm fw-bold border-success" id="edit_paid_amount" value="${initialPaid.toFixed(2)}" min="0" step="0.01">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1 text-danger">{{ __('Reste à Payer / Crédit (MAD)') }}</label>
                            <input type="number" class="form-control form-control-sm fw-bold border-danger text-danger" id="edit_remaining_amount" value="${initialRem.toFixed(2)}" min="0" step="0.01">
                        </div>
                    </div>
                    <div class="mt-2 small" id="editPaymentSyncNotice"></div>
                </div>

                <div class="mb-3">
                    <label class="form-label">{{ __('Notes') }}</label>
                    <textarea class="form-control" id="edit_notes" rows="2">${escOrderHtml(order.notes || '')}</textarea>
                </div>
                <h6>{{ __('Articles') }}</h6>
                <table class="table table-bordered" id="editItemsTable">
                    <thead>
                        <tr>
                            <th>{{ __('N° Châssis') }}</th>
                            <th>{{ __('Famille') }}</th>
                            <th>{{ __('Prix') }}</th>
                            ${canEditItemDetails ? '<th>{{ __("Action") }}</th>' : ''}
                        </tr>
                    </thead>
                    <tbody id="editItemsTbody">`;
            orderItems.forEach(item => {
                html += buildEditItemRow(item, canEditItemDetails);
            });
            if (!orderItems.length) {
                html += `<tr><td colspan="${canEditItemDetails ? 4 : 3}"><small class="text-muted">{{ __('Aucun article. Ajoutez une ligne ci-dessous.') }}</small></td></tr>`;
            }
            html += `</tbody></table>`;
            if (canEditItemDetails) {
                html += `<button type="button" class="btn btn-sm btn-outline-primary" id="addEditItemRowBtn">
                    <i class="ti ti-plus"></i> {{ __('Ajouter un article') }}
                </button>`;
            }
            bodyEl.innerHTML = html;

            // Live bi-directional calculation for Total Net <-> Montant Payé <-> Reste à Payer
            function getCurrentEditNetTotal() {
                let sum = 0;
                document.querySelectorAll('#editItemsTbody .edit-item-price').forEach(inp => {
                    sum += parseFloat(inp.value) || 0;
                });
                const disc = parseFloat(document.getElementById('edit_discount')?.value) || 0;
                return Math.max(0, +(sum - disc).toFixed(2));
            }
            function updatePaymentNotice(paid, rem) {
                const notice = document.getElementById('editPaymentSyncNotice');
                if (!notice) return;
                if (rem > 0.005) {
                    notice.innerHTML = `<span class="text-danger fw-semibold"><i class="ti ti-alert-circle me-1"></i>Reste dû de ${rem.toLocaleString('fr-FR', {minimumFractionDigits:2, maximumFractionDigits:2})} MAD → sera synchronisé automatiquement dans <strong>Argent dû par les clients</strong>.</span>`;
                } else {
                    notice.innerHTML = `<span class="text-success fw-semibold"><i class="ti ti-circle-check me-1"></i>Commande réglée à 100% (0,00 MAD de crédit client).</span>`;
                }
            }
            function recalcFromPaid(clampToTotal = true) {
                const total = getCurrentEditNetTotal();
                const netEl = document.getElementById('edit_net_total_display');
                const paidEl = document.getElementById('edit_paid_amount');
                const remEl = document.getElementById('edit_remaining_amount');
                if (netEl) netEl.value = total.toFixed(2);
                let paid = parseFloat(paidEl?.value);
                if (isNaN(paid) || paid < 0) paid = 0;
                if (clampToTotal && paid > total) {
                    paid = total;
                    if (paidEl) paidEl.value = paid.toFixed(2);
                }
                const rem = Math.max(0, +(total - paid).toFixed(2));
                if (remEl) remEl.value = rem.toFixed(2);
                updatePaymentNotice(paid, rem);
            }
            function recalcFromRemaining() {
                const total = getCurrentEditNetTotal();
                const netEl = document.getElementById('edit_net_total_display');
                const paidEl = document.getElementById('edit_paid_amount');
                const remEl = document.getElementById('edit_remaining_amount');
                if (netEl) netEl.value = total.toFixed(2);
                let rem = parseFloat(remEl?.value);
                if (isNaN(rem) || rem < 0) rem = 0;
                if (rem > total) {
                    rem = total;
                    if (remEl) remEl.value = rem.toFixed(2);
                }
                const paid = Math.max(0, +(total - rem).toFixed(2));
                if (paidEl) paidEl.value = paid.toFixed(2);
                updatePaymentNotice(paid, rem);
            }

            document.getElementById('edit_paid_amount')?.addEventListener('input', () => recalcFromPaid(false));
            document.getElementById('edit_paid_amount')?.addEventListener('blur', () => recalcFromPaid(true));
            document.getElementById('edit_remaining_amount')?.addEventListener('input', recalcFromRemaining);
            document.getElementById('edit_discount')?.addEventListener('input', () => recalcFromPaid(true));
            document.getElementById('editItemsTbody')?.addEventListener('input', function(e) {
                if (e.target.classList.contains('edit-item-price')) recalcFromPaid(true);
            });
            document.getElementById('btnEditPayFull')?.addEventListener('click', function() {
                const total = getCurrentEditNetTotal();
                document.getElementById('edit_paid_amount').value = total.toFixed(2);
                recalcFromPaid(true);
            });
            document.getElementById('btnEditPayNone')?.addEventListener('click', function() {
                document.getElementById('edit_paid_amount').value = '0.00';
                recalcFromPaid(true);
            });
            updatePaymentNotice(initialPaid, initialRem);

            document.getElementById('addEditItemRowBtn')?.addEventListener('click', function() {
                document.getElementById('editItemsTbody').insertAdjacentHTML('beforeend', buildEditItemRow({}, true, true));
            });
            document.getElementById('editItemsTbody')?.addEventListener('click', function(e) {
                const btn = e.target.closest('.remove-edit-item-row');
                if (!btn) return;
                const row = btn.closest('tr');
                const itemId = row.dataset.itemId;
                if (itemId && !itemId.startsWith('new-')) {
                    deletedItemIds.push(parseInt(itemId));
                }
                row.remove();
                recalcFromPaid(true);
            });
        })
        .catch(err => {
            bodyEl.innerHTML = `
                <div class="alert alert-danger mb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div><i class="ti ti-alert-triangle me-1"></i><strong>{{ __('Impossible de charger la commande') }} :</strong> ${escOrderHtml(err && err.message ? err.message : 'Erreur inconnue')}</div>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="openEditModal(${JSON.stringify(id)})">
                        <i class="ti ti-refresh me-1"></i>{{ __('Réessayer') }}
                    </button>
                </div>`;
        });
    }

    function buildEditItemRow(item, canEditItemDetails, isNew = false) {
        const itemId = isNew ? ('new-' + Date.now() + Math.floor(Math.random() * 1000)) : item.id;
        const chassisCell = `<input type="text" class="form-control edit-item-chassis" data-item-id="${itemId}" value="${escOrderHtml(item.chassis_number || '')}">`;
        const familyCell = `<input type="text" class="form-control edit-item-family" data-item-id="${itemId}" value="${escOrderHtml(item.family_name || '')}">`;
        const actionCell = canEditItemDetails
            ? `<td><button type="button" class="btn btn-sm btn-outline-danger remove-edit-item-row"><i class="ti ti-trash"></i></button></td>`
            : '';
        return `<tr data-item-id="${itemId}">
            <td>${chassisCell}</td>
            <td>${familyCell}</td>
            <td><input type="number" class="form-control edit-item-price" data-item-id="${itemId}" value="${item.price ?? ''}" min="0" step="0.01"></td>
            ${actionCell}
        </tr>`;
    }

    function openViewOrderModal(id) {
        const modalEl = document.getElementById('viewOrderModal');
        const bodyEl  = document.getElementById('viewOrderBody');
        if (modalEl && modalEl.parentNode !== document.body) document.body.appendChild(modalEl);

        bodyEl.innerHTML = `<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><div class="small text-muted mt-2">{{ __('Chargement des détails...') }}</div></div>`;
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();

        fetchOrderJson(id)
        .then(data => {
            const order = data.order;
            const debt  = data.debt || null;
            const orderItems = Array.isArray(order.items) ? order.items : [];
            const docBadge = order.doc_type
                ? `<span class="badge bg-light text-dark border me-1">${escOrderHtml(order.doc_type)}</span>${escOrderHtml(order.doc_number || '')}`
                : '-';
            const totalNum = parseFloat(order.total_price || 0) || 0;
            const discNum  = parseFloat(order.discount || 0) || 0;

            let html = `
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>{{ __('N° Commande') }}:</strong> ${escOrderHtml(order.order_number || '-')}<br>
                        <strong>{{ __('Client') }}:</strong> ${escOrderHtml(order.customer_name || '-')}<br>
                        <strong>{{ __('Téléphone') }}:</strong> ${escOrderHtml(order.customer_phone || '-')}<br>
                        <strong>{{ __('Document') }}:</strong> ${docBadge}
                    </div>
                    <div class="col-md-6 text-end">
                        <strong>{{ __('Statut') }}:</strong>
                        <span class="badge bg-${order.status === 'validated' ? 'success' : (order.status === 'rejected' ? 'danger' : 'warning')}">${escOrderHtml(order.status || '')}</span><br>
                        <strong>{{ __('Total') }}:</strong> ${totalNum.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} MAD<br>
                        <strong>{{ __('Remise') }}:</strong> ${discNum.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} MAD
                        ${debt && parseFloat(debt.remaining_amount || 0) > 0 ? `<br><span class="badge bg-danger mt-1">{{ __('Reste dû') }} : ${(parseFloat(debt.remaining_amount) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} MAD</span>` : ''}
                    </div>
                </div>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>{{ __('Marque') }}</th>
                            <th>{{ __('Modèle') }}</th>
                            <th>{{ __('Famille') }}</th>
                            <th>{{ __('N° Châssis') }}</th>
                            <th>{{ __('Emplacement') }}</th>
                            <th>{{ __('Prix') }}</th>
                        </tr>
                    </thead>
                    <tbody>`;
            orderItems.forEach(item => {
                html += `<tr>
                    <td>${escOrderHtml(item.brand_name || '-')}</td>
                    <td>${escOrderHtml(item.model_name || '-')}</td>
                    <td>${escOrderHtml(item.family_name || '-')}</td>
                    <td><span class="badge bg-info">${escOrderHtml(item.chassis_number || '-')}</span></td>
                    <td>${escOrderHtml(item.location || '-')}</td>
                    <td>${(parseFloat(item.price || 0) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                </tr>`;
            });
            html += `</tbody></table>`;
            if (order.notes) {
                html += `<div class="mt-2"><strong>{{ __('Notes') }}:</strong> ${escOrderHtml(order.notes)}</div>`;
            }
            bodyEl.innerHTML = html;
        })
        .catch(err => {
            bodyEl.innerHTML = `
                <div class="alert alert-danger mb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div><i class="ti ti-alert-triangle me-1"></i><strong>{{ __('Impossible de charger les détails') }} :</strong> ${escOrderHtml(err && err.message ? err.message : 'Erreur inconnue')}</div>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="openViewOrderModal(${JSON.stringify(id)})">
                        <i class="ti ti-refresh me-1"></i>{{ __('Réessayer') }}
                    </button>
                </div>`;
        });
    }

    // View Order & Edit Pending Order (delegated on #orders-table for full reliability)
    document.querySelector('#orders-table')?.addEventListener('click', function(e) {
        const viewBtn = e.target.closest('.view-order-btn');
        if (viewBtn) {
            e.preventDefault();
            openViewOrderModal(viewBtn.dataset.id);
            return;
        }
        const editBtn = e.target.closest('.edit-order-btn');
        if (editBtn) {
            e.preventDefault();
            openEditModal(editBtn.dataset.id);
        }
    });

    document.getElementById('saveOrderEdit').addEventListener('click', function() {
        if (!editingOrderId) return;

        const items = [];
        document.querySelectorAll('.edit-item-price').forEach(input => {
            const itemId = input.dataset.itemId;
            const isNew = itemId.startsWith('new-');
            const chassisInput = document.querySelector(`.edit-item-chassis[data-item-id="${itemId}"]`);
            const familyInput = document.querySelector(`.edit-item-family[data-item-id="${itemId}"]`);
            const chassisNumber = chassisInput ? chassisInput.value.trim() : '';
            const familyName = familyInput ? familyInput.value.trim() : '';
            const price = parseFloat(input.value);
            // Skip empty, unfilled new rows.
            if (isNew && !chassisNumber && !familyName && !price) return;

            const itemData = { price: isNaN(price) ? 0 : price };
            if (!isNew) itemData.id = parseInt(itemId);
            if (chassisInput) itemData.chassis_number = chassisNumber;
            if (familyInput) itemData.family_name = familyName;
            items.push(itemData);
        });

        fetch(`${chassisOrdersBaseUrl}/${encodeURIComponent(editingOrderId)}`, {
            method: 'PUT',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                customer_name: document.getElementById('edit_customer_name').value,
                customer_phone: document.getElementById('edit_customer_phone').value,
                doc_type: document.getElementById('edit_doc_type').value,
                doc_number: document.getElementById('edit_doc_number').value,
                discount: parseFloat(document.getElementById('edit_discount').value) || 0,
                paid_amount: document.getElementById('edit_paid_amount') ? (parseFloat(document.getElementById('edit_paid_amount').value) || 0) : null,
                notes: document.getElementById('edit_notes').value,
                items: items,
                deleted_item_ids: deletedItemIds,
                pin: lastVerifiedPin
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('editOrderModal')).hide();
                show_toastr('Success', data.message, 'success');
                loadChassisDebtSummary();
                setTimeout(() => location.reload(), 900);
            } else {
                show_toastr('Error', data.message || '{{ __("Erreur lors de la sauvegarde") }}', 'error');
            }
        })
        .catch(() => {
            show_toastr('Error', '{{ __("Erreur réseau lors de la sauvegarde.") }}', 'error');
        });
    });

    // Validate Order (with extra confirmation if chassis still exists in /brands stock)
    document.querySelectorAll('.validate-order-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            if (!confirm('{{ __("Êtes-vous sûr de vouloir valider cette commande ?") }}')) return;
            const id = this.dataset.id;

            function sendValidate(confirmStockRemove) {
                fetch(`/chassis-orders/${id}/validate`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ confirm_stock_remove: confirmStockRemove })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        show_toastr('Success', data.message, 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else if (data.stock_conflict) {
                        const list = (data.conflicts || [])
                            .map(c => `• ${c.chassis_number} (${c.location}${c.path ? ' — ' + c.path : ''})`)
                            .join('\n');
                        const msg = `⚠️ ALERTE STOCK (/brands)\n\nLe(s) numéro(s) de châssis suivant(s) existent encore dans le stock :\n${list}\n\nVoulez-vous valider cette facture ET retirer automatiquement ce(s) châssis du stock (/brands) ?`;
                        if (confirm(msg)) {
                            sendValidate(true);
                        }
                    } else {
                        show_toastr('Error', data.message, 'error');
                    }
                });
            }

            sendValidate(false);
        });
    });

    // Reject Order
    document.querySelectorAll('.reject-order-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            if (!confirm('{{ __("Êtes-vous sûr de vouloir rejeter cette commande ? Les châssis seront remis en stock.") }}')) return;
            const id = this.dataset.id;
            
            fetch(`/chassis-orders/${id}/reject`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    show_toastr('Success', data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    show_toastr('Error', data.message, 'error');
                }
            });
        });
    });

    // Delete Order
    document.querySelectorAll('.delete-order-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            if (!confirm('{{ __("Êtes-vous sûr de vouloir supprimer cette commande ?") }}')) return;
            const id = this.dataset.id;

            fetch(`/chassis-orders/${id}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    show_toastr('Success', data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    show_toastr('Error', data.message, 'error');
                }
            });
        });
    });

    // ── Customer Debts on Chassis Orders ──
    function fmtChassisDebt(value) {
        return (parseFloat(value) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MAD';
    }

    function loadChassisDebtSummary() {
        fetch('/customer-debts')
            .then(r => r.json())
            .then(data => {
                const el = document.getElementById('chassisDebtSummaryRemaining');
                if (el) el.textContent = fmtChassisDebt(data.total_remaining);
            })
            .catch(() => {});
    }
    loadChassisDebtSummary();

    function renderChassisDebts(data) {
        const tbody = document.getElementById('chassisDebtsTableBody');
        const empty = document.getElementById('chassisDebtsEmpty');
        const debts = data.debts || [];
        const totalPaid = debts.reduce((s, d) => s + parseFloat(d.paid_amount), 0);
        const totalTotal = debts.reduce((s, d) => s + parseFloat(d.total_amount), 0);
        const totalRemaining = debts.reduce((s, d) => s + parseFloat(d.remaining_amount), 0);

        document.getElementById('chassisDebtsTotalPaid').textContent = fmtChassisDebt(totalPaid);
        document.getElementById('chassisDebtsTotalTotal').textContent = fmtChassisDebt(totalTotal);
        document.getElementById('chassisDebtsTotalRemaining').textContent = fmtChassisDebt(totalRemaining);

        if (!debts.length) {
            tbody.innerHTML = '';
            document.getElementById('chassisDebtsTable').style.display = 'none';
            if (empty) empty.style.display = 'block';
            return;
        }

        document.getElementById('chassisDebtsTable').style.display = 'table';
        if (empty) empty.style.display = 'none';
        tbody.innerHTML = debts.map(d => `
            <tr data-debt-id="${d.id}">
                <td>
                    <div class="fw-semibold">${(d.customer_name || '-')}</div>
                    <small class="text-muted">${(d.customer_phone || '')}</small>
                </td>
                <td><small>${(d.doc_type || '')}</small> ${(d.doc_number || '')}</td>
                <td><small class="text-muted">${(d.order_info || '')}</small></td>
                <td class="text-end">${fmtChassisDebt(d.total_amount)}</td>
                <td class="text-end">
                    <input type="number" class="form-control form-control-sm text-end debt-paid-input"
                           value="${parseFloat(d.paid_amount).toFixed(2)}" min="0" step="0.01">
                </td>
                <td class="text-end fw-bold text-danger debt-remaining">${fmtChassisDebt(d.remaining_amount)}</td>
                <td><input type="text" class="form-control form-control-sm debt-notes-input" value="${(d.notes || '')}"></td>
                <td class="text-end">
                    <button class="btn btn-sm btn-primary save-debt-btn me-1"><i class="ti ti-check"></i></button>
                    <button class="btn btn-sm btn-danger delete-debt-btn"><i class="ti ti-trash"></i></button>
                </td>
            </tr>
        `).join('');

        tbody.querySelectorAll('.save-debt-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const tr = this.closest('tr');
                const id = tr.dataset.debtId;
                fetch(`/customer-debts/${id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        paid_amount: parseFloat(tr.querySelector('.debt-paid-input').value) || 0,
                        notes: tr.querySelector('.debt-notes-input').value
                    })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        show_toastr('Success', '{{ __("Créance mise à jour") }}', 'success');
                        refreshChassisDebts();
                    } else {
                        show_toastr('Error', data.message || '{{ __("Erreur") }}', 'error');
                    }
                });
            });
        });

        tbody.querySelectorAll('.delete-debt-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                if (!confirm('{{ __("Êtes-vous sûr de vouloir supprimer cette créance ?") }}')) return;
                const id = this.closest('tr').dataset.debtId;
                fetch(`/customer-debts/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        show_toastr('Success', '{{ __("Créance supprimée") }}', 'success');
                        refreshChassisDebts();
                    }
                });
            });
        });
    }

    function refreshChassisDebts() {
        fetch('/customer-debts')
            .then(r => r.json())
            .then(data => {
                renderChassisDebts(data);
                loadChassisDebtSummary();
            });
    }

    document.getElementById('openChassisDebtModalBtn')?.addEventListener('click', function() {
        refreshChassisDebts();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('chassisDebtModal')).show();
    });

    document.getElementById('addChassisDebtBtn')?.addEventListener('click', function() {
        fetch('/customer-debts', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                customer_name: document.getElementById('chassis_debt_customer_name').value,
                customer_phone: document.getElementById('chassis_debt_customer_phone').value,
                doc_type: document.getElementById('chassis_debt_doc_type').value,
                doc_number: document.getElementById('chassis_debt_doc_number').value,
                total_amount: parseFloat(document.getElementById('chassis_debt_total_amount').value) || 0,
                paid_amount: parseFloat(document.getElementById('chassis_debt_paid_amount').value) || 0,
                order_info: document.getElementById('chassis_debt_order_info').value,
                notes: document.getElementById('chassis_debt_notes').value
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                show_toastr('Success', '{{ __("Créance ajoutée") }}', 'success');
                document.getElementById('chassis_debt_customer_name').value = '';
                document.getElementById('chassis_debt_customer_phone').value = '';
                document.getElementById('chassis_debt_doc_number').value = '';
                document.getElementById('chassis_debt_total_amount').value = '';
                document.getElementById('chassis_debt_paid_amount').value = '';
                document.getElementById('chassis_debt_order_info').value = '';
                document.getElementById('chassis_debt_notes').value = '';
                refreshChassisDebts();
            } else {
                show_toastr('Error', data.message || '{{ __("Erreur") }}', 'error');
            }
        });
    });

    // ==================== Admin PIN-Protected Excel Invoice Import ====================
    (function() {
        const openBtn     = document.getElementById('openImportOrdersBtn');
        const pinModalEl  = document.getElementById('importOrdersPinModal');
        const impModalEl  = document.getElementById('importOrdersModal');
        const pinInput    = document.getElementById('importOrdersPinInput');
        const pinError    = document.getElementById('importOrdersPinError');
        const verifyBtn   = document.getElementById('verifyImportPinBtn');
        const fileInput   = document.getElementById('importOrdersFileInput');
        const analyzeBtn  = document.getElementById('analyzeImportOrdersBtn');
        const previewErr  = document.getElementById('importPreviewError');
        const previewSec  = document.getElementById('importPreviewSection');
        const badgesEl    = document.getElementById('importSummaryBadges');
        const missingEl   = document.getElementById('importMissingSeqAlert');
        const stockBox    = document.getElementById('importStockConflictBox');
        const stockAck    = document.getElementById('importStockAckCheckbox');
        const tbody       = document.getElementById('importPreviewTbody');
        const selectAll   = document.getElementById('importSelectAllRows');
        const confirmBtn  = document.getElementById('confirmImportOrdersBtn');
        const counterEl   = document.getElementById('importSelectedCounter');
        const lastBadge   = document.getElementById('importLastOrderBadge');

        if (!openBtn || !pinModalEl || !impModalEl) return;

        let verifiedImportPin = '';
        let previewRows = [];

        openBtn.addEventListener('click', function() {
            pinInput.value = '';
            pinError.classList.add('d-none');
            bootstrap.Modal.getOrCreateInstance(pinModalEl).show();
            setTimeout(() => pinInput.focus(), 250);
        });

        function submitPinVerify() {
            const pin = (pinInput.value || '').trim();
            if (!pin) {
                pinError.textContent = '{{ __("Veuillez saisir le code PIN.") }}';
                pinError.classList.remove('d-none');
                return;
            }
            verifyBtn.disabled = true;
            pinError.classList.add('d-none');

            fetch('{{ route("chassis-orders.import.verify-pin") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ pin: pin })
            })
            .then(r => r.json())
            .then(data => {
                verifyBtn.disabled = false;
                if (data.success) {
                    verifiedImportPin = pin;
                    if (data.last_order_number && lastBadge) lastBadge.textContent = data.last_order_number;
                    bootstrap.Modal.getOrCreateInstance(pinModalEl).hide();
                    // Reset import modal state
                    fileInput.value = '';
                    previewRows = [];
                    previewSec.classList.add('d-none');
                    previewErr.classList.add('d-none');
                    confirmBtn.classList.add('d-none');
                    counterEl.textContent = '';
                    bootstrap.Modal.getOrCreateInstance(impModalEl).show();
                } else {
                    pinError.textContent = data.message || '{{ __("Code PIN incorrect.") }}';
                    pinError.classList.remove('d-none');
                }
            })
            .catch(() => {
                verifyBtn.disabled = false;
                pinError.textContent = '{{ __("Erreur réseau.") }}';
                pinError.classList.remove('d-none');
            });
        }

        verifyBtn.addEventListener('click', submitPinVerify);
        pinInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') { e.preventDefault(); submitPinVerify(); }
        });

        function escHtml(s) {
            return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        function updateSelectionSummary() {
            const checkedBoxes = Array.from(tbody.querySelectorAll('.imp-row-chk:checked'));
            const selCount = checkedBoxes.length;
            let selStockConflicts = 0;
            checkedBoxes.forEach(cb => {
                const idx = parseInt(cb.dataset.idx, 10);
                if (previewRows[idx] && previewRows[idx].in_brands_stock) selStockConflicts++;
            });

            counterEl.innerHTML = `<strong>${selCount}</strong> {{ __("facture(s) sélectionnée(s) à importer en statut « En attente »") }}`
                + (selStockConflicts > 0 ? ` • <span class="text-danger fw-bold">${selStockConflicts} {{ __("en alerte stock (/brands)") }}</span>` : '');

            if (selStockConflicts > 0) {
                stockBox.classList.remove('d-none');
            } else {
                stockBox.classList.add('d-none');
            }

            const blockedByAck = selStockConflicts > 0 && !stockAck.checked;
            confirmBtn.disabled = (selCount === 0) || blockedByAck;
        }

        stockAck.addEventListener('change', updateSelectionSummary);

        selectAll.addEventListener('change', function() {
            tbody.querySelectorAll('.imp-row-chk').forEach(cb => { cb.checked = selectAll.checked; });
            updateSelectionSummary();
        });

        analyzeBtn.addEventListener('click', function() {
            if (!fileInput.files || !fileInput.files[0]) {
                previewErr.textContent = '{{ __("Veuillez choisir un fichier Excel ou CSV.") }}';
                previewErr.classList.remove('d-none');
                return;
            }
            previewErr.classList.add('d-none');
            analyzeBtn.disabled = true;
            analyzeBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>{{ __("Analyse en cours...") }}';

            const fd = new FormData();
            fd.append('pin', verifiedImportPin);
            fd.append('import_file', fileInput.files[0]);

            fetch('{{ route("chassis-orders.import.preview") }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: fd
            })
            .then(r => r.json())
            .then(data => {
                analyzeBtn.disabled = false;
                analyzeBtn.innerHTML = '<i class="ti ti-scan me-1"></i>{{ __("Analyser & Vérifier le fichier") }}';

                if (!data.success) {
                    previewErr.textContent = data.message || '{{ __("Erreur d\'analyse.") }}';
                    previewErr.classList.remove('d-none');
                    previewSec.classList.add('d-none');
                    confirmBtn.classList.add('d-none');
                    return;
                }

                previewRows = data.rows || [];
                stockAck.checked = false;

                badgesEl.innerHTML = `
                    <span class="badge bg-secondary px-2 py-1">{{ __("Déjà importées (ignorées)") }} : ${data.existing_count || 0}</span>
                    <span class="badge bg-primary px-2 py-1">{{ __("Nouvelles factures") }} : ${data.new_count || 0}</span>
                    <span class="badge ${data.stock_conflict_count > 0 ? 'bg-danger' : 'bg-success'} px-2 py-1">{{ __("Déjà en stock (/brands)") }} : ${data.stock_conflict_count || 0}</span>
                    <span class="badge ${data.incomplete_count > 0 ? 'bg-warning text-dark' : 'bg-success'} px-2 py-1">{{ __("Champs manquants") }} : ${data.incomplete_count || 0}</span>
                `;

                if (data.missing_sequence && data.missing_sequence.length > 0) {
                    missingEl.innerHTML = `<i class="ti ti-alert-circle me-1"></i><strong>{{ __("Numéros de facture manquants dans la séquence :") }}</strong> ${escHtml(data.missing_sequence.join(', '))}`;
                    missingEl.classList.remove('d-none');
                } else {
                    missingEl.classList.add('d-none');
                }

                if (previewRows.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="9" class="text-center text-muted py-4">{{ __("Aucune nouvelle facture à importer (toutes les factures du fichier existent déjà).") }}</td></tr>`;
                    confirmBtn.classList.add('d-none');
                    stockBox.classList.add('d-none');
                    previewSec.classList.remove('d-none');
                    counterEl.textContent = '';
                    return;
                }

                tbody.innerHTML = previewRows.map((r, idx) => {
                    const rowClass = r.in_brands_stock ? 'table-danger' : (r.is_incomplete ? 'table-warning' : '');
                    let alerts = [];
                    if (r.in_brands_stock) {
                        const si = r.stock_info || {};
                        alerts.push(`<span class="badge bg-danger d-block text-start mb-1"><i class="ti ti-alert-triangle me-1"></i>Déjà en stock (/brands) • ${escHtml(si.location || '')}${si.path ? ' — ' + escHtml(si.path) : ''}</span>`);
                    }
                    if (r.missing_fields && r.missing_fields.length > 0) {
                        alerts.push(`<span class="badge bg-warning text-dark d-block text-start"><i class="ti ti-info-circle me-1"></i>Manquant : ${escHtml(r.missing_fields.join(', '))}</span>`);
                    }
                    if (alerts.length === 0) {
                        alerts.push(`<span class="badge bg-success"><i class="ti ti-check me-1"></i>Prêt (En attente)</span>`);
                    }
                    return `
                        <tr class="${rowClass}">
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input imp-row-chk" data-idx="${idx}" ${r.default_selected ? 'checked' : ''}>
                            </td>
                            <td><span class="badge bg-light text-dark border">#${r.row}</span></td>
                            <td class="small">${escHtml(r.date || r.raw_date || '—')}</td>
                            <td><span class="order-num">${escHtml(r.order_number || '—')}</span></td>
                            <td class="small">
                                <div class="fw-semibold">${escHtml(r.customer_name || '—')}</div>
                                <div class="text-muted">${escHtml(r.doc_number || '')}</div>
                            </td>
                            <td class="small font-monospace fw-bold">${escHtml(r.chassis_number || '—')}</td>
                            <td class="small">
                                <div>${escHtml(r.family_name || '—')}</div>
                                <div class="text-muted">${escHtml(r.color || '')}</div>
                            </td>
                            <td class="small text-end fw-bold">${r.price > 0 ? Number(r.price).toLocaleString() : '0'}</td>
                            <td class="small">${alerts.join('')}</td>
                        </tr>
                    `;
                }).join('');

                tbody.querySelectorAll('.imp-row-chk').forEach(cb => cb.addEventListener('change', updateSelectionSummary));
                selectAll.checked = previewRows.every(r => r.default_selected);
                previewSec.classList.remove('d-none');
                confirmBtn.classList.remove('d-none');
                updateSelectionSummary();
            })
            .catch(() => {
                analyzeBtn.disabled = false;
                analyzeBtn.innerHTML = '<i class="ti ti-scan me-1"></i>{{ __("Analyser & Vérifier le fichier") }}';
                previewErr.textContent = '{{ __("Erreur réseau lors de l\'analyse.") }}';
                previewErr.classList.remove('d-none');
            });
        });

        confirmBtn.addEventListener('click', function() {
            const selected = [];
            tbody.querySelectorAll('.imp-row-chk:checked').forEach(cb => {
                const idx = parseInt(cb.dataset.idx, 10);
                if (previewRows[idx]) selected.push(previewRows[idx]);
            });
            if (selected.length === 0) return;

            const stockActionEl = document.querySelector('input[name="import_stock_action"]:checked');
            const stockAction   = stockActionEl ? stockActionEl.value : 'keep_warn';

            confirmBtn.disabled = true;
            confirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>{{ __("Importation...") }}';

            fetch('{{ route("chassis-orders.import.confirm") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    pin: verifiedImportPin,
                    stock_action: stockAction,
                    stock_conflict_acknowledged: stockAck.checked,
                    rows: selected
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    show_toastr('Success', data.message, 'success');
                    bootstrap.Modal.getOrCreateInstance(impModalEl).hide();
                    setTimeout(() => location.reload(), 900);
                } else {
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = '<i class="ti ti-check me-1"></i>{{ __("Importer en statut « En attente »") }}';
                    show_toastr('Error', data.message || '{{ __("Erreur d\'importation.") }}', 'error');
                }
            })
            .catch(() => {
                confirmBtn.disabled = false;
                confirmBtn.innerHTML = '<i class="ti ti-check me-1"></i>{{ __("Importer en statut « En attente »") }}';
                show_toastr('Error', '{{ __("Erreur réseau lors de l\'importation.") }}', 'error');
            });
        });
    })();

    // ── Chassis Full Traceability / History Modal ──
    window.openChassisHistory = function(chassisNumber) {
        if (!chassisNumber) return;
        const modalEl = document.getElementById('chassisHistoryModal');
        const bodyEl  = document.getElementById('chHistBody');
        const numEl   = document.getElementById('chHistNumber');
        const fluxLnk = document.getElementById('chHistFluxLink');

        numEl.textContent = chassisNumber;
        if (fluxLnk) {
            fluxLnk.href = '{{ route("flux-financier.index") }}?search=' + encodeURIComponent(chassisNumber);
        }
        bodyEl.innerHTML = `<div class="text-center py-5 text-muted"><div class="spinner-border text-primary mb-2"></div><div>Chargement de l'historique...</div></div>`;
        bootstrap.Modal.getOrCreateInstance(modalEl).show();

        const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        const fmt = v => Number(v || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' DH';

        fetch('{{ route("chassis-orders.chassis-history") }}?chassis=' + encodeURIComponent(chassisNumber), {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                bodyEl.innerHTML = `<div class="alert alert-danger">${esc(data.message || 'Erreur')}</div>`;
                return;
            }

            let html = '';

            // 1. Current /brands Stock Status Banner
            if (data.stock && data.stock.in_stock) {
                html += `
                    <div class="alert alert-success d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                        <div>
                            <i class="ti ti-package me-1 fw-bold"></i>
                            <strong>En stock actuellement (/brands)</strong> — ${esc(data.stock.path || '')}
                        </div>
                        <div>
                            <span class="badge bg-success">${esc(data.stock.location || 'DEPOT')}</span>
                            ${data.stock.date ? `<span class="badge bg-light text-dark border ms-1">${esc(data.stock.date)}</span>` : ''}
                        </div>
                    </div>`;
            } else {
                html += `
                    <div class="alert alert-secondary d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                        <div><i class="ti ti-check me-1"></i><strong>Hors stock (/brands)</strong> — Véhicule vendu / sorti du stock.</div>
                        <span class="badge bg-dark">${(data.events || []).length} événement(s)</span>
                    </div>`;
            }

            // 2. Chronological Orders / Avoirs / Returns Timeline
            html += `<h6 class="fw-bold text-uppercase text-muted mb-3" style="font-size:11px;letter-spacing:.6px;"><i class="ti ti-timeline me-1"></i>Parcours Chronologique (Ventes, Avoirs &amp; Retours)</h6>`;
            if (!data.events || data.events.length === 0) {
                html += `<div class="text-muted small mb-4">Aucune commande enregistrée pour ce châssis.</div>`;
            } else {
                html += `<div class="ch-timeline mb-4">`;
                data.events.forEach((ev, idx) => {
                    let dotCls = 'dot-sale';
                    let typeBadge = '<span class="badge bg-success">Vente Normale</span>';
                    if (ev.event_type === 'avoir') {
                        dotCls = 'dot-avoir';
                        typeBadge = `<span class="badge" style="background:#7c3aed;">Facture d'Avoir${ev.credit_note_number ? ' (' + esc(ev.credit_note_number) + ')' : ''}</span>`;
                    } else if (ev.event_type === 'return_stock') {
                        dotCls = 'dot-return';
                        typeBadge = '<span class="badge bg-warning text-dark">Retour en Stock</span>';
                    } else if (ev.event_type === 'rejected') {
                        dotCls = 'dot-reject';
                        typeBadge = '<span class="badge bg-danger">Rejetée</span>';
                    }

                    const statusLabel = ev.status === 'validated'
                        ? '<span class="badge bg-success-subtle text-success border border-success-subtle">Validée</span>'
                        : (ev.status === 'pending'
                            ? '<span class="badge bg-warning-subtle text-warning border border-warning-subtle">En attente</span>'
                            : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Rejetée</span>');

                    html += `
                        <div class="ch-timeline-item">
                            <span class="ch-timeline-dot ${dotCls}"></span>
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge bg-dark">Étape ${idx + 1}</span>
                                    <strong class="fs-6">${esc(ev.order_number)}</strong>
                                    ${typeBadge}
                                    ${statusLabel}
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-dark">${fmt(ev.total_price)}</div>
                                    <small class="text-muted">${esc(ev.date)}</small>
                                </div>
                            </div>
                            <div class="small text-dark mb-1">
                                <i class="ti ti-user me-1 text-muted"></i><strong>${esc(ev.customer_name)}</strong>
                                ${ev.doc_number ? `<span class="badge bg-light text-dark border ms-1">${esc(ev.doc_type || 'CIN')}: ${esc(ev.doc_number)}</span>` : ''}
                            </div>
                            ${ev.vehicle_path ? `<div class="small text-muted mb-1"><i class="ti ti-motorbike me-1"></i>${esc(ev.vehicle_path)}</div>` : ''}
                            ${ev.justification ? `<div class="small text-primary mt-1"><i class="ti ti-note me-1"></i><strong>Justification :</strong> ${esc(ev.justification)}</div>` : ''}
                            ${ev.notes && !ev.justification ? `<div class="small text-muted mt-1"><i class="ti ti-info-circle me-1"></i>${esc(ev.notes)}</div>` : ''}
                            ${ev.invoice_url ? `
                                <div class="mt-2 d-flex gap-2 flex-wrap">
                                    <a href="${ev.invoice_url}" target="_blank" class="btn btn-xs btn-outline-warning py-0 px-2" style="font-size:11px;"><i class="ti ti-file-invoice me-1"></i>Facture Archivage</a>
                                    <a href="${ev.simple_invoice_url}" target="_blank" class="btn btn-xs btn-outline-success py-0 px-2" style="font-size:11px;"><i class="ti ti-file-invoice me-1"></i>Facture Client</a>
                                </div>` : ''}
                        </div>`;
                });
                html += `</div>`;
            }

            // 3. Linked /flux-financier Movements
            html += `<h6 class="fw-bold text-uppercase text-muted mb-2" style="font-size:11px;letter-spacing:.6px;"><i class="ti ti-cash me-1"></i>Mouvements Flux Financier liés</h6>`;
            if (!data.flows || data.flows.length === 0) {
                html += `<div class="small text-muted">Aucun mouvement synchronisé dans /flux-financier pour ce châssis. Cliquez sur <strong>Synchroniser Commandes</strong> dans Flux Financier.</div>`;
            } else {
                html += `<div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                    <thead class="table-light"><tr><th>Date</th><th>Désignation</th><th>Mode</th><th class="text-end">Montant</th></tr></thead><tbody>`;
                data.flows.forEach(f => {
                    const cls = f.type === 'recette' ? 'text-success' : 'text-danger';
                    const sign = f.type === 'recette' ? '+' : '-';
                    html += `<tr>
                        <td>${esc(f.date)}</td>
                        <td>${esc(f.designation)}</td>
                        <td><span class="badge bg-light text-dark border">${esc(f.payment_mode)}</span></td>
                        <td class="text-end fw-bold ${cls}">${sign}${fmt(f.amount)}</td>
                    </tr>`;
                });
                html += `</tbody></table></div>`;
            }

            bodyEl.innerHTML = html;
        })
        .catch(() => {
            bodyEl.innerHTML = `<div class="alert alert-danger">Erreur réseau lors du chargement de l'historique.</div>`;
        });
    };

    // Initialize totals and filters on load
    applyFilters();
</script>
@endpush
