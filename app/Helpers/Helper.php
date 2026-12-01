<?php

use App\Models\Setting;
use Illuminate\Support\Facades\DB;



if (!function_exists('GeneralSiteSettings')) {
    function GeneralSiteSettings($key) {
               $setting = Setting::find(1);

        if (!$setting) {
            // معالجة حالة عدم وجود الإعدادات
            throw new \Exception('Settings not found');
        }

        return $setting->$key;
    }
}

if (!function_exists('branchSetting')) {
    function branchSetting(string $key): bool
    {
        static $branch = null;
        $branch ??= \App\Models\Branch::find(session('branch_id'));
        return (bool) ($branch->{$key} ?? false);
    }
}

if (!function_exists('dayIsClosed')) {
    function dayIsClosed($userId, $date, $branchId = null): bool
    {
        $branchId ??= session('branch_id');

        return \App\Models\DayClosing::where('user_id', $userId)
            ->where('branch_id', $branchId)
            ->whereDate('date', $date)
            ->exists();
    }
}

if (!function_exists('branchRetailMarkup')) {
    function branchRetailMarkup(): float
    {
        static $branch = null;
        $branch ??= \App\Models\Branch::find(session('branch_id'));
        return (float) ($branch->retail_markup ?? 0);
    }
}

if (!function_exists('priceViolation')) {
    function priceViolation(array $productIds, array $unitIds, array $prices, string $kind, ?string $saleType = null, array $allowedOriginal = []): ?string
    {
        if (auth()->user()?->can('تعديل الأسعار في الفواتير')) {
            return null;
        }

        $productIds = array_values($productIds);
        $unitIds = array_values($unitIds);
        $prices = array_values($prices);
        $priceColumn = $kind === 'purchase' ? 'price_purchase' : 'price';
        $retailMarkup = $kind === 'sale' && $saleType === 'retail' ? branchRetailMarkup() : 0;

        foreach ($productIds as $index => $productId) {
            $unitId = $unitIds[$index] ?? null;
            $postedPrice = (float) str_replace(',', '', (string) ($prices[$index] ?? ''));

            if (!$productId || !$unitId) {
                continue;
            }

            $originalKey = $productId . '_' . $unitId;
            if (array_key_exists($originalKey, $allowedOriginal)
                && abs($postedPrice - (float) $allowedOriginal[$originalKey]) <= 0.01) {
                continue;
            }

            $productUnit = DB::table('product_units')
                ->where('product_id', $productId)
                ->where('unit_id', $unitId)
                ->first([$priceColumn]);

            if (!$productUnit) {
                continue;
            }

            $allowedPrice = round((float) $productUnit->{$priceColumn} + $retailMarkup, 2);

            if (abs($postedPrice - $allowedPrice) <= 0.01) {
                continue;
            }

            return DB::table('products')->where('id', $productId)->value('name') ?? (string) $productId;
        }

        return null;
    }
}

if (!function_exists('groupPermissions')) {
    // دالة لتجميع الأذونات حسب المجموعات المعرفة في config/permission_groups.php
    function groupPermissions($permissions): array
    {
        $permissions = collect($permissions);
        $byName = $permissions->keyBy('name');

        $grouped = [];
        $groupedNames = [];

        foreach (config('permission_groups', []) as $groupName => $names) {
            $items = [];

            foreach ($names as $name) {
                if ($byName->has($name)) {
                    $items[] = $byName->get($name);
                    $groupedNames[$name] = true;
                }
            }

            if (count($items)) {
                $grouped[] = ['name' => $groupName, 'permissions' => $items];
            }
        }

        $others = $permissions->reject(fn ($permission) => isset($groupedNames[$permission->name]))->values();

        if ($others->isNotEmpty()) {
            $grouped[] = ['name' => 'أخرى', 'permissions' => $others];
        }

        return $grouped;
    }
}


    // دالة لتحديد الحساب بناءً على tree3_code
    // public static function no_account($item)
    // {
    //     if ($item->tree4_code == '120300001') {
    //         return 'رقم الحساب ' . self::GeneralSiteSettings('no_khartoum');
    //     } elseif ($item->tree4_code == '120300002') {
    //         return 'رقم الحساب ' . self::GeneralSiteSettings('no_faisal');
    //     }

    //     // خيار افتراضي في حال عدم تحقق أي شرط
    //     return null;
    // }

    // public static function notifications()
    // {
    //     return auth()->user()->notifications()->orderBy('created_at', 'desc')->get();
    // }

    // public static function countNotifications()
    // {
    //     return auth()->user()->notifications->count();
    // }

    // public static function unReadCountNotifications()
    // {
    //     return auth()->user()->notifications->where('read', false)->count();
    // }
// use Illuminate\Support\Facades\Request;

// public function index(Request $request)
// {
//     $elementId = $request->get('id', null); // الحصول على ID العنصر من الرابط
//     $itemsPerPage = 10; // عدد العناصر في كل صفحة
//     $currentPage = 1; // افتراضي الصفحة الأولى

//     if ($elementId) {
//         // البحث عن ترتيب العنصر في قاعدة البيانات
//         $elementPosition = Element::where('id', $elementId)->orderBy('created_at', 'ASC')->pluck('id')->search($elementId) + 1;

//         // حساب الصفحة التي تحتوي العنصر
//         $currentPage = ceil($elementPosition / $itemsPerPage);
//     }

//     // جلب العناصر مع تحديد الصفحة
//     $elements = Element::paginate($itemsPerPage, ['*'], 'page', $currentPage);

//     return view('list.index', compact('elements', 'elementId', 'currentPage'));
// }

    // ///function to Transport Setting
    // static function GeneralSiteTransportSettings($variable)
    // {
    //     $Transport_Setting = Transport_Setting::find(1);
    //     return $Transport_Setting->$variable;
    // }

