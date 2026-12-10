<?php

if (! function_exists('rupiah')) {
    /**
     * Format angka menjadi Rupiah tanpa desimal.
     */
    function rupiah(float|int|string $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}
