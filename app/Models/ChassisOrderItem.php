<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChassisOrderItem extends Model
{
    protected $fillable = [
        'chassis_order_id',
        'chassis_number_id',
        'variant_id',
        'chassis_number',
        'model_name',
        'family_name',
        'brand_name',
        'price',
        'location',
    ];

    public function order()
    {
        return $this->belongsTo(ChassisOrder::class, 'chassis_order_id');
    }

    public function chassisNumberRecord()
    {
        return $this->belongsTo(ChassisNumber::class, 'chassis_number_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /**
     * Resolve Marque → Modèle → Famille cleanly (with fallback to variant relation or known brand prefixes).
     * Never returns empty/duplicate adjacent levels so the UI never displays stray "→" arrows.
     */
    public function resolveHierarchy(array $knownBrands = []): array
    {
        $brand  = trim((string) ($this->brand_name ?? ''));
        $model  = trim((string) ($this->model_name ?? ''));
        $family = trim((string) ($this->family_name ?? ''));

        if ($this->relationLoaded('variant') && $this->variant) {
            $var       = $this->variant;
            $cat       = $var->category ?? null;
            $parentCat = $cat ? ($cat->parent ?? null) : null;
            $brandRel  = ($cat && $cat->brand)
                ? $cat->brand
                : ($parentCat ? ($parentCat->brand ?? null) : null);

            if ($brand === '' && $brandRel && !empty($brandRel->name)) {
                $brand = trim((string) $brandRel->name);
            }
            if ($model === '') {
                $model = trim((string) ($parentCat ? $parentCat->name : ($cat ? $cat->name : '')));
            }
            if ($family === '' && !empty($var->name)) {
                $family = trim((string) $var->name);
            }
        }

        // If brand is still empty (e.g. legacy/imported row "Magutti Valenti S"), try matching a known brand prefix
        if ($brand === '' && !empty($knownBrands)) {
            $probe = $model !== '' ? $model : $family;
            if ($probe !== '') {
                $probeLower = mb_strtolower($probe);
                foreach ($knownBrands as $brandName) {
                    $bClean = trim((string) $brandName);
                    if (mb_strlen($bClean) < 2) continue;
                    $bLower = mb_strtolower($bClean);
                    if ($probeLower === $bLower || str_starts_with($probeLower, $bLower . ' ')) {
                        $brand = $bClean;
                        if ($model !== '' && str_starts_with(mb_strtolower($model), $bLower . ' ')) {
                            $rest = trim(mb_substr($model, mb_strlen($bClean)));
                            if ($rest !== '') {
                                $model = $rest;
                            }
                        }
                        break;
                    }
                }
            }
        }

        // Avoid repeating the exact same string (or "Brand Model") across adjacent levels
        $brandModel = trim($brand . ' ' . $model);
        if ($family !== '') {
            $famLower = mb_strtolower($family);
            if (($model !== '' && $famLower === mb_strtolower($model))
                || ($brandModel !== '' && $famLower === mb_strtolower($brandModel))
            ) {
                $family = '';
            }
        }
        if ($brand !== '' && $model !== '' && mb_strtolower($brand) === mb_strtolower($model)) {
            $model = '';
        }

        return [
            'brand'  => $brand,
            'model'  => $model,
            'family' => $family,
        ];
    }
}
