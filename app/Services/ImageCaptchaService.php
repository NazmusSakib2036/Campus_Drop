<?php

namespace App\Services;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

/**
 * Single-use, case-insensitive image CAPTCHA service.
 * Uses mews/captcha when available & compatible, with a clean GD fallback
 * so distorted text images always work reliably on PHP 8.4+.
 */
class ImageCaptchaService
{
    private const SESSION_KEY = 'cd_captcha_hash';
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const LENGTH = 5;

    /**
     * Generate a new CAPTCHA code, store its lowercase bcrypt hash in session,
     * and return a non-cacheable PNG image HTTP response.
     */
    public function generateImageResponse(): Response
    {
        $code = '';
        $max = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        Session::put(self::SESSION_KEY, Hash::make(strtolower($code)));

        $png = $this->renderDistortedPng($code);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Validate user input against the stored session CAPTCHA hash.
     * Case-insensitive and strictly single-use (always consumed on check).
     */
    public function validateAndConsume(?string $input): bool
    {
        $storedHash = Session::pull(self::SESSION_KEY);
        $clean = strtolower(trim((string) $input));

        if (!$storedHash || $clean === '') {
            return false;
        }

        return Hash::check($clean, $storedHash);
    }

    private function renderDistortedPng(string $code): string
    {
        // Try mews/captcha's font if bundled, otherwise fall back to GD built-in bitmap fonts
        $fontPath = $this->findTtfFont();

        $width = 176;
        $height = 48;
        $img = imagecreatetruecolor($width, $height);

        // Soft light background with subtle tint
        $bg = imagecolorallocate($img, random_int(242, 250), random_int(244, 252), random_int(248, 255));
        imagefilledrectangle($img, 0, 0, $width, $height, $bg);

        // Background interference curves & lines
        for ($i = 0; $i < 6; $i++) {
            $lineColor = imagecolorallocate($img, random_int(170, 215), random_int(165, 210), random_int(200, 240));
            imageline($img, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $lineColor);
        }

        // Background speckle noise
        for ($i = 0; $i < 160; $i++) {
            $dotColor = imagecolorallocate($img, random_int(150, 220), random_int(150, 220), random_int(170, 235));
            imagesetpixel($img, random_int(0, $width - 1), random_int(0, $height - 1), $dotColor);
        }

        $len = strlen($code);
        $spacing = ($width - 28) / max(1, $len);

        for ($i = 0; $i < $len; $i++) {
            $char = $code[$i];
            $color = imagecolorallocate($img, random_int(30, 100), random_int(20, 70), random_int(110, 195));
            $x = (int) (14 + $i * $spacing + random_int(-2, 3));

            if ($fontPath !== null && function_exists('imagettftext')) {
                $size = random_int(20, 24);
                $angle = random_int(-22, 22);
                $y = random_int(32, 39);
                imagettftext($img, $size, $angle, $x, $y, $color, $fontPath, $char);
            } else {
                $y = random_int(10, 20);
                imagechar($img, 5, $x + 4, $y, $char, $color);
            }
        }

        // Subtle wave distortion pass
        $distorted = imagecreatetruecolor($width, $height);
        imagefilledrectangle($distorted, 0, 0, $width, $height, $bg);
        $amp = 2.6;
        $freq = random_int(14, 22);
        $phase = random_int(0, 100) / 10.0;

        for ($x = 0; $x < $width; $x++) {
            for ($y = 0; $y < $height; $y++) {
                $srcY = (int) round($y + sin($x / $freq + $phase) * $amp);
                if ($srcY >= 0 && $srcY < $height) {
                    imagesetpixel($distorted, $x, $y, imagecolorat($img, $x, $srcY));
                }
            }
        }

        ob_start();
        imagepng($distorted);
        $png = (string) ob_get_clean();

        imagedestroy($img);
        imagedestroy($distorted);

        return $png;
    }

    private function findTtfFont(): ?string
    {
        $candidates = glob(base_path('vendor/mews/captcha/assets/fonts/*.ttf')) ?: [];
        $candidates = array_merge($candidates, [
            'C:\\Windows\\Fonts\\arialbd.ttf',
            'C:\\Windows\\Fonts\\arial.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
        ]);

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                return $path;
            }
        }

        return null;
    }
}
