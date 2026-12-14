<?php

namespace App\Http\Controllers;

use App\Models\ChassisOrder;
use App\Models\ChassisOrderItem;
use App\Models\ChassisNumber;
use App\Models\ProductVariant;
use App\Models\Utility;
use App\Exports\ChassisOrdersTemplateExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Barryvdh\DomPDF\Facade\Pdf;

class ChassisOrderController extends Controller
{
    public function index()
    {
        if (Auth::user()->type !== 'Owner'
            && !Auth::user()->can('Manage Orders')
            && !Auth::user()->can('Show Orders')
            && !Auth::user()->can('Edit Orders')
            && !Auth::user()->can('Delete Orders')
            && !Auth::user()->can('Validate Orders')
        ) {
            return redirect()->route('profile')->with('error', __('Permission denied.'));
        }
        $storeId = Auth::user()->current_store;

        $orders = ChassisOrder::with(['items.variant.category.brand', 'items.variant.category.parent.brand'])
            ->where('store_id', $storeId)
            ->orderBy('order_number', 'desc')
            ->get();

        // Known brand names sorted longest-first for clean Marque → Modèle → Famille display on imported rows
        $knownBrands = \App\Models\Brand::pluck('name')->filter()->sortByDesc(fn($n) => mb_strlen($n))->values()->all();

        $avoirOrders  = $orders->filter(fn($o) => $o->is_avoir);
        $normalOrders = $orders->filter(fn($o) => !$o->is_avoir);

        // Count how many orders reference each chassis number (highlights multi-event history like Avoir -> Resale)
        $chassisOccurrenceMap = [];
        foreach ($orders as $ord) {
            foreach ($ord->items as $it) {
                $normCh = mb_strtolower(preg_replace('/[\x{00A0}\s]+/u', '', trim((string) ($it->chassis_number ?? ''))));
                if ($normCh !== '') {
                    $chassisOccurrenceMap[$normCh] = ($chassisOccurrenceMap[$normCh] ?? 0) + 1;
                }
            }
        }

        $stats = [
            'total'     => $orders->count(),
            'normal'    => $normalOrders->count(),
            'avoir'     => $avoirOrders->count(),
            'pending'   => $normalOrders->where('status', 'pending')->count(),
            'validated' => $normalOrders->where('status', 'validated')->count(),
            'rejected'  => $normalOrders->where('status', 'rejected')->count(),
        ];

        $lastOrderNumber = $orders->first() ? $orders->first()->order_number : null;

        // Map any active CustomerDebt remaining balance to its matching order (1 query, zero N+1)
        $orderDebtMap = [];
        $storeDebts = \App\Models\CustomerDebt::where('store_id', $storeId)
            ->where('remaining_amount', '>', 0)
            ->get();
        if ($storeDebts->isNotEmpty()) {
            foreach ($orders as $ord) {
                $ordNum = trim((string) ($ord->order_number ?? ''));
                if ($ordNum === '') continue;
                foreach ($storeDebts as $d) {
                    if (!empty($d->order_info) && stripos((string) $d->order_info, $ordNum) !== false) {
                        $orderDebtMap[$ord->id] = ($orderDebtMap[$ord->id] ?? 0) + (float) $d->remaining_amount;
                    }
                }
            }
        }

        return view('chassis_orders.index', compact('orders', 'stats', 'lastOrderNumber', 'knownBrands', 'chassisOccurrenceMap', 'orderDebtMap'));
    }

    private function findLinkedCustomerDebt(ChassisOrder $order): ?\App\Models\CustomerDebt
    {
        try {
            $ordNum = trim((string) ($order->order_number ?? ''));
            if ($ordNum === '') {
                return null;
            }
            return \App\Models\CustomerDebt::where('store_id', $order->store_id)
                ->where('order_info', 'like', '%' . $ordNum . '%')
                ->orderBy('id', 'desc')
                ->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function show($id)
    {
        try {
            $order = ChassisOrder::with('items')->find($id);
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => __('Commande introuvable.'),
                ], 404);
            }

            // Exclude potentially large base64 signature blobs from View/Edit JSON payload
            $order->makeHidden(['signature']);
            $debt = $this->findLinkedCustomerDebt($order);

            return response()->json([
                'success' => true,
                'order'   => $order,
                'debt'    => $debt,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => __('Erreur lors du chargement de la commande : ') . $e->getMessage(),
            ], 500, [], JSON_INVALID_UTF8_SUBSTITUTE);
        }
    }

    /**
     * Full chronological traceability timeline for a given chassis number:
     * Stock (/brands) status + all Orders / Factures d'Avoir / Retours + linked /flux-financier entries.
     */
    public function chassisHistory(Request $request)
    {
        $rawChassis = trim((string) $request->query('chassis', ''));
        $cleanCh = preg_replace('/[\x{00A0}\s]+/u', '', $rawChassis);
        if ($cleanCh === '') {
            return response()->json(['success' => false, 'message' => __('Numéro de châssis requis.')], 422);
        }

        $normLower = mb_strtolower($cleanCh);
        $knownBrands = \App\Models\Brand::pluck('name')->filter()->sortByDesc(fn($n) => mb_strlen($n))->values()->all();

        // 1. Current /brands stock status
        $stockRec = ChassisNumber::with(['variant.category.brand', 'variant.category.parent.brand'])
            ->whereRaw('LOWER(REPLACE(TRIM(chassis_number), " ", "")) = ?', [$normLower])
            ->first();

        $stockInfo = null;
        if ($stockRec) {
            $var = $stockRec->variant;
            $cat = $var ? $var->category : null;
            $parentCat = $cat ? $cat->parent : null;
            $br  = ($cat && $cat->brand) ? $cat->brand : ($parentCat ? $parentCat->brand : null);
            $stockInfo = [
                'in_stock' => true,
                'location' => $stockRec->location ?? 'DEPOT',
                'date'     => $stockRec->date ? Carbon::parse($stockRec->date)->format('d/m/Y') : null,
                'path'     => implode(' → ', array_filter([
                    $br ? $br->name : null,
                    $parentCat ? $parentCat->name : ($cat ? $cat->name : null),
                    $var ? $var->name : null,
                ])),
            ];
        } else {
            $stockInfo = ['in_stock' => false];
        }

        // 2. All orders/avoirs mentioning this chassis (chronological)
        $matchingItems = ChassisOrderItem::with(['order', 'variant.category.brand', 'variant.category.parent.brand'])
            ->whereRaw('LOWER(REPLACE(TRIM(chassis_number), " ", "")) = ?', [$normLower])
            ->get();

        $orderIds = [];
        $events = [];
        foreach ($matchingItems as $it) {
            $ord = $it->order;
            if (!$ord) continue;
            $orderIds[] = $ord->id;
            $h = $it->resolveHierarchy($knownBrands);
            $vehiclePath = implode(' → ', array_filter([$h['brand'], $h['model'], $h['family']]));

            $eventType = 'sale';
            if ($ord->is_avoir) {
                $eventType = 'avoir';
            } elseif ($ord->is_returned_to_stock) {
                $eventType = 'return_stock';
            } elseif ($ord->status === 'rejected') {
                $eventType = 'rejected';
            }

            $events[] = [
                'order_id'            => $ord->id,
                'order_number'        => $ord->order_number,
                'credit_note_number'  => $ord->display_credit_note_number,
                'event_type'          => $eventType,
                'status'              => $ord->status,
                'customer_name'       => $ord->customer_name ?: '—',
                'doc_type'            => $ord->doc_type,
                'doc_number'          => $ord->doc_number,
                'price'               => (float) ($it->price ?? $ord->total_price ?? 0),
                'total_price'         => (float) ($ord->total_price ?? 0),
                'vehicle_path'        => $vehiclePath,
                'date'                => $ord->created_at ? $ord->created_at->format('d/m/Y H:i') : '—',
                'sort_ts'             => $ord->created_at ? $ord->created_at->timestamp : 0,
                'justification'       => $ord->display_return_justification,
                'notes'               => $ord->notes,
                'invoice_url'         => $ord->status === 'validated' ? route('chassis-orders.invoice', $ord->id) : null,
                'simple_invoice_url'  => $ord->status === 'validated' ? route('chassis-orders.invoice', $ord->id) . '?simple=1' : null,
            ];
        }

        usort($events, fn($a, $b) => $a['sort_ts'] <=> $b['sort_ts'] ?: ($a['order_id'] <=> $b['order_id']));

        // 3. Linked /flux-financier entries
        $flows = \App\Models\FinancialFlow::with('category')
            ->where(function ($q) use ($orderIds, $cleanCh) {
                if (!empty($orderIds)) {
                    $q->whereIn('chassis_order_id', array_unique($orderIds));
                }
                $q->orWhere('designation', 'like', '%' . $cleanCh . '%')
                  ->orWhere('reference', 'like', '%' . $cleanCh . '%');
            })
            ->orderBy('date', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn($f) => [
                'id'           => $f->id,
                'date'         => $f->date ? $f->date->format('d/m/Y') : '—',
                'designation'  => $f->designation,
                'category'     => $f->category ? $f->category->name : '—',
                'type'         => $f->type,
                'source'       => $f->source,
                'payment_mode' => $f->payment_mode ?: 'Espèces',
                'amount'       => (float) $f->amount,
                'reference'    => $f->reference,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'chassis' => $cleanCh,
            'stock'   => $stockInfo,
            'events'  => $events,
            'flows'   => $flows,
        ]);
    }

    public function store(Request $request)
    {
        if (Auth::user()->type !== 'Owner' && !Auth::user()->can('Create Order') && !Auth::user()->can('Manage Orders') && !Auth::user()->can('Show Orders')) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }
        $request->validate([
            'customer_name'              => 'nullable|string|max:191',
            'customer_phone'             => 'nullable|string|max:191',
            'doc_type'                   => 'nullable|in:CIN,RC,ICE',
            'doc_number'                 => 'nullable|string|max:100',
            'discount'                   => 'nullable|numeric|min:0',
            'tva'                        => 'nullable|numeric|min:0|max:100',
            'notes'                      => 'nullable|string',
            'comment'                    => 'nullable|string',
            'items'                      => 'required|array|min:1',
            'items.*.chassis_number_id'  => 'required|integer',
            'items.*.price'              => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            $order = ChassisOrder::create([
                'order_number'   => ChassisOrder::generateOrderNumber(),
                'customer_name'  => $request->customer_name,
                'customer_phone' => $request->customer_phone,
                'doc_type'       => $request->doc_type,
                'doc_number'     => $request->doc_number,
                'discount'       => $request->discount ?? 0,
                'tva'            => $request->tva ?? 0,
                'status'         => 'pending',
                'user_id'        => Auth::id(),
                'store_id'       => Auth::user()->current_store,
                'notes'          => $request->notes,
                'comment'        => $request->comment,
            ]);

            $totalPrice = 0;

            foreach ($request->items as $item) {
                $chassis = ChassisNumber::findOrFail($item['chassis_number_id']);
                $variant = ProductVariant::findOrFail($chassis->variant_id);
                $category = $variant->category;
                $parentCategory = $category ? $category->parent : null;
                $brand = $category ? $category->brand : ($parentCategory ? $parentCategory->brand : null);

                // Get hierarchy names
                $brandName = $brand ? $brand->name : '';
                $modelName = $parentCategory ? $parentCategory->name : ($category ? $category->name : '');
                $familyName = $variant->name;

                $orderItem = ChassisOrderItem::create([
                    'chassis_order_id' => $order->id,
                    'chassis_number_id' => $chassis->id,
                    'variant_id' => $variant->id,
                    'chassis_number' => $chassis->chassis_number,
                    'model_name' => $modelName,
                    'family_name' => $familyName,
                    'brand_name' => $brandName,
                    'price' => $item['price'],
                    'location' => $chassis->location,
                ]);

                $totalPrice += $item['price'];

                // Remove chassis from stock and sync family quantity with remaining chassis
                $chassis->delete();
                $variant->syncQuantityWithChassis();
            }

            $tva = $request->tva ?? 0;
            $tvaAmount = $totalPrice * $tva / 100;
            $order->update(['total_price' => $totalPrice + $tvaAmount]);

            // Clear POS cart session
            $sessionKey = $request->session_key ?? request()->segment(count(request()->segments()));
            if ($sessionKey && session()->has($sessionKey)) {
                session()->forget($sessionKey);
            }
            // Also clear 'pos' session
            session()->forget('pos');

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => __('Commande créée avec succès'),
                'order' => $order->load('items'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => __('Erreur lors de la création de la commande: ') . $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        if (Auth::user()->type !== 'Owner'
            && !Auth::user()->can('Edit Orders')
            && !Auth::user()->can('Manage Orders')
            && !Auth::user()->can('Validate Orders')
        ) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }
        $request->validate([
            'customer_name' => 'nullable|string|max:191',
            'customer_phone' => 'nullable|string|max:191',
            'discount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'items' => 'sometimes|array',
            'items.*.id' => 'sometimes|integer',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.chassis_number' => 'nullable|string|max:191',
            'items.*.family_name' => 'nullable|string|max:191',
            'deleted_item_ids' => 'sometimes|array',
            'deleted_item_ids.*' => 'integer',
        ]);

        $order = ChassisOrder::findOrFail($id);

        // Validated orders can only be edited with the configured PIN.
        if ($order->status !== 'pending') {
            $pin = $request->input('pin');
            $expectedPin = config('app.chassis_edit_pin') ?: env('CHASSIS_EDIT_PIN', '1234');
            if (empty($pin) || (string)$pin !== (string)$expectedPin) {
                return response()->json([
                    'success' => false,
                    'message' => __('Code PIN incorrect ou manquant.'),
                ], 403);
            }
        }

        DB::beginTransaction();
        try {
            $order->update([
                'customer_name' => $request->customer_name ?? $order->customer_name,
                'customer_phone' => $request->customer_phone ?? $order->customer_phone,
                'doc_type' => $request->has('doc_type') ? $request->doc_type : $order->doc_type,
                'doc_number' => $request->has('doc_number') ? $request->doc_number : $order->doc_number,
                'discount' => $request->discount ?? $order->discount,
                'notes' => $request->notes ?? $order->notes,
            ]);

            $canEditItemDetails = $order->status === 'pending';

            // Deleting items and adding new lines is only allowed while the order is still pending.
            if ($canEditItemDetails && $request->has('deleted_item_ids')) {
                ChassisOrderItem::where('chassis_order_id', $order->id)
                    ->whereIn('id', $request->deleted_item_ids)
                    ->delete();
            }

            if ($request->has('items')) {
                foreach ($request->items as $item) {
                    if (isset($item['id'])) {
                        $orderItem = ChassisOrderItem::find($item['id']);
                        if ($orderItem && $orderItem->chassis_order_id == $order->id) {
                            $itemData = ['price' => $item['price']];
                            if (isset($item['chassis_number']) && $item['chassis_number'] !== '') {
                                $itemData['chassis_number'] = $item['chassis_number'];
                            }
                            if (isset($item['family_name']) && $item['family_name'] !== '') {
                                $itemData['family_name'] = $item['family_name'];
                            }
                            $orderItem->update($itemData);
                        }
                    } elseif ($canEditItemDetails) {
                        // New line added in the edit modal (only allowed for pending orders).
                        ChassisOrderItem::create([
                            'chassis_order_id' => $order->id,
                            'chassis_number' => $item['chassis_number'] ?? null,
                            'family_name' => $item['family_name'] ?? null,
                            'price' => $item['price'],
                        ]);
                    }
                }
            }

            if ($request->has('items') || $request->has('deleted_item_ids')) {
                $order->update(['total_price' => $order->items()->sum('price')]);
            }

            $freshOrder = $order->fresh('items');

            // Sync payment / remaining credit with CustomerDebt ("Argent dû par les clients")
            $syncedDebt = null;
            if ($request->has('paid_amount') && $request->paid_amount !== null && $request->paid_amount !== '') {
                $netTotal   = max(0, round((float) $freshOrder->total_price - (float) ($freshOrder->discount ?? 0), 2));
                $paidAmount = min($netTotal, max(0, round((float) $request->paid_amount, 2)));
                $remaining  = max(0, round($netTotal - $paidAmount, 2));

                $existingDebt = $this->findLinkedCustomerDebt($freshOrder);
                $chassisStr   = $freshOrder->items->pluck('chassis_number')->filter()->implode(', ');
                $orderInfo    = 'Commande ' . $freshOrder->order_number . ($chassisStr !== '' ? ' — ' . $chassisStr : '');

                if ($remaining > 0) {
                    $debtData = [
                        'customer_name'  => $freshOrder->customer_name,
                        'customer_phone' => $freshOrder->customer_phone,
                        'doc_type'       => $freshOrder->doc_type,
                        'doc_number'     => $freshOrder->doc_number,
                        'total_amount'   => $netTotal,
                        'paid_amount'    => $paidAmount,
                        'order_info'     => mb_substr($orderInfo, 0, 255),
                        'notes'          => $existingDebt ? ($existingDebt->notes ?: $freshOrder->notes) : $freshOrder->notes,
                    ];

                    if ($existingDebt) {
                        $existingDebt->update($debtData);
                        $syncedDebt = $existingDebt->fresh();
                    } else {
                        $syncedDebt = \App\Models\CustomerDebt::create(array_merge($debtData, [
                            'user_id'  => Auth::id(),
                            'store_id' => $freshOrder->store_id,
                        ]));
                    }
                } elseif ($existingDebt) {
                    // Client paid the full remaining balance -> mark debt as settled (0 remaining)
                    $existingDebt->update([
                        'customer_name'  => $freshOrder->customer_name,
                        'customer_phone' => $freshOrder->customer_phone,
                        'doc_type'       => $freshOrder->doc_type,
                        'doc_number'     => $freshOrder->doc_number,
                        'total_amount'   => $netTotal,
                        'paid_amount'    => $netTotal,
                        'order_info'     => mb_substr($orderInfo, 0, 255),
                    ]);
                    $syncedDebt = $existingDebt->fresh();
                }
            }

            if ($freshOrder->status === 'validated' || $freshOrder->is_avoir) {
                FinancialFlowController::syncSingleOrder($freshOrder);
            }

            DB::commit();

            $freshOrder->makeHidden(['signature']);

            return response()->json([
                'success' => true,
                'message' => __('Commande mise à jour avec succès'),
                'order' => $freshOrder,
                'debt' => $syncedDebt,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => __('Erreur: ') . $e->getMessage(),
            ], 500);
        }
    }


    public function validate_order(Request $request, $id)
    {
        if (Auth::user()->type !== 'Owner' && !Auth::user()->can('Validate Orders')) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }
        $order = ChassisOrder::with('items')->findOrFail($id);

        if ($order->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => __('Cette commande ne peut plus être validée'),
            ], 400);
        }

        // Check if any chassis on this order still exists in /brands stock
        $stockConflicts = [];
        foreach ($order->items as $item) {
            $ch = trim((string) ($item->chassis_number ?? ''));
            if ($ch === '') continue;
            $inStock = ChassisNumber::with('variant.category.brand')
                ->whereRaw('LOWER(TRIM(chassis_number)) = ?', [mb_strtolower($ch)])
                ->first();
            if ($inStock) {
                $var = $inStock->variant;
                $cat = $var ? $var->category : null;
                $br  = $cat ? $cat->brand : null;
                $stockConflicts[] = [
                    'chassis_number' => $inStock->chassis_number,
                    'location'       => $inStock->location ?? 'DEPOT',
                    'path'           => trim(implode(' → ', array_filter([
                        $br ? $br->name : null,
                        $cat ? $cat->name : null,
                        $var ? $var->name : null,
                    ]))),
                    'record'         => $inStock,
                ];
            }
        }

        if (!empty($stockConflicts) && !$request->boolean('confirm_stock_remove')) {
            $summary = array_map(fn($c) => [
                'chassis_number' => $c['chassis_number'],
                'location'       => $c['location'],
                'path'           => $c['path'],
            ], $stockConflicts);

            return response()->json([
                'success'        => false,
                'stock_conflict' => true,
                'conflicts'      => $summary,
                'message'        => __('Attention : un ou plusieurs N° de châssis de cette facture existent encore dans le stock (/brands). Une confirmation supplémentaire est requise.'),
            ]);
        }

        DB::beginTransaction();
        try {
            if (!empty($stockConflicts) && $request->boolean('confirm_stock_remove')) {
                foreach ($stockConflicts as $sc) {
                    $rec = $sc['record'];
                    $var = $rec->variant;
                    $rec->delete();
                    if ($var) {
                        $var->syncQuantityWithChassis();
                    }
                }
            }

            $order->update(['status' => 'validated']);
            FinancialFlowController::syncSingleOrder($order->fresh('items'));
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => !empty($stockConflicts)
                    ? __('Commande validée et châssis retiré(s) du stock (/brands) avec succès.')
                    : __('Commande validée et archivée avec succès'),
                'order' => $order,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => __('Erreur: ') . $e->getMessage(),
            ], 500);
        }
    }


    public function reject($id)
    {
        if (Auth::user()->type !== 'Owner' && !Auth::user()->can('Validate Orders')) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }
        $order = ChassisOrder::with('items')->findOrFail($id);

        if ($order->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => __('Cette commande ne peut plus être rejetée'),
            ], 400);
        }

        DB::beginTransaction();
        try {
            foreach ($order->items as $item) {
                // Recreate chassis number in stock only if linked to a variant and not already present
                if (!empty($item->variant_id) && !empty($item->chassis_number)) {
                    $alreadyInStock = ChassisNumber::whereRaw('LOWER(TRIM(chassis_number)) = ?', [mb_strtolower(trim($item->chassis_number))])->exists();
                    if (!$alreadyInStock) {
                        ChassisNumber::create([
                            'chassis_number' => $item->chassis_number,
                            'variant_id' => $item->variant_id,
                            'date' => now()->toDateString(),
                            'location' => $item->location ?? 'DEPOT',
                        ]);
                    }

                    // Sync family quantity with restored chassis count
                    $variant = ProductVariant::find($item->variant_id);
                    if ($variant) {
                        $variant->syncQuantityWithChassis();
                    }
                }
            }

            $order->update(['status' => 'rejected']);
            FinancialFlowController::syncSingleOrder($order->fresh('items'));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => __('Commande rejetée. Les châssis ont été remis en stock.'),
                'order' => $order,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => __('Erreur: ') . $e->getMessage(),
            ], 500);
        }
    }




    /**
     * Return an order's chassis back to /brands stock:
     *  - return_type = 'return_stock' : Retour en stock simple avec justification
     *  - return_type = 'avoir'        : Facture d'Avoir (crée AV-..., remet en stock et classe dans Factures d'Avoir)
     */
    public function returnToStock(Request $request, $id)
    {
        if (Auth::user()->type !== 'Owner'
            && !Auth::user()->can('Validate Orders')
            && !Auth::user()->can('Manage Orders')
        ) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $validator = \Validator::make($request->all(), [
            'return_type'   => 'required|in:return_stock,avoir',
            'justification' => 'required|string|min:3|max:1000',
            'location'      => 'nullable|in:SHOW-ROOM,DEPOT',
        ], [
            'justification.required' => __('Veuillez saisir une justification obligatoire.'),
            'justification.min'      => __('La justification doit contenir au moins 3 caractères.'),
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $order = ChassisOrder::with('items')->findOrFail($id);

        if ($order->is_returned_to_stock) {
            return response()->json([
                'success' => false,
                'message' => __('Cette facture a déjà été retournée en stock / convertie en avoir.'),
            ], 422);
        }

        $returnType    = $request->input('return_type');
        $justification = trim((string) $request->input('justification'));
        $targetLoc     = $request->input('location') ?: 'SHOW-ROOM';
        $creditNoteNum = $returnType === 'avoir' ? ('AV-' . $order->order_number) : null;

        DB::beginTransaction();
        try {
            $restoredCount = 0;

            foreach ($order->items as $item) {
                $cleanCh = preg_replace('/[\x{00A0}\s]+/u', '', trim((string) ($item->chassis_number ?? '')));
                if ($cleanCh === '') {
                    continue;
                }

                // Resolve variant (existing variant_id, or match by family/model/brand name, or fallback)
                $variant = !empty($item->variant_id) ? ProductVariant::find($item->variant_id) : null;
                if (!$variant && !empty($item->family_name)) {
                    $cleanFam = trim(preg_replace('/\s*\([^)]*\)\s*$/', '', $item->family_name));
                    $variant = ProductVariant::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($cleanFam)])->first();
                }
                if (!$variant) {
                    $brandName = trim((string) ($item->brand_name ?: 'Retour Stock'));
                    $modelName = trim((string) ($item->model_name ?: 'Retour Stock'));
                    $famName   = trim((string) ($item->family_name ?: 'Retour Stock'));

                    $brand = \App\Models\Brand::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($brandName)])->first()
                        ?: \App\Models\Brand::create(['name' => $brandName, 'brand_img' => null]);

                    $cat = \App\Models\ProductCategorie::where('brand_id', $brand->id)
                        ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($modelName)])
                        ->first()
                        ?: \App\Models\ProductCategorie::create(['name' => $modelName, 'brand_id' => $brand->id]);

                    $variant = ProductVariant::where('category_id', $cat->id)
                        ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($famName)])
                        ->first()
                        ?: ProductVariant::create([
                            'name'        => $famName,
                            'category_id' => $cat->id,
                            'price'       => (float) ($item->price ?? 0),
                            'quantity'    => 0,
                        ]);
                }

                $alreadyInStock = ChassisNumber::whereRaw('LOWER(REPLACE(TRIM(chassis_number), " ", "")) = ?', [mb_strtolower($cleanCh)])->exists();
                if (!$alreadyInStock) {
                    ChassisNumber::create([
                        'chassis_number' => $cleanCh,
                        'variant_id'     => $variant->id,
                        'date'           => now()->toDateString(),
                        'location'       => $targetLoc,
                    ]);
                    $restoredCount++;
                }

                $variant->syncQuantityWithChassis();
            }

            // Persist return metadata (gracefully supports DB with or without the new columns)
            $auditTag = $returnType === 'avoir'
                ? "[AVOIR:{$creditNoteNum}] Justification: {$justification}"
                : "[RETOUR_STOCK] Justification: {$justification}";

            $existingNotes = trim((string) ($order->notes ?? ''));
            $order->notes  = $existingNotes !== '' ? ($existingNotes . ' | ' . $auditTag) : $auditTag;
            $order->status = 'rejected';

            if (\Illuminate\Support\Facades\Schema::hasColumn('chassis_orders', 'return_type')) {
                $order->return_type          = $returnType;
                $order->credit_note_number   = $creditNoteNum;
                $order->return_justification = $justification;
                $order->returned_at          = now();
                $order->returned_by          = Auth::id();
            }
            $order->save();
            FinancialFlowController::syncSingleOrder($order->fresh('items'));

            DB::commit();

            $msg = $returnType === 'avoir'
                ? __('Facture d\'avoir :num créée avec succès ! :cnt châssis remis en stock (/brands).', ['num' => $creditNoteNum, 'cnt' => $restoredCount])
                : __('Retour en stock enregistré avec justification ! :cnt châssis remis en stock (/brands).', ['cnt' => $restoredCount]);

            return response()->json([
                'success'            => true,
                'message'            => $msg,
                'credit_note_number' => $creditNoteNum,
                'restored_count'     => $restoredCount,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => __('Erreur lors du retour en stock : ') . $e->getMessage(),
            ], 500);
        }
    }

    public function invoice(Request $request, $id)
    {
        $order = ChassisOrder::with(['items', 'signer'])->findOrFail($id);

        $canSeeInvoice = in_array(Auth::user()->type, ['super admin', 'admin', 'Owner'])
            || Auth::user()->can('Validate Orders');

        if (!$canSeeInvoice || $order->status !== 'validated') {
            return redirect()->route('chassis-orders.index')->with('error', __('Permission denied.'));
        }

        $store    = \App\Models\Store::find(Auth::user()->current_store);
        $isSimple = $request->boolean('simple');
        return view('chassis_orders.invoice', compact('order', 'store', 'isSimple'));
    }

    public function downloadInvoicePdf(Request $request, $id)
    {
        $order = ChassisOrder::with(['items', 'signer'])->findOrFail($id);

        $canSeeInvoice = in_array(Auth::user()->type, ['super admin', 'admin', 'Owner'])
            || Auth::user()->can('Validate Orders');

        if (!$canSeeInvoice || $order->status !== 'validated') {
            return redirect()->route('chassis-orders.index')->with('error', __('Permission denied.'));
        }

        $store    = \App\Models\Store::find(Auth::user()->current_store);
        $isPdf    = true;
        $isSimple = $request->boolean('simple');

        $pdf = Pdf::loadView('chassis_orders.invoice', compact('order', 'store', 'isPdf', 'isSimple'))
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isRemoteEnabled'      => true,
                'isHtml5ParserEnabled' => true,
                'defaultFont'          => 'DejaVu Sans',
            ]);

        $prefix   = $isSimple ? 'Facture-Client-' : 'Facture-Archive-';
        $filename = $prefix . str_replace('/', '-', $order->order_number) . '.pdf';

        return $pdf->download($filename);
    }

    public function sign(Request $request, $id)
    {
        $request->validate(['signature' => 'required|string']);
        $order = ChassisOrder::findOrFail($id);
        $order->update([
            'signature' => $request->signature,
            'signed_at' => now(),
            'signed_by' => Auth::id(),
            'status'    => 'validated',
        ]);
        return response()->json([
            'success'   => true,
            'signed_at' => $order->signed_at->format('d/m/Y à H:i'),
            'signer'    => Auth::user()->name,
        ]);
    }

    public function destroy($id)
    {
        if (Auth::user()->type !== 'Owner' && !Auth::user()->can('Delete Orders')) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }
        $order = ChassisOrder::findOrFail($id);

        if ($order->status === 'validated') {
            return response()->json([
                'success' => false,
                'message' => __('Les commandes validées ne peuvent pas être supprimées'),
            ], 400);
        }

        // If pending, return items to stock first (only if linked to a variant and not already in stock)
        if ($order->status === 'pending') {
            foreach ($order->items as $item) {
                if (!empty($item->variant_id) && !empty($item->chassis_number)) {
                    $alreadyInStock = ChassisNumber::whereRaw('LOWER(TRIM(chassis_number)) = ?', [mb_strtolower(trim($item->chassis_number))])->exists();
                    if (!$alreadyInStock) {
                        ChassisNumber::create([
                            'chassis_number' => $item->chassis_number,
                            'variant_id' => $item->variant_id,
                            'date' => now()->toDateString(),
                            'location' => $item->location ?? 'DEPOT',
                        ]);
                    }

                    $variant = ProductVariant::find($item->variant_id);
                    if ($variant) {
                        $variant->syncQuantityWithChassis();
                    }
                }
            }
        }

        \App\Models\FinancialFlow::where('chassis_order_id', $order->id)->delete();
        $order->items()->delete();
        $order->delete();

        return response()->json([
            'success' => true,
            'message' => __('Commande supprimée avec succès'),
        ]);
    }

    // ==================== Admin PIN-Protected Excel Invoice Import ====================

    private function canImportInvoices(): bool
    {
        return in_array(Auth::user()->type, ['Owner', 'admin', 'super admin'], true)
            || Auth::user()->can('Manage Orders')
            || Auth::user()->can('Create Order');
    }

    private function checkImportPin(?string $pin): bool
    {
        $expected = (string) (config('app.chassis_edit_pin') ?: env('CHASSIS_EDIT_PIN', '1234'));
        $provided = trim((string) $pin);
        return $provided !== '' && hash_equals($expected, $provided);
    }

    public function verifyImportPin(Request $request)
    {
        if (!$this->canImportInvoices()) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }
        if (!$this->checkImportPin($request->input('pin'))) {
            return response()->json(['success' => false, 'message' => __('Code PIN incorrect.')], 422);
        }

        $storeId = Auth::user()->current_store;
        $lastOrder = ChassisOrder::where('store_id', $storeId)->orderBy('order_number', 'desc')->first();

        return response()->json([
            'success'           => true,
            'last_order_number' => $lastOrder ? $lastOrder->order_number : null,
            'next_order_number' => ChassisOrder::generateOrderNumber(),
        ]);
    }

    public function downloadImportTemplate()
    {
        if (!$this->canImportInvoices()) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
        return Excel::download(new ChassisOrdersTemplateExport(), 'Modele_Import_Factures.xlsx');
    }

    public function previewImport(Request $request)
    {
        if (!$this->canImportInvoices()) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }
        if (!$this->checkImportPin($request->input('pin'))) {
            return response()->json(['success' => false, 'message' => __('Code PIN incorrect ou expiré.')], 422);
        }

        $validator = \Validator::make($request->all(), [
            'import_file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ], [
            'import_file.mimes' => __('Format non accepté ! Utilisez un fichier XLSX, XLS ou CSV.'),
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $sheets = Excel::toArray([], $request->file('import_file'));
            $parsed = $this->parseInvoiceWorkbook($sheets);
            if ($parsed === null) {
                return response()->json([
                    'success' => false,
                    'message' => __('En-têtes introuvables. Colonnes attendues : DATE, N° FACT, Nom du client, N° CIN, N° CHÂSSIS, FAMILLE, COULEUR, PRIX.'),
                ], 422);
            }

            $storeId = Auth::user()->current_store;
            $existingOrders = ChassisOrder::where('store_id', $storeId)
                ->pluck('order_number')
                ->map(fn($n) => strtoupper(trim((string) $n)))
                ->flip()
                ->all();

            // Determine highest numeric order sequence in DB (e.g. N1992/26 -> 1992, suffix 26)
            $lastOrderRow = ChassisOrder::where('store_id', $storeId)->orderBy('order_number', 'desc')->first();
            $lastOrderNum = $lastOrderRow ? $lastOrderRow->order_number : null;
            $lastSeq = 0;
            $yearSuffix = now()->format('y');
            if ($lastOrderNum && preg_match('/^N?(\d+)\/(\d{2})$/i', $lastOrderNum, $lm)) {
                $lastSeq = (int) $lm[1];
                $yearSuffix = $lm[2];
            }

            // Load all current /brands stock chassis keyed by lowercase chassis number
            $stockIndex = [];
            ChassisNumber::with('variant.category.brand')->get()->each(function ($ch) use (&$stockIndex) {
                $k = mb_strtolower(trim((string) $ch->chassis_number));
                if ($k !== '') {
                    $var = $ch->variant;
                    $cat = $var ? $var->category : null;
                    $br  = $cat ? $cat->brand : null;
                    $stockIndex[$k] = [
                        'id'       => $ch->id,
                        'chassis'  => $ch->chassis_number,
                        'location' => $ch->location ?? 'DEPOT',
                        'date'     => $ch->date,
                        'path'     => trim(implode(' → ', array_filter([
                            $br ? $br->name : null,
                            $cat ? $cat->name : null,
                            $var ? $var->name : null,
                        ]))),
                    ];
                }
            });

            $newRows = [];
            $existingCount = 0;
            $stockConflictCount = 0;
            $incompleteCount = 0;
            $seenFactInFile = [];
            $newSeqNumbers = [];

            foreach ($parsed['rows'] as $r) {
                $normFact = $r['order_number'];
                $factKey  = strtoupper($normFact);

                // Skip rows already in DB
                if ($factKey !== '' && isset($existingOrders[$factKey])) {
                    $existingCount++;
                    continue;
                }

                // Track sequence numbers for gap detection
                if (preg_match('/^N(\d+)\/' . preg_quote($yearSuffix, '/') . '$/i', $normFact, $sm)) {
                    $newSeqNumbers[] = (int) $sm[1];
                }

                // Missing fields detection
                $missing = [];
                if ($r['date'] === null)        $missing[] = 'Date';
                if ($normFact === '')           $missing[] = 'N° Facture';
                if ($r['customer_name'] === '') $missing[] = 'Client';
                if ($r['chassis_number'] === '') $missing[] = 'N° Châssis';
                if ($r['family_name'] === '')   $missing[] = 'Famille';
                if ($r['price'] <= 0)           $missing[] = 'Prix';

                if ($factKey !== '' && isset($seenFactInFile[$factKey])) {
                    $missing[] = 'Doublon N° Fact (ligne #' . $seenFactInFile[$factKey] . ')';
                } elseif ($factKey !== '') {
                    $seenFactInFile[$factKey] = $r['row'];
                }

                // Check against /brands stock
                $chKey = mb_strtolower($r['chassis_number']);
                $stockHit = ($chKey !== '' && isset($stockIndex[$chKey])) ? $stockIndex[$chKey] : null;
                if ($stockHit) {
                    $stockConflictCount++;
                }

                $isIncomplete = !empty($missing);
                if ($isIncomplete) {
                    $incompleteCount++;
                }

                // Default checked = true if has at least order_number + (client or chassis)
                $defaultSelected = ($normFact !== '' && ($r['customer_name'] !== '' || $r['chassis_number'] !== ''));

                $newRows[] = array_merge($r, [
                    'missing_fields'   => $missing,
                    'is_incomplete'    => $isIncomplete,
                    'in_brands_stock'  => $stockHit !== null,
                    'stock_info'       => $stockHit,
                    'default_selected' => $defaultSelected,
                ]);
            }

            // Detect missing invoice sequence numbers between last DB order and max file order
            $missingSequence = [];
            if ($lastSeq > 0 && !empty($newSeqNumbers)) {
                $maxNewSeq = max($newSeqNumbers);
                $presentMap = array_flip($newSeqNumbers);
                for ($n = $lastSeq + 1; $n <= $maxNewSeq; $n++) {
                    $cand = 'N' . $n . '/' . $yearSuffix;
                    if (!isset($presentMap[$n]) && !isset($existingOrders[strtoupper($cand)])) {
                        $missingSequence[] = $cand;
                    }
                }
            }

            return response()->json([
                'success'              => true,
                'file_name'            => $request->file('import_file')->getClientOriginalName(),
                'last_order_number'    => $lastOrderNum,
                'existing_count'       => $existingCount,
                'new_count'            => count($newRows),
                'stock_conflict_count' => $stockConflictCount,
                'incomplete_count'     => $incompleteCount,
                'missing_sequence'     => $missingSequence,
                'rows'                 => $newRows,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('Erreur lors de l\'analyse du fichier : ') . $e->getMessage(),
            ], 500);
        }
    }

    public function confirmImport(Request $request)
    {
        if (!$this->canImportInvoices()) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }
        if (!$this->checkImportPin($request->input('pin'))) {
            return response()->json(['success' => false, 'message' => __('Code PIN incorrect.')], 422);
        }

        $rows = $request->input('rows', []);
        if (!is_array($rows) || empty($rows)) {
            return response()->json(['success' => false, 'message' => __('Aucune facture sélectionnée à importer.')], 422);
        }

        $stockAction = $request->input('stock_action', 'keep_warn'); // keep_warn | remove_stock | skip_stock
        $stockAck    = $request->boolean('stock_conflict_acknowledged');

        $storeId = Auth::user()->current_store;
        $userId  = Auth::id();

        // Pre-verify if any selected row has a /brands stock conflict and acknowledgment wasn't checked
        $hasSelectedStockConflict = false;
        foreach ($rows as $r) {
            $ch = trim((string) ($r['chassis_number'] ?? ''));
            if ($ch !== '' && ChassisNumber::whereRaw('LOWER(TRIM(chassis_number)) = ?', [mb_strtolower($ch)])->exists()) {
                $hasSelectedStockConflict = true;
                break;
            }
        }
        if ($hasSelectedStockConflict && !$stockAck) {
            return response()->json([
                'success' => false,
                'message' => __('Veuillez cocher la case de validation supplémentaire pour les N° de châssis déjà présents dans le stock (/brands).'),
            ], 422);
        }

        $imported = 0;
        $skippedDuplicate = 0;
        $skippedStock = 0;
        $removedFromStock = 0;
        $flaggedInStock = 0;

        DB::beginTransaction();
        try {
            foreach ($rows as $r) {
                $orderNum = strtoupper(trim((string) ($r['order_number'] ?? '')));
                if ($orderNum === '') {
                    $orderNum = ChassisOrder::generateOrderNumber();
                } elseif (!str_starts_with($orderNum, 'N')) {
                    $orderNum = 'N' . $orderNum;
                }

                // Never duplicate an existing order number
                if (ChassisOrder::where('store_id', $storeId)->whereRaw('UPPER(TRIM(order_number)) = ?', [$orderNum])->exists()) {
                    $skippedDuplicate++;
                    continue;
                }

                $chassisNo = preg_replace('/[\x{00A0}\s]+/u', '', trim((string) ($r['chassis_number'] ?? '')));
                $stockRec = null;
                if ($chassisNo !== '') {
                    $stockRec = ChassisNumber::with('variant.category.brand')
                        ->whereRaw('LOWER(TRIM(chassis_number)) = ?', [mb_strtolower($chassisNo)])
                        ->first();
                }

                if ($stockRec && $stockAction === 'skip_stock') {
                    $skippedStock++;
                    continue;
                }

                $customerName = trim((string) ($r['customer_name'] ?? ''));
                $rawDoc       = trim((string) ($r['doc_number'] ?? ''));
                $docType      = 'CIN';
                $docNumber    = $rawDoc;
                if (preg_match('/^RC\s*:?\s*(.+)$/i', $rawDoc, $dm)) {
                    $docType   = 'RC';
                    $docNumber = trim($dm[1]);
                } elseif (preg_match('/^ICE\s*:?\s*(.+)$/i', $rawDoc, $dm)) {
                    $docType   = 'ICE';
                    $docNumber = trim($dm[1]);
                }

                $familyName = trim((string) ($r['family_name'] ?? ''));
                $color      = trim((string) ($r['color'] ?? ''));
                $price      = max(0, (float) ($r['price'] ?? 0));
                $orderDate  = !empty($r['date']) ? Carbon::parse($r['date']) : now();

                $noteParts = [];
                if ($color !== '') {
                    $noteParts[] = 'Couleur: ' . $color;
                }
                if ($stockRec && $stockAction === 'keep_warn') {
                    $noteParts[] = 'âš  ALERTE STOCK (/brands) : N° châssis encore en stock (' . ($stockRec->location ?? 'DEPOT') . ') — validation requise';
                    $flaggedInStock++;
                } elseif ($stockRec && $stockAction === 'remove_stock') {
                    $noteParts[] = 'Retiré automatiquement du stock (/brands) à l\'import';
                }

                $order = new ChassisOrder();
                $order->order_number   = $orderNum;
                $order->customer_name  = $customerName !== '' ? $customerName : null;
                $order->doc_type       = $docNumber !== '' ? $docType : null;
                $order->doc_number     = $docNumber !== '' ? $docNumber : null;
                $order->total_price    = $price;
                $order->discount       = 0;
                $order->tva            = 0;
                $order->status         = 'pending'; // Always En attente for admin validation
                $order->user_id        = $userId;
                $order->store_id       = $storeId;
                $order->notes          = !empty($noteParts) ? implode(' | ', $noteParts) : null;
                $order->created_at     = $orderDate;
                $order->updated_at     = now();
                $order->save();

                // Resolve hierarchy metadata from stock record if available
                $brandName = '';
                $modelName = $familyName;
                $variantId = null;
                $chassisId = null;
                $location  = 'SHOW-ROOM';

                if ($stockRec) {
                    $chassisId = $stockRec->id;
                    $variantId = $stockRec->variant_id;
                    $location  = $stockRec->location ?? 'SHOW-ROOM';
                    $var = $stockRec->variant;
                    $cat = $var ? $var->category : null;
                    $br  = $cat ? $cat->brand : null;
                    $brandName = $br ? $br->name : '';
                    $modelName = $cat ? $cat->name : $familyName;
                    if ($familyName === '' && $var) {
                        $familyName = $var->name;
                    }

                    if ($stockAction === 'remove_stock') {
                        $stockRec->delete();
                        if ($var) {
                            $var->syncQuantityWithChassis();
                        }
                        $removedFromStock++;
                    }
                }

                if ($chassisNo !== '' || $familyName !== '' || $price > 0) {
                    ChassisOrderItem::create([
                        'chassis_order_id'  => $order->id,
                        'chassis_number_id' => $chassisId,
                        'variant_id'        => $variantId,
                        'chassis_number'    => $chassisNo,
                        'brand_name'        => $brandName,
                        'model_name'        => $modelName,
                        'family_name'       => $familyName . ($color !== '' ? ' (' . $color . ')' : ''),
                        'price'             => $price,
                        'location'          => $location,
                    ]);
                }

                $imported++;
            }

            DB::commit();

            $msg = __(':count facture(s) importée(s) avec le statut « En attente ».', ['count' => $imported]);
            if ($skippedDuplicate > 0) $msg .= ' ' . __(':count doublon(s) ignoré(s).', ['count' => $skippedDuplicate]);
            if ($skippedStock > 0)     $msg .= ' ' . __(':count ignorée(s) (châssis en stock).', ['count' => $skippedStock]);
            if ($removedFromStock > 0) $msg .= ' ' . __(':count châssis retiré(s) du stock (/brands).', ['count' => $removedFromStock]);
            if ($flaggedInStock > 0)   $msg .= ' ' . __(':count marquée(s) en alerte stock pour validation.', ['count' => $flaggedInStock]);

            return response()->json([
                'success'  => true,
                'imported' => $imported,
                'message'  => $msg,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => __('Erreur lors de l\'importation : ') . $e->getMessage(),
            ], 500);
        }
    }

    private function parseInvoiceWorkbook(array $sheets): ?array
    {
        foreach ($sheets as $sheetRows) {
            if (empty($sheetRows)) continue;
            $colMap = null;
            $startIdx = 0;

            foreach ($sheetRows as $idx => $row) {
                $map = $this->mapInvoiceHeaders($row);
                if ($map !== null) {
                    $colMap = $map;
                    $startIdx = $idx + 1;
                    break;
                }
            }
            if ($colMap === null) continue;

            $parsedRows = [];
            for ($i = $startIdx; $i < count($sheetRows); $i++) {
                $row = $sheetRows[$i];
                $nonEmpty = array_filter($row, fn($v) => $v !== null && trim((string) $v) !== '');
                if (empty($nonEmpty)) continue;

                $rawDate   = isset($colMap['date']) ? ($row[$colMap['date']] ?? null) : null;
                $rawFact   = isset($colMap['fact']) ? trim((string) ($row[$colMap['fact']] ?? '')) : '';
                $client    = isset($colMap['client']) ? trim((string) ($row[$colMap['client']] ?? '')) : '';
                $cin       = isset($colMap['cin']) ? trim((string) ($row[$colMap['cin']] ?? '')) : '';
                $rawCh     = isset($colMap['chassis']) ? ($row[$colMap['chassis']] ?? '') : '';
                $chassis   = preg_replace('/[\x{00A0}\s]+/u', '', trim((string) $rawCh));
                $famille   = isset($colMap['famille']) ? trim((string) ($row[$colMap['famille']] ?? '')) : '';
                $couleur   = isset($colMap['couleur']) ? trim((string) ($row[$colMap['couleur']] ?? '')) : '';
                $rawPrice  = isset($colMap['prix']) ? ($row[$colMap['prix']] ?? 0) : 0;

                // Normalize invoice number: "1993/26" -> "N1993/26"
                $cleanFact = preg_replace('/\s+/', '', $rawFact);
                if ($cleanFact !== '' && !preg_match('/^N/i', $cleanFact)) {
                    $cleanFact = 'N' . $cleanFact;
                }
                $cleanFact = strtoupper($cleanFact);

                // Parse price cleanly (strip spaces / MAD / comma decimals)
                $priceNum = is_numeric($rawPrice)
                    ? (float) $rawPrice
                    : (float) preg_replace('/[^0-9.]/', '', str_replace(',', '.', (string) $rawPrice));

                $parsedRows[] = [
                    'row'            => $i + 1,
                    'date'           => $this->parseInvoiceDate($rawDate),
                    'raw_date'       => is_scalar($rawDate) ? trim((string) $rawDate) : '',
                    'order_number'   => $cleanFact,
                    'customer_name'  => $client,
                    'doc_number'     => $cin,
                    'chassis_number' => $chassis,
                    'family_name'    => $famille,
                    'color'          => $couleur,
                    'price'          => $priceNum,
                ];
            }

            return ['map' => $colMap, 'rows' => $parsedRows];
        }
        return null;
    }

    private function mapInvoiceHeaders(array $row): ?array
    {
        $map = [];
        foreach ($row as $idx => $val) {
            $k = mb_strtolower(trim((string) $val));
            $k = strtr($k, ['à'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','û'=>'u','ù'=>'u','ü'=>'u','ç'=>'c']);
            $k = preg_replace('/[^a-z]/', '', $k);
            if ($k === '') continue;

            if (Str::contains($k, 'date')) {
                $map['date'] = $idx;
            } elseif (Str::contains($k, 'fact') || Str::contains($k, 'commande') || Str::contains($k, 'order')) {
                $map['fact'] = $idx;
            } elseif (Str::contains($k, 'client') || Str::contains($k, 'nom')) {
                $map['client'] = $idx;
            } elseif (Str::contains($k, 'cin') || Str::contains($k, 'doc') || Str::contains($k, 'ice')) {
                $map['cin'] = $idx;
            } elseif (Str::contains($k, 'chassis')) {
                $map['chassis'] = $idx;
            } elseif (Str::contains($k, 'famille') || Str::contains($k, 'modele') || Str::contains($k, 'designation')) {
                $map['famille'] = $idx;
            } elseif (Str::contains($k, 'couleur') || Str::contains($k, 'color')) {
                $map['couleur'] = $idx;
            } elseif (Str::contains($k, 'prix') || Str::contains($k, 'price') || Str::contains($k, 'total') || Str::contains($k, 'montant')) {
                $map['prix'] = $idx;
            }
        }
        return (isset($map['fact']) && isset($map['chassis'])) ? $map : null;
    }

    private function parseInvoiceDate($value): ?string
    {
        if ($value === null) return null;
        if ($value instanceof \DateTimeInterface) return $value->format('Y-m-d');
        $str = trim((string) $value);
        if ($str === '') return null;

        if (is_numeric($str)) {
            $num = (float) $str;
            if ($num > 20000 && $num < 90000) {
                try {
                    return ExcelDate::excelToDateTimeObject($num, new \DateTimeZone('UTC'))->format('Y-m-d');
                } catch (\Exception $e) {}
            }
        }
        if (preg_match('/^(\d{4})[\/\-\.](\d{1,2})[\/\-\.](\d{1,2})/', $str, $m)) {
            if (checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
            }
        }
        if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{2,4})/', $str, $m)) {
            $p1 = (int) $m[1]; $p2 = (int) $m[2]; $y = (int) $m[3];
            if ($y < 100) $y += 2000;
            if ($p1 > 12 && $p2 <= 12 && checkdate($p2, $p1, $y)) return sprintf('%04d-%02d-%02d', $y, $p2, $p1);
            if ($p2 > 12 && $p1 <= 12 && checkdate($p1, $p2, $y)) return sprintf('%04d-%02d-%02d', $y, $p1, $p2);
            if (checkdate($p2, $p1, $y)) return sprintf('%04d-%02d-%02d', $y, $p2, $p1);
            if (checkdate($p1, $p2, $y)) return sprintf('%04d-%02d-%02d', $y, $p1, $p2);
        }
        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }
}
