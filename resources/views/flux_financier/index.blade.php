@extends('layouts.admin')

@section('page-title')
    {{ __('Flux Financier & Caisse / Coffre') }}
@endsection

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Tableau de bord') }}</a></li>
<li class="breadcrumb-item active" aria-current="page">{{ __('Flux Financier') }}</li>
@endsection

@php
    $fmt = fn($v) => number_format((float) $v, 2, ',', ' ') . ' MAD';
    $activeTab = request('source_tab', 'all');
    $internalTransferSources = ['caisse_to_coffre', 'coffre_to_caisse', 'coffre_to_bank'];
@endphp

@push('css')
<style>
    .flux-kpi-card {
        border-radius: 14px;
        border: none;
        overflow: hidden;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        position: relative;
        color: #fff;
    }
    .flux-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.14) !important;
    }
    .flux-kpi-caisse { background: linear-gradient(135deg, #059669 0%, #10b981 100%); }
    .flux-kpi-coffre { background: linear-gradient(135deg, #1e293b 0%, #334155 100%); }
    .flux-kpi-banque { background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%); }
    .flux-kpi-solde  { background: linear-gradient(135deg, #ff7300 0%, #f59e0b 100%); }
    .flux-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.18);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        color: #fff;
        flex-shrink: 0;
    }
    .flux-kpi-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        opacity: 0.9;
    }
    .flux-kpi-value {
        font-size: 1.45rem;
        font-weight: 800;
        line-height: 1.2;
        margin-top: 4px;
        color: #fff !important;
    }
    .flux-kpi-sub {
        font-size: 11px;
        opacity: 0.85;
        margin-top: 4px;
    }
    .flux-tab-bar {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 6px;
        background: #f1f5f9;
        padding: 5px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
    }
    .flux-tab-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 600;
        color: #475569;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .flux-tab-link:hover { color: #0f172a; background: rgba(255,255,255,0.65); }
    .flux-tab-link.active {
        background: #1e293b;
        color: #fff;
        box-shadow: 0 3px 10px rgba(15,23,42,0.18);
    }
    .flux-tab-link.active.tab-avoir {
        background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%);
    }
    .flux-tab-link.active.tab-coffre {
        background: linear-gradient(135deg, #059669 0%, #10b981 100%);
    }
    .flux-tab-badge {
        padding: 1px 7px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: rgba(15,23,42,0.1);
        color: inherit;
    }
    .flux-tab-link.active .flux-tab-badge {
        background: rgba(255,255,255,0.22);
        color: #fff;
    }
    .coffre-op-card {
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 12px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .coffre-op-card:hover { border-color: #94a3b8; background: #f8fafc; }
    .coffre-op-card.selected { border-color: #ff7300; background: #fff7ed; }
    .inline-mode-select {
        font-size: 12px;
        padding: 3px 8px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background: #fff;
        font-weight: 600;
        color: #1e293b;
        cursor: pointer;
    }
    .mini-stat-box {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 14px;
    }
</style>
@endpush

@section('content')
<!-- Header & Primary Actions -->
<div class="row mb-3">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h2 class="fw-bold mb-1">{{ __('Flux Financier & Gestion Caisse / Coffre') }}</h2>
                <p class="text-muted mb-0">
                    {{ __('Synchronisé automatiquement avec') }}
                    <a href="{{ route('chassis-orders.index') }}" class="fw-semibold text-primary text-decoration-none">
                        /chassis-orders <i class="ti ti-external-link" style="font-size:12px;"></i>
                    </a>
                    — {{ __('ventes, factures d\'avoir, caisse, coffre-fort et banque') }}
                </p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                @if($canEdit)
                <button class="btn btn-warning text-dark fw-semibold position-relative" id="btnSyncOrders" onclick="syncOrdersNow()">
                    <i class="ti ti-refresh me-1"></i> {{ __('Synchroniser Commandes') }}
                    @if($unsyncedOrdersCount > 0)
                        <span class="badge bg-danger ms-1">{{ $unsyncedOrdersCount }}</span>
                    @endif
                </button>
                <button class="btn btn-dark fw-semibold" onclick="openCoffreModal()">
                    <i class="ti ti-safe me-1"></i> {{ __('Gérer Caisse / Coffre') }}
                </button>
                <button class="btn btn-primary fw-semibold" onclick="openFlowModal()">
                    <i class="ti ti-plus me-1"></i> {{ __('Nouvelle ligne') }}
                </button>
                <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#categoriesModal">
                    <i class="ti ti-tags me-1"></i> {{ __('Catégories') }}
                </button>
                @endif
                <button class="btn btn-outline-success" onclick="exportFlows()">
                    <i class="ti ti-file-export me-1"></i> {{ __('Exporter') }}
                </button>
            </div>
        </div>
    </div>
</div>

@if($unsyncedOrdersCount > 0 && $canEdit)
<div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 border-0 shadow-sm">
    <div>
        <i class="ti ti-alert-triangle me-1 fw-bold"></i>
        <strong>{{ $unsyncedOrdersCount }}</strong> {{ __('commande(s) validée(s) ou facture(s) d\'avoir dans /chassis-orders ne sont pas encore synchronisées avec le Flux Financier.') }}
    </div>
    <button class="btn btn-sm btn-dark fw-semibold" onclick="syncOrdersNow()">
        <i class="ti ti-refresh me-1"></i>{{ __('Synchroniser maintenant') }}
    </button>
</div>
@endif

<!-- Treasury KPI Cards (Real-time Caisse, Coffre, Banque, Solde Global) -->
<div class="row g-3 mb-3">
    <div class="col-xl-3 col-md-6">
        <div class="card flux-kpi-card flux-kpi-caisse shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="flux-kpi-label">{{ __('Caisse (Espèces)') }}</div>
                    <div class="flux-kpi-value">{{ $fmt($treasury['caisse']) }}</div>
                    <div class="flux-kpi-sub">{{ __('Espèces disponibles en caisse') }}</div>
                </div>
                <div class="flux-kpi-icon"><i class="ti ti-cash"></i></div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card flux-kpi-card flux-kpi-coffre shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="flux-kpi-label">{{ __('Coffre-Fort') }}</div>
                    <div class="flux-kpi-value">{{ $fmt($treasury['coffre']) }}</div>
                    <div class="flux-kpi-sub">{{ __('Dépôts caisse − retraits / banque') }}</div>
                </div>
                <div class="flux-kpi-icon"><i class="ti ti-lock"></i></div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card flux-kpi-card flux-kpi-banque shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="flux-kpi-label">{{ __('Banque (Vir. / Chèque / CB)') }}</div>
                    <div class="flux-kpi-value">{{ $fmt($treasury['banque']) }}</div>
                    <div class="flux-kpi-sub">{{ __('Virements, chèques, cartes & versements') }}</div>
                </div>
                <div class="flux-kpi-icon"><i class="ti ti-building-bank"></i></div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card flux-kpi-card flux-kpi-solde shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="flux-kpi-label">{{ __('Trésorerie Totale') }}</div>
                    <div class="flux-kpi-value">{{ $fmt($treasury['total_cash']) }}</div>
                    <div class="flux-kpi-sub">
                        {{ __('Caisse + Coffre + Banque') }}
                        @if(abs($treasury['credit']) > 0.01)
                            • {{ __('Crédits:') }} {{ $fmt($treasury['credit']) }}
                        @endif
                    </div>
                </div>
                <div class="flux-kpi-icon"><i class="ti ti-wallet"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Secondary Filtered Synthesis Strip -->
<div class="row g-2 mb-4">
    <div class="col-lg col-md-4 col-6">
        <div class="mini-stat-box h-100">
            <div class="text-muted small fw-semibold">{{ __('Recettes (période)') }}</div>
            <div class="fw-bold text-success fs-6">{{ $fmt($summary['total_recette']) }}</div>
        </div>
    </div>
    <div class="col-lg col-md-4 col-6">
        <div class="mini-stat-box h-100">
            <div class="text-muted small fw-semibold">{{ __('Dépenses (période)') }}</div>
            <div class="fw-bold text-danger fs-6">{{ $fmt($summary['total_depense']) }}</div>
        </div>
    </div>
    <div class="col-lg col-md-4 col-6">
        <div class="mini-stat-box h-100">
            <div class="text-muted small fw-semibold">{{ __("Factures d'Avoir") }}</div>
            <div class="fw-bold fs-6" style="color:#7c3aed;">{{ $fmt($summary['total_avoir']) }}</div>
        </div>
    </div>
    <div class="col-lg col-md-6 col-6">
        <div class="mini-stat-box h-100">
            <div class="text-muted small fw-semibold">{{ __("CA Net (Ventes − Avoirs)") }}</div>
            <div class="fw-bold text-primary fs-6">{{ $fmt($summary['chiffre']) }}</div>
        </div>
    </div>
    <div class="col-lg col-md-6 col-12">
        <div class="mini-stat-box h-100">
            <div class="text-muted small fw-semibold">{{ __('Solde Filtré') }}</div>
            <div class="fw-bold fs-6 {{ $summary['solde'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $fmt($summary['solde']) }}</div>
        </div>
    </div>
</div>

<!-- Source Tabs -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div class="flux-tab-bar">
        <a href="{{ route('flux-financier.index', array_merge(request()->except('source_tab'), [])) }}"
           class="flux-tab-link {{ $activeTab === 'all' ? 'active' : '' }}">
            <i class="ti ti-list"></i>{{ __('Tout') }}
            <span class="flux-tab-badge">{{ $tabCounts['all'] }}</span>
        </a>
        <a href="{{ route('flux-financier.index', array_merge(request()->except('source_tab'), ['source_tab' => 'sale'])) }}"
           class="flux-tab-link {{ $activeTab === 'sale' ? 'active' : '' }}">
            <i class="ti ti-shopping-cart"></i>{{ __('Ventes Commandes') }}
            <span class="flux-tab-badge">{{ $tabCounts['sale'] }}</span>
        </a>
        <a href="{{ route('flux-financier.index', array_merge(request()->except('source_tab'), ['source_tab' => 'avoir'])) }}"
           class="flux-tab-link tab-avoir {{ $activeTab === 'avoir' ? 'active' : '' }}">
            <i class="ti ti-file-minus"></i>{{ __("Factures d'Avoir") }}
            <span class="flux-tab-badge">{{ $tabCounts['avoir'] }}</span>
        </a>
        <a href="{{ route('flux-financier.index', array_merge(request()->except('source_tab'), ['source_tab' => 'coffre'])) }}"
           class="flux-tab-link tab-coffre {{ $activeTab === 'coffre' ? 'active' : '' }}">
            <i class="ti ti-lock"></i>{{ __('Caisse & Coffre') }}
            <span class="flux-tab-badge">{{ $tabCounts['coffre'] }}</span>
        </a>
        <a href="{{ route('flux-financier.index', array_merge(request()->except('source_tab'), ['source_tab' => 'manual'])) }}"
           class="flux-tab-link {{ $activeTab === 'manual' ? 'active' : '' }}">
            <i class="ti ti-pencil"></i>{{ __('Saisies Manuelles') }}
            <span class="flux-tab-badge">{{ $tabCounts['manual'] }}</span>
        </a>
    </div>
    <small class="text-muted">{{ $summary['count'] }} {{ __('ligne(s) affichée(s)') }}</small>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('flux-financier.index') }}" class="row g-3 align-items-end">
            @if($activeTab !== 'all')
                <input type="hidden" name="source_tab" value="{{ $activeTab }}">
            @endif
            <div class="col-md-2">
                <label class="form-label">{{ __('Du') }}</label>
                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('Au') }}</label>
                <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('Catégorie') }}</label>
                <select name="category_id" class="form-control">
                    <option value="">{{ __('Toutes') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('Mode de paiement') }}</label>
                <select name="payment_mode" class="form-control">
                    <option value="">{{ __('Tous') }}</option>
                    @foreach($paymentModes as $mode)
                        <option value="{{ $mode }}" {{ request('payment_mode') == $mode ? 'selected' : '' }}>{{ $mode }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('Type') }}</label>
                <select name="type" class="form-control">
                    <option value="">{{ __('Tous') }}</option>
                    <option value="recette" {{ request('type') == 'recette' ? 'selected' : '' }}>{{ __('Recette') }}</option>
                    <option value="depense" {{ request('type') == 'depense' ? 'selected' : '' }}>{{ __('Dépense') }}</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('Recherche') }}</label>
                <input type="text" name="search" class="form-control" placeholder="{{ __('Client / N° / châssis') }}" value="{{ request('search') }}">
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="ti ti-filter me-1"></i>{{ __('Filtrer') }}</button>
                <a href="{{ route('flux-financier.index') }}" class="btn btn-outline-secondary"><i class="ti ti-x me-1"></i>{{ __('Réinitialiser') }}</a>
            </div>
        </form>
    </div>
</div>

<!-- Grid -->
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="flowsTable">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('Désignation') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Catégorie') }}</th>
                        <th>{{ __('Mode / Compte') }}</th>
                        <th>{{ __('Référence') }}</th>
                        <th class="text-end">{{ __('Montant') }}</th>
                        @if($canEdit)<th class="text-center">{{ __('Actions') }}</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($flows as $flow)
                        @php
                            $src = (string) ($flow->source ?? 'manual');
                            $isInternal = in_array($src, $internalTransferSources, true);
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $flow->designation }}</div>
                                <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                                    @if($src === 'sale')
                                        <span class="badge bg-primary">{{ __('Vente Sync') }}</span>
                                    @elseif($src === 'avoir')
                                        <span class="badge" style="background:#7c3aed;">{{ __("Facture d'Avoir") }}</span>
                                    @elseif($src === 'caisse_to_coffre')
                                        <span class="badge bg-dark">{{ __('Caisse → Coffre') }}</span>
                                    @elseif($src === 'coffre_to_caisse')
                                        <span class="badge bg-success">{{ __('Coffre → Caisse') }}</span>
                                    @elseif($src === 'coffre_to_bank')
                                        <span class="badge bg-info text-dark">{{ __('Coffre → Banque') }}</span>
                                    @elseif($src === 'coffre_in')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">{{ __('Entrée Coffre') }}</span>
                                    @elseif($src === 'coffre_out')
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ __('Sortie Coffre') }}</span>
                                    @endif
                                    @if($flow->notes)
                                        <small class="text-muted" title="{{ $flow->notes }}">{{ \Illuminate\Support\Str::limit($flow->notes, 60) }}</small>
                                    @endif
                                </div>
                            </td>
                            <td class="text-nowrap">{{ $flow->date ? $flow->date->format('d/m/Y') : '' }}</td>
                            <td>{{ $flow->category->name ?? '-' }}</td>
                            <td>
                                @if($canEdit && !in_array($src, ['caisse_to_coffre', 'coffre_to_caisse', 'coffre_to_bank', 'coffre_in', 'coffre_out'], true))
                                    <select class="inline-mode-select" onchange="quickUpdatePaymentMode({{ $flow->id }}, this.value, this)">
                                        @foreach($paymentModes as $mode)
                                            <option value="{{ $mode }}" {{ ($flow->payment_mode ?: 'Espèces') === $mode ? 'selected' : '' }}>{{ $mode }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <span class="badge bg-light text-dark border">{{ $flow->payment_mode ?? 'Espèces' }}</span>
                                @endif
                            </td>
                            <td>
                                @if($flow->chassis_order_id && $flow->order && $flow->order->status === 'validated')
                                    <a href="{{ route('chassis-orders.invoice', $flow->chassis_order_id) }}" target="_blank" class="badge bg-warning-subtle text-dark border border-warning text-decoration-none">
                                        <i class="ti ti-file-invoice me-1"></i>{{ $flow->reference ?? $flow->order->order_number }}
                                    </a>
                                @else
                                    {{ $flow->reference ?? '-' }}
                                @endif
                            </td>
                            <td class="text-end fw-bold text-nowrap {{ $isInternal ? 'text-primary' : ($flow->type === 'recette' ? 'text-success' : 'text-danger') }}">
                                @if($isInternal)
                                    ⇄ {{ $fmt($flow->amount) }}
                                @else
                                    {{ $flow->type === 'recette' ? '+' : '-' }}{{ $fmt($flow->amount) }}
                                @endif
                            </td>
                            @if($canEdit)
                            <td class="text-center text-nowrap">
                                <button class="btn btn-sm btn-icon bg-info text-white" onclick="openFlowModal({{ $flow->id }})" title="{{ __('Éditer') }}">
                                    <i class="ti ti-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-icon bg-danger text-white" onclick="deleteFlow({{ $flow->id }})" title="{{ __('Supprimer') }}">
                                    <i class="ti ti-trash"></i>
                                </button>
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canEdit ? 7 : 6 }}" class="text-center text-muted py-4">
                                <i class="ti ti-inbox" style="font-size:2rem;"></i>
                                <div class="mt-2">{{ __('Aucune ligne trouvée') }}</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($canEdit)
<!-- Coffre / Caisse Operation Modal -->
<div class="modal fade" id="coffreModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #1e293b 0%, #334155 100%);">
                <h5 class="modal-title text-white fw-bold">
                    <i class="ti ti-lock me-2"></i>{{ __('Opération Caisse & Coffre-Fort') }}
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-2 rounded bg-success-subtle border border-success-subtle text-center">
                            <div class="small text-muted">{{ __('Solde Caisse Actuel') }}</div>
                            <div class="fw-bold text-success">{{ $fmt($treasury['caisse']) }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded bg-light border text-center">
                            <div class="small text-muted">{{ __('Solde Coffre Actuel') }}</div>
                            <div class="fw-bold text-dark">{{ $fmt($treasury['coffre']) }}</div>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">{{ __('Type d\'opération') }}</label>
                    <select class="form-select" id="coffreOperationType">
                        <option value="caisse_to_coffre">Caisse → Coffre ({{ __('Mise en coffre des espèces') }})</option>
                        <option value="coffre_to_caisse">Coffre → Caisse ({{ __('Alimentation de la caisse') }})</option>
                        <option value="coffre_to_bank">Coffre → Banque ({{ __('Versement espèces en banque') }})</option>
                        <option value="coffre_in">Entrée directe Coffre ({{ __('Apport / fonds externe') }})</option>
                        <option value="coffre_out">Sortie Coffre ({{ __('Retrait / dépense payée du coffre') }})</option>
                    </select>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">{{ __('Date') }}</label>
                        <input type="date" class="form-control" id="coffreDate" value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">{{ __('Montant') }} *</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="coffreAmount" min="0.01" step="0.01" placeholder="0.00">
                            <span class="input-group-text">MAD</span>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">{{ __('Libellé / Motif') }}</label>
                    <input type="text" class="form-control" id="coffreDesignation" placeholder="{{ __('Ex: Clôture caisse journée, versement Attijariwafa...') }}">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">{{ __('Référence (optionnel)') }}</label>
                    <input type="text" class="form-control" id="coffreReference" placeholder="{{ __('N° bordereau / reçu') }}">
                </div>

                <div class="mb-0">
                    <label class="form-label fw-semibold">{{ __('Notes') }}</label>
                    <textarea class="form-control" id="coffreNotes" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
                <button type="button" class="btn btn-dark fw-semibold" id="btnSaveCoffre" onclick="saveCoffreOperation()">
                    <i class="ti ti-check me-1"></i>{{ __('Enregistrer l\'opération') }}
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Flow Create/Edit Modal -->
<div class="modal fade" id="flowModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="flowModalTitle">{{ __('Nouvelle ligne') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="flowId">
                <div class="mb-3">
                    <label class="form-label">{{ __('Désignation') }}</label>
                    <input type="text" class="form-control" id="flowDesignation" placeholder="{{ __('Ex: Vidange huile, achat pièce...') }}">
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">{{ __('Date') }}</label>
                        <input type="date" class="form-control" id="flowDate" value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">{{ __('Catégorie') }}</label>
                        <select class="form-control" id="flowCategory">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" data-type="{{ $cat->type }}">{{ $cat->name }} ({{ $cat->type === 'recette' ? __('Recette') : __('Dépense') }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">{{ __('Mode de paiement') }}</label>
                        <select class="form-control" id="flowPaymentMode">
                            @foreach($paymentModes as $mode)
                                <option value="{{ $mode }}">{{ $mode }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">{{ __('Montant') }}</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="flowAmount" min="0" step="0.01" placeholder="0.00">
                            <span class="input-group-text">MAD</span>
                        </div>
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">{{ __('Référence') }}</label>
                        <input type="text" class="form-control" id="flowReference" placeholder="{{ __('Numéro / châssis / référence (optionnel)') }}">
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">{{ __('Notes') }}</label>
                        <textarea class="form-control" id="flowNotes" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
                <button type="button" class="btn btn-primary" onclick="saveFlow()">{{ __('Enregistrer') }}</button>
            </div>
        </div>
    </div>
</div>

<!-- Categories Modal -->
<div class="modal fade" id="categoriesModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Gestion des catégories') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 align-items-end mb-3">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Nom') }}</label>
                        <input type="text" class="form-control" id="newCatName" placeholder="{{ __('Nom de la catégorie') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('Type') }}</label>
                        <select class="form-control" id="newCatType">
                            <option value="recette">{{ __('Recette') }}</option>
                            <option value="depense">{{ __('Dépense') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-primary w-100" onclick="addCategory()">{{ __('Ajouter') }}</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Nom') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th class="text-center">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($categories as $cat)
                            <tr data-cat-id="{{ $cat->id }}">
                                <td><input type="text" class="form-control form-control-sm cat-name" value="{{ $cat->name }}"></td>
                                <td>
                                    <select class="form-control form-control-sm cat-type">
                                        <option value="recette" {{ $cat->type === 'recette' ? 'selected' : '' }}>{{ __('Recette') }}</option>
                                        <option value="depense" {{ $cat->type === 'depense' ? 'selected' : '' }}>{{ __('Dépense') }}</option>
                                    </select>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-icon bg-info text-white" onclick="updateCategory({{ $cat->id }})" title="{{ __('Enregistrer') }}"><i class="ti ti-device-floppy"></i></button>
                                    <button class="btn btn-sm btn-icon bg-danger text-white" onclick="deleteCategory({{ $cat->id }})" title="{{ __('Supprimer') }}"><i class="ti ti-trash"></i></button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('script-page')
<script>
const FLUX_ROUTES = {
    store: "{{ route('flux-financier.store') }}",
    syncOrders: "{{ route('flux-financier.sync-orders') }}",
    coffreOp: "{{ route('flux-financier.coffre-operation') }}",
    paymentMode: id => `{{ url('flux-financier') }}/${id}/payment-mode`,
    edit: id => `{{ url('flux-financier') }}/${id}/edit`,
    update: id => `{{ url('flux-financier') }}/${id}`,
    destroy: id => `{{ url('flux-financier') }}/${id}`,
    catStore: "{{ route('flux-financier.categories.store') }}",
    catUpdate: id => `{{ url('flux-financier/categories') }}/${id}`,
    catDestroy: id => `{{ url('flux-financier/categories') }}/${id}`,
};
const CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

function fluxToast(message, type = 'success') {
    const div = document.createElement('div');
    div.className = `alert alert-${type} position-fixed shadow`;
    div.style.cssText = 'top:20px;right:20px;z-index:99999;min-width:280px;max-width:440px;';
    div.textContent = message;
    document.body.appendChild(div);
    setTimeout(() => div.remove(), 3500);
}

function syncOrdersNow() {
    const btn = document.getElementById('btnSyncOrders');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Synchronisation...';
    }
    fetch(FLUX_ROUTES.syncOrders, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            fluxToast(data.message, 'success');
            setTimeout(() => location.reload(), 900);
        } else {
            fluxToast(data.message || '{{ __("Erreur") }}', 'danger');
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="ti ti-refresh me-1"></i>Synchroniser Commandes'; }
        }
    })
    .catch(() => {
        fluxToast('{{ __("Erreur réseau") }}', 'danger');
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="ti ti-refresh me-1"></i>Synchroniser Commandes'; }
    });
}

function openCoffreModal() {
    document.getElementById('coffreAmount').value = '';
    document.getElementById('coffreDesignation').value = '';
    document.getElementById('coffreReference').value = '';
    document.getElementById('coffreNotes').value = '';
    document.getElementById('coffreDate').value = '{{ date("Y-m-d") }}';
    new bootstrap.Modal(document.getElementById('coffreModal')).show();
}

function saveCoffreOperation() {
    const amount = parseFloat(document.getElementById('coffreAmount').value);
    if (!amount || amount <= 0) {
        fluxToast('{{ __("Veuillez saisir un montant valide supérieur à 0.") }}', 'danger');
        return;
    }
    const btn = document.getElementById('btnSaveCoffre');
    btn.disabled = true;

    fetch(FLUX_ROUTES.coffreOp, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({
            operation:   document.getElementById('coffreOperationType').value,
            date:        document.getElementById('coffreDate').value,
            amount:      amount,
            designation: document.getElementById('coffreDesignation').value,
            reference:   document.getElementById('coffreReference').value,
            notes:       document.getElementById('coffreNotes').value,
        }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            fluxToast(data.message, 'success');
            setTimeout(() => location.reload(), 650);
        } else {
            btn.disabled = false;
            fluxToast(data.message || '{{ __("Erreur") }}', 'danger');
        }
    })
    .catch(() => {
        btn.disabled = false;
        fluxToast('{{ __("Erreur réseau") }}', 'danger');
    });
}

function quickUpdatePaymentMode(id, mode, selectEl) {
    selectEl.disabled = true;
    fetch(FLUX_ROUTES.paymentMode(id), {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ payment_mode: mode }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            fluxToast(data.message + ' — Mise à jour des soldes...', 'success');
            setTimeout(() => location.reload(), 650);
        } else {
            selectEl.disabled = false;
            fluxToast(data.message || '{{ __("Erreur") }}', 'danger');
        }
    })
    .catch(() => {
        selectEl.disabled = false;
        fluxToast('{{ __("Erreur réseau") }}', 'danger');
    });
}

function openFlowModal(id) {
    document.getElementById('flowId').value = id || '';
    document.getElementById('flowModalTitle').textContent = id ? '{{ __("Éditer la ligne") }}' : '{{ __("Nouvelle ligne") }}';
    if (!id) {
        document.getElementById('flowDesignation').value = '';
        document.getElementById('flowDate').value = '{{ date("Y-m-d") }}';
        document.getElementById('flowAmount').value = '';
        document.getElementById('flowReference').value = '';
        document.getElementById('flowNotes').value = '';
        document.getElementById('flowPaymentMode').value = 'Espèces';
        new bootstrap.Modal(document.getElementById('flowModal')).show();
        return;
    }
    fetch(FLUX_ROUTES.edit(id), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(data => {
            const f = data.flow;
            document.getElementById('flowDesignation').value = f.designation || '';
            document.getElementById('flowDate').value = f.date ? f.date.substring(0, 10) : '';
            document.getElementById('flowCategory').value = f.flow_category_id || '';
            document.getElementById('flowPaymentMode').value = f.payment_mode || 'Espèces';
            document.getElementById('flowAmount').value = f.amount || '';
            document.getElementById('flowReference').value = f.reference || '';
            document.getElementById('flowNotes').value = f.notes || '';
            new bootstrap.Modal(document.getElementById('flowModal')).show();
        });
}

function saveFlow() {
    const id = document.getElementById('flowId').value;
    const payload = {
        date: document.getElementById('flowDate').value,
        designation: document.getElementById('flowDesignation').value,
        flow_category_id: document.getElementById('flowCategory').value,
        payment_mode: document.getElementById('flowPaymentMode').value,
        amount: document.getElementById('flowAmount').value,
        reference: document.getElementById('flowReference').value,
        notes: document.getElementById('flowNotes').value,
    };
    const url = id ? FLUX_ROUTES.update(id) : FLUX_ROUTES.store;
    const method = id ? 'PUT' : 'POST';

    fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify(payload),
    })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                fluxToast(data.message);
                setTimeout(() => location.reload(), 600);
            } else {
                fluxToast(data.message || '{{ __("Erreur") }}', 'danger');
            }
        })
        .catch(() => fluxToast('{{ __("Erreur réseau") }}', 'danger'));
}

function deleteFlow(id) {
    if (!confirm('{{ __("Supprimer cette ligne ?") }}')) return;
    fetch(FLUX_ROUTES.destroy(id), {
        method: 'DELETE',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
    })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                fluxToast(data.message);
                setTimeout(() => location.reload(), 500);
            } else {
                fluxToast(data.message || '{{ __("Erreur") }}', 'danger');
            }
        });
}

function addCategory() {
    const name = document.getElementById('newCatName').value.trim();
    const type = document.getElementById('newCatType').value;
    if (!name) { fluxToast('{{ __("Le nom est requis") }}', 'danger'); return; }
    fetch(FLUX_ROUTES.catStore, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ name, type }),
    })
        .then(r => r.json())
        .then(data => {
            if (data.success) { fluxToast(data.message); setTimeout(() => location.reload(), 500); }
            else fluxToast(data.message || '{{ __("Erreur") }}', 'danger');
        });
}

function updateCategory(id) {
    const row = document.querySelector(`tr[data-cat-id="${id}"]`);
    const name = row.querySelector('.cat-name').value.trim();
    const type = row.querySelector('.cat-type').value;
    fetch(FLUX_ROUTES.catUpdate(id), {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ name, type }),
    })
        .then(r => r.json())
        .then(data => {
            if (data.success) { fluxToast(data.message); }
            else fluxToast(data.message || '{{ __("Erreur") }}', 'danger');
        });
}

function deleteCategory(id) {
    if (!confirm('{{ __("Supprimer cette catégorie ?") }}')) return;
    fetch(FLUX_ROUTES.catDestroy(id), {
        method: 'DELETE',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
    })
        .then(r => r.json())
        .then(data => {
            if (data.success) { fluxToast(data.message); setTimeout(() => location.reload(), 500); }
            else fluxToast(data.message || '{{ __("Erreur") }}', 'danger');
        });
}

function exportFlows() {
    const rows = [['Designation', 'Date', 'Categorie', 'Mode de paiement', 'Reference', 'Montant']];
    document.querySelectorAll('#flowsTable tbody tr').forEach(tr => {
        const cells = tr.querySelectorAll('td');
        if (cells.length < 6) return;
        const modeSel = cells[3].querySelector('select');
        const modeVal = modeSel ? modeSel.value : cells[3].innerText.trim();
        rows.push([
            cells[0].innerText.replace(/\s+/g, ' ').trim(),
            cells[1].innerText.trim(),
            cells[2].innerText.trim(),
            modeVal,
            cells[4].innerText.trim(),
            cells[5].innerText.trim(),
        ]);
    });
    const csv = rows.map(r => r.map(c => `"${String(c).replace(/"/g, '""')}"`).join(',')).join('\n');
    const blob = new Blob(["\uFEFF" + csv], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'flux-financier-' + new Date().toISOString().slice(0, 10) + '.csv';
    a.click();
}
</script>
@endpush
