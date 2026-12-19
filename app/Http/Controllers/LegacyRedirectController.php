<?php

namespace App\Http\Controllers;

use App\Enums\Section;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Permanently redirects the Turkish addresses of earlier versions to the current ones. */
class LegacyRedirectController extends Controller
{
    private const WORDS = [
        'giris' => 'login',
        'kayitlar' => 'entries',
        'kayit' => 'entry',
        'taksitler' => 'installments',
        'envanter' => 'inventory',
        'kategoriler' => 'categories',
        'sifre' => 'password',
        'kullanicilar' => 'users',
        'loglar' => 'logs',
        'yeni' => 'new',
        'duzenle' => 'edit',
    ];

    private const QUERY = ['ay' => 'month', 'kategori' => 'category', 'ara' => 'q', 'kullanici' => 'user', 'islem' => 'action', 'page' => 'page'];

    public function __invoke(Request $request, string $path): RedirectResponse
    {
        $segments = array_map(
            fn (string $segment) => self::WORDS[$segment] ?? Section::tryFrom($segment)?->slug() ?? $segment,
            explode('/', trim($path, '/')),
        );

        $query = [];
        foreach (self::QUERY as $old => $new) {
            if (is_string($value = $request->query($old))) {
                $query[$new] = $value;
            }
        }

        return redirect(url(implode('/', $segments)).($query ? '?'.http_build_query($query) : ''), 301);
    }
}
