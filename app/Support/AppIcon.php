<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * The app icon: ICON_LETTER in Poppins Light on a black square lit by a warm lamp glow.
 * Drawn once per letter and size with GD, then served from the cache folder.
 */
class AppIcon
{
    private const FONT = 'fonts/Poppins-Light.ttf';

    private const MASTER = 512;

    /** Height of a capital letter, as a share of the icon size. */
    private const CAP_HEIGHT = 0.449;

    public static function version(): string
    {
        return substr(md5('v1|'.config('crossflow.icon_letter')), 0, 10);
    }

    public static function png(int $size): string
    {
        $path = storage_path('framework/cache/icons/'.self::version()."-{$size}.png");

        if (! is_file($path)) {
            File::ensureDirectoryExists(dirname($path));
            $tmp = $path.'.'.getmypid();
            file_put_contents($tmp, self::render($size));
            rename($tmp, $path);
        }

        return file_get_contents($path);
    }

    private static function render(int $size): string
    {
        if (! function_exists('imagettftext')) {
            throw new RuntimeException('The PHP GD extension with FreeType is needed to draw the app icon.');
        }

        $master = self::master();
        $image = imagecreatetruecolor($size, $size);
        imagecopyresampled($image, $master, 0, 0, 0, 0, $size, $size, self::MASTER, self::MASTER);

        ob_start();
        imagepng($image, null, 9);

        return ob_get_clean();
    }

    private static function master(): \GdImage
    {
        $s = self::MASTER;
        $image = imagecreatetruecolor($s, $s);

        // Black background with a radial amber glow from the top right corner.
        [$cx, $cy, $radius] = [0.8 * $s, 0.0, 0.9 * $s];
        for ($y = 0; $y < $s; $y++) {
            for ($x = 0; $x < $s; $x++) {
                $glow = 0.55 * max(0, 1 - hypot($x + 0.5 - $cx, $y + 0.5 - $cy) / $radius);
                imagesetpixel($image, $x, $y, imagecolorallocate(
                    $image,
                    (int) round(11 + (246 - 11) * $glow),
                    (int) round(11 + (189 - 11) * $glow),
                    (int) round(12 + (96 - 12) * $glow),
                ));
            }
        }

        $font = resource_path(self::FONT);
        $letter = (string) config('crossflow.icon_letter') ?: 'C';

        // Scale so that a capital H would be CAP_HEIGHT tall; centre the letter's own ink box.
        $capHeight = self::box($font, 100, 'H')[3] - self::box($font, 100, 'H')[1];
        $points = 100 * (self::CAP_HEIGHT * $s) / $capHeight;
        [$left, $top, $right, $bottom] = self::box($font, $points, $letter);
        $x = ($s - ($right - $left)) / 2 - $left;
        $y = ($s - ($bottom - $top)) / 2 - $top;

        // A few offset copies make the light weight read better at small sizes.
        $white = imagecolorallocate($image, 255, 255, 255);
        $weight = 0.0032 * $s;
        foreach ([[0, 0], [1, 0], [-1, 0], [0, 1], [0, -1], [0.7, 0.7], [-0.7, 0.7], [0.7, -0.7], [-0.7, -0.7]] as [$dx, $dy]) {
            imagettftext($image, $points, 0, (int) round($x + $dx * $weight), (int) round($y + $dy * $weight), $white, $font, $letter);
        }

        return $image;
    }

    /** @return array{float, float, float, float} left, top, right, bottom of the ink, relative to the baseline origin */
    private static function box(string $font, float $points, string $text): array
    {
        $b = imagettfbbox($points, 0, $font, $text);

        return [min($b[0], $b[6]), min($b[5], $b[7]), max($b[2], $b[4]), max($b[1], $b[3])];
    }
}
