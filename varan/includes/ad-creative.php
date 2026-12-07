<?php
/**
 * includes/ad-creative.php
 *
 * Builds a square (1080x1080) branded "creative" JPG for a single ad —
 * meant to be downloaded from the admin panel and shared to Facebook /
 * WhatsApp by the bride/groom's family. Only shows information that is
 * already public on the ad's live page (no name, NIC, or phone number).
 *
 * Requires the GD extension. Include this file, then call
 * buildAdCreativeImage($ad, $adNo) to get back a GD image resource
 * that the caller is responsible for output + imagedestroy()-ing.
 */

/** Convert a "#RRGGBB" string into [r,g,b]. */
function creativeHexToRgb($hex) {
    $hex = ltrim($hex, '#');
    return [
        hexdec(substr($hex, 0, 2)),
        hexdec(substr($hex, 2, 2)),
        hexdec(substr($hex, 4, 2)),
    ];
}

/** Allocate a GD color from a "#RRGGBB" string. */
function creativeColor($img, $hex) {
    [$r, $g, $b] = creativeHexToRgb($hex);
    return imagecolorallocate($img, $r, $g, $b);
}

/** Width in px of $text rendered at $size with TTF $font. */
function creativeTextWidth($size, $font, $text) {
    $box = imagettfbbox($size, 0, $font, $text);
    return abs($box[4] - $box[0]);
}

/**
 * Draw $text horizontally centered on $centerX at baseline $y.
 * If $maxWidth is given, the font size is shrunk (down to a floor of 12)
 * until the text fits, so longer option values (career/education names)
 * never overflow the card.
 */
function creativeDrawCentered($img, $text, $centerX, $y, $font, $size, $color, $maxWidth = null) {
    if ($maxWidth) {
        while ($size > 12 && creativeTextWidth($size, $font, $text) > $maxWidth) {
            $size -= 1;
        }
    }
    $width = creativeTextWidth($size, $font, $text);
    $x = (int)round($centerX - $width / 2);
    imagettftext($img, $size, 0, $x, $y, $color, $font, $text);
    return $size;
}

/** Center-crop a source image to a square (no distortion), returning a new GD image. */
function creativeSquareCrop($src) {
    $w = imagesx($src);
    $h = imagesy($src);
    $side = min($w, $h);
    $srcX = (int)(($w - $side) / 2);
    $srcY = (int)(($h - $side) / 2);
    $square = imagecreatetruecolor($side, $side);
    imagecopy($square, $src, 0, 0, $srcX, $srcY, $side, $side);
    return $square;
}

/**
 * Build the 1080x1080 creative JPG for one ad.
 * Returns a GD image resource, or null if the GD extension is unavailable.
 */
function buildAdCreativeImage($ad, $adNo) {
    if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) {
        return null;
    }

    $SIZE = 1080;

    // Brand palette (matches the Varan.lk logo / assets/css/style.css)
    $img = imagecreatetruecolor($SIZE, $SIZE);
    $maroonDeep = creativeColor($img, '#7A0A14');
    $maroon     = creativeColor($img, '#C8102E');
    $gold       = creativeColor($img, '#D4A017');
    $goldBright = creativeColor($img, '#F4C542');
    $cream      = creativeColor($img, '#FFFBF4');
    $ink        = creativeColor($img, '#2A0A0E');
    $white      = creativeColor($img, '#FFFFFF');

    $fontBold = __DIR__ . '/../assets/fonts/Poppins-Bold.ttf';
    $fontMed  = __DIR__ . '/../assets/fonts/Poppins-Medium.ttf';
    $fontReg  = __DIR__ . '/../assets/fonts/Poppins-Regular.ttf';

    // ---- 1. Outer maroon backdrop + inset cream card ----
    imagefilledrectangle($img, 0, 0, $SIZE, $SIZE, $maroonDeep);
    $margin = 30;
    imagefilledrectangle($img, $margin, $margin, $SIZE - $margin, $SIZE - $margin, $cream);
    // gold border
    for ($t = 0; $t < 4; $t++) {
        imagerectangle($img, $margin - $t, $margin - $t, $SIZE - $margin + $t, $SIZE - $margin + $t, $gold);
    }

    // ---- 2. Logo, centered near top ----
    $logoPath = __DIR__ . '/../assets/images/logo.png';
    if (is_file($logoPath)) {
        $logo = imagecreatefrompng($logoPath);
        $logoW = imagesx($logo);
        $logoH = imagesy($logo);
        $destH = 120;
        $destW = (int)round($logoW * ($destH / $logoH));
        $destX = (int)(($SIZE - $destW) / 2);
        $destY = 50;
        imagealphablending($img, true);
        imagecopyresampled($img, $logo, $destX, $destY, 0, 0, $destW, $destH, $logoW, $logoH);
        imagedestroy($logo);
    }

    // ---- 3. Divider ----
    imagefilledrectangle($img, $margin + 20, 185, $SIZE - $margin - 20, 189, $gold);

    // ---- 4. Advertiser photo (square-cropped, centered) ----
    $photoBox = 380;
    $photoX = (int)(($SIZE - $photoBox) / 2);
    $photoY = 215;
    $frameX = $photoX; $frameW = $photoBox;
    $photoPath = __DIR__ . '/../assets/images/' . (($ad['looking_for'] === 'Groom') ? 'bride.jpeg' : 'groom.jpeg');
    if (is_file($photoPath)) {
        $photo = @imagecreatefromjpeg($photoPath);
        if ($photo) {
            // Portrait artwork: fit the whole image inside the box (no cropping).
            $sw = imagesx($photo); $sh = imagesy($photo);
            $dh = $photoBox; $dw = (int)round($sw * ($photoBox / $sh));
            $dx = (int)(($SIZE - $dw) / 2);
            $frameX = $dx; $frameW = $dw;
            imagecopyresampled($img, $photo, $dx, $photoY, 0, 0, $dw, $dh, $sw, $sh);
            imagedestroy($photo);
        }
    }
    // gold frame around the photo
    for ($t = 0; $t < 5; $t++) {
        imagerectangle($img, $frameX - $t, $photoY - $t, $frameX + $frameW + $t, $photoY + $photoBox + $t, $gold);
    }

    $cx = (int)($SIZE / 2);
    $contentMaxW = $SIZE - ($margin * 2) - 80;

    // ---- 5. Ad No pill ----
    $pillY = $photoY + $photoBox + 30;
    $adNoText = 'Ad No: ' . $adNo;
    $pillTextW = creativeTextWidth(24, $fontBold, $adNoText);
    $pillW = $pillTextW + 60;
    $pillX = (int)($cx - $pillW / 2);
    $pillH = 46;
    imagefilledrectangle($img, $pillX, $pillY, $pillX + $pillW, $pillY + $pillH, $maroon);
    creativeDrawCentered($img, $adNoText, $cx, $pillY + 31, $fontBold, 24, $goldBright);

    // ---- 6. Headline: "GROOM WANTED" / "BRIDE WANTED" ----
    $headline = strtoupper($ad['looking_for']) . ' WANTED';
    $y = $pillY + $pillH + 55;
    creativeDrawCentered($img, $headline, $cx, $y, $fontBold, 44, $maroon, $contentMaxW);

    // ---- 7. Detail lines (skip anything blank) ----
    $age = calculateAge($ad['dob']);
    $lines = [];

    $l1 = [];
    if ($age) $l1[] = $age . ' yrs';
    if (!empty($ad['height_feet'])) $l1[] = $ad['height_feet'] . ' ft';
    if (!empty($ad['religion'])) $l1[] = $ad['religion'];
    if ($l1) $lines[] = implode('   •   ', $l1);

    $l2 = [];
    if (!empty($ad['career_designation'])) $l2[] = $ad['career_designation'];
    elseif (!empty($ad['education'])) $l2[] = $ad['education'];
    if ($l2) $lines[] = implode('   •   ', $l2);

    $l3 = [];
    if (!empty($ad['living_place'])) $l3[] = $ad['living_place'];
    elseif (!empty($ad['living_country'])) $l3[] = $ad['living_country'];
    if ($l3) $lines[] = implode(', ', $l3);

    $y += 48;
    foreach (array_slice($lines, 0, 3) as $line) {
        creativeDrawCentered($img, $line, $cx, $y, $fontMed, 27, $ink, $contentMaxW);
        $y += 42;
    }

    // ---- 8. Footer gold strip: site + ad no ----
    $footerH = 70;
    $footerY = $SIZE - $margin - $footerH;
    imagefilledrectangle($img, $margin, $footerY, $SIZE - $margin, $SIZE - $margin, $gold);
    creativeDrawCentered($img, strtolower(SITE_NAME) . '   •   Call / WhatsApp ' . SUPPORT_PHONE_DISPLAY, $cx, $footerY + 44, $fontBold, 24, $maroonDeep, $contentMaxW);

    return $img;
}
