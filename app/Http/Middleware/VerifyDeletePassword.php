<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use App\Support\Language;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/** Protects delete requests with DELETE_PASSWORD from .env. */
class VerifyDeletePassword
{
    private const MAX_ATTEMPTS = 5;

    private const LOCK_SECONDS = 300;

    /** A shared hourly limit, so the per-user limit cannot be bypassed by adding users. */
    private const MAX_SHARED_ATTEMPTS = 20;

    private const SHARED_KEY = 'delete-password:shared';

    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('crossflow.delete_password');

        if ($expected === '') {
            return back()->with('error', __('No delete password is set. Add DELETE_PASSWORD to the .env file.'));
        }

        $key = 'delete-password:'.$request->user()->id;

        $locked = match (true) {
            RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS) => $key,
            RateLimiter::tooManyAttempts(self::SHARED_KEY, self::MAX_SHARED_ATTEMPTS) => self::SHARED_KEY,
            default => null,
        };

        if ($locked) {
            $minutes = (int) ceil(RateLimiter::availableIn($locked) / 60);

            return back()->with('error', __('Too many wrong attempts. Try again in :minutes minutes.', ['minutes' => $minutes]));
        }

        $given = $request->input('delete_password');

        if (! is_string($given) || ! hash_equals($expected, $given)) {
            RateLimiter::hit($key, self::LOCK_SECONDS);
            RateLimiter::hit(self::SHARED_KEY, 3600);

            $target = collect($request->route()->parameters())->first();
            Language::inDefault(fn () => ActivityLog::record('delete_denied', $target->logTitle(), $target));

            return back()->with('error', __('Wrong delete password. Nothing was deleted.'));
        }

        RateLimiter::clear($key);

        return $next($request);
    }
}
