<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChassisOrder extends Model
{
    protected $fillable = [
        'order_number',
        'customer_name',
        'customer_phone',
        'doc_type',
        'doc_number',
        'total_price',
        'discount',
        'tva',
        'status',
        'return_type',
        'credit_note_number',
        'return_justification',
        'returned_at',
        'returned_by',
        'user_id',
        'store_id',
        'notes',
        'comment',
        'signature',
        'signed_at',
        'signed_by',
    ];

    protected $casts = [
        'signed_at'   => 'datetime',
        'returned_at' => 'datetime',
    ];

    public function getIsAvoirAttribute(): bool
    {
        if (($this->return_type ?? null) === 'avoir') {
            return true;
        }
        if (!empty($this->credit_note_number)) {
            return true;
        }
        if (!empty($this->notes) && str_contains((string) $this->notes, '[AVOIR:')) {
            return true;
        }
        $num = strtoupper(trim((string) ($this->order_number ?? '')));
        if ($num !== '' && preg_match('/^N?AV[\s\-_\/0-9]/', $num)) {
            return true;
        }
        return false;
    }

    public function getIsReturnedToStockAttribute(): bool
    {
        if (in_array($this->return_type ?? null, ['return_stock', 'avoir'], true)) {
            return true;
        }
        $n = (string) ($this->notes ?? '');
        return str_contains($n, '[AVOIR:') || str_contains($n, '[RETOUR_STOCK]');
    }

    public function getDisplayCreditNoteNumberAttribute(): ?string
    {
        if (!empty($this->credit_note_number)) {
            return $this->credit_note_number;
        }
        if (preg_match('/\[AVOIR:([^\]]+)\]/', (string) ($this->notes ?? ''), $m)) {
            return trim($m[1]);
        }
        $num = strtoupper(trim((string) ($this->order_number ?? '')));
        if ($num !== '' && preg_match('/^N?AV[\s\-_\/0-9]/', $num)) {
            return $this->order_number;
        }
        return null;
    }

    public function getDisplayReturnJustificationAttribute(): ?string
    {
        if (!empty($this->return_justification)) {
            return $this->return_justification;
        }
        if (preg_match('/Justification\s*:\s*([^|]+)/i', (string) ($this->notes ?? ''), $m)) {
            return trim($m[1]);
        }
        return null;
    }

    public function items()
    {
        return $this->hasMany(ChassisOrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function signer()
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public static function generateOrderNumber()
    {
        $yearSuffix = now()->format('y');
        $max = self::maxOrderNumberForYear($yearSuffix);
        return 'N' . ($max + 1) . '/' . $yearSuffix;
    }

    private static function maxOrderNumberForYear($yearSuffix)
    {
        $yearRegex = '^N([0-9]+)/' . $yearSuffix . '$';
        $max = self::whereRaw('order_number REGEXP ?', [$yearRegex])->get()
            ->map(function ($o) use ($yearSuffix) {
                if (preg_match('/^N([0-9]+)\/' . preg_quote($yearSuffix, '/') . '$/', $o->order_number, $m)) {
                    return (int) $m[1];
                }
                return 0;
            })->max();
        return $max ?: 1541;
    }
}
