<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\ChassisNumber;
use App\Models\ChassisOrder;
use App\Models\ChassisOrderItem;
use App\Models\CustomDomainRequest;
use App\Models\CustomerDebt;
use App\Models\FinancialFlow;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlanOrder;
use App\Models\Product;
use App\Models\ProductCategorie;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use App\Models\UserStore;
use App\Models\Utility;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Constraint\Count;
use Stripe;
use File;

class DashboardController extends Controller
{
    use \RachidLaasri\LaravelInstaller\Helpers\MigrationsHelper;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['XSS']);
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {

        if (!file_exists(storage_path() . "/installed")) {
            header('location:install');
            die;
        }
        $uri = url()->full();
        $segments = explode('/', str_replace(''.url('').'', '', $uri));
        $segments = $segments[1] ?? null;

        if($segments == null) {
            $local = parse_url(config('app.url'))['host'];
            // Get the request host
            $remote = request()->getHost();
            // Get the remote domain

            // remove WWW
            $remote = str_replace('www.', '', $remote);

            if ($local != $remote){
                try {
                    $domain = CustomDomainRequest::where('status','1')->where('custom_domain',$remote)->first();
                    // If the domain exists
                    if(isset($domain) && !empty($domain)) {
                        $store = Store::find($domain->store_id);
                        if($store && $store->enable_domain == 'on' && $store['domain_switch'] == 'on') {
                            return app('App\Http\Controllers\StoreController')->storeSlug($store->slug);
                        }
                    } else {
                        $sub_store = Store::where('subdomain', '=', $remote)->where('enable_subdomain', 'on')->first();
                        if ($sub_store && $sub_store->enable_subdomain == 'on') {
                            return app('App\Http\Controllers\StoreController')->storeSlug($sub_store->slug);
                        } else {
                            return abort('404', 'Not Found');
                        }
                    }
                } catch (\Exception $e) {
                    // DB unavailable — fall through to normal auth flow
                }
            }

            // $store = Store::where('domains', '=', $remote)->where('enable_domain', 'on')->first();
            // // If the domain exists
            // // if ($store && $store->enable_domain == 'on') {
            // //     return app('App\Http\Controllers\StoreController')->storeSlug($store->slug);
            // // }
            // // $sub_store = Store::where('subdomain', '=', $remote)->where('enable_subdomain', 'on')->first();
            // // if ($sub_store && $sub_store->enable_subdomain == 'on') {
            // //     return app('App\Http\Controllers\StoreController')->storeSlug($sub_store->slug);
            // // }

            // if($store && $store->enable_domain == 'on') {
            //     return app('App\Http\Controllers\StoreController')->storeSlug($store->slug);
            // }

            // $sub_store = Store::where('subdomain', '=', $remote)->where('enable_subdomain', 'on')->first();
            // if ($sub_store && $sub_store->enable_subdomain == 'on') {

            //     return app('App\Http\Controllers\StoreController')->storeSlug($sub_store->slug);
            // }

        }
        if (\Auth::check()) {
            if(\Auth::user()->can('Manage Dashboard')){
                if (\Auth::user()->type == 'super admin') {

                    $user = \Auth::user();
                    $user['total_user'] = $user->countCompany();
                    $user['total_paid_user'] = $user->countPaidCompany();
                    $user['total_orders'] = PlanOrder::total_orders();
                    $user['total_orders_price'] = Order::total_orders_price();
                    $user['total_plan_price'] = PlanOrder::total_plan_price();
                    $user['total_plan'] = Plan::total_plan();
                    $user['most_purchese_plan'] = (!empty(Plan::most_purchese_plan()) ? Plan::most_purchese_plan()->name : '-');
                    $chartData = $this->getOrderChart(['duration' => 'week']);
                    return view('home', compact('user', 'chartData'));
                } else {
                    $store     = Auth::user();
                    $storeId   = $store->current_store;
                    $store_id  = Store::where('id', $storeId)->first();
                    if ($store_id) {
                        if ($store_id['enable_storelink'] == 'on') {
                            $app_url = rtrim(env('APP_URL'), '/');
                            $store_id['store_url'] = $app_url . '/store/' . $store_id['slug'];
                        } elseif ($store_id['enable_domain'] == 'on') {
                            $store_id['store_url'] = 'https://' . rtrim($store_id['domains'], '/');
                        } else {
                            $store_id['store_url'] = 'https://' . rtrim($store_id['subdomain'], '/');
                        }
                    }

                    // ── 1. Live Stock Metrics synced with /brands ──
                    $totalBrands   = Brand::count();
                    $totalModels   = ProductCategorie::count();
                    $totalFamilies = ProductVariant::count();
                    $stockTotal    = ChassisNumber::count();
                    $stockShowroom = ChassisNumber::whereRaw('UPPER(COALESCE(location, "")) LIKE ?', ['%SHOW%'])->count();
                    $stockDepot    = max(0, $stockTotal - $stockShowroom);

                    $brandsList = Brand::orderBy('name')->get();
                    $knownBrands = $brandsList->sortByDesc(fn($b) => mb_strlen($b->name))->pluck('name')->filter()->values()->all();

                    // Stock breakdown per Brand (1 grouped query — fast & exact)
                    $brandStockRows = DB::table('brands')
                        ->leftJoin('product_categories', 'product_categories.brand_id', '=', 'brands.id')
                        ->leftJoin('product_variants', 'product_variants.category_id', '=', 'product_categories.id')
                        ->leftJoin('chassis_numbers', 'chassis_numbers.variant_id', '=', 'product_variants.id')
                        ->select(
                            'brands.id',
                            'brands.name',
                            'brands.brand_img',
                            DB::raw('COUNT(DISTINCT product_categories.id) as models_count'),
                            DB::raw('COUNT(DISTINCT product_variants.id) as families_count'),
                            DB::raw('COUNT(DISTINCT chassis_numbers.id) as stock_count'),
                            DB::raw("COUNT(DISTINCT CASE WHEN UPPER(COALESCE(chassis_numbers.location, '')) LIKE '%SHOW%' THEN chassis_numbers.id END) as showroom_count")
                        )
                        ->groupBy('brands.id', 'brands.name', 'brands.brand_img')
                        ->orderByDesc('stock_count')
                        ->orderBy('brands.name')
                        ->get()
                        ->map(function ($row) {
                            $row->depot_count = max(0, (int) $row->stock_count - (int) $row->showroom_count);
                            return $row;
                        });

                    $brandChartLabels = $brandStockRows->where('stock_count', '>', 0)->take(7)->pluck('name')->values()->all();
                    $brandChartSeries = $brandStockRows->where('stock_count', '>', 0)->take(7)->pluck('stock_count')->map(fn($v) => (int) $v)->values()->all();
                    $otherBrandsStock = (int) $brandStockRows->where('stock_count', '>', 0)->slice(7)->sum('stock_count');
                    if ($otherBrandsStock > 0) {
                        $brandChartLabels[] = __('Autres');
                        $brandChartSeries[] = $otherBrandsStock;
                    }

                    // ── 2. Live Orders & Sales Metrics synced with /chassis-orders ──
                    $allChassisOrders = ChassisOrder::with(['items.variant.category.brand', 'items.variant.category.parent.brand'])
                        ->where('store_id', $storeId)
                        ->orderBy('created_at', 'desc')
                        ->orderBy('id', 'desc')
                        ->get();

                    $avoirOrders    = $allChassisOrders->filter(fn($o) => $o->is_avoir);
                    $normalOrders   = $allChassisOrders->filter(fn($o) => !$o->is_avoir);
                    $validatedNormal = $normalOrders->where('status', 'validated');
                    $pendingNormal   = $normalOrders->where('status', 'pending');
                    $rejectedNormal  = $normalOrders->where('status', 'rejected');

                    $now = Carbon::now();
                    $validatedThisMonth = $validatedNormal->filter(fn($o) => $o->created_at && $o->created_at->year === $now->year && $o->created_at->month === $now->month);
                    $validatedToday     = $validatedNormal->filter(fn($o) => $o->created_at && $o->created_at->isToday());

                    $revenueValidatedAll   = (float) $validatedNormal->sum('total_price');
                    $revenueThisMonth      = (float) $validatedThisMonth->sum('total_price');
                    $revenueToday          = (float) $validatedToday->sum('total_price');
                    $avoirTotalAmount      = (float) $avoirOrders->sum('total_price');

                    // 12-Month Sales Revenue & Order Count chart
                    $monthlyLabels  = [];
                    $monthlyRevenue = [];
                    $monthlyCount   = [];
                    for ($m = 11; $m >= 0; $m--) {
                        $dt = $now->copy()->startOfMonth()->subMonths($m);
                        $monthlyLabels[] = $dt->locale('fr')->isoFormat('MMM YY');
                        $bucket = $validatedNormal->filter(fn($o) => $o->created_at && $o->created_at->year === $dt->year && $o->created_at->month === $dt->month);
                        $monthlyRevenue[] = round((float) $bucket->sum('total_price'), 2);
                        $monthlyCount[]   = $bucket->count();
                    }

                    // Last 14 Days Sales Revenue & Order Count chart
                    $dailyLabels  = [];
                    $dailyRevenue = [];
                    $dailyCount   = [];
                    for ($d = 13; $d >= 0; $d--) {
                        $dt = $now->copy()->subDays($d);
                        $dailyLabels[] = $dt->format('d/m');
                        $bucket = $validatedNormal->filter(fn($o) => $o->created_at && $o->created_at->isSameDay($dt));
                        $dailyRevenue[] = round((float) $bucket->sum('total_price'), 2);
                        $dailyCount[]   = $bucket->count();
                    }

                    // Top Sold Motos (from validated normal orders)
                    $soldModelsMap = [];
                    foreach ($validatedNormal as $ord) {
                        foreach ($ord->items as $it) {
                            $h = $it->resolveHierarchy($knownBrands);
                            $label = trim(implode(' → ', array_filter([$h['brand'], $h['model'], $h['family']]))) ?: __('Moto');
                            $key = mb_strtolower($label);
                            if (!isset($soldModelsMap[$key])) {
                                $soldModelsMap[$key] = [
                                    'label'   => $label,
                                    'brand'   => $h['brand'],
                                    'units'   => 0,
                                    'revenue' => 0.0,
                                ];
                            }
                            $soldModelsMap[$key]['units']++;
                            $soldModelsMap[$key]['revenue'] += (float) ($it->price ?? 0);
                        }
                    }
                    usort($soldModelsMap, fn($a, $b) => $b['units'] <=> $a['units'] ?: ($b['revenue'] <=> $a['revenue']));
                    $topSoldModels = array_slice($soldModelsMap, 0, 8);

                    // Recent 10 orders from /chassis-orders
                    $recentChassisOrders = $allChassisOrders->take(10);

                    // ── 3. Client Debts & Treasury Snapshot (/flux-financier & customer_debts) ──
                    $debts = CustomerDebt::where('store_id', $storeId)->get();
                    $totalClientDebt       = (float) $debts->sum('remaining_amount');
                    $activeDebtClientsCount = $debts->where('remaining_amount', '>', 0)->count();

                    $storeFlows = FinancialFlow::where(function ($q) use ($storeId) {
                        $q->where('store_id', $storeId)->orWhereNull('store_id');
                    })->get();

                    $caisseBalance = 0.0;
                    $coffreBalance = 0.0;
                    $banqueBalance = 0.0;
                    $bankModes = ['Virement', 'Chèque', 'Carte bancaire'];
                    foreach ($storeFlows as $f) {
                        $amt  = (float) $f->amount;
                        $src  = (string) ($f->source ?? 'manual');
                        $mode = trim((string) ($f->payment_mode ?? 'Espèces'));
                        if ($src === 'caisse_to_coffre') { $caisseBalance -= $amt; $coffreBalance += $amt; continue; }
                        if ($src === 'coffre_to_caisse') { $coffreBalance -= $amt; $caisseBalance += $amt; continue; }
                        if ($src === 'coffre_to_bank')   { $coffreBalance -= $amt; $banqueBalance += $amt; continue; }
                        if ($src === 'coffre_in')        { $coffreBalance += $amt; continue; }
                        if ($src === 'coffre_out')       { $coffreBalance -= $amt; continue; }
                        $signed = ($f->type === 'recette') ? $amt : -$amt;
                        if (in_array($mode, $bankModes, true)) {
                            $banqueBalance += $signed;
                        } elseif ($mode !== 'Crédit') {
                            $caisseBalance += $signed;
                        }
                    }

                    $dashboardData = [
                        'stock_total'       => $stockTotal,
                        'stock_showroom'    => $stockShowroom,
                        'stock_depot'       => $stockDepot,
                        'total_brands'      => $totalBrands,
                        'total_models'      => $totalModels,
                        'total_families'    => $totalFamilies,
                        'orders_total'      => $allChassisOrders->count(),
                        'orders_normal'     => $normalOrders->count(),
                        'orders_validated'  => $validatedNormal->count(),
                        'orders_pending'    => $pendingNormal->count(),
                        'orders_rejected'   => $rejectedNormal->count(),
                        'orders_avoir'      => $avoirOrders->count(),
                        'revenue_validated' => $revenueValidatedAll,
                        'revenue_month'     => $revenueThisMonth,
                        'sales_month_count' => $validatedThisMonth->count(),
                        'revenue_today'     => $revenueToday,
                        'sales_today_count' => $validatedToday->count(),
                        'avoir_amount'      => $avoirTotalAmount,
                        'client_debt_total' => $totalClientDebt,
                        'client_debt_count' => $activeDebtClientsCount,
                        'caisse'            => round($caisseBalance, 2),
                        'coffre'            => round($coffreBalance, 2),
                        'banque'            => round($banqueBalance, 2),
                    ];

                    $salesChartData = [
                        'monthly_labels'  => $monthlyLabels,
                        'monthly_revenue' => $monthlyRevenue,
                        'monthly_count'   => $monthlyCount,
                        'daily_labels'    => $dailyLabels,
                        'daily_revenue'   => $dailyRevenue,
                        'daily_count'     => $dailyCount,
                    ];

                    $brandChartData = [
                        'labels' => $brandChartLabels,
                        'series' => $brandChartSeries,
                    ];

                    $users = \Auth::user()->currentuser();
                    $plan  = Plan::find($users->plan);
                    $storage_limit = ($plan && $plan->storage_limit > 0)
                        ? ($users->storage_limit / $plan->storage_limit) * 100
                        : 0;

                    return view('home', compact(
                        'store',
                        'store_id',
                        'dashboardData',
                        'salesChartData',
                        'brandChartData',
                        'brandStockRows',
                        'recentChassisOrders',
                        'topSoldModels',
                        'knownBrands',
                        'storage_limit',
                        'plan',
                        'users'
                    ));
                }
            }else{
                return redirect()->route('profile')->with('error', __('Permission denied.'));
            }
        } else {
            if (!file_exists(storage_path() . "/installed")) {
                header('location:install');
                die;
            } else {
                $settings = Utility::settings();
                if ($settings['display_landing_page'] == 'on' && \Schema::hasTable('landing_page_settings')) {
                    $lang = Utility::getValByName('default_language');
                    $langList = Utility::langList();
                    $lang = array_key_exists($lang, $langList) ? $lang : 'en';
                    if (empty($lang))
                    {
                    $lang = Utility::getValByName('default_language');
                    }

                    \App::setLocale($lang);
                    return view('landingpage::layouts.landingpage');
                } else {
                    return redirect('login');
                }
            }
        }

    }

    public function getOrderChart($arrParam,$userstore = null)
    {
        $user = Auth::user();
        $arrDuration = [];
        if ($arrParam['duration']) {
            if ($arrParam['duration'] == 'week') {
                $previous_week = strtotime("-2 week +1 day");
                for ($i = 0; $i < 14; $i++) {
                    $arrDuration[date('Y-m-d', $previous_week)] = date('d-M', $previous_week);
                    $previous_week = strtotime(date('Y-m-d', $previous_week) . " +1 day");
                }
            }
        }
        $arrTask = [];
        $arrTask['label'] = [];
        $arrTask['data'] = [];
        foreach ($arrDuration as $date => $label) {

            if (Auth::user()->type == 'Owner') {
                $data = Order::select(\DB::raw('count(*) as total'))->where('user_id', $userstore->store_id)->whereDate('created_at', '=', $date)->first();
            } else {
                $data = PlanOrder::select(\DB::raw('count(*) as total'))->whereDate('created_at', '=', $date)->first();
            }

            $arrTask['label'][] = $label;
            $arrTask['data'][] = $data->total;
        }
        return $arrTask;
    }
    public function getSaleChart($arrParam,$userstore)
    {
        $user = Auth::user();
        $arrDuration = [];
        if ($arrParam['duration']) {
            if ($arrParam['duration'] == 'week') {
                $previous_week = strtotime("-1 week +1 day");
                for ($i = 0; $i < 7; $i++) {
                    $arrDuration[date('Y-m-d', $previous_week)] = date('d-M', $previous_week);
                    $previous_week = strtotime(date('Y-m-d', $previous_week) . " +1 day");
                }
            }
        }
        $arrTask = [];
        $arrTask['label'] = [];
        $arrTask['data'] = [];
        foreach ($arrDuration as $date => $label) {
            if (Auth::user()->type == 'Owner') {
                $data = Order::select(\DB::raw('sum(price) as total',))->where('user_id', $userstore->store_id)->whereDate('created_at', '=', $date)->first();

            } else {
                $data = Order::select(\DB::raw('sum(price) as total'))->whereDate('created_at', '=', $date)->first();
            }
            $arrTask['label'][] = $label;
            $arrTask['data'][] = $data->total;
        }
        return $arrTask;
    }

    public function stripe(Request $request)
    {
        $price = 100;
        $orderID = strtoupper(str_replace('.', '', uniqid('', true)));
        if ($price > 0.0) {
            Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
            $data = Stripe\Charge::create(
                [
                    "amount" => 100 * $price,
                    "currency" => "usd",
                    "source" => $request->stripeToken,
                    "description" => " Test Plan ",
                    "metadata" => ["order_id" => $orderID],
                    "shipping" => [
                        "name" => $request->name ?? 'test',
                        'address' => [
                            "line1" => "123 Default Street",
                            "city" => "aaaa",
                            "state" => "bbbbbb",
                            "postal_code" => "111111",
                            "country" => "IN",
                        ]
                    ],
                ]
            );
        }
    }
    public function check()
    {

    }
    public function profile()
    {
        $userDetail = \Auth::user();

        return view('profile', compact('userDetail'));
    }

    public function editprofile(Request $request)
    {
        $userDetail = \Auth::user();

        $user = User::findOrFail($userDetail['id']);
        $this->validate(
            $request, [
                'name' => 'required|max:120',
                'email' => 'required|email|unique:users,email,' . $userDetail['id'],
                'profile' => 'mimes:jpeg,png,jpg,gif,svg,pdf,doc|max:20480',
            ]
        );

        if($request->hasFile('profile'))
        {
            $filenameWithExt = $request->file('profile')->getClientOriginalName();
            $filename        = pathinfo($filenameWithExt, PATHINFO_FILENAME);
            $extension       = $request->file('profile')->getClientOriginalExtension();
            $fileNameToStore = $filename . '_' . time() . '.' . $extension;
            $settings = Utility::getStorageSetting();
            $dir        = 'uploads/profile';

            $image_path = $dir . $userDetail['avatar'];
            if(File::exists($image_path))
            {
                File::delete($image_path);
            }

            $path = Utility::upload_file($request,'profile',$fileNameToStore,$dir,[]);

            if($path['flag'] == 1){
                $url = $path['url'];
            }else{
                return redirect()->back()->with('error', __($path['msg']));
            }


        }

        if (!empty($request->profile)) {
            $user['avatar'] = $fileNameToStore;
        }

        $user['name'] = $request['name'];
        $user['email'] = $request['email'];
        $user->save();

        return redirect()->back()->with('success', __('Profile successfully updated.'));
    }

    public function updatePassword(Request $request)
    {
        if (\Auth::Check()) {
            $request->validate(
                [
                    'current_password' => 'required',
                    'new_password' => 'required|min:6',
                    'confirm_password' => 'required|same:new_password',
                ]
            );
            $objUser = \Auth::user();
            $request_data = $request->All();
            $current_password = $objUser->password;
            if (Hash::check($request_data['current_password'], $current_password)) {
                $user_id = \Auth::User()->id;
                $obj_user = User::find($user_id);
                $obj_user->password = Hash::make($request_data['new_password']);
                $obj_user->save();

                return redirect()->route('profile', $objUser->id)->with('success', __('Password successfully updated.'));
            } else {
                return redirect()->route('profile', $objUser->id)->with('error', __('Please enter correct current password.'));
            }
        } else {
            return redirect()->route('profile', \Auth::user()->id)->with('error', __('Something is wrong.'));
        }
    }

    public function changeMode()
    {
        $usr = Auth::user();
        if ($usr->mode == 'light') {
            $usr->mode = 'dark';
        } else {
            $usr->mode = 'light';
        }
        $usr->save();

        return redirect()->back();
    }

    /**
     * Download the Windows Desktop installer (Motonardo-Setup.exe).
     */
    public function downloadDesktopInstaller()
    {
        $candidates = [
            base_path('desktop-version installer/Motonardo-Setup.exe'),
            base_path('desktop-version installer/dist/Motonardo-Setup.exe'),
            public_path('desktop-version installer/Motonardo-Setup.exe'),
            public_path('desktop-version installer/dist/Motonardo-Setup.exe'),
            public_path('downloads/Motonardo-Setup.exe'),
        ];

        foreach ($candidates as $filePath) {
            if (is_file($filePath) && is_readable($filePath)) {
                return response()->download($filePath, 'Motonardo-Setup.exe', [
                    'Content-Type' => 'application/octet-stream',
                ]);
            }
        }

        return redirect()->back()->with('error', __('Desktop installer file not found on the server.'));
    }

}
