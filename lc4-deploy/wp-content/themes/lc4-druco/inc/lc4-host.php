<?php
declare(strict_types=1);

function lc4_is_slug_host(): bool
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    return str_contains($host, 'woodmart.wordpress.artexx.ir')
        || str_contains($host, 'lc4.wordpress.artexx.ir');
}