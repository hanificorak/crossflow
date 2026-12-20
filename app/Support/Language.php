<?php

namespace App\Support;

/** The interface languages: which ones are offered and which one is the default. */
class Language
{
    /** Languages with a complete translation, each named in its own language. */
    public const NAMES = [
        'en' => 'English',
        'tr' => 'Türkçe',
        'de' => 'Deutsch',
    ];

    /** Name of the cookie that keeps the language picked on this device. */
    public const COOKIE = 'locale';

    /** The default language (APP_LOCALE). Stored texts such as logs are written in it. */
    public static function default(): string
    {
        return config('crossflow.default_locale');
    }

    /**
     * Languages offered in the switcher (APP_LOCALES), default first when it is not listed.
     *
     * @return array<string, string> code => name
     */
    public static function available(): array
    {
        $codes = array_map(fn (string $code) => strtolower(trim($code)), explode(',', (string) config('crossflow.locales')));
        $codes = array_values(array_unique(array_filter($codes, fn (string $code) => isset(self::NAMES[$code]))));

        if (! in_array(self::default(), $codes, true)) {
            array_unshift($codes, self::default());
        }

        return array_combine($codes, array_map(fn (string $code) => self::NAMES[$code] ?? $code, $codes));
    }

    public static function isAvailable(mixed $code): bool
    {
        return is_string($code) && array_key_exists($code, self::available());
    }

    public static function current(): string
    {
        return app()->getLocale();
    }

    /** Runs $callback in the default language, e.g. to write a log entry every user can read. */
    public static function inDefault(callable $callback): mixed
    {
        $current = self::current();

        if ($current === self::default()) {
            return $callback();
        }

        app()->setLocale(self::default());

        try {
            return $callback();
        } finally {
            app()->setLocale($current);
        }
    }
}
