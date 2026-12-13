<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Utility;
use App\Models\ProductCategorie;
use App\Models\ProductVariant;
use App\Models\ChassisNumber;
use App\Exports\StockExport;
use App\Exports\StockTemplateExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class BrandController extends Controller
{
    // List all brands
    public function index()
    {
        if (\Auth::user()->type !== 'Owner' && !\Auth::user()->can('Manage Brands') && !\Auth::user()->can('Manage Products') && !\Auth::user()->can('Create Products') && !\Auth::user()->can('Edit Products') && !\Auth::user()->can('Show Products')) {
            return redirect()->route('profile')->with('error', __('Permission denied.'));
        }
        $brands = Brand::with(['categories.variants.chassisNumbers'])->get();
        return view('brand.index', compact('brands'));
    }

    // Show create form
    public function create()
    {
        if (\Auth::user()->type !== 'Owner' && !\Auth::user()->can('Create Brand') && !\Auth::user()->can('Manage Products') && !\Auth::user()->can('Create Products')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
        return view('brand.create');
    }

// Store a new brand
public function store(Request $request)
{
    if (\Auth::user()->type !== 'Owner' && !\Auth::user()->can('Create Brand') && !\Auth::user()->can('Manage Products') && !\Auth::user()->can('Create Products')) {
        return redirect()->back()->with('error', __('Permission denied.'));
    }
    $validator = \Validator::make(
        $request->all(),
        [
            'name' => 'required|max:190',
            'brand_img' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ],
        [
            'brand_img.mimes' => 'Format non accepté ! Utilisez seulement : JPG, JPEG, PNG ou WEBP',
            'brand_img.max'   => 'Image trop grande ! Maximum 2MB autorisé',
        ]
    );

    if ($validator->fails()) {
        return redirect()->back()->with('error', $validator->getMessageBag()->first());
    }

    $fileNameToStores = null;

    if ($request->hasFile('brand_img')) {
        $image_size = $request->file('brand_img')->getSize();
        $result = Utility::updateStorageLimit(\Auth::user()->creatorId(), $image_size);

        if ($result == 1) {
            $filenameWithExt = $request->file('brand_img')->getClientOriginalName();
            $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
            $extension = $request->file('brand_img')->getClientOriginalExtension();
            $fileNameToStores = $filename . '_' . time() . '.' . $extension;

            $dir = 'uploads/brand_image/';
            $path = Utility::upload_file($request, 'brand_img', $fileNameToStores, $dir, []);

            if ($path['flag'] != 1) {
                return redirect()->back()->with('error', __($path['msg']));
            }
        }
    }

    $brand = new Brand();
    $brand->name = $request->name;
    $brand->reference = $request->input('reference');
    if (!empty($fileNameToStores)) {
        // Store only the filename
        $brand->brand_img = $fileNameToStores;
    }
    $brand->save();

    return redirect()->route('brands.index')->with('success', __('Brand added!') . ((isset($result) && $result != 1) ? '<br> <span class="text-danger">' . $result . '</span>' : ''));
}

    // Show edit form
    public function edit($id)
    {
        if (\Auth::user()->type !== 'Owner' && !\Auth::user()->can('Edit Brand') && !\Auth::user()->can('Manage Products') && !\Auth::user()->can('Edit Products')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
        $brand = Brand::findOrFail($id);
        return view('brand.edit', compact('brand'));
    }

  // Update brand
public function update(Request $request, $id)
{
    if (\Auth::user()->type !== 'Owner' && !\Auth::user()->can('Edit Brand') && !\Auth::user()->can('Manage Products') && !\Auth::user()->can('Edit Products')) {
        return redirect()->back()->with('error', __('Permission denied.'));
    }
    $brand = Brand::findOrFail($id);

    $request->validate([
        'name' => 'required|string|max:191',
        'brand_img' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
    ], [
        'brand_img.mimes' => 'Format non accepté ! Utilisez seulement : JPG, JPEG, PNG ou WEBP',
        'brand_img.max'   => 'Image trop grande ! Maximum 2MB autorisé',
    ]);

    if ($request->hasFile('brand_img')) {
        $filenameWithExt = $request->file('brand_img')->getClientOriginalName();
        $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
        $extension = $request->file('brand_img')->getClientOriginalExtension();
        $fileNameToStores = $filename . '_' . time() . '.' . $extension;

        $dir = 'uploads/brand_image/';
        $path = Utility::upload_file($request, 'brand_img', $fileNameToStores, $dir, []);

        if ($path['flag'] != 1) {
            return redirect()->back()->with('error', __($path['msg']));
        }

        // Store only the filename
        $brand->brand_img = $fileNameToStores;
    }

    $brand->name = $request->name;
    $brand->reference = $request->input('reference');
    $brand->save();

    return redirect()->route('brands.index')->with('success', __('Brand updated successfully.'));
}

    // Delete brand
    public function destroy($id)
    {
        if (\Auth::user()->type !== 'Owner' && !\Auth::user()->can('Delete Brand') && !\Auth::user()->can('Manage Products') && !\Auth::user()->can('Delete Products')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
        $brand = Brand::findOrFail($id);
        $brand->delete();

        return redirect()->route('brands.index')->with('success', __('Brand deleted successfully.'));
    }

    // Helper: extract 4-digit year string from a chassis record's date, or 'none'
    private function extractChassisYear($chassis): string
    {
        $d = trim((string) ($chassis->date ?? ''));
        if ($d !== '' && preg_match('/(19|20)\d{2}/', $d, $m)) {
            return $m[0];
        }
        return 'none';
    }

    // Get brand statistics for dashboard (supports optional ?year=2026|none|all + group-by-year breakdown)
    public function getBrandStats(Request $request)
    {
        $yearFilter = trim((string) $request->query('year', 'all'));
        if ($yearFilter === '') {
            $yearFilter = 'all';
        }
        $isFiltered = ($yearFilter !== 'all');

        $brands = Brand::with(['categories.variants.chassisNumbers'])->get();

        // Build per-year breakdown across entire stock
        $yearBuckets = [];
        foreach ($brands as $brand) {
            foreach ($brand->categories as $category) {
                foreach ($category->variants as $variant) {
                    foreach ($variant->chassisNumbers as $ch) {
                        $yr = $this->extractChassisYear($ch);
                        if (!isset($yearBuckets[$yr])) {
                            $yearBuckets[$yr] = [
                                'year'     => $yr,
                                'stock'    => 0,
                                'showroom' => 0,
                                'depot'    => 0,
                                'brands'   => [],
                                'models'   => [],
                                'families' => [],
                            ];
                        }
                        $yearBuckets[$yr]['stock']++;
                        if (strtoupper((string) ($ch->location ?? '')) === 'SHOW-ROOM') {
                            $yearBuckets[$yr]['showroom']++;
                        } else {
                            $yearBuckets[$yr]['depot']++;
                        }
                        $yearBuckets[$yr]['brands'][$brand->id] = true;
                        $yearBuckets[$yr]['models'][$category->id] = true;
                        $yearBuckets[$yr]['families'][$variant->id] = true;
                    }
                }
            }
        }

        // Sort years descending, placing 'none' (Sans date) last
        uksort($yearBuckets, function ($a, $b) {
            if ($a === 'none') return 1;
            if ($b === 'none') return -1;
            return strcmp($b, $a);
        });

        $byYear = [];
        foreach ($yearBuckets as $bkt) {
            $byYear[] = [
                'year'     => $bkt['year'],
                'stock'    => $bkt['stock'],
                'showroom' => $bkt['showroom'],
                'depot'    => $bkt['depot'],
                'brands'   => count($bkt['brands']),
                'models'   => count($bkt['models']),
                'families' => count($bkt['families']),
            ];
        }

        // Compute stats for the selected year (or all years)
        $totalBrandsActive = 0;
        $totalModels = 0;
        $totalFamilies = 0;
        $totalStock = 0;
        $totalShowroom = 0;
        $totalDepot = 0;
        $brandStats = [];

        foreach ($brands as $brand) {
            $modelsCount = 0;
            $familiesCount = 0;
            $stockCount = 0;

            foreach ($brand->categories as $category) {
                $catHasMatching = false;
                foreach ($category->variants as $variant) {
                    $matchingCh = $isFiltered
                        ? $variant->chassisNumbers->filter(fn($ch) => $this->extractChassisYear($ch) === $yearFilter)
                        : $variant->chassisNumbers;

                    $cnt = $matchingCh->count();
                    if (!$isFiltered || $cnt > 0) {
                        $familiesCount++;
                        $catHasMatching = true;
                    }

                    foreach ($matchingCh as $ch) {
                        $stockCount++;
                        if (strtoupper((string) ($ch->location ?? '')) === 'SHOW-ROOM') {
                            $totalShowroom++;
                        } else {
                            $totalDepot++;
                        }
                    }
                }
                if (!$isFiltered || $catHasMatching) {
                    $modelsCount++;
                }
            }

            if (!$isFiltered || $stockCount > 0) {
                $totalBrandsActive++;
            }

            $totalModels += $modelsCount;
            $totalFamilies += $familiesCount;
            $totalStock += $stockCount;

            $brandStats[] = [
                'id'             => $brand->id,
                'name'           => $brand->name,
                'models_count'   => $modelsCount,
                'families_count' => $familiesCount,
                'total_stock'    => $stockCount,
            ];
        }

        return response()->json([
            'selected_year'  => $yearFilter,
            'by_year'        => $byYear,
            'total_brands'   => $isFiltered ? $totalBrandsActive : $brands->count(),
            'total_models'   => $totalModels,
            'total_families' => $totalFamilies,
            'total_stock'    => $totalStock,
            'total_showroom' => $totalShowroom,
            'total_depot'    => $totalDepot,
            'brands'         => $brandStats,
        ]);
    }

    // Edit Model (Category)
    public function editModel($id)
    {
        try {
            $model = \App\Models\ProductCategorie::findOrFail($id);
            return response()->json(['model' => $model]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => __('Model not found: ') . $e->getMessage()], 404);
        }
    }

    // Update Model (Category)
    public function updateModel(Request $request, $id)
    {
        try {
            $model = \App\Models\ProductCategorie::findOrFail($id);
            
            $validator = \Validator::make($request->all(), [
                'name' => 'required|max:190',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            ], [
                'image.mimes' => 'Format non accepté ! Utilisez seulement : JPG, JPEG, PNG ou WEBP',
                'image.max'   => 'Image trop grande ! Maximum 2MB autorisé',
            ]);

            if ($validator->fails()) {
                return response()->json(['success' => false, 'message' => $validator->getMessageBag()->first()], 422);
            }

            if ($request->hasFile('image')) {
                $image_size = $request->file('image')->getSize();
                $result = \App\Models\Utility::updateStorageLimit(\Auth::user()->creatorId(), $image_size);
                if ($result == 1) {
                    $filenameWithExt = $request->file('image')->getClientOriginalName();
                    $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
                    $extension = $request->file('image')->getClientOriginalExtension();
                    $fileNameToStore = $filename . '_' . time() . '.' . $extension;

                    $dir = 'uploads/category_image/';
                    $path = \App\Models\Utility::upload_file($request, 'image', $fileNameToStore, $dir, []);
                    if ($path['flag'] != 1) {
                        return response()->json(['success' => false, 'message' => __($path['msg'])]);
                    }
                    $model->categorie_img = $fileNameToStore;
                }
            }

            $model->name = $request->name;
            $model->reference = $request->input('reference');
            $model->save();

            return response()->json(['success' => true, 'message' => __('Model updated successfully.')]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => __('Error updating model: ') . $e->getMessage()], 500);
        }
    }

    // Delete Model (Category)
    public function deleteModel($id)
    {
        $model = \App\Models\ProductCategorie::findOrFail($id);
        $model->delete();

        return response()->json(['success' => true, 'message' => __('Model deleted successfully.')]);
    }

    // Edit Family (Variant)
    public function editFamily($id)
    {
        try {
            $family = \App\Models\ProductVariant::findOrFail($id);
            return response()->json(['family' => $family]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => __('Family not found: ') . $e->getMessage()], 404);
        }
    }

    // Update Family (Variant)
    public function updateFamily(Request $request, $id)
    {
        try {
            $family = \App\Models\ProductVariant::findOrFail($id);
            
            $validator = \Validator::make($request->all(), [
                'name' => 'required|max:190',
                'quantity' => 'nullable|integer|min:0',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            ], [
                'image.mimes' => 'Format non accepté ! Utilisez seulement : JPG, JPEG, PNG ou WEBP',
                'image.max'   => 'Image trop grande ! Maximum 2MB autorisé',
            ]);

            if ($validator->fails()) {
                return response()->json(['success' => false, 'message' => $validator->getMessageBag()->first()], 422);
            }

            // Handle image upload
            if ($request->hasFile('image')) {
                $image_size = $request->file('image')->getSize();
                $result = \App\Models\Utility::updateStorageLimit(\Auth::user()->creatorId(), $image_size);

                if ($result == 1) {
                    $filenameWithExt = $request->file('image')->getClientOriginalName();
                    $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
                    $extension = $request->file('image')->getClientOriginalExtension();
                    $fileNameToStore = $filename . '_' . time() . '.' . $extension;

                    $dir = 'uploads/family_image/';
                    $path = \App\Models\Utility::upload_file($request, 'image', $fileNameToStore, $dir, []);

                    if ($path['flag'] != 1) {
                        return response()->json(['success' => false, 'message' => __($path['msg'])]);
                    }
                    
                    // Store only the filename
                    $family->image = $fileNameToStore;
                }
            }

            $family->name = $request->name;
            if ($request->has('price')) {
                $family->price = (float)$request->input('price', 0);
            }
            if (in_array($request->input('tracking_type'), ['chassis', 'ref'])) {
                $family->tracking_type = $request->input('tracking_type');
            }
            // Référence : utilisée uniquement pour les familles de type "ref"
            if (($family->tracking_type ?? 'chassis') === 'ref') {
                $family->reference = $request->input('reference');
            } else {
                $family->reference = null;
            }
            $family->quantity = $request->quantity ?? $family->quantity ?? 0;
            $family->save();

            return response()->json(['success' => true, 'message' => __('Family updated successfully.')]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => __('Error updating family: ') . $e->getMessage()], 500);
        }
    }

    // Delete Family (Variant)
    public function deleteFamily($id)
    {
        $family = \App\Models\ProductVariant::findOrFail($id);
        $family->delete();

        return response()->json(['success' => true, 'message' => __('Family deleted successfully.')]);
    }

    // Handle hierarchy AJAX requests
    public function hierarchyStore(Request $request)
    {
        $actionType = $request->input('action_type');
        $parentId = $request->input('parent_id');
        
        try {
            switch ($actionType) {
                case 'model':
                    // Add model (category) to brand
                    $validator = \Validator::make($request->all(), [
                        'name' => 'required|max:190',
                        'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                    ], [
                        'image.mimes' => 'Format non accepté ! Utilisez seulement : JPG, JPEG, PNG ou WEBP',
                        'image.max'   => 'Image trop grande ! Maximum 2MB autorisé',
                    ]);

                    if ($validator->fails()) {
                        return response()->json(['success' => false, 'message' => $validator->getMessageBag()->first()], 422);
                    }

                    $category = new \App\Models\ProductCategorie();
                    $category->name = $request->name;
                    $category->reference = $request->input('reference');
                    $category->brand_id = $parentId;

                    if ($request->hasFile('image')) {
                        $image_size = $request->file('image')->getSize();
                        $result = \App\Models\Utility::updateStorageLimit(\Auth::user()->creatorId(), $image_size);
                        if ($result == 1) {
                            $filenameWithExt = $request->file('image')->getClientOriginalName();
                            $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
                            $extension = $request->file('image')->getClientOriginalExtension();
                            $fileNameToStore = $filename . '_' . time() . '.' . $extension;

                            $dir = 'uploads/category_image/';
                            $path = \App\Models\Utility::upload_file($request, 'image', $fileNameToStore, $dir, []);
                            if ($path['flag'] != 1) {
                                return response()->json(['success' => false, 'message' => __($path['msg'])]);
                            }
                            $category->categorie_img = $fileNameToStore;
                        }
                    }

                    $category->save();

                    return response()->json(['success' => true, 'message' => __('Model added successfully.')]);

                case 'family':
                    // Add family (variant) to model
                    $validator = \Validator::make($request->all(), [
                        'name' => 'required|max:190',
                        'quantity' => 'required|integer|min:1',
                        'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                    ], [
                        'image.mimes' => 'Format non accepté ! Utilisez seulement : JPG, JPEG, PNG ou WEBP',
                        'image.max'   => 'Image trop grande ! Maximum 2MB autorisé',
                    ]);

                    if ($validator->fails()) {
                        return response()->json(['success' => false, 'message' => $validator->getMessageBag()->first()], 422);
                    }

                    $variant = new \App\Models\ProductVariant();
                    $variant->name = $request->name;
                    $variant->price = (float)($request->input('price', 0));
                    $variant->quantity = $request->quantity;
                    $variant->category_id = $parentId;
                    $variant->tracking_type = in_array($request->input('tracking_type'), ['chassis', 'ref']) ? $request->input('tracking_type') : 'chassis';
                    $variant->reference = $variant->tracking_type === 'ref' ? $request->input('reference') : null;
                    
                    // Handle image upload
                    if ($request->hasFile('image')) {
                        $image_size = $request->file('image')->getSize();
                        $result = \App\Models\Utility::updateStorageLimit(\Auth::user()->creatorId(), $image_size);

                        if ($result == 1) {
                            $filenameWithExt = $request->file('image')->getClientOriginalName();
                            $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
                            $extension = $request->file('image')->getClientOriginalExtension();
                            $fileNameToStore = $filename . '_' . time() . '.' . $extension;

                            $dir = 'uploads/family_image/';
                            $path = \App\Models\Utility::upload_file($request, 'image', $fileNameToStore, $dir, []);

                            if ($path['flag'] != 1) {
                                return response()->json(['success' => false, 'message' => __($path['msg'])]);
                            }
                            
                            // Store only the filename
                            $variant->image = $fileNameToStore;
                        }
                    }
                    
                    $variant->save();

                    return response()->json(['success' => true, 'message' => __('Family added successfully.')]);

                case 'chassis':
                    // Add chassis numbers to family
                    $validator = \Validator::make($request->all(), [
                        'chassis_numbers' => 'required|array|min:1',
                        'chassis_numbers.*.number' => 'required|string|max:190',
                        'chassis_numbers.*.date' => 'nullable|date',
                        'chassis_numbers.*.location' => 'nullable|string|in:DEPOT,SHOW-ROOM',
                    ]);

                    if ($validator->fails()) {
                        return response()->json(['success' => false, 'message' => $validator->getMessageBag()->first()], 422);
                    }

                    $variant = \App\Models\ProductVariant::findOrFail($parentId);

                    // Si la famille est suivie par numéro de châssis, chaque numéro doit être unique.
                    // Pour une famille de type "référence", les doublons sont autorisés.
                    $isUnique = ($variant->tracking_type ?? 'chassis') === 'chassis';

                    if ($isUnique) {
                        $submitted = array_map(function ($c) {
                            return preg_replace('/[\x{00A0}\s]+/u', '', trim((string) $c['number']));
                        }, $request->chassis_numbers);

                        // Doublons dans la saisie elle-même
                        $submittedLower = array_map('mb_strtolower', $submitted);
                        $duplicatesInBatch = array_diff_assoc($submittedLower, array_unique($submittedLower));
                        if (!empty($duplicatesInBatch)) {
                            return response()->json([
                                'success' => false,
                                'message' => __('Numéro de châssis en double dans la saisie : ') . implode(', ', array_unique($duplicatesInBatch)),
                            ], 422);
                        }

                        // Unicité globale dans tout le stock (chassis_numbers)
                        $existingInStock = \App\Models\ChassisNumber::whereIn(\DB::raw('LOWER(TRIM(chassis_number))'), $submittedLower)
                            ->pluck('chassis_number')
                            ->all();
                        if (!empty($existingInStock)) {
                            return response()->json([
                                'success' => false,
                                'message' => __('Ce numéro de châssis existe déjà dans le stock : ') . implode(', ', $existingInStock),
                            ], 422);
                        }

                        // Unicité globale dans les commandes / factures non rejetées (chassis_order_items)
                        $invoicedConflicts = \DB::table('chassis_order_items as coi')
                            ->join('chassis_orders as co', 'co.id', '=', 'coi.chassis_order_id')
                            ->where('co.status', '!=', 'rejected')
                            ->whereIn(\DB::raw('LOWER(REPLACE(TRIM(coi.chassis_number), " ", ""))'), $submittedLower)
                            ->select('coi.chassis_number', 'co.order_number', 'co.customer_name')
                            ->get();
                        if ($invoicedConflicts->isNotEmpty()) {
                            $list = $invoicedConflicts->map(fn($c) => $c->chassis_number . ' (' . $c->order_number . ($c->customer_name ? ' - ' . $c->customer_name : '') . ')')->implode(', ');
                            return response()->json([
                                'success' => false,
                                'message' => __('Impossible d\'ajouter : numéro de châssis déjà facturé dans les commandes : ') . $list,
                            ], 422);
                        }
                    }

                    foreach ($request->chassis_numbers as $chassisData) {
                        $chassis = new \App\Models\ChassisNumber();
                        $chassis->chassis_number = trim($chassisData['number']);
                        $chassis->variant_id = $variant->id;
                        $chassis->date = isset($chassisData['date']) ? $chassisData['date'] : null;
                        $chassis->location = isset($chassisData['location']) ? $chassisData['location'] : 'DEPOT';
                        $chassis->save();
                    }

                    $variant->syncQuantityWithChassis();

                    $label = $isUnique ? __('Numéros de châssis ajoutés avec succès.') : __('Références ajoutées avec succès.');
                    return response()->json(['success' => true, 'message' => $label]);

                default:
                    return response()->json(['success' => false, 'message' => __('Action non valide')], 400);
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => __('Une erreur est survenue: ') . $e->getMessage()], 500);
        }
    }

    // Get models for a brand (supports optional ?year= and includes families_count & stock_count)
    public function getModels(Request $request, $brandId)
    {
        $yearFilter = trim((string) $request->query('year', 'all'));
        $isFiltered = ($yearFilter !== '' && $yearFilter !== 'all');

        $models = \App\Models\ProductCategorie::where('brand_id', $brandId)
            ->with('variants.chassisNumbers')
            ->get()
            ->map(function ($model) use ($isFiltered, $yearFilter) {
                $familiesCount = 0;
                $stockCount = 0;
                $showroomCount = 0;
                $depotCount = 0;

                foreach ($model->variants as $v) {
                    $matchingCh = $isFiltered
                        ? $v->chassisNumbers->filter(fn($ch) => $this->extractChassisYear($ch) === $yearFilter)
                        : $v->chassisNumbers;

                    $cnt = $matchingCh->count();
                    if (!$isFiltered || $cnt > 0) {
                        $familiesCount++;
                    }

                    foreach ($matchingCh as $ch) {
                        $stockCount++;
                        if (strtoupper((string) ($ch->location ?? '')) === 'SHOW-ROOM') {
                            $showroomCount++;
                        } else {
                            $depotCount++;
                        }
                    }
                }

                $model->families_count = $familiesCount;
                $model->stock_count    = $stockCount;
                $model->qty_showroom   = $showroomCount;
                $model->qty_depot      = $depotCount;
                return $model;
            });

        if ($isFiltered) {
            $models = $models->filter(fn($m) => ($m->stock_count ?? 0) > 0)->values();
        }

        return response()->json(['models' => $models]);
    }

    // Get families for a model (supports optional ?year=)
    public function getFamilies(Request $request, $modelId)
    {
        $yearFilter = trim((string) $request->query('year', 'all'));
        $isFiltered = ($yearFilter !== '' && $yearFilter !== 'all');
        $hasMotoTable = \Illuminate\Support\Facades\Schema::hasTable('moto_details');
        $query = \App\Models\ProductVariant::where('category_id', $modelId)->with('chassisNumbers');
        if ($hasMotoTable) {
            $query->with('motoDetail');
        }
        $families = $query->get();

        // Add SHOW-ROOM and DEPOT counts (synced with real chassis count when present, filtered by year if active)
        $families = $families->filter(function ($family) use ($isFiltered, $yearFilter) {
            if (!$isFiltered) return true;
            return $family->chassisNumbers->contains(fn($ch) => $this->extractChassisYear($ch) === $yearFilter);
        })->values();

        $families->each(function ($family) use ($hasMotoTable, $isFiltered, $yearFilter) {
            $filteredCh = $isFiltered
                ? $family->chassisNumbers->filter(fn($ch) => $this->extractChassisYear($ch) === $yearFilter)
                : $family->chassisNumbers;

            $chassisCount = $filteredCh->count();
            $total = $isFiltered ? $chassisCount : $family->available_quantity;
            $family->quantity = $total;
            $family->has_moto_details = $hasMotoTable && $family->motoDetail !== null;

            if ($chassisCount > 0) {
                $showroom = $filteredCh->filter(fn($ch) => strtoupper((string) ($ch->location ?? '')) === 'SHOW-ROOM')->count();
                $family->qty_showroom = $showroom;
                $family->qty_depot = max(0, $chassisCount - $showroom);
            } else {
                $family->qty_showroom = 0;
                $family->qty_depot = $total;
            }
        });
        
        return response()->json(['families' => $families]);
    }

    // Get products (chassis numbers) for a family (supports optional ?year=)
    public function getProducts(Request $request, $familyId)
    {
        $yearFilter = trim((string) $request->query('year', 'all'));
        $isFiltered = ($yearFilter !== '' && $yearFilter !== 'all');

        $variant = \App\Models\ProductVariant::with('chassisNumbers')->find($familyId);
        if (!$variant) {
            return response()->json(['products' => [], 'counters' => null]);
        }

        $chassisList = $isFiltered
            ? $variant->chassisNumbers->filter(fn($ch) => $this->extractChassisYear($ch) === $yearFilter)->values()
            : $variant->chassisNumbers;

        $products = $chassisList->map(function($chassis) use ($variant) {
            return [
                'id' => $chassis->id,
                'name' => $variant->name,
                'chassis_number' => $chassis->chassis_number,
                'date' => $chassis->date ? date('Y-m-d', strtotime($chassis->date)) : null,
                'location' => $chassis->location ?: 'DEPOT' // Valeur par défaut
            ];
        });

        // Utiliser le compte réel des châssis lorsqu'ils existent, sinon quantity (>= 0)
        $chassisCount = $chassisList->count();
        if ($chassisCount > 0 || $isFiltered) {
            $showroom = $chassisList->filter(fn($ch) => strtoupper((string) ($ch->location ?? '')) === 'SHOW-ROOM')->count();
            $depot = max(0, $chassisCount - $showroom);
            $total = $chassisCount;
        } else {
            $total = $variant->available_quantity;
            $showroom = 0;
            $depot = $total;
        }

        $counters = [
            'total' => $total,
            'depot' => $depot,
            'showroom' => $showroom
        ];

        return response()->json([
            'products' => $products,
            'counters' => $counters,
            'tracking_type' => $variant->tracking_type ?? 'chassis',
            'family_name' => $variant->name,
        ]);
    }

    // Page d'impression des étiquettes (QR / code-barres) pour une famille
    public function printLabels(Request $request, $id)
    {
        $family = \App\Models\ProductVariant::with(['category.brand', 'chassisNumbers'])->findOrFail($id);

        $template  = (int) $request->get('template', 1);
        if (!in_array($template, [1, 2, 3])) {
            $template = 1;
        }
        $withPrice = $request->boolean('price', true);
        $chassisId = $request->get('chassis');

        // Dimensions par défaut (mm) par modèle, surchargées par la requête
        $defaults = [
            1 => ['w' => 50, 'h' => 25],
            2 => ['w' => 50, 'h' => 25],
            3 => ['w' => 58, 'h' => 40],
        ];
        $w = (float) $request->get('w', $defaults[$template]['w']);
        $h = (float) $request->get('h', $defaults[$template]['h']);
        if ($w < 10 || $w > 300) { $w = $defaults[$template]['w']; }
        if ($h < 10 || $h > 300) { $h = $defaults[$template]['h']; }

        // Orientation : on garantit le sens demandé en réarrangeant largeur/hauteur
        $orientation = $request->get('orientation', 'portrait') === 'landscape' ? 'landscape' : 'portrait';
        if ($orientation === 'portrait' && $w > $h) {
            [$w, $h] = [$h, $w];
        } elseif ($orientation === 'landscape' && $h > $w) {
            [$w, $h] = [$h, $w];
        }
        $labelWidth  = $w . 'mm';
        $labelHeight = $h . 'mm';

        $brand = optional(optional($family->category)->brand)->name ?? '';
        $model = optional($family->category)->name ?? '';
        $trackingType = $family->tracking_type ?? 'chassis';
        $codeLabel = $trackingType === 'ref' ? __('Réf') : __('N° Châssis');

        // Construire la liste des valeurs à imprimer
        if ($trackingType === 'ref') {
            // Référence héritée : famille -> modèle -> marque
            $inheritedRef = $family->reference
                ?: (optional($family->category)->reference
                    ?: optional(optional($family->category)->brand)->reference);

            if (!empty($inheritedRef)) {
                $values = collect([$inheritedRef]);
            } else {
                $values = $family->chassisNumbers->pluck('chassis_number')->filter()->unique()->values();
                if ($values->isEmpty()) {
                    $values = collect([$family->name]);
                }
            }
        } else {
            $chassis = $family->chassisNumbers;
            if ($chassisId) {
                $chassis = $chassis->where('id', $chassisId);
            }
            $values = $chassis->pluck('chassis_number')->filter()->values();
            if ($values->isEmpty()) {
                $values = collect([$family->name]);
            }
        }

        return view('brand.print', [
            'family'       => $family,
            'brand'        => $brand,
            'model'        => $model,
            'template'     => $template,
            'withPrice'    => $withPrice,
            'values'       => $values,
            'codeLabel'    => $codeLabel,
            'trackingType' => $trackingType,
            'labelWidth'   => $labelWidth,
            'labelHeight'  => $labelHeight,
        ]);
    }
    
    // Analyser tout le stock par emplacement
    public function analyzeAllStock()
    {
        try {
            // Récupérer tous les numéros de châssis avec leurs variantes
            $allChassis = \App\Models\ChassisNumber::with('variant.category.brand')->get();
            
            // Utiliser les quantities des variantes comme total global
            $allVariants = \App\Models\ProductVariant::all();
            $totalGlobal = $allVariants->sum('quantity');
            $realShowroomGlobal = $allChassis->where('location', 'SHOW-ROOM')->count();
            $realDepotGlobal = $allChassis->where('location', 'DEPOT')->count();
            
            // Toujours garantir que total = showroom + depot
            // Si des chassis réels existent, les utiliser et ajuster le total
            if ($realShowroomGlobal + $realDepotGlobal > 0) {
                $showroomGlobal = $realShowroomGlobal;
                $depotGlobal = $realDepotGlobal;
                $totalGlobal = $showroomGlobal + $depotGlobal;
            } else {
                // Pas de chassis réels, tout en dépôt
                $showroomGlobal = 0;
                $depotGlobal = $totalGlobal;
            }
            
            $stockAnalysis = [
                'total_global' => $totalGlobal,
                'depot_global' => $depotGlobal,
                'showroom_global' => $showroomGlobal,
                'by_brand' => [],
                'by_family' => [],
                'details' => []
            ];
            
            // Analyser par marque — inclure toutes les marques (avec ou sans chassis)
            $allBrands = \App\Models\Brand::with(['categories.variants'])->get();
            foreach ($allBrands as $brand) {
                $brandVariants = \App\Models\ProductVariant::whereHas('category', function($q) use ($brand) {
                    $q->where('brand_id', $brand->id);
                })->get();
                $brandTotal = $brandVariants->sum('quantity');
                $brandVariantIds = $brandVariants->pluck('id');
                $brandChassis = $allChassis->filter(fn($c) => $brandVariantIds->contains($c->variant_id ?? null));
                $brandShowroom = $brandChassis->where('location', 'SHOW-ROOM')->count();
                $brandDepot    = $brandChassis->where('location', 'DEPOT')->count();
                // Garantir la cohérence : total = showroom + depot
                if ($brandShowroom + $brandDepot > 0) {
                    $brandTotal = $brandShowroom + $brandDepot;
                } else {
                    $brandDepot = $brandTotal;
                }
                $stockAnalysis['by_brand'][$brand->name] = [
                    'total'   => $brandTotal,
                    'depot'   => $brandDepot,
                    'showroom'=> $brandShowroom,
                ];
            }

            // Analyser par famille — inclure toutes les variantes (avec ou sans chassis)
            foreach ($allVariants as $variant) {
                $familyName    = $variant->name ?? 'Non assigné';
                $familyTotal   = $variant->quantity ?? 0;
                $familyChassis = $allChassis->where('variant_id', $variant->id);
                $familyShowroom= $familyChassis->where('location', 'SHOW-ROOM')->count();
                $familyDepot   = $familyChassis->where('location', 'DEPOT')->count();
                // Garantir la cohérence : total = showroom + depot
                if ($familyShowroom + $familyDepot > 0) {
                    $familyTotal = $familyShowroom + $familyDepot;
                } else {
                    $familyDepot = $familyTotal;
                }
                $stockAnalysis['by_family'][$familyName] = [
                    'total'   => $familyTotal,
                    'depot'   => $familyDepot,
                    'showroom'=> $familyShowroom,
                ];
            }
            
            // Détails pour debug
            $stockAnalysis['details'] = $allChassis->take(10)->map(function($chassis) {
                return [
                    'chassis_number' => $chassis->chassis_number,
                    'location' => $chassis->location,
                    'brand' => $chassis->variant->category->brand->name ?? 'N/A',
                    'family' => $chassis->variant->name ?? 'N/A',
                ];
            });
            
            return response()->json(['success' => true, 'analysis' => $stockAnalysis]);
            
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    
    // Edit Chassis Number
    public function editChassis($id)
    {
        try {
            $chassis = \App\Models\ChassisNumber::with('variant')->findOrFail($id);
            return response()->json(['chassis' => $chassis]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => __('Chassis not found: ') . $e->getMessage()], 404);
        }
    }
    
    // Update Chassis Number
    public function updateChassis(Request $request, $id)
    {
        try {
            $chassis = \App\Models\ChassisNumber::findOrFail($id);
            
            $validator = \Validator::make($request->all(), [
                'chassis_number' => 'required|string|max:190',
                'date' => 'nullable|date',
                'location' => 'nullable|string|in:DEPOT,SHOW-ROOM',
            ]);

            if ($validator->fails()) {
                return response()->json(['success' => false, 'message' => $validator->getMessageBag()->first()], 422);
            }

            $cleanCh = preg_replace('/[\x{00A0}\s]+/u', '', trim((string) $request->chassis_number));
            $variant = $chassis->variant;
            $isUnique = !$variant || (($variant->tracking_type ?? 'chassis') === 'chassis');

            if ($isUnique && $cleanCh !== '') {
                $chKey = mb_strtolower($cleanCh);
                $dupStock = \App\Models\ChassisNumber::where('id', '!=', $chassis->id)
                    ->whereRaw('LOWER(REPLACE(TRIM(chassis_number), " ", "")) = ?', [$chKey])
                    ->exists();
                if ($dupStock) {
                    return response()->json([
                        'success' => false,
                        'message' => __('Ce numéro de châssis existe déjà ailleurs dans le stock.'),
                    ], 422);
                }

                $dupOrder = \DB::table('chassis_order_items as coi')
                    ->join('chassis_orders as co', 'co.id', '=', 'coi.chassis_order_id')
                    ->where('co.status', '!=', 'rejected')
                    ->whereRaw('LOWER(REPLACE(TRIM(coi.chassis_number), " ", "")) = ?', [$chKey])
                    ->select('co.order_number', 'co.customer_name')
                    ->first();
                if ($dupOrder) {
                    return response()->json([
                        'success' => false,
                        'message' => __('Impossible : ce numéro de châssis est déjà facturé (Commande :num).', ['num' => $dupOrder->order_number]),
                    ], 422);
                }
            }

            $chassis->chassis_number = $cleanCh;
            $chassis->date = $request->date;
            $chassis->location = $request->location ?? 'DEPOT';
            $chassis->save();

            return response()->json(['success' => true, 'message' => __('Chassis updated successfully.')]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => __('Error updating chassis: ') . $e->getMessage()], 500);
        }
    }
    
    // Delete Chassis Number
    public function deleteChassis($id)
    {
        try {
            $chassis = \App\Models\ChassisNumber::findOrFail($id);
            $variant = $chassis->variant;
            $chassis->delete();
            if ($variant) {
                $variant->syncQuantityWithChassis();
            }
            return response()->json(['success' => true, 'message' => __('Chassis deleted successfully.')]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => __('Error deleting chassis: ') . $e->getMessage()], 500);
        }
    }

    // Quick search by chassis number (or brand / model / family) -> jump straight into the Family
    public function searchChassis(Request $request)
    {
        try {
            $q = trim((string) $request->query('q', ''));
            if (mb_strlen($q) < 2) {
                return response()->json(['results' => [], 'invoiced' => []]);
            }

            $tokens = array_values(array_filter(preg_split('/\s+/', $q)));

            $stockQuery = \DB::table('chassis_numbers as cn')
                ->join('product_variants as pv', 'pv.id', '=', 'cn.variant_id')
                ->join('product_categories as pc', 'pc.id', '=', 'pv.category_id')
                ->join('brands as b', 'b.id', '=', 'pc.brand_id')
                ->select(
                    'cn.id as chassis_id',
                    'cn.chassis_number',
                    'cn.date',
                    'cn.location',
                    'pv.id as family_id',
                    'pv.name as family_name',
                    'pc.id as model_id',
                    'pc.name as model_name',
                    'b.id as brand_id',
                    'b.name as brand_name'
                );

            foreach ($tokens as $tk) {
                $like = '%' . $tk . '%';
                $stockQuery->where(function ($sub) use ($like) {
                    $sub->where('cn.chassis_number', 'LIKE', $like)
                        ->orWhere('pv.name', 'LIKE', $like)
                        ->orWhere('pc.name', 'LIKE', $like)
                        ->orWhere('b.name', 'LIKE', $like);
                });
            }

            $results = $stockQuery->orderByRaw('CASE WHEN cn.chassis_number LIKE ? THEN 0 ELSE 1 END', ['%' . $q . '%'])
                ->limit(25)
                ->get();

            // Also check non-rejected invoiced chassis so the admin immediately sees if it was already sold
            $cleanQ = preg_replace('/[\x{00A0}\s]+/u', '', $q);
            $invoiced = [];
            if (mb_strlen($cleanQ) >= 4) {
                $invoiced = \DB::table('chassis_order_items as coi')
                    ->join('chassis_orders as co', 'co.id', '=', 'coi.chassis_order_id')
                    ->whereIn('co.status', ['validated', 'pending'])
                    ->where('coi.chassis_number', 'LIKE', '%' . $cleanQ . '%')
                    ->select('coi.chassis_number', 'co.order_number', 'co.customer_name', 'co.status', 'co.created_at')
                    ->orderByDesc('co.id')
                    ->limit(5)
                    ->get();
            }

            return response()->json([
                'results'  => $results,
                'invoiced' => $invoiced,
            ]);
        } catch (\Exception $e) {
            return response()->json(['results' => [], 'invoiced' => [], 'error' => $e->getMessage()], 200);
        }
    }

    // ==================== Import / Export ====================

    // Export the stock (Marque → Modèle → Famille → Numéro de châssis) with optional date range
    public function exportStock(Request $request)
    {
        if (\Auth::user()->type !== 'Owner' && !\Auth::user()->can('Manage Brands') && !\Auth::user()->can('Manage Products') && !\Auth::user()->can('Show Products')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $from = $request->input('from_date');
        $to   = $request->input('to_date');

        $name = 'Stock_Moto_' . date('Y-m-d_His') . '.xlsx';

        return Excel::download(new StockExport($from, $to), $name);
    }

    // Download an empty import template with example rows
    public function downloadTemplate()
    {
        if (\Auth::user()->type !== 'Owner' && !\Auth::user()->can('Manage Brands') && !\Auth::user()->can('Manage Products') && !\Auth::user()->can('Create Products')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        return Excel::download(new StockTemplateExport(), 'Modele_Import_Stock.xlsx');
    }

    // Clear all stock (chassis_numbers, product_variants, product_categories) while keeping all Brands & Orders intact
    public function clearStock(Request $request)
    {
        if (\Auth::user()->type !== 'Owner' && !\Auth::user()->can('Delete Brand') && !\Auth::user()->can('Manage Brands')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $expectedPin = (string) (config('app.chassis_edit_pin') ?: env('CHASSIS_EDIT_PIN', '1234'));
        $providedPin = trim((string) $request->input('pin', ''));
        if ($providedPin === '' || !hash_equals($expectedPin, $providedPin)) {
            return redirect()->back()->with('error', __('Code PIN incorrect. Réinitialisation du stock annulée.'));
        }

        if (strtoupper(trim((string) $request->input('confirm_text', ''))) !== 'VIDER') {
            return redirect()->back()->with('error', __('Veuillez saisir VIDER pour confirmer la réinitialisation du stock.'));
        }

        try {
            \DB::statement('SET FOREIGN_KEY_CHECKS=0');
            \DB::table('chassis_numbers')->truncate();
            \DB::table('product_variants')->truncate();
            \DB::table('product_categories')->truncate();
            \DB::statement('SET FOREIGN_KEY_CHECKS=1');

            return redirect()->route('brands.index')->with('success', __('Stock vidé avec succès ! Toutes les marques et les commandes ont été conservées. Vous pouvez maintenant importer votre fichier Modele_Import_Stock.'));
        } catch (\Exception $e) {
            try { \DB::statement('SET FOREIGN_KEY_CHECKS=1'); } catch (\Throwable $t) {}
            return redirect()->back()->with('error', __('Erreur lors de la réinitialisation du stock : ') . $e->getMessage());
        }
    }

    // Import the stock from an xlsx/csv file following the template (adds only new chassis numbers, preserves exact dates)
    public function importStock(Request $request)
    {
        if (\Auth::user()->type !== 'Owner' && !\Auth::user()->can('Manage Brands') && !\Auth::user()->can('Manage Products') && !\Auth::user()->can('Create Products')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'import_file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ], [
            'import_file.mimes' => __('Format non accepté ! Utilisez un fichier XLSX, XLS ou CSV.'),
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        try {
            $sheets = Excel::toArray([], $request->file('import_file'));
            $rows   = $sheets[0] ?? [];

            if (empty($rows)) {
                return redirect()->back()->with('error', __('Le fichier est vide.'));
            }

            // Locate the header row and build a column index map (ignores extra helper columns like count "20")
            $colMap     = null;
            $startIndex = 0;
            foreach ($rows as $index => $row) {
                $map = $this->mapHeaderColumns($row);
                if ($map !== null) {
                    $colMap     = $map;
                    $startIndex = $index + 1;
                    break;
                }
            }

            if ($colMap === null || !isset($colMap['chassis'])) {
                return redirect()->back()->with('error', __('En-têtes introuvables. Utilisez le modèle fourni (Marque, Modèle, Famille, Numéro de châssis, Date, Lieu).'));
            }

            $imported        = 0;
            $skippedInvoiced = 0;
            $skippedExisting = 0;
            $skippedEmpty    = 0;
            $invalidDates    = 0;
            $touchedVariants = [];
            $seenInFile      = [];

            $importedDetails    = [];
            $invoicedDetails    = [];
            $existingDetails    = [];
            $emptyDetails       = [];
            $invalidDateDetails = [];

            // Pre-load all already-invoiced (non-rejected) chassis numbers from /chassis-orders for O(1) lookup
            $invoicedMap = [];
            \DB::table('chassis_order_items as coi')
                ->join('chassis_orders as co', 'co.id', '=', 'coi.chassis_order_id')
                ->where('co.status', '!=', 'rejected')
                ->whereNotNull('coi.chassis_number')
                ->where('coi.chassis_number', '!=', '')
                ->select('coi.chassis_number', 'co.order_number', 'co.customer_name', 'co.status', 'co.created_at')
                ->orderByDesc('co.id')
                ->get()
                ->each(function ($rec) use (&$invoicedMap) {
                    $k = mb_strtolower(preg_replace('/[\x{00A0}\s]+/u', '', trim((string) $rec->chassis_number)));
                    if ($k !== '' && !isset($invoicedMap[$k])) {
                        $invoicedMap[$k] = $rec;
                    }
                });

            // Carry-forward values for merged/grouped rows (e.g. line 40..59 sharing Marque/Modèle/Famille/Date/Lieu)
            $lastBrand  = '';
            $lastModel  = '';
            $lastFamily = '';
            $lastDate   = null;
            $lastLieu   = '';

            for ($i = $startIndex; $i < count($rows); $i++) {
                $row      = $rows[$i];
                $excelRow = $i + 1;

                $rawBrand   = isset($colMap['marque']) ? trim((string) ($row[$colMap['marque']] ?? '')) : '';
                $rawModel   = isset($colMap['modele']) ? trim((string) ($row[$colMap['modele']] ?? '')) : '';
                $rawFamily  = isset($colMap['famille']) ? trim((string) ($row[$colMap['famille']] ?? '')) : '';
                $rawChassis = $row[$colMap['chassis']] ?? '';
                // Clean chassis string (remove spaces/NBSP/newlines without altering alphanumeric characters)
                $chassisNo = preg_replace('/[\x{00A0}\s]+/u', '', trim((string) $rawChassis));
                $rawDate   = isset($colMap['date']) ? ($row[$colMap['date']] ?? null) : null;
                $rawLieu   = isset($colMap['lieu']) ? trim((string) ($row[$colMap['lieu']] ?? '')) : '';

                // Update carry-forward context whenever cells are explicitly provided
                if ($rawBrand !== '') {
                    $lastBrand = $rawBrand;
                }
                if ($rawModel !== '') {
                    $lastModel = $rawModel;
                }
                if ($rawFamily !== '') {
                    $lastFamily = $rawFamily;
                }
                if ($rawDate !== null && trim((string) $rawDate) !== '') {
                    $lastDate = $rawDate;
                }
                if ($rawLieu !== '') {
                    $lastLieu = $rawLieu;
                }

                // Skip rows with no chassis number
                if ($chassisNo === '') {
                    $nonEmptyCells = array_values(array_filter(array_map(fn($v) => trim((string) $v), $row), fn($v) => $v !== ''));
                    if (!empty($nonEmptyCells)) {
                        $skippedEmpty++;
                        $emptyDetails[] = [
                            'row'     => $excelRow,
                            'preview' => implode(' | ', array_slice($nonEmptyCells, 0, 5)),
                            'reason'  => __('Aucun numéro de châssis'),
                        ];
                    }
                    continue;
                }

                $brandName     = $rawBrand !== '' ? $rawBrand : $lastBrand;
                $modelName     = $rawModel !== '' ? $rawModel : $lastModel;
                $familyName    = $rawFamily !== '' ? $rawFamily : $lastFamily;
                $effectiveDate = ($rawDate !== null && trim((string) $rawDate) !== '') ? $rawDate : $lastDate;
                $effectiveLieu = $rawLieu !== '' ? $rawLieu : $lastLieu;

                if ($brandName === '' && $modelName === '' && $familyName === '') {
                    $skippedEmpty++;
                    $emptyDetails[] = [
                        'row'     => $excelRow,
                        'preview' => $chassisNo,
                        'reason'  => __('Marque / Modèle / Famille manquants'),
                    ];
                    continue;
                }

                // Duplicate guard inside the same Excel file (case-insensitive)
                $chassisKey = mb_strtolower($chassisNo);
                if (isset($seenInFile[$chassisKey])) {
                    $skippedExisting++;
                    $existingDetails[] = [
                        'row'     => $excelRow,
                        'chassis' => $chassisNo,
                        'brand'   => $brandName,
                        'model'   => $modelName,
                        'family'  => $familyName,
                        'date'    => $this->parseImportDate($effectiveDate) ?? '-',
                        'reason'  => __('Doublon dans le fichier (déjà vu à la ligne :line)', ['line' => $seenInFile[$chassisKey]]),
                    ];
                    continue;
                }
                $seenInFile[$chassisKey] = $excelRow;

                // Global check #1: NEVER import a chassis number that is ALREADY invoiced / ordered in /chassis-orders (pending or validated)
                if (isset($invoicedMap[$chassisKey])) {
                    $inv = $invoicedMap[$chassisKey];
                    $skippedInvoiced++;
                    $stLabel = $inv->status === 'validated' ? __('Validée') : __('En attente');
                    $invDate = !empty($inv->created_at) ? date('Y-m-d', strtotime($inv->created_at)) : '-';
                    $invoicedDetails[] = [
                        'row'           => $excelRow,
                        'chassis'       => $chassisNo,
                        'brand'         => $brandName,
                        'model'         => $modelName,
                        'family'        => $familyName,
                        'order_number'  => $inv->order_number,
                        'customer_name' => $inv->customer_name ?: '-',
                        'status'        => $stLabel,
                        'order_date'    => $invDate,
                    ];
                    continue;
                }

                // Global check #2: NEVER duplicate or overwrite an already-existing chassis number in stock
                $existingChassis = ChassisNumber::with('variant.category.brand')
                    ->whereRaw('LOWER(REPLACE(TRIM(chassis_number), " ", "")) = ?', [$chassisKey])
                    ->first();
                if ($existingChassis) {
                    $skippedExisting++;
                    $exVar   = $existingChassis->variant;
                    $exCat   = $exVar ? $exVar->category : null;
                    $exBrand = $exCat ? $exCat->brand : null;
                    $exPath  = trim(implode(' → ', array_filter([
                        $exBrand ? $exBrand->name : null,
                        $exCat ? $exCat->name : null,
                        $exVar ? $exVar->name : null,
                    ])));
                    $existingDetails[] = [
                        'row'     => $excelRow,
                        'chassis' => $chassisNo,
                        'brand'   => $brandName,
                        'model'   => $modelName,
                        'family'  => $familyName,
                        'date'    => $existingChassis->date ?: '-',
                        'reason'  => __('Déjà en stock') . ($exPath ? ' (' . $exPath . ')' : '') . ($existingChassis->location ? ' • ' . $existingChassis->location : ''),
                    ];
                    continue;
                }

                $brandName  = $brandName !== '' ? $brandName : 'Non assigné';
                $modelName  = $modelName !== '' ? $modelName : 'Non assigné';
                $familyName = $familyName !== '' ? $familyName : 'Non assigné';

                $brand = $this->firstOrCreateCaseInsensitive(
                    Brand::class,
                    ['name' => $brandName],
                    ['name' => $brandName, 'brand_img' => null]
                );

                $category = $this->firstOrCreateCaseInsensitive(
                    ProductCategorie::class,
                    ['name' => $modelName, 'brand_id' => $brand->id],
                    ['name' => $modelName, 'brand_id' => $brand->id]
                );

                $variant = $this->firstOrCreateCaseInsensitive(
                    ProductVariant::class,
                    ['name' => $familyName, 'category_id' => $category->id],
                    ['name' => $familyName, 'category_id' => $category->id, 'price' => 0, 'quantity' => 0]
                );

                $parsedDate = $this->parseImportDate($effectiveDate);
                if ($effectiveDate !== null && trim((string) $effectiveDate) !== '' && $parsedDate === null) {
                    $invalidDates++;
                    $invalidDateDetails[] = [
                        'row'      => $excelRow,
                        'chassis'  => $chassisNo,
                        'raw_date' => (string) $effectiveDate,
                    ];
                }

                $normLocation = $this->normalizeLocation($effectiveLieu);

                $chassis = new ChassisNumber();
                $chassis->chassis_number = $chassisNo;
                $chassis->variant_id     = $variant->id;
                $chassis->date           = $parsedDate;
                $chassis->location       = $normLocation;
                $chassis->save();

                $touchedVariants[$variant->id] = true;
                $imported++;
                $importedDetails[] = [
                    'row'      => $excelRow,
                    'chassis'  => $chassisNo,
                    'brand'    => $brand->name,
                    'model'    => $category->name,
                    'family'   => $variant->name,
                    'date'     => $parsedDate ?: '-',
                    'location' => $normLocation,
                ];
            }

            // Keep variant quantities strictly synced with real chassis count
            foreach (array_keys($touchedVariants) as $variantId) {
                $variant = ProductVariant::find($variantId);
                if ($variant) {
                    $variant->quantity = $variant->chassisNumbers()->count();
                    $variant->save();
                }
            }

            $message = __(':imported nouveau(x) numéro(s) de châssis importé(s).', ['imported' => $imported]);
            if ($skippedInvoiced > 0) {
                $message .= ' ' . __('⚠ :count déjà facturé(s) dans les commandes (bloqué(s)).', ['count' => $skippedInvoiced]);
            }
            if ($skippedExisting > 0) {
                $message .= ' ' . __(':count déjà en stock ignoré(s).', ['count' => $skippedExisting]);
            }
            if ($skippedEmpty > 0) {
                $message .= ' ' . __(':count ligne(s) vide(s) ignorée(s).', ['count' => $skippedEmpty]);
            }
            if ($invalidDates > 0) {
                $message .= ' ' . __('Attention : :count date(s) non reconnue(s).', ['count' => $invalidDates]);
            }

            $importReport = [
                'file_name'         => $request->file('import_file')->getClientOriginalName(),
                'imported_count'    => $imported,
                'invoiced_count'    => $skippedInvoiced,
                'existing_count'    => $skippedExisting,
                'empty_count'       => $skippedEmpty,
                'invalid_dates'     => $invalidDates,
                'imported_rows'     => $importedDetails,
                'invoiced_rows'     => $invoicedDetails,
                'existing_rows'     => $existingDetails,
                'empty_rows'        => $emptyDetails,
                'invalid_date_rows' => $invalidDateDetails,
            ];

            return redirect()->route('brands.index')
                ->with('success', $message)
                ->with('import_report', $importReport);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', __('Erreur lors de l\'import: ') . $e->getMessage());
        }
    }

    // Build a column-index map from a potential header row, or null if not a header
    private function mapHeaderColumns(array $row)
    {
        $map = [];
        foreach ($row as $index => $value) {
            $key = $this->normalizeHeader((string) $value);
            if ($key === '') {
                continue;
            }
            if (\Illuminate\Support\Str::contains($key, 'marque')) {
                $map['marque'] = $index;
            } elseif (\Illuminate\Support\Str::contains($key, 'modele')) {
                $map['modele'] = $index;
            } elseif (\Illuminate\Support\Str::contains($key, 'famille') || \Illuminate\Support\Str::contains($key, 'designation')) {
                $map['famille'] = $index;
            } elseif (\Illuminate\Support\Str::contains($key, 'chassis') || \Illuminate\Support\Str::contains($key, 'numero') || $key === 'ref' || $key === 'reference') {
                $map['chassis'] = $index;
            } elseif (\Illuminate\Support\Str::contains($key, 'date')) {
                $map['date'] = $index;
            } elseif (\Illuminate\Support\Str::contains($key, 'lieu') || \Illuminate\Support\Str::contains($key, 'location') || \Illuminate\Support\Str::contains($key, 'emplacement') || \Illuminate\Support\Str::contains($key, 'depot') || \Illuminate\Support\Str::contains($key, 'showroom')) {
                $map['lieu'] = $index;
            }
        }

        // Consider it a valid header only if it identifies the chassis column
        return isset($map['chassis']) ? $map : null;
    }

    // Normalize a header label: lowercase, strip accents and non-letters
    private function normalizeHeader(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = strtr($value, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'û' => 'u', 'ù' => 'u', 'ü' => 'u',
            'ç' => 'c',
        ]);
        return preg_replace('/[^a-z]/', '', $value);
    }

    // Parse a date coming from Excel (serial number, Y-m-d, d/m/Y, m/d/Y like 11/20/2026, etc.) into exact Y-m-d
    private function parseImportDate($value)
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }

        // 1. Excel serial date number (e.g. 46049 -> 2026-01-27)
        if (is_numeric($str)) {
            $num = (float) $str;
            if ($num > 20000 && $num < 90000) {
                try {
                    return ExcelDate::excelToDateTimeObject($num, new \DateTimeZone('UTC'))->format('Y-m-d');
                } catch (\Exception $e) {
                    // fall through
                }
            }
        }

        // 2. ISO format YYYY-MM-DD or YYYY/MM/DD (with optional time)
        if (preg_match('/^(\d{4})[\/\-\.](\d{1,2})[\/\-\.](\d{1,2})/', $str, $m)) {
            $y = (int) $m[1]; $mo = (int) $m[2]; $d = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
        }

        // 3. Slash/dash/dot formats: DD/MM/YYYY or MM/DD/YYYY (handles both 20/11/2026 and 11/20/2026 accurately!)
        if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{2,4})/', $str, $m)) {
            $p1 = (int) $m[1];
            $p2 = (int) $m[2];
            $y  = (int) $m[3];
            if ($y < 100) {
                $y += 2000;
            }
            if ($p1 > 12 && $p2 <= 12 && checkdate($p2, $p1, $y)) {
                // Definitely DD/MM/YYYY (e.g. 20/11/2026)
                return sprintf('%04d-%02d-%02d', $y, $p2, $p1);
            }
            if ($p2 > 12 && $p1 <= 12 && checkdate($p1, $p2, $y)) {
                // Definitely MM/DD/YYYY (e.g. 11/20/2026)
                return sprintf('%04d-%02d-%02d', $y, $p1, $p2);
            }
            // Ambiguous (both <= 12): French/Moroccan standard DD/MM/YYYY
            if (checkdate($p2, $p1, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $p2, $p1);
            }
            if (checkdate($p1, $p2, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $p1, $p2);
            }
        }

        // 4. Fallback Carbon::parse
        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    // Normalize the location to DEPOT or SHOW-ROOM (default DEPOT)
    private function normalizeLocation($value): string
    {
        $key = $this->normalizeHeader((string) $value);
        if (\Illuminate\Support\Str::contains($key, 'showroom') || \Illuminate\Support\Str::contains($key, 'show')) {
            return 'SHOW-ROOM';
        }
        return 'DEPOT';
    }

    // Case-insensitive first-or-create for import records (BECANE == BECAne)
    private function firstOrCreateCaseInsensitive($modelClass, array $match, array $create = [])
    {
        $query = $modelClass::query();
        foreach ($match as $key => $value) {
            if (is_string($value)) {
                $query->whereRaw('LOWER(' . $key . ') = ?', [mb_strtolower($value)]);
            } else {
                $query->where($key, $value);
            }
        }

        $instance = $query->first();
        if ($instance) {
            return $instance;
        }

        return $modelClass::create($create);
    }

    // ==================== Moto Details (Vitrine 5-Step Wizard) ====================

    public function getMotoDetails($id)
    {
        try {
            $variant = \App\Models\ProductVariant::with(['category.brand', 'chassisNumbers'])->findOrFail($id);
            $detail = \Illuminate\Support\Facades\Schema::hasTable('moto_details')
                ? \App\Models\MotoDetail::where('variant_id', $variant->id)->first()
                : null;

            $mediaBase = rtrim(\App\Models\Utility::get_file('uploads/moto_details/'), '/') . '/';
            $familyImgBase = rtrim(\App\Models\Utility::get_file('uploads/family_image/'), '/') . '/';

            return response()->json([
                'success' => true,
                'variant' => [
                    'id'          => $variant->id,
                    'name'        => $variant->name,
                    'price'       => $variant->price,
                    'quantity'    => $variant->available_quantity,
                    'image'       => $variant->image ? $familyImgBase . $variant->image : null,
                    'model_name'  => optional($variant->category)->name,
                    'brand_name'  => optional(optional($variant->category)->brand)->name,
                ],
                'detail' => $detail,
                'defaults' => [
                    'detail_sections' => \App\Models\MotoDetail::defaultDetailSections(),
                    'specs'           => \App\Models\MotoDetail::defaultSpecs(),
                ],
                'media_base' => $mediaBase,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function saveMotoDetails(Request $request, $id)
    {
        try {
            $variant = \App\Models\ProductVariant::findOrFail($id);

            $validator = \Validator::make($request->all(), [
                'hero_image_file'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:6144',
                'gallery_files.*'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:6144',
                'video_file_upload' => 'nullable|mimes:mp4,webm,ogg,mov|max:51200',
                'manual_pdf_file'   => 'nullable|mimes:pdf|max:20480',
                'detail_images.*'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:6144',
            ]);

            if ($validator->fails()) {
                return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
            }

            $detail = \App\Models\MotoDetail::firstOrNew(['variant_id' => $variant->id]);
            $uploadDir = public_path('storage/uploads/moto_details');
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0775, true);
            }

            $saveUpload = function ($file, $prefix) use ($uploadDir, $variant) {
                $ext = strtolower($file->getClientOriginalExtension());
                $name = $prefix . '_v' . $variant->id . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
                $file->move($uploadDir, $name);
                return $name;
            };

            // Step 1/5: Présentation & Points clés
            $detail->tagline           = $request->input('tagline');
            $detail->presentation_text = $request->input('presentation_text');
            $detail->display_price     = $request->input('display_price');
            $detail->badge_label       = $request->input('badge_label');
            $detail->permit_label      = $request->input('permit_label');
            $detail->cylindree         = $request->input('cylindree');
            $detail->puissance         = $request->input('puissance');
            $detail->couple            = $request->input('couple');
            $detail->poids             = $request->input('poids');

            $colors = json_decode($request->input('colors_json', '[]'), true);
            $detail->colors = is_array($colors) ? array_values(array_filter($colors, fn($c) => !empty($c['name']) || !empty($c['hex']))) : [];

            $highlights = json_decode($request->input('highlights_json', '[]'), true);
            $detail->highlights = is_array($highlights) ? array_values(array_filter(array_map('trim', $highlights))) : [];

            // Step 2/5: Financement / LOA
            $detail->enable_financing        = filter_var($request->input('enable_financing', false), FILTER_VALIDATE_BOOLEAN);
            $detail->financing_title         = $request->input('financing_title');
            $detail->financing_subtitle      = $request->input('financing_subtitle');
            $detail->financing_monthly_price = $request->input('financing_monthly_price');
            $detail->financing_duration      = $request->input('financing_duration');
            $detail->financing_note          = $request->input('financing_note');

            // Step 3/5: Médias (Hero image, Gallery, Video URL/File, Manual PDF)
            if ($request->boolean('remove_hero_image')) {
                $detail->hero_image = null;
            }
            if ($request->hasFile('hero_image_file')) {
                $detail->hero_image = $saveUpload($request->file('hero_image_file'), 'hero');
            }

            $existingGallery = json_decode($request->input('existing_gallery_json', '[]'), true);
            if (!is_array($existingGallery)) {
                $existingGallery = [];
            }
            if ($request->hasFile('gallery_files')) {
                foreach ($request->file('gallery_files') as $gFile) {
                    if ($gFile && $gFile->isValid()) {
                        $existingGallery[] = $saveUpload($gFile, 'gallery');
                    }
                }
            }
            $detail->gallery_images = array_values($existingGallery);

            $detail->video_url = trim((string) $request->input('video_url', '')) ?: null;
            if ($request->boolean('remove_video_file')) {
                $detail->video_file = null;
            }
            if ($request->hasFile('video_file_upload')) {
                $detail->video_file = $saveUpload($request->file('video_file_upload'), 'video');
            }

            if ($request->boolean('remove_manual_pdf')) {
                $detail->manual_pdf = null;
            }
            if ($request->hasFile('manual_pdf_file')) {
                $detail->manual_pdf = $saveUpload($request->file('manual_pdf_file'), 'manual');
            }

            // Step 4/5: Dans le détail (sections + per-section image uploads)
            $sections = json_decode($request->input('detail_sections_json', '[]'), true);
            if (!is_array($sections)) {
                $sections = [];
            }
            $detailFiles = $request->file('detail_images', []);
            foreach ($sections as $idx => &$sec) {
                $sec['title']       = trim((string) ($sec['title'] ?? ''));
                $sec['description'] = trim((string) ($sec['description'] ?? ''));
                $sec['image']       = !empty($sec['remove_image']) ? null : ($sec['image'] ?? null);
                unset($sec['remove_image']);
                if (isset($detailFiles[$idx]) && $detailFiles[$idx]->isValid()) {
                    $sec['image'] = $saveUpload($detailFiles[$idx], 'detail_' . $idx);
                }
            }
            unset($sec);
            $detail->detail_sections = array_values($sections);

            // Step 5/5: Fiche technique (categorized specs)
            $specs = json_decode($request->input('specs_json', '{}'), true);
            $detail->specs = is_array($specs) ? $specs : [];

            $detail->save();

            return response()->json([
                'success' => true,
                'message' => __('Détails de la moto enregistrés avec succès !'),
                'detail'  => $detail,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => __('Erreur : ') . $e->getMessage()], 500);
        }
    }
}
