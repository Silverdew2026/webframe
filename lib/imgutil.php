<?php
/**
 * Image compression utility: re-encode any input image to JPEG within a byte budget.
 *
 * Requires the GD extension. Typical use: user-uploaded avatars or thumbnails.
 */

if (!defined('IMG_MAX_BYTES')) {
    define('IMG_MAX_BYTES', 51200);   // 50 KB
}
if (!defined('IMG_MAX_DIM')) {
    define('IMG_MAX_DIM', 320);       // max edge in pixels
}
if (!defined('IMG_MAX_PIXELS')) {
    // Decode-bomb guard: reject images beyond ~5000x5000. 25M pixels need
    // ~125MB inside GD; anything larger risks OOM on single-process servers.
    define('IMG_MAX_PIXELS', 25000000);
}

/**
 * Compress $srcFile into a JPEG at $dstFile, aiming for $maxBytes.
 *
 * Two-dimensional search: try quality steps at the target size first;
 * if none fit the budget, step the size down and retry.
 *
 * @return array{ok:bool,error:string,bytes:int,width:int,height:int,quality:int,dim:int}
 */
function img_compress_to_jpeg(string $srcFile, string $dstFile, int $maxBytes = IMG_MAX_BYTES, int $maxDim = IMG_MAX_DIM): array
{
    $fail = function (string $msg): array {
        return ['ok' => false, 'error' => $msg, 'bytes' => 0, 'width' => 0, 'height' => 0, 'quality' => 0, 'dim' => 0];
    };

    if (!is_file($srcFile) || !is_readable($srcFile)) {
        return $fail('source file is not readable');
    }

    $info = @getimagesize($srcFile);
    if ($info === false || empty($info[0]) || empty($info[1])) {
        return $fail('not a valid image file');
    }

    $srcW = (int)$info[0];
    $srcH = (int)$info[1];
    if (($srcW * $srcH) > IMG_MAX_PIXELS) {
        return $fail('image too large (' . $srcW . 'x' . $srcH . '), refused to decode');
    }

    $blob = @file_get_contents($srcFile);
    if ($blob === false || $blob === '') {
        return $fail('failed to read source file');
    }

    $src = @imagecreatefromstring($blob);
    if ($src === false) {
        return $fail('image decode failed (unsupported format or corrupted)');
    }

    $best = null;

    $dims = [];
    for ($d = $maxDim; $d >= 128; $d = (int)round($d * 0.75)) {
        $dims[] = $d;
    }
    $dims[] = 128;
    $dims = array_values(array_unique($dims));

    $qualities = [88, 82, 76, 70, 64, 58, 52, 46, 40];

    foreach ($dims as $dim) {
        $ratio = min(1.0, $dim / max($srcW, $srcH));
        $w = max(1, (int)round($srcW * $ratio));
        $h = max(1, (int)round($srcH * $ratio));

        $canvas = imagecreatetruecolor($w, $h);
        if ($canvas === false) {
            continue;
        }
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $w, $h, $white);
        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $w, $h, $srcW, $srcH);

        foreach ($qualities as $q) {
            ob_start();
            imagejpeg($canvas, null, $q);
            $data = ob_get_clean();
            if ($data === false) {
                continue;
            }
            $len = strlen($data);
            if ($best === null || $len < $best['bytes']) {
                $best = ['bytes' => $len, 'data' => $data, 'quality' => $q, 'w' => $w, 'h' => $h, 'dim' => $dim];
            }
            if ($len <= $maxBytes) {
                if (@file_put_contents($dstFile, $data) === false) {
                    return $fail('failed to write destination file');
                }
                return [
                    'ok' => true, 'error' => '', 'bytes' => $len,
                    'width' => $w, 'height' => $h, 'quality' => $q, 'dim' => $dim,
                ];
            }
        }
    }

    if ($best === null) {
        return $fail('compression failed, no output produced');
    }
    if (@file_put_contents($dstFile, $best['data']) === false) {
        return $fail('failed to write destination file');
    }
    return [
        'ok' => false, 'error' => 'smallest result still exceeds ' . $maxBytes . ' bytes',
        'bytes' => $best['bytes'], 'width' => $best['w'], 'height' => $best['h'],
        'quality' => $best['quality'], 'dim' => $best['dim'],
    ];
}
