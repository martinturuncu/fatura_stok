<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Başlangıç stoğu: ayar bazında değil, tek bir has (g) değeri olarak tutulur.
 */
class StokBaslangic extends Model
{
    protected $table = 'stok_baslangic';

    protected $fillable = ['has_gram'];

    protected function casts(): array
    {
        return [
            'has_gram' => 'float',
        ];
    }

    /** Kayıtlı başlangıç has değeri (yoksa 0). */
    public static function deger(): float
    {
        return (float) (static::query()->value('has_gram') ?? 0);
    }

    /** Tek satırı günceller (yoksa oluşturur). */
    public static function ayarla(float $has): void
    {
        $kayit = static::query()->first() ?? new static;
        $kayit->has_gram = round($has, 4);
        $kayit->save();
    }
}
