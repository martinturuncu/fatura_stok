<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceKalem extends Model
{
    protected $table = 'invoice_kalemler';

    protected $fillable = ['ayar', 'gram', 'milyem', 'has_gram', 'altin_tutar'];

    protected function casts(): array
    {
        return [
            'gram' => 'float',
            'milyem' => 'float',
            'has_gram' => 'float',
            'altin_tutar' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (InvoiceKalem $kalem) {
            $kalem->gram ??= 0;
            $kalem->altin_tutar ??= 0;
            if ($kalem->milyem === null && $kalem->ayar !== null) {
                $kalem->milyem = config('kuyum.milyem.' . $kalem->ayar);
            }
            // Binde girilen milyem (örn. 916) orana çevrilir
            if ($kalem->milyem > 1) {
                $kalem->milyem = round($kalem->milyem / 1000, 4);
            }
            $kalem->has_gram = round((float) $kalem->gram * (float) ($kalem->milyem ?? 0), 4);
        });
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
