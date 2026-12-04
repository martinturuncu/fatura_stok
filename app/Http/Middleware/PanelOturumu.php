<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tek giriş: oturum dianorapanel.com ile ortaktır (aynı sessions tablosu, aynı çerez, aynı APP_KEY).
 * PANEL_LOGIN_URL boşsa (local) kontrol yapılmaz.
 */
class PanelOturumu
{
    public function handle(Request $request, Closure $next): Response
    {
        $loginUrl = config('panel.login_url');
        if (!$loginUrl) {
            return $next($request);
        }

        if ($request->session()->get('is_admin') !== true) {
            return $this->giriseGonder($request, $loginUrl);
        }

        // Hesap pasife alındı ya da oturumu siparis'ten sonlandırıldıysa çıkar
        if ($hesapId = $request->session()->get('hesap_id')) {
            try {
                $hesap = DB::connection('siparis')->table('panel_hesaplar')->where('id', $hesapId)->first();
                $giris = $request->session()->get('giris_zamani', 0);
                $sonlandirildi = $hesap && $hesap->oturum_gecersiz_at
                    && \Illuminate\Support\Carbon::parse($hesap->oturum_gecersiz_at)->timestamp > $giris;

                if (!$hesap || !$hesap->aktif || $sonlandirildi) {
                    $request->session()->invalidate();
                    return $this->giriseGonder($request, $loginUrl);
                }
            } catch (\Throwable $e) {
                // panel_hesaplar okunamazsa engelleme
            }
        }

        // Kısıtlı (yalnızca Zirkon) hesap formu kullanamaz
        if ($request->session()->get('access_level') === 'zirkon') {
            return redirect()->away(config('panel.siparis_url') . '/zirkon-hesap');
        }

        return $next($request);
    }

    private function giriseGonder(Request $request, string $loginUrl): Response
    {
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['message' => 'Oturum kapalı'], 401);
        }

        // Girişten sonra buraya dönülsün (url.intended ortak oturumda)
        if ($request->isMethod('get')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->away($loginUrl);
    }
}
