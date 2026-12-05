<?php

namespace App\Support;

/** Pembuat PDF teks sederhana untuk dokumen CONTOH (demo). */
class DemoPdf
{
    public static function make(string $title, array $lines): string
    {
        $esc = fn ($s) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], iconv('UTF-8', 'windows-1252//TRANSLIT', $s));
        $y = 780;
        $c = "BT /F2 16 Tf 60 $y Td (".$esc($title).") Tj ET\n";
        $c .= "BT /F1 9 Tf 1 0 0 rg 60 ".($y - 22)." Td (".$esc('DOKUMEN CONTOH - BUKAN DOKUMEN ASLI - DIBUAT UNTUK DEMO PERSONA').") Tj ET\n0 0 0 rg\n";
        $y -= 60;
        foreach ($lines as $l) {
            $c .= "BT /F1 11 Tf 60 $y Td (".$esc($l).") Tj ET\n";
            $y -= 18;
        }
        $c .= "0.85 0.85 0.85 RG 4 w 40 40 515 762 re S\n";
        $objs = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>',
            "<< /Length ".strlen($c)." >>\nstream\n$c\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $pdf = "%PDF-1.4\n";
        $off = [];
        foreach ($objs as $i => $o) {
            $off[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n$o\nendobj\n";
        }
        $x = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objs) + 1)."\n0000000000 65535 f \n";
        foreach ($off as $o) { $pdf .= sprintf("%010d 00000 n \n", $o); }
        $pdf .= "trailer\n<< /Size ".(count($objs) + 1)." /Root 1 0 R >>\nstartxref\n$x\n%%EOF";

        return $pdf;
    }

    public static function file(string $title, array $lines): string
    {
        $path = tempnam(sys_get_temp_dir(), 'demo').'.pdf';
        file_put_contents($path, self::make($title, $lines));

        return $path;
    }
}
