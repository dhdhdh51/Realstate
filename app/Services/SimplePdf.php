<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Minimal, dependency-free PDF writer (single A4 page) supporting text, lines and
 * filled rectangles with the standard Helvetica fonts. Enough to render a clean,
 * professional salary slip without external libraries (works on locked-down hosts).
 *
 * Coordinate system: origin top-left, units in points (1pt = 1/72").
 */
class SimplePdf
{
    private const W = 595.28; // A4 width (pt)
    private const H = 841.89; // A4 height (pt)

    private array $content = [];
    private array $colors = [];

    private function y(float $top): float
    {
        return self::H - $top;
    }

    private static function esc(string $s): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
    }

    public function text(float $x, float $top, string $text, float $size = 10, bool $bold = false, array $rgb = [0, 0, 0]): void
    {
        $font = $bold ? '/F2' : '/F1';
        $this->content[] = sprintf(
            "%.3f %.3f %.3f rg BT $font %.2f Tf %.2f %.2f Td (%s) Tj ET 0 0 0 rg",
            $rgb[0] / 255,
            $rgb[1] / 255,
            $rgb[2] / 255,
            $size,
            $x,
            $this->y($top) - $size,
            self::esc($text)
        );
    }

    public function textRight(float $right, float $top, string $text, float $size = 10, bool $bold = false, array $rgb = [0, 0, 0]): void
    {
        // Approximate width using average glyph width for Helvetica
        $width = strlen($text) * $size * 0.5;
        $this->text($right - $width, $top, $text, $size, $bold, $rgb);
    }

    public function line(float $x1, float $top1, float $x2, float $top2, float $w = 0.5, array $rgb = [200, 200, 200]): void
    {
        $this->content[] = sprintf(
            "%.3f %.3f %.3f RG %.2f w %.2f %.2f m %.2f %.2f l S 0 0 0 RG",
            $rgb[0] / 255,
            $rgb[1] / 255,
            $rgb[2] / 255,
            $w,
            $x1,
            $this->y($top1),
            $x2,
            $this->y($top2)
        );
    }

    public function rect(float $x, float $top, float $w, float $h, array $rgb, bool $fill = true): void
    {
        $op = $fill ? 'f' : 'S';
        $prefix = $fill
            ? sprintf("%.3f %.3f %.3f rg", $rgb[0] / 255, $rgb[1] / 255, $rgb[2] / 255)
            : sprintf("%.3f %.3f %.3f RG", $rgb[0] / 255, $rgb[1] / 255, $rgb[2] / 255);
        $this->content[] = sprintf(
            "$prefix %.2f %.2f %.2f %.2f re $op 0 0 0 rg 0 0 0 RG",
            $x,
            $this->y($top) - $h,
            $w,
            $h
        );
    }

    public function width(): float
    {
        return self::W;
    }

    public function output(): string
    {
        $stream = implode("\n", $this->content);
        $objects = [];

        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[2] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
        $objects[3] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 " . self::W . " " . self::H . "] "
            . "/Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> /Contents 4 0 R >>";
        $objects[4] = "<< /Length " . strlen($stream) . " >>\nstream\n$stream\nendstream";
        $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[6] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $obj) {
            $offsets[$i] = strlen($pdf);
            $pdf .= "$i 0 obj\n$obj\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 $count\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n$xrefPos\n%%EOF";
        return $pdf;
    }
}
