<?php

namespace App\Services;

/**
 * Grafik SVG sederhana yang dibuat di server (untuk laporan PDF — DomPDF tidak menjalankan JavaScript).
 */
class SvgChart
{
    /** Grafik batang horizontal pemenuhan kebutuhan nutrisi (% dari minimum). */
    public static function pemenuhan(array $nutrisi): string
    {
        $rows = array_values(array_filter($nutrisi, fn ($n) => $n['status'] !== null && $n['pemenuhan'] !== null));
        $h = 22;
        $w = 520;
        $labelW = 150;
        $maxPct = max(150, ...array_map(fn ($n) => min(300, $n['pemenuhan']), $rows ?: [['pemenuhan' => 100]]));
        $height = count($rows) * $h + 30;
        $scale = ($w - $labelW - 60) / $maxPct;
        $svg = "<svg xmlns='http://www.w3.org/2000/svg' width='{$w}' height='{$height}' font-family='DejaVu Sans, sans-serif' font-size='10'>";
        $x100 = $labelW + 100 * $scale;
        foreach ($rows as $i => $n) {
            $y = $i * $h + 6;
            $pct = min(300, $n['pemenuhan']);
            $bw = max(1, $pct * $scale);
            $color = $n['status'] === 'ok' ? '#059669' : ($n['status'] === 'kurang' ? '#dc2626' : '#d97706');
            $label = htmlspecialchars(mb_strimwidth($n['nama'], 0, 26, '…'));
            $svg .= "<text x='".($labelW - 6)."' y='".($y + 13)."' text-anchor='end' fill='#374151'>{$label}</text>";
            $svg .= "<rect x='{$labelW}' y='{$y}' width='{$bw}' height='16' rx='2' fill='{$color}' opacity='0.85'/>";
            $svg .= "<text x='".($labelW + $bw + 4)."' y='".($y + 12)."' fill='#111827'>".number_format($n['pemenuhan'], 1, ',', '.').'%</text>';
        }
        $svg .= "<line x1='{$x100}' y1='0' x2='{$x100}' y2='".($height - 20)."' stroke='#1f2937' stroke-dasharray='4 3'/>";
        $svg .= "<text x='{$x100}' y='".($height - 6)."' text-anchor='middle' fill='#374151'>100% kebutuhan</text>";

        return $svg.'</svg>';
    }

    /** Grafik batang vertikal biaya per kg beberapa formulasi. */
    public static function biaya(array $labels, array $values): string
    {
        $w = 520;
        $h = 200;
        $n = max(1, count($values));
        $max = max(1, ...$values);
        $bw = min(70, ($w - 60) / $n - 16);
        $svg = "<svg xmlns='http://www.w3.org/2000/svg' width='{$w}' height='".($h + 40)."' font-family='DejaVu Sans, sans-serif' font-size='10'>";
        $palette = ['#047857', '#2563eb', '#d97706', '#7c3aed', '#db2777', '#0891b2'];
        foreach ($values as $i => $v) {
            $bh = $v / $max * ($h - 30);
            $x = 40 + $i * (($w - 60) / $n) + 8;
            $y = $h - $bh;
            $c = $palette[$i % count($palette)];
            $svg .= "<rect x='{$x}' y='{$y}' width='{$bw}' height='{$bh}' rx='3' fill='{$c}'/>";
            $svg .= "<text x='".($x + $bw / 2)."' y='".($y - 4)."' text-anchor='middle' fill='#111827'>Rp ".number_format($v, 0, ',', '.').'</text>';
            $svg .= "<text x='".($x + $bw / 2)."' y='".($h + 14)."' text-anchor='middle' fill='#374151'>".htmlspecialchars(mb_strimwidth($labels[$i], 0, 18, '…')).'</text>';
        }
        $svg .= "<line x1='36' y1='{$h}' x2='".($w - 10)."' y2='{$h}' stroke='#9ca3af'/>";

        return $svg.'</svg>';
    }

    public static function dataUri(string $svg): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
