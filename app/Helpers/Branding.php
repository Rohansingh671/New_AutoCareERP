<?php

use App\Models\Company;

if (!function_exists('app_brand_normalize_hex')) {
    /**
     * Normalize a hex color to full form (#rrggbb) or return the default.
     */
    function app_brand_normalize_hex(?string $color): string
    {
        $value = strtolower(trim((string) $color));

        if ($value === '') {
            return '#f97316';
        }

        if ($value[0] !== '#') {
            $value = '#' . $value;
        }

        if (preg_match('/^#([0-9a-f]{3})$/', $value, $matches) === 1) {
            $short = $matches[1];
            $value = '#' . $short[0] . $short[0] . $short[1] . $short[1] . $short[2] . $short[2];
        }

        if (preg_match('/^#[0-9a-f]{6}$/', $value) !== 1) {
            return '#f97316';
        }

        return $value;
    }
}

if (!function_exists('app_brand_hex_to_rgb')) {
    function app_brand_hex_to_rgb(string $hex): array
    {
        $value = ltrim($hex, '#');

        return [
            hexdec(substr($value, 0, 2)),
            hexdec(substr($value, 2, 2)),
            hexdec(substr($value, 4, 2)),
        ];
    }
}

if (!function_exists('app_brand_rgb_to_hex')) {
    function app_brand_rgb_to_hex(array $rgb): string
    {
        return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
    }
}

if (!function_exists('app_brand_rgb_to_hsl')) {
    function app_brand_rgb_to_hsl(array $rgb): array
    {
        $r = $rgb[0] / 255;
        $g = $rgb[1] / 255;
        $b = $rgb[2] / 255;

        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;

        if ($max === $min) {
            return ['h' => 0.0, 's' => 0.0, 'l' => $l];
        }

        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);

        if ($max === $r) {
            $h = ($g - $b) / $d + ($g < $b ? 6 : 0);
        } elseif ($max === $g) {
            $h = ($b - $r) / $d + 2;
        } else {
            $h = ($r - $g) / $d + 4;
        }

        $h /= 6;

        return ['h' => $h, 's' => $s, 'l' => $l];
    }
}

if (!function_exists('app_brand_hue_to_rgb')) {
    function app_brand_hue_to_rgb(float $p, float $q, float $t): float
    {
        if ($t < 0) {
            $t += 1;
        }
        if ($t > 1) {
            $t -= 1;
        }
        if ($t < 1 / 6) {
            return $p + ($q - $p) * 6 * $t;
        }
        if ($t < 1 / 2) {
            return $q;
        }
        if ($t < 2 / 3) {
            return $p + ($q - $p) * (2 / 3 - $t) * 6;
        }

        return $p;
    }
}

if (!function_exists('app_brand_hsl_to_rgb')) {
    function app_brand_hsl_to_rgb(float $h, float $s, float $l): array
    {
        if ($s == 0) {
            $value = (int) round($l * 255);
            return [$value, $value, $value];
        }

        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;

        $r = app_brand_hue_to_rgb($p, $q, $h + 1 / 3);
        $g = app_brand_hue_to_rgb($p, $q, $h);
        $b = app_brand_hue_to_rgb($p, $q, $h - 1 / 3);

        return [
            (int) round($r * 255),
            (int) round($g * 255),
            (int) round($b * 255),
        ];
    }
}

if (!function_exists('app_brand_primary_color')) {
    /**
     * Get the primary brand color.
     */
    function app_brand_primary_color(?Company $company = null): string
    {
        $branding = app_branding($company);
        $color = $branding['primary_color'] ?? '';

        return app_brand_normalize_hex($color);
    }
}

if (!function_exists('app_brand_primary_palette_from_hex')) {
    function app_brand_primary_palette_from_hex(string $hex): array
    {
        $normalized = app_brand_normalize_hex($hex);
        $rgb = app_brand_hex_to_rgb($normalized);
        $hsl = app_brand_rgb_to_hsl($rgb);
        $baseLightness = $hsl['l'] * 100;
        $shift = $baseLightness - 55;

        $scale = [
            50 => 97,
            100 => 93,
            200 => 86,
            300 => 77,
            400 => 66,
            500 => 55,
            600 => 45,
            700 => 36,
            800 => 28,
            900 => 20,
            950 => 12,
        ];

        $palette = [];
        foreach ($scale as $key => $lightness) {
            $adjusted = max(2, min(98, $lightness + $shift));
            $rgbShade = app_brand_hsl_to_rgb($hsl['h'], $hsl['s'], $adjusted / 100);
            $palette[$key] = app_brand_rgb_to_hex($rgbShade);
        }

        $palette[500] = $normalized;

        return $palette;
    }
}

if (!function_exists('app_brand_primary_palette')) {
    /**
     * Get the primary brand palette keyed by Tailwind shade.
     */
    function app_brand_primary_palette(?Company $company = null): array
    {
        return app_brand_primary_palette_from_hex(app_brand_primary_color($company));
    }
}

if (!function_exists('app_brand_primary_rgb')) {
    /**
     * Get the primary brand color as an "r, g, b" string.
     */
    function app_brand_primary_rgb(?Company $company = null): string
    {
        $rgb = app_brand_hex_to_rgb(app_brand_primary_color($company));

        return implode(', ', $rgb);
    }
}

if (!function_exists('app_branding')) {
    /**
     * Get branding data for the current or provided company.
     */
    function app_branding(?Company $company = null): array
    {
        static $cached = null;

        if ($company === null && $cached !== null) {
            return $cached;
        }

        $targetCompany = $company;

        if ($targetCompany === null && auth()->check()) {
            $targetCompany = auth()->user()->company;
        }

        if ($targetCompany === null) {
            $targetCompany = Company::query()->first();
        }

        $settings = $targetCompany?->settings ?? [];
        $logoPath = $settings['app_logo'] ?? null;
        $primaryColor = app_brand_normalize_hex($settings['app_primary_color'] ?? '');

        $branding = [
            'name' => trim((string) ($settings['app_name'] ?? '')),
            'title' => trim((string) ($settings['app_title'] ?? '')),
            'logo_path' => $logoPath,
            'logo_url' => $logoPath ? asset('storage/' . $logoPath) : null,
            'logo_public_path' => $logoPath ? public_path('storage/' . $logoPath) : null,
            'primary_color' => $primaryColor,
        ];

        if ($company === null) {
            $cached = $branding;
        }

        return $branding;
    }
}

if (!function_exists('app_brand_name')) {
    /**
     * Get the brand name with fallback to app config.
     */
    function app_brand_name(?Company $company = null): string
    {
        $branding = app_branding($company);
        $name = $branding['name'] ?? '';

        if ($name === '') {
            return config('app.name', 'Autocare');
        }

        return $name;
    }
}

if (!function_exists('app_brand_title')) {
    /**
     * Get the brand title/tagline with a configurable fallback.
     */
    function app_brand_title(?Company $company = null, ?string $default = null): string
    {
        $branding = app_branding($company);
        $title = $branding['title'] ?? '';

        if ($title !== '') {
            return $title;
        }

        return $default ?? __('messages.billing_management');
    }
}

if (!function_exists('app_brand_full_name')) {
    /**
     * Get the brand name and title combined.
     */
    function app_brand_full_name(?Company $company = null, ?string $defaultTitle = null): string
    {
        $name = app_brand_name($company);
        $title = app_brand_title($company, $defaultTitle);

        return trim($name . ($title !== '' ? ' ' . $title : ''));
    }
}

if (!function_exists('app_brand_logo_url')) {
    /**
     * Get the public URL for the brand logo.
     */
    function app_brand_logo_url(?Company $company = null): ?string
    {
        $branding = app_branding($company);

        return $branding['logo_url'] ?? null;
    }
}

if (!function_exists('app_brand_logo_public_path')) {
    /**
     * Get the public disk path for the brand logo (for PDFs).
     */
    function app_brand_logo_public_path(?Company $company = null): ?string
    {
        $branding = app_branding($company);

        return $branding['logo_public_path'] ?? null;
    }
}
