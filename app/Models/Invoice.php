<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
        'direction', 'fatura_cinsi', 'fatura_tipi', 'tarih', 'fatura_no',
        'ayar', 'gram', 'milyem', 'has_gram', 'altin_tutar', 'iscilik_tutar',
        'kdv_tutar', 'total', 'satis_yeri', 'firma', 'alici', 'iptal',
        'stok_haric', 'source', 'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'tarih' => 'date',
            'iptal' => 'boolean',
            'stok_haric' => 'boolean',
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
        static::saving(function (Invoice $invoice) {
            // Boş bırakılan sayısal alanlar 0 kabul edilir (NOT NULL kolonlar)
            foreach (['gram', 'altin_tutar', 'iscilik_tutar', 'kdv_tutar', 'total'] as $alan) {
                $invoice->$alan ??= 0;
            }
            if ($invoice->milyem === null && $invoice->ayar !== null) {
                $invoice->milyem = config('kuyum.milyem.' . $invoice->ayar);
            }
            // Binde girilen milyem (örn. 916) orana çevrilir
            if ($invoice->milyem > 1) {
                $invoice->milyem = round($invoice->milyem / 1000, 4);
            }
            // Çok kalemli faturalarda (milyem yok) has toplamı kalemlerden gelir
            if ($invoice->milyem !== null) {
                $invoice->has_gram = round((float) $invoice->gram * (float) $invoice->milyem, 4);
            }
        });
    }

    public function kalemler()
    {
        return $this->hasMany(InvoiceKalem::class);
    }

    /**
     * Kalem satırlarını kaydedip fatura üstündeki gram/has/altın/ayar
     * özet alanlarını kalemlerden günceller.
     *
     * @param array $kalemler [['ayar' =>, 'gram' =>, 'milyem' =>, 'altin_tutar' =>], ...]
     */
    public function kalemleriKaydet(array $kalemler): void
    {
        $this->kalemler()->delete();

        foreach ($kalemler as $kalem) {
            if (! array_filter($kalem, fn ($v) => $v !== null && $v !== '')) {
                continue;
            }
            $this->kalemler()->create([
                'ayar' => $kalem['ayar'] ?? null,
                'gram' => (float) ($kalem['gram'] ?? 0),
                'milyem' => isset($kalem['milyem']) && $kalem['milyem'] !== '' ? (float) $kalem['milyem'] : null,
                'altin_tutar' => (float) ($kalem['altin_tutar'] ?? 0),
            ]);
        }

        $this->load('kalemler');
        $ayarlar = $this->kalemler->pluck('ayar')->filter()->unique();

        $this->forceFill([
            'gram' => $this->kalemler->sum('gram'),
            'has_gram' => $this->kalemler->sum('has_gram'),
            'altin_tutar' => $this->kalemler->sum('altin_tutar'),
            'ayar' => $ayarlar->count() === 1 ? $ayarlar->first() : null,
            'milyem' => $this->kalemler->count() === 1 ? $this->kalemler->first()->milyem : null,
        ])->save();
    }

    /** Tablo gösterimi: tek ayar "14", karışık "8+14" */
    public function ayarGosterim(): string
    {
        if ($this->relationLoaded('kalemler') && $this->kalemler->isNotEmpty()) {
            return $this->kalemler->pluck('ayar')->filter()->unique()->sort()->implode('+');
        }

        return (string) ($this->ayar ?? '');
    }
}
