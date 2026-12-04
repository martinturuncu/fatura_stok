<?php

return [
    // Tek giriş (dianorapanel.com). Boşsa giriş kontrolü yapılmaz (local geliştirme).
    'login_url'   => env('PANEL_LOGIN_URL'),
    // Ürün/gram/çap/zirkon taş yönetimi siparis'te yapılır; sayfalardaki bağlantılar buraya gider.
    'siparis_url' => rtrim(env('PANEL_SIPARIS_URL', 'https://siparis.dianorapanel.com'), '/'),
];
