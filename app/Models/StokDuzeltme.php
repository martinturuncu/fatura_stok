<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Aylık has düzeltmesi (+ / −). O ayın toplam eldeki hasına eklenir,
 * sonraki aylara devirle geçer.
 */
class StokDuzeltme extends Model
{
    protected $table = 'stok_duzeltmeler';

    protected $fillable = ['yil', 'ay', 'has_gram', 'aciklama'];

    protected function casts(): array
    {
        return [
            'yil' => 'integer',
            'ay' => 'integer',
            'has_gram' => 'float',
        ];
    }

    /** Verilen ayın düzeltme kaydı (yoksa null). */
    public static function ayin(int $yil, int $ay): ?self
    {
        return static::query()->where('yil', $yil)->where('ay', $ay)->first();
    }

    /** Verilen aydan ÖNCEKİ bütün düzeltmelerin toplamı (devire girer). */
    public static function oncekilerToplami(int $yil, int $ay): float
    {
        return (float) static::query()
            ->where(fn ($q) => $q->where('yil', '<', $yil)
                ->orWhere(fn ($q) => $q->where('yil', $yil)->where('ay', '<', $ay)))
            ->sum('has_gram');
    }

    /** Bütün düzeltmelerin toplamı. */
    public static function toplam(): float
    {
        return (float) static::query()->sum('has_gram');
    }
}
