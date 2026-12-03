<?php

if (! function_exists('tl')) {
    /** TL tutarını Türk biçiminde yazar: 13556.5 -> "13.556,50" */
    function tl(?float $deger): string
    {
        return $deger === null ? '' : number_format($deger, 2, ',', '.');
    }
}

if (! function_exists('sayi')) {
    /** Genel sayı biçimi (gram, has vb.): 254.05 -> "254,05" */
    function sayi(?float $deger, int $ondalik = 2): string
    {
        return $deger === null ? '' : number_format($deger, $ondalik, ',', '.');
    }
}

if (! function_exists('ay_adi')) {
    /** 7 -> "TEMMUZ" */
    function ay_adi(int $ay): string
    {
        $aylar = [1 => 'OCAK', 'ŞUBAT', 'MART', 'NİSAN', 'MAYIS', 'HAZİRAN',
            'TEMMUZ', 'AĞUSTOS', 'EYLÜL', 'EKİM', 'KASIM', 'ARALIK'];

        return $aylar[$ay] ?? (string) $ay;
    }
}
