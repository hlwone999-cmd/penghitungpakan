<?php

if (! function_exists('angka')) {
    /** Format angka gaya Indonesia (1.234,5678). Null → "–". */
    function angka(mixed $v, int $desimal = 4, bool $trim = true): string
    {
        if ($v === null || $v === '') {
            return '–';
        }
        $s = number_format((float) $v, $desimal, ',', '.');
        if ($trim && $desimal > 0) {
            $s = rtrim(rtrim($s, '0'), ',');
        }

        return $s === '-0' ? '0' : $s;
    }
}

if (! function_exists('rupiah')) {
    function rupiah(mixed $v, int $desimal = 0): string
    {
        return $v === null ? '–' : 'Rp '.number_format((float) $v, $desimal, ',', '.');
    }
}
