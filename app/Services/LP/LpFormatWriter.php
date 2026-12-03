<?php

namespace App\Services\LP;

/**
 * Menulis LpModel ke format teks lp_solve (lp_format).
 */
class LpFormatWriter
{
    public static function write(LpModel $model): string
    {
        $lines = ['/* FeedFormulation - model LP minimisasi biaya ransum */'];
        $lines[] = 'min: '.self::expr($model->objective, true).';';
        $lines[] = '';
        foreach ($model->constraints as $c) {
            // Kendala selalu diberi label agar tidak dianggap sebagai bound oleh lp_solve.
            $lines[] = self::label($c['name']).': '.self::expr($c['coefs'], true).' '.$c['op'].' '.self::num($c['rhs']).';';
        }
        $lines[] = '';
        foreach ($model->variables as $name => $b) {
            if ($b['lo'] != 0.0) {
                $lines[] = $name.' >= '.self::num($b['lo']).';';
            }
            if ($b['hi'] !== null) {
                $lines[] = $name.' <= '.self::num($b['hi']).';';
            }
        }

        return implode("\n", $lines)."\n";
    }

    public static function label(string $name): string
    {
        $l = preg_replace('/[^A-Za-z0-9_]/', '_', $name);

        return ctype_alpha($l[0] ?? '') ? $l : 'R_'.$l;
    }

    private static function expr(array $coefs, bool $keepZero): string
    {
        $parts = [];
        foreach ($coefs as $var => $c) {
            $parts[] = (count($parts) && $c >= 0 ? '+' : '').self::num($c).' '.$var;
        }

        return $parts ? implode(' ', $parts) : '0';
    }

    public static function num(float $v): string
    {
        if (abs($v) < 1e-14) {
            return '0';
        }
        $s = sprintf('%.12F', $v);
        $s = rtrim(rtrim($s, '0'), '.');

        return $s === '-0' ? '0' : $s;
    }
}
