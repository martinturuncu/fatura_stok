<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiderPusulasi extends Model
{
    protected $table = 'gider_pusulalari';

    protected $fillable = [
        'tarih', 'pusula_no', 'ayar', 'gram', 'milyem', 'has_gram',
        'altin_tutar', 'iscilik_tutar', 'kdv_tutar', 'total', 'cinsi',
        'fatura_tarihi', 'fatura_no', 'iptal', 'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'tarih' => 'date',
            'fatura_tarihi' => 'date',
            'iptal' => 'boolean',
            'gram' => 'float',
            'milyem' => 'float',
            'has_gram' => 'float',
            'altin_tutar' => 'float',
            'iscilik_tutar' => 'float',
            'kdv_tutar' => 'float',
            'total' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (GiderPusulasi $pusula) {
            // Boş bırakılan sayısal alanlar 0 kabul edilir (NOT NULL kolonlar)
            foreach (['gram', 'altin_tutar', 'iscilik_tutar', 'kdv_tutar', 'total'] as $alan) {
                $pusula->$alan ??= 0;
            }
            if ($pusula->milyem === null && $pusula->ayar !== null) {
                $pusula->milyem = config('kuyum.milyem.' . $pusula->ayar);
            }
            // Binde girilen milyem (örn. 916) orana çevrilir
            if ($pusula->milyem > 1) {
                $pusula->milyem = round($pusula->milyem / 1000, 4);
            }
            $pusula->has_gram = round((float) $pusula->gram * (float) ($pusula->milyem ?? 0), 4);
        });
    }
}
