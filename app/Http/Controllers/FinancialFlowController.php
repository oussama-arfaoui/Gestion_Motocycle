<?php

namespace App\Http\Controllers;

use App\Models\ChassisOrder;
use App\Models\FinancialFlow;
use App\Models\FlowCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FinancialFlowController extends Controller
{
    /**
     * Modes de paiement disponibles.
     */
    public static function paymentModes(): array
    {
        return ['Espèces', 'Virement', 'Chèque', 'Carte bancaire', 'Crédit'];
    }

    /**
     * Sources representing internal treasury transfers (excluded from global recettes/dépenses totals).
     */
    public static function internalTransferSources(): array
    {
        return ['caisse_to_coffre', 'coffre_to_caisse', 'coffre_to_bank'];
    }

    /**
     * All sources tied to Caisse / Coffre operations.
     */
    public static function coffreSources(): array
    {
        return ['caisse_to_coffre', 'coffre_to_caisse', 'coffre_to_bank', 'coffre_in', 'coffre_out'];
    }

    private function canManage(): bool
    {
        $user = Auth::user();
        return $user && ($user->type === 'Owner' || $user->can('Manage Flux') || $user->can('Show Flux'));
    }

    private function canEdit(): bool
    {
        $user = Auth::user();
        return $user && ($user->type === 'Owner' || $user->can('Create Flux') || $user->can('Edit Flux'));
    }

    /**
     * Ensure standard categories exist for synced sales, avoirs, and coffre operations.
     */
    public static function ensureCategory(string $name, string $type): FlowCategory
    {
        $existing = FlowCategory::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($name))])->first();
        if ($existing) {
            return $existing;
        }
        return FlowCategory::create([
            'name'      => $name,
            'type'      => $type,
            'is_active' => true,
        ]);
    }

    /**
     * Synchronize a single ChassisOrder into financial_flows.
     *  - Normal validated order -> source='sale', type='recette' (preserves manually chosen payment_mode)
     *  - Facture d'Avoir (AV/NAV or return_type='avoir') -> source='avoir', type='depense'
     *  - Rejected / simple return_stock / pending -> removes any stale auto-synced sale flow
     */
    public static function syncSingleOrder(ChassisOrder $order, ?string $preferredPaymentMode = null): string
    {
        $order->loadMissing('items');
        $isAvoir = $order->is_avoir;
        $chassisList = $order->items->pluck('chassis_number')->filter()->implode(', ');
        $clientLabel = trim((string) ($order->customer_name ?? 'Client'));
        $amount      = max(0, (float) ($order->total_price ?? 0));
        $flowDate    = $order->created_at ? $order->created_at->toDateString() : now()->toDateString();

        // Case 1: Facture d'Avoir (either converted via return modal OR existing AV/NAV invoice)
        if ($isAvoir) {
            // Remove any previous sale flow for this order if it existed
            FinancialFlow::where('chassis_order_id', $order->id)
                ->where('source', 'sale')
                ->delete();

            // Skip pending unvalidated legacy avoirs only? No: track all validated or returned avoirs!
            if ($order->status === 'pending' && !$order->is_returned_to_stock) {
                return 'skipped_pending_avoir';
            }

            $cat = self::ensureCategory("Facture d'Avoir / Remboursement", 'depense');
            $ref = $order->display_credit_note_number ?: $order->order_number;
            $desig = trim("Avoir {$ref} — {$clientLabel}" . ($chassisList !== '' ? " ({$chassisList})" : ''));
            $desig = mb_substr($desig, 0, 190);

            $existing = FinancialFlow::where('chassis_order_id', $order->id)
                ->where('source', 'avoir')
                ->first();

            $payload = [
                'date'             => $order->returned_at ? $order->returned_at->toDateString() : $flowDate,
                'designation'      => $desig,
                'flow_category_id' => $cat->id,
                'type'             => 'depense',
                'payment_mode'     => $preferredPaymentMode ?: ($existing->payment_mode ?? 'Espèces'),
                'amount'           => $amount,
                'reference'        => $ref,
                'source'           => 'avoir',
                'chassis_order_id' => $order->id,
                'sale_price'       => -$amount,
                'store_id'         => $order->store_id,
                'user_id'          => Auth::id() ?? $order->user_id,
                'notes'            => $order->display_return_justification ?: ($existing->notes ?? $order->notes),
            ];

            if ($existing) {
                $existing->update($payload);
                return 'updated_avoir';
            }
            FinancialFlow::create($payload);
            return 'created_avoir';
        }

        // Case 2: Normal Validated Sale -> Sync as Recette
        if ($order->status === 'validated') {
            $cat = self::ensureCategory('Vente Moto', 'recette');
            $desig = trim("Vente {$order->order_number} — {$clientLabel}" . ($chassisList !== '' ? " ({$chassisList})" : ''));
            $desig = mb_substr($desig, 0, 190);

            $existing = FinancialFlow::where('chassis_order_id', $order->id)
                ->where('source', 'sale')
                ->first();

            $payload = [
                'date'             => $flowDate,
                'designation'      => $desig,
                'flow_category_id' => $cat->id,
                'type'             => 'recette',
                'payment_mode'     => $preferredPaymentMode ?: ($existing->payment_mode ?? 'Espèces'),
                'amount'           => $amount,
                'reference'        => $order->order_number,
                'source'           => 'sale',
                'chassis_order_id' => $order->id,
                'sale_price'       => $amount,
                'store_id'         => $order->store_id,
                'user_id'          => Auth::id() ?? $order->user_id,
                'notes'            => $existing ? $existing->notes : $order->notes,
            ];

            if ($existing) {
                $existing->update($payload);
                return 'updated_sale';
            }
            FinancialFlow::create($payload);
            return 'created_sale';
        }

        // Case 3: Rejected / simple return_stock / pending -> remove auto-synced sale flows
        $deleted = FinancialFlow::where('chassis_order_id', $order->id)
            ->whereIn('source', ['sale', 'avoir'])
            ->delete();

        return $deleted > 0 ? 'removed' : 'unchanged';
    }

    /**
     * Compute real-time Caisse, Coffre, Banque, and Crédit balances across all store flows.
     */
    private function computeTreasury($allFlows): array
    {
        $caisse = 0.0;
        $coffre = 0.0;
        $banque = 0.0;
        $credit = 0.0;

        $bankModes = ['Virement', 'Chèque', 'Carte bancaire'];

        foreach ($allFlows as $f) {
            $amt = (float) $f->amount;
            $src = (string) ($f->source ?? 'manual');
            $mode = trim((string) ($f->payment_mode ?? 'Espèces'));

            if ($src === 'caisse_to_coffre') {
                $caisse -= $amt;
                $coffre += $amt;
                continue;
            }
            if ($src === 'coffre_to_caisse') {
                $coffre -= $amt;
                $caisse += $amt;
                continue;
            }
            if ($src === 'coffre_to_bank') {
                $coffre -= $amt;
                $banque += $amt;
                continue;
            }
            if ($src === 'coffre_in') {
                $coffre += $amt;
                continue;
            }
            if ($src === 'coffre_out') {
                $coffre -= $amt;
                continue;
            }

            // Standard recette / depense routed by payment_mode
            $signed = ($f->type === 'recette') ? $amt : -$amt;
            if (in_array($mode, $bankModes, true)) {
                $banque += $signed;
            } elseif ($mode === 'Crédit') {
                $credit += $signed;
            } else {
                // Espèces (or unspecified default cash)
                $caisse += $signed;
            }
        }

        return [
            'caisse'     => round($caisse, 2),
            'coffre'     => round($coffre, 2),
            'banque'     => round($banque, 2),
            'credit'     => round($credit, 2),
            'total_cash' => round($caisse + $coffre + $banque, 2),
        ];
    }

    public function index(Request $request)
    {
        if (!$this->canManage()) {
            return redirect()->route('profile')->with('error', __('Permission denied.'));
        }

        $storeId = Auth::user()->current_store;

        $baseQuery = FinancialFlow::with(['category', 'order'])
            ->where(function ($q) use ($storeId) {
                $q->where('store_id', $storeId)->orWhereNull('store_id');
            });

        // Compute global real-time Caisse / Coffre / Banque balances across all flows (unfiltered by search)
        $allStoreFlows = (clone $baseQuery)->get();
        $treasury = $this->computeTreasury($allStoreFlows);

        // Apply active filters for the table & filtered synthesis
        $query = clone $baseQuery;

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }
        if ($request->filled('category_id')) {
            $query->where('flow_category_id', $request->category_id);
        }
        if ($request->filled('payment_mode')) {
            $query->where('payment_mode', $request->payment_mode);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('source_tab')) {
            $tab = $request->source_tab;
            if ($tab === 'sale') {
                $query->where('source', 'sale');
            } elseif ($tab === 'avoir') {
                $query->where('source', 'avoir');
            } elseif ($tab === 'coffre') {
                $query->whereIn('source', self::coffreSources());
            } elseif ($tab === 'manual') {
                $query->where('source', 'manual');
            }
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('designation', 'like', "%{$s}%")
                  ->orWhere('reference', 'like', "%{$s}%")
                  ->orWhere('notes', 'like', "%{$s}%");
            });
        }

        $flows = $query->orderBy('date', 'desc')->orderBy('id', 'desc')->get();

        // Filtered summary (excluding internal Caisse<->Coffre<->Banque transfers from Recettes/Dépenses)
        $internalSources = self::internalTransferSources();
        $realFlows       = $flows->reject(fn($f) => in_array($f->source, $internalSources, true));

        $totalRecette = (float) $realFlows->where('type', 'recette')->sum('amount');
        $totalDepense = (float) $realFlows->where('type', 'depense')->sum('amount');
        $totalAvoir   = (float) $flows->where('source', 'avoir')->sum('amount');
        $solde        = $totalRecette - $totalDepense;

        $saleFlows    = $flows->where('source', 'sale');
        $capital      = (float) $saleFlows->sum('purchase_price');
        $chiffre      = (float) $saleFlows->sum('amount') - $totalAvoir;
        $benefice     = $chiffre - $capital;

        // Count how many validated/avoir orders in chassis_orders are not yet synced to financial_flows
        $syncedOrderIds = $allStoreFlows->whereNotNull('chassis_order_id')
            ->whereIn('source', ['sale', 'avoir'])
            ->pluck('chassis_order_id')
            ->unique()
            ->all();

        $hasReturnTypeCol = \Illuminate\Support\Facades\Schema::hasColumn('chassis_orders', 'return_type');

        $unsyncedOrdersCount = ChassisOrder::where('store_id', $storeId)
            ->where(function ($q) use ($hasReturnTypeCol) {
                $q->where('status', 'validated')
                  ->orWhere('order_number', 'like', 'AV%')
                  ->orWhere('order_number', 'like', 'NAV%')
                  ->orWhere('notes', 'like', '%[AVOIR:%');
                if ($hasReturnTypeCol) {
                    $q->orWhere('return_type', 'avoir');
                }
            })
            ->when(!empty($syncedOrderIds), fn($q) => $q->whereNotIn('id', $syncedOrderIds))
            ->count();

        $tabCounts = [
            'all'    => $allStoreFlows->count(),
            'sale'   => $allStoreFlows->where('source', 'sale')->count(),
            'avoir'  => $allStoreFlows->where('source', 'avoir')->count(),
            'coffre' => $allStoreFlows->whereIn('source', self::coffreSources())->count(),
            'manual' => $allStoreFlows->where('source', 'manual')->count(),
        ];

        $summary = [
            'total_recette' => $totalRecette,
            'total_depense' => $totalDepense,
            'total_avoir'   => $totalAvoir,
            'solde'         => $solde,
            'capital'       => $capital,
            'chiffre'       => $chiffre,
            'benefice'      => $benefice,
            'count'         => $flows->count(),
        ];

        $categories   = FlowCategory::orderBy('type')->orderBy('name')->get();
        $paymentModes = self::paymentModes();
        $canEdit      = $this->canEdit();

        return view('flux_financier.index', compact(
            'flows',
            'summary',
            'treasury',
            'tabCounts',
            'unsyncedOrdersCount',
            'categories',
            'paymentModes',
            'canEdit'
        ));
    }

    /**
     * Bulk synchronize all validated orders & Factures d'Avoir from /chassis-orders into /flux-financier.
     */
    public function syncOrders(Request $request)
    {
        if (!$this->canEdit()) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $storeId = Auth::user()->current_store;

        $orders = ChassisOrder::with('items')
            ->where('store_id', $storeId)
            ->get();

        $createdSales  = 0;
        $updatedSales  = 0;
        $createdAvoirs = 0;
        $updatedAvoirs = 0;
        $removed       = 0;

        DB::beginTransaction();
        try {
            foreach ($orders as $order) {
                $res = self::syncSingleOrder($order);
                if ($res === 'created_sale') $createdSales++;
                elseif ($res === 'updated_sale') $updatedSales++;
                elseif ($res === 'created_avoir') $createdAvoirs++;
                elseif ($res === 'updated_avoir') $updatedAvoirs++;
                elseif ($res === 'removed') $removed++;
            }
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => __(
                    'Synchronisation terminée : :cs vente(s) ajoutée(s), :us mise(s) à jour, :ca avoir(s) ajouté(s), :ua mis à jour.',
                    [
                        'cs' => $createdSales,
                        'us' => $updatedSales,
                        'ca' => $createdAvoirs,
                        'ua' => $updatedAvoirs,
                    ]
                ),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => __('Erreur de synchronisation : ') . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Record a Caisse / Coffre treasury movement.
     */
    public function coffreOperation(Request $request)
    {
        if (!$this->canEdit()) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $data = $request->validate([
            'operation'   => 'required|in:caisse_to_coffre,coffre_to_caisse,coffre_to_bank,coffre_in,coffre_out',
            'date'        => 'required|date',
            'amount'      => 'required|numeric|min:0.01',
            'designation' => 'nullable|string|max:191',
            'reference'   => 'nullable|string|max:191',
            'notes'       => 'nullable|string|max:1000',
        ]);

        $opMap = [
            'caisse_to_coffre' => [
                'cat'   => 'Transfert Caisse → Coffre',
                'type'  => 'depense',
                'mode'  => 'Espèces',
                'label' => 'Mise en coffre (Caisse → Coffre)',
            ],
            'coffre_to_caisse' => [
                'cat'   => 'Alimentation Caisse (Coffre → Caisse)',
                'type'  => 'recette',
                'mode'  => 'Espèces',
                'label' => 'Alimentation caisse (Coffre → Caisse)',
            ],
            'coffre_to_bank' => [
                'cat'   => 'Versement Banque (Coffre → Banque)',
                'type'  => 'depense',
                'mode'  => 'Virement',
                'label' => 'Versement banque depuis coffre',
            ],
            'coffre_in' => [
                'cat'   => 'Entrée Coffre (Apport)',
                'type'  => 'recette',
                'mode'  => 'Espèces',
                'label' => 'Apport / Entrée directe Coffre',
            ],
            'coffre_out' => [
                'cat'   => 'Sortie Coffre (Retrait / Dépense)',
                'type'  => 'depense',
                'mode'  => 'Espèces',
                'label' => 'Sortie / Retrait Coffre',
            ],
        ];

        $meta = $opMap[$data['operation']];
        $cat  = self::ensureCategory($meta['cat'], $meta['type']);
        $desig = trim((string) ($data['designation'] ?? '')) !== ''
            ? trim($data['designation'])
            : $meta['label'];

        FinancialFlow::create([
            'date'             => $data['date'],
            'designation'      => $desig,
            'flow_category_id' => $cat->id,
            'type'             => $meta['type'],
            'payment_mode'     => $meta['mode'],
            'amount'           => $data['amount'],
            'reference'        => $data['reference'] ?? null,
            'source'           => $data['operation'],
            'store_id'         => Auth::user()->current_store ?? null,
            'user_id'          => Auth::id(),
            'notes'            => $data['notes'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => __('Opération Caisse / Coffre enregistrée avec succès.'),
        ]);
    }

    /**
     * Quick inline update of payment_mode (e.g. Espèces -> Virement) directly from the table.
     */
    public function updatePaymentMode(Request $request, $id)
    {
        if (!$this->canEdit()) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $request->validate([
            'payment_mode' => 'required|string|max:50',
        ]);

        $flow = FinancialFlow::findOrFail($id);
        $flow->payment_mode = $request->payment_mode;
        $flow->save();

        return response()->json([
            'success' => true,
            'message' => __('Mode de paiement mis à jour (:mode).', ['mode' => $flow->payment_mode]),
        ]);
    }

    public function store(Request $request)
    {
        if (!$this->canEdit()) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $data = $request->validate([
            'date'             => 'required|date',
            'designation'      => 'required|string|max:191',
            'flow_category_id' => 'required|exists:flow_categories,id',
            'payment_mode'     => 'nullable|string|max:50',
            'amount'           => 'required|numeric|min:0',
            'reference'        => 'nullable|string|max:191',
            'notes'            => 'nullable|string',
        ]);

        $category = FlowCategory::find($data['flow_category_id']);

        FinancialFlow::create([
            'date'             => $data['date'],
            'designation'      => $data['designation'],
            'flow_category_id' => $data['flow_category_id'],
            'type'             => $category ? $category->type : 'recette',
            'payment_mode'     => $data['payment_mode'] ?: 'Espèces',
            'amount'           => $data['amount'],
            'reference'        => $data['reference'] ?? null,
            'source'           => 'manual',
            'store_id'         => Auth::user()->current_store ?? null,
            'user_id'          => Auth::id(),
            'notes'            => $data['notes'] ?? null,
        ]);

        return response()->json(['success' => true, 'message' => __('Ligne ajoutée avec succès.')]);
    }

    public function edit($id)
    {
        if (!$this->canManage()) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }
        $flow = FinancialFlow::findOrFail($id);
        return response()->json(['flow' => $flow]);
    }

    public function update(Request $request, $id)
    {
        if (!$this->canEdit()) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $flow = FinancialFlow::findOrFail($id);

        $data = $request->validate([
            'date'             => 'required|date',
            'designation'      => 'required|string|max:191',
            'flow_category_id' => 'required|exists:flow_categories,id',
            'payment_mode'     => 'nullable|string|max:50',
            'amount'           => 'required|numeric|min:0',
            'reference'        => 'nullable|string|max:191',
            'notes'            => 'nullable|string',
        ]);

        $category = FlowCategory::find($data['flow_category_id']);

        $flow->update([
            'date'             => $data['date'],
            'designation'      => $data['designation'],
            'flow_category_id' => $data['flow_category_id'],
            'type'             => $category ? $category->type : $flow->type,
            'payment_mode'     => $data['payment_mode'] ?: 'Espèces',
            'amount'           => $data['amount'],
            'reference'        => $data['reference'] ?? null,
            'notes'            => $data['notes'] ?? null,
        ]);

        return response()->json(['success' => true, 'message' => __('Ligne mise à jour avec succès.')]);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        if (!$user || ($user->type !== 'Owner' && !$user->can('Delete Flux'))) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $flow = FinancialFlow::findOrFail($id);
        $flow->delete();

        return response()->json(['success' => true, 'message' => __('Ligne supprimée avec succès.')]);
    }

    // ---------- Gestion des catégories (admin) ----------

    public function storeCategory(Request $request)
    {
        if (!$this->canEdit()) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $data = $request->validate([
            'name' => 'required|string|max:191',
            'type' => 'required|in:recette,depense',
        ]);

        $category = FlowCategory::create([
            'name'      => $data['name'],
            'type'      => $data['type'],
            'is_active' => true,
        ]);

        return response()->json(['success' => true, 'message' => __('Catégorie ajoutée.'), 'category' => $category]);
    }

    public function updateCategory(Request $request, $id)
    {
        if (!$this->canEdit()) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $category = FlowCategory::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'type' => 'required|in:recette,depense',
        ]);

        $category->update($data);

        FinancialFlow::where('flow_category_id', $category->id)->update(['type' => $category->type]);

        return response()->json(['success' => true, 'message' => __('Catégorie mise à jour.')]);
    }

    public function destroyCategory($id)
    {
        $user = Auth::user();
        if (!$user || ($user->type !== 'Owner' && !$user->can('Delete Flux'))) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $category = FlowCategory::findOrFail($id);
        if ($category->flows()->exists()) {
            return response()->json(['success' => false, 'message' => __('Impossible de supprimer : des lignes utilisent cette catégorie.')], 422);
        }
        $category->delete();

        return response()->json(['success' => true, 'message' => __('Catégorie supprimée.')]);
    }
}
