<?php

namespace App\Services;

/** Pas foto ilustrasi (siluet) untuk personel fiktif data contoh. Bukan foto orang sungguhan. */
class DemoPhoto
{
    public static function file(int $seed, string $gender = 'L'): string
    {
        [$w, $h] = [360, 480];
        $im = imagecreatetruecolor($w, $h);
        $bgs = [[178, 34, 52], [37, 99, 175], [196, 40, 60], [30, 80, 160]];
        [$r, $g, $b] = $bgs[$seed % count($bgs)];
        imagefill($im, 0, 0, imagecolorallocate($im, $r, $g, $b));
        $skin = imagecolorallocate($im, 236, 200, 170 - ($seed % 3) * 15);
        $shirt = imagecolorallocate($im, 245, 245, 245);
        $suit = imagecolorallocate($im, 40, 48, 64);
        $hair = imagecolorallocate($im, 35, 30, 28);
        imagefilledellipse($im, 180, 520, 380, 300, $suit);              // bahu/jas
        imagefilledpolygon($im, [150, 372, 210, 372, 180, 440], $shirt);    // kerah
        imagefilledrectangle($im, 155, 300, 205, 380, $skin);               // leher
        if ($gender === 'P') {
            imagefilledellipse($im, 180, 220, 210, 250, $hair);             // kerudung/rambut
            imagefilledellipse($im, 180, 330, 230, 150, $hair);
        }
        imagefilledellipse($im, 180, 215, 150, 190, $skin);                 // wajah
        if ($gender !== 'P') {
            imagefilledarc($im, 180, 175, 160, 110, 180, 360, $hair, IMG_ARC_PIE);
        }
        $white = imagecolorallocate($im, 255, 255, 255);
        imagestring($im, 3, 132, 455, 'DATA CONTOH', $white);
        $path = tempnam(sys_get_temp_dir(), 'pasfoto').'.jpg';
        imagejpeg($im, $path, 82);

        return $path;
    }
}
