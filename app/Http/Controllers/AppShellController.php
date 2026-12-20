<?php

namespace App\Http\Controllers;

use App\Enums\Section;
use App\Support\AppIcon;
use Illuminate\Http\Response;

/** What the browser needs to install the app: manifest, icons, service worker and offline page. */
class AppShellController extends Controller
{
    public const ICON_SIZES = ['64', '180', '192', '512'];

    public function manifest()
    {
        $icon = fn (int $size, string $purpose = 'any') => [
            'src' => self::iconUrl($size), 'sizes' => "{$size}x{$size}", 'type' => 'image/png', 'purpose' => $purpose,
        ];
        $shortcut = fn (string $name, string $url) => ['name' => $name, 'url' => $url, 'icons' => [$icon(192)]];

        return response()->json([
            'id' => '/',
            'name' => config('app.name'),
            'short_name' => config('crossflow.short_name'),
            'description' => __('Income, expenses, installments and stock'),
            'lang' => app()->getLocale(),
            'dir' => 'ltr',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#0b0b0c',
            'theme_color' => '#0b0b0c',
            'icons' => [$icon(192), $icon(512), $icon(512, 'maskable')],
            'shortcuts' => [
                $shortcut(__('Add income'), route('transactions.create', Section::Income->slug(), false)),
                $shortcut(__('Add expense'), route('transactions.create', Section::Expense->slug(), false)),
                $shortcut(__('Installments'), route('installments.index', [], false)),
            ],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'private, max-age=3600', 'Vary' => 'Cookie'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function icon(string $size): Response
    {
        return response(AppIcon::png((int) $size), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=31536000, immutable', // the URL carries the version
        ]);
    }

    public static function iconUrl(int $size): string
    {
        return route('icon', ['size' => $size, 'v' => AppIcon::version()], false);
    }

    /** Financial data is never cached: only the offline page is kept. */
    public function serviceWorker(): Response
    {
        $version = substr(md5(implode('|', [
            @filemtime(public_path('build/manifest.json')), config('app.name'), app()->getLocale(), AppIcon::version(),
        ])), 0, 10);

        $script = <<<JS
            const CACHE = 'offline-{$version}';
            const OFFLINE_URL = '/offline';

            self.addEventListener('install', (event) => {
                event.waitUntil(caches.open(CACHE).then((cache) => cache.add(new Request(OFFLINE_URL, { cache: 'reload' }))));
                self.skipWaiting();
            });

            self.addEventListener('activate', (event) => {
                event.waitUntil(
                    caches.keys()
                        .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
                        .then(() => self.clients.claim()),
                );
            });

            self.addEventListener('fetch', (event) => {
                const { request } = event;
                if (request.mode !== 'navigate' || request.method !== 'GET') return;

                event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
            });
            JS;

        return response($script, 200, ['Content-Type' => 'text/javascript; charset=utf-8', 'Cache-Control' => 'no-cache', 'Vary' => 'Cookie']);
    }

    public function offline()
    {
        return response()->view('offline')->header('Cache-Control', 'no-cache')->header('Vary', 'Cookie');
    }
}
