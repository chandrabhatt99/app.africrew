<?php

if (!function_exists('get_storage_url')) {
    function get_storage_url(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        $cleanPath = ltrim($path, '/');
        if (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, 8);
        }
        if (str_starts_with($cleanPath, 'public/storage/')) {
            $cleanPath = substr($cleanPath, 15);
        }

        // Live cPanel environment check
        if (isset($_SERVER['HTTP_HOST']) && str_contains($_SERVER['HTTP_HOST'], 'databrainit.com')) {
            return 'https://africrew-crm.databrainit.com/public/storage/' . $cleanPath;
        }

        return asset('storage/' . $cleanPath);
    }
}

if (!function_exists('platform_currency')) {
    /**
     * Get the global platform currency configured in System Settings or .env.
     */
    function platform_currency(): string
    {
        try {
            if (class_exists(\App\Models\SystemSetting::class)) {
                $sym = \App\Models\SystemSetting::get('currency_symbol');
                if (!empty($sym) && $sym !== '$') {
                    return $sym;
                }
            }
        } catch (\Throwable $e) {
        }

        return env('PAYSTACK_CURRENCY', 'KES');
    }
}

if (!function_exists('format_currency')) {
    /**
     * Format a numerical amount using the global platform currency or explicit currency.
     */
    function format_currency($amount, ?string $currency = null, int $decimals = 2): string
    {
        $curr = $currency ?: platform_currency();
        return $curr . ' ' . number_format((float) $amount, $decimals);
    }
}

