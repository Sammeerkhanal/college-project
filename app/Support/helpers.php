<?php

if (! function_exists('money')) {
    /**
     * Format an amount in Nepalese rupees, e.g. "Rs. 1,500". Zero shows as FREE.
     */
    function money(int|float|null $amount, bool $freeLabel = true): string
    {
        $amount = (int) ($amount ?? 0);

        if ($amount === 0 && $freeLabel) {
            return 'FREE';
        }

        return config('sajilo.currency') . ' ' . number_format($amount);
    }
}

if (! function_exists('category_label')) {
    function category_label(?string $key): string
    {
        return config("sajilo.categories.$key.label", ucfirst((string) $key));
    }
}

if (! function_exists('category_icon')) {
    function category_icon(?string $key): string
    {
        return config("sajilo.categories.$key.icon", '🎪');
    }
}
