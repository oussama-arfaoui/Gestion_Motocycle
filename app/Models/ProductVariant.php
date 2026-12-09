<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    use HasFactory;

    protected $table = 'product_variants';

    protected $fillable = [
        'category_id',
        'name',
        'price',
        'quantity',
        'image',
        'tracking_type',
        'reference',
        'created_at',
        'updated_at',
    ];

    /**
     * Relation avec la catégorie parente.
     */
    public function category()
    {
        return $this->belongsTo(ProductCategorie::class, 'category_id');
    }

    /**
     * Relation avec les produits liés à cette variante.
     */
    public function products()
    {
        return $this->hasMany(Product::class, 'variant_id');
    }
    
    /**
     * Relation avec les numéros de châssis.
     */
    public function chassisNumbers()
    {
        return $this->hasMany(ChassisNumber::class, 'variant_id');
    }
    
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function brand()
    {
        return $this->category ? $this->category->brand : null;
    }

    public function motoDetail()
    {
        return $this->hasOne(MotoDetail::class, 'variant_id');
    }

    /**
     * Quantité réelle disponible : nombre de châssis enregistrés s'il y en a,
     * sinon la colonne quantity bornée à 0 minimum.
     */
    public function getAvailableQuantityAttribute(): int
    {
        $chassisCount = $this->relationLoaded('chassisNumbers')
            ? $this->chassisNumbers->count()
            : $this->chassisNumbers()->count();

        if ($chassisCount > 0) {
            return $chassisCount;
        }

        return max(0, (int) ($this->attributes['quantity'] ?? 0));
    }

    /**
     * Synchronise la colonne quantity avec le nombre réel de châssis en stock.
     */
    public function syncQuantityWithChassis(): int
    {
        $count = $this->chassisNumbers()->count();
        $this->quantity = $count;
        $this->save();

        return $count;
    }
}
