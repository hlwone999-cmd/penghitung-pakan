<?php

namespace App\Support;

/**
 * Identitas visual bahan pakan (warna per kategori + monogram) —
 * cerminan resources/js/visual.js.
 */
class Visual
{
    public const PALET = [
        'hijauan' => ['#3f7f2c', '#5c9a3a', '#2f6a2a', '#78a94a'],
        'energi' => ['#f2c230', '#c98d36', '#f3df9b', '#e0ad14', '#a8742a', '#ead27a'],
        'protein' => ['#1f5582', '#79acd6', '#2a6699', '#9cc3e2', '#174366', '#5b93c4'],
        'mineral' => ['#b8bec3', '#6b7680', '#8f99a1', '#d3d7da'],
        'asam_amino' => ['#7a4fa3', '#a585c7', '#5d3a82'],
        'tambahan' => ['#4b5560', '#9aa3aa', '#343c44'],
    ];

    private const NAMA = ['sumber hijauan' => 'hijauan', 'sumber energi' => 'energi', 'sumber protein' => 'protein', 'sumber mineral' => 'mineral', 'asam amino sintetis' => 'asam_amino'];

    public static function kategori(?string $k): string
    {
        if ($k && isset(self::PALET[$k])) {
            return $k;
        }

        return self::NAMA[mb_strtolower((string) $k)] ?? 'tambahan';
    }

    public static function warna(?string $kategori, int $idx = 0): string
    {
        $p = self::PALET[self::kategori($kategori)];

        return $p[$idx % count($p)];
    }

    public static function terang(string $hex): bool
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return 0.299 * $r + 0.587 * $g + 0.114 * $b > 165;
    }

    public static function monogram(string $nama): string
    {
        $bersih = trim(preg_replace('/[^\p{L}\p{N}\s-]/u', ' ', preg_replace('/\(.*?\)/u', ' ', $nama)));
        $kata = array_values(array_filter(preg_split('/[\s-]+/u', $bersih)));
        if (count($kata) >= 2) {
            return mb_strtoupper(mb_substr($kata[0], 0, 1).mb_substr($kata[1], 0, 1));
        }

        return mb_strtoupper(mb_substr($kata[0] ?? '?', 0, 2));
    }

    /** @param iterable<array{id:int, nama:string, kategori:?string}> $list */
    public static function peta(iterable $list): array
    {
        $hit = [];
        $out = [];
        foreach ($list as $b) {
            $k = self::kategori($b['kategori'] ?? null);
            $i = $hit[$k] = ($hit[$k] ?? -1) + 1;
            $bg = self::warna($k, $i);
            $out[$b['id']] = ['bg' => $bg, 'fg' => self::terang($bg) ? '#12212c' : '#ffffff', 'mono' => self::monogram($b['nama']), 'kategori' => $k];
        }

        return $out;
    }
}
