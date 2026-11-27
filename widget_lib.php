<?php
// Shared helpers for the PNG widgets (widget.php, tableWidget.php): price logic, the effect
// tariff rules (same as elpris.php) and GD drawing in the elpris.php look.

const SS = 2;   // render at 2x and scale down for smooth edges and text
const FONT_REGULAR = __DIR__ . '/fonts/Roboto-Regular.ttf';
const FONT_BOLD = __DIR__ . '/fonts/Roboto-Bold.ttf';
const FONT_SCALE = 1.25;   // all widget text sizes are multiplied by this (readable on a phone)
const HOUR_S = 3600;
const LEVEL_NAMES = ['cheap' => 'Billigt', 'normal' => 'Normalt', 'dear' => 'Dyrt'];

// Today's and (after 13:45) tomorrow's prices as [{start, end, price}] sorted by time
function loadPeriods(bool $hourly = false): array {
    $raw = [];
    foreach ([date('Y/m-d'), date('Y/m-d', strtotime('+1 day'))] as $i => $day) {
        if ($i === 1 && (int)date('G') * 60 + (int)date('i') < 13 * 60 + 45) {
            break;
        }
        $d = fetchPriceData($day, DEFAULT_AREA, $hourly);
        if (is_array($d) && !isset($d['error'])) {
            $raw = array_merge($raw, $d);
        }
    }
    $periods = [];
    foreach ($raw as $p) {
        $start = strtotime($p['time_start']);
        $end = isset($p['time_end']) ? strtotime($p['time_end']) : $start + 900;
        $periods[] = ['start' => $start, 'end' => $end, 'price' => (float)$p['total_price']];
    }
    usort($periods, fn($a, $b) => $a['start'] <=> $b['start']);
    return $periods;
}

// Group periods into whole hours: [hour start => [periods]]
function groupHours(array $periods): array {
    $hours = [];
    foreach ($periods as $p) {
        $hours[strtotime(date('Y-m-d H:00:00', $p['start']))][] = $p;
    }
    return $hours;
}

function palette($img): array {
    return [
        'card' => rgb($img, '#1b1e23'),
        'border' => rgb($img, '#2a2e35'),
        'inset' => rgb($img, '#101215'),
        'line' => rgb($img, '#262a30'),
        'text' => rgb($img, '#f3f5f7'),
        'text2' => rgb($img, '#d6dbe0'),
        'muted' => rgb($img, '#a0a8b2'),
        'faint' => rgb($img, '#8a929c'),
        'cheap' => rgb($img, '#4ade80'),
        'normal' => rgb($img, '#7c8794'),
        'dear' => rgb($img, '#f97316'),
        'dearText' => rgb($img, '#fb923c'),
        'effect' => rgb($img, '#4da3ff'),
        'avgLine' => rgb($img, '#5b636e'),
    ];
}

// Transparent canvas with a rounded card; returns the image
function cardCanvas(int $W, int $H, float $S, bool $transparent, array &$c) {
    $img = imagecreatetruecolor($W, $H);
    imagealphablending($img, false);
    imagesavealpha($img, true);
    imagefilledrectangle($img, 0, 0, $W, $H, imagecolorallocatealpha($img, 0, 0, 0, 127));
    imagealphablending($img, true);
    $c = palette($img);
    $radius = $transparent ? 16 * $S : 0;
    roundedRect($img, 0, 0, $W - 1, $H - 1, $radius, $c['border']);
    roundedRect($img, SS, SS, $W - 1 - SS, $H - 1 - SS, max(0, $radius - SS), $c['card']);
    return $img;
}

// Scale the 2x canvas down and send it as PNG
function outputCanvas($img, int $width, int $height): void {
    $out = imagecreatetruecolor($width, $height);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    imagecopyresampled($out, $img, 0, 0, 0, 0, $width, $height, imagesx($img), imagesy($img));
    ob_end_clean();
    imagepng($out);
    imagedestroy($img);
    imagedestroy($out);
}

// ---------- Price helpers ----------

function levelOf(float $price, float $ref): string {
    if ($price < $ref * 0.85) return 'cheap';
    if ($price > $ref * 1.15) return 'dear';
    return 'normal';
}

function weightedAverage(array $list): float {
    $sum = 0; $dur = 0;
    foreach ($list as $p) {
        $d = $p['end'] - $p['start'];
        $sum += $p['price'] * $d;
        $dur += $d;
    }
    return $dur ? $sum / $dur : 0;
}

// Cheapest consecutive window of $seconds starting at $periods[$from] or later
function cheapestWindow(array $periods, int $from, int $seconds): ?array {
    $best = null;
    $n = count($periods);
    for ($i = $from; $i < $n; $i++) {
        $window = [];
        $covered = 0;
        for ($j = $i; $j < $n && $covered < $seconds; $j++) {
            if ($j > $i && $periods[$j]['start'] !== $periods[$j - 1]['end']) break;
            $window[] = $periods[$j];
            $covered += $periods[$j]['end'] - $periods[$j]['start'];
        }
        if ($covered < $seconds) continue;
        $avg = weightedAverage($window);
        if (!$best || $avg < $best['avg']) {
            $best = ['start' => $window[0]['start'], 'end' => end($window)['end'], 'avg' => $avg];
        }
    }
    return $best;
}

function durationText(int $seconds): string {
    $m = max(0, (int)round($seconds / 60));
    $d = intdiv($m, 1440); $h = intdiv($m % 1440, 60); $m = $m % 60;
    if ($d > 0) return "$d d $h h";
    if ($h > 0) return $m > 0 ? "$h h $m min" : "$h h";
    return "$m min";
}

// "12 min" under an hour, otherwise whole hours ("3 h")
function shortDuration(int $seconds): string {
    $m = max(0, (int)round($seconds / 60));
    return $m < 60 ? "$m min" : intdiv($m, 60) . ' h';
}

// Like untilText() but with whole hours, for narrow columns
function untilShort(int $start, int $now): string {
    if ($start <= $now) return 'pågår nu';
    return (date('Y-m-d', $start) === date('Y-m-d', $now) ? '' : 'imorgon · ') . 'om ' . shortDuration($start - $now);
}

function untilText(int $start, int $now): string {
    if ($start <= $now) return 'pågår nu';
    return (date('Y-m-d', $start) === date('Y-m-d', $now) ? '' : 'imorgon · ') . 'om ' . durationText($start - $now);
}

// ---------- Effect tariff (same rules as elpris.php) ----------

function swedishHolidays(int $year): array {
    static $cache = [];
    if (isset($cache[$year])) return $cache[$year];
    $a = $year % 19; $b = intdiv($year, 100); $cc = $year % 100;
    $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3);
    $h = (19 * $a + $b - $d - $g + 15) % 30; $i = intdiv($cc, 4); $k = $cc % 4;
    $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451);
    $month = intdiv($h + $l - 7 * $m + 114, 31); $day = (($h + $l - 7 * $m + 114) % 31) + 1;
    $easter = gmmktime(12, 0, 0, $month, $day, $year);
    $set = ['1-1', '1-6', '5-1', '6-6', '12-24', '12-25', '12-26', '12-31'];
    foreach ([-2, 1, 39] as $o) {   // långfredag, annandag påsk, Kristi himmelsfärd
        $set[] = gmdate('n-j', $easter + $o * 86400);
    }
    return $cache[$year] = $set;
}

// The grid measures in normal time (CET, UTC+1) all year
function isEffectTariffTime(int $t): bool {
    if (!EFFECT_TARIFF['enabled']) return false;
    $cet = $t + HOUR_S;
    if (!in_array((int)gmdate('n', $cet), EFFECT_TARIFF['months'], true)) return false;
    $dow = (int)gmdate('w', $cet);
    if ($dow === 0 || $dow === 6) return false;
    if (in_array(gmdate('n-j', $cet), swedishHolidays((int)gmdate('Y', $cet)), true)) return false;
    $h = (int)gmdate('G', $cet);
    return $h >= EFFECT_TARIFF['start_hour'] && $h < EFFECT_TARIFF['end_hour'];
}

function nextEffectTariffChange(int $from): ?int {
    $state = isEffectTariffTime($from);
    $t = $from - $from % HOUR_S;
    for ($i = 0; $i < 24 * 400; $i++) {
        $t += HOUR_S;
        if (isEffectTariffTime($t) !== $state) return $t;
    }
    return null;
}

// ---------- Drawing helpers ----------

function rgb($img, string $hex) {
    return imagecolorallocate($img, hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)));
}

// Draws text with its baseline at $y; returns its width in canvas px
function text($img, string $s, float $x, float $y, float $size, float $S, $color, string $font = FONT_REGULAR): float {
    $pt = $size * FONT_SCALE * $S * 0.75;
    $box = imagettftext($img, $pt, 0, (int)round($x), (int)round($y), $color, $font, $s);
    return $box[2] - $box[0];
}

function textWidth(string $s, float $size, float $S, string $font = FONT_REGULAR): float {
    $box = imagettfbbox($size * FONT_SCALE * $S * 0.75, 0, $font, $s);
    return $box[2] - $box[0];
}

function textRight($img, string $s, float $rx, float $y, float $size, float $S, $color, string $font = FONT_REGULAR): void {
    text($img, $s, $rx - textWidth($s, $size, $S, $font), $y, $size, $S, $color, $font);
}

function dayName(int $t): string {
    return ['sön', 'mån', 'tis', 'ons', 'tors', 'fre', 'lör'][(int)date('w', $t)];
}

function monthName(int $t): string {
    return ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'][(int)date('n', $t) - 1];
}

function textCentered($img, string $s, float $cx, float $y, float $size, float $S, $color, string $font = FONT_REGULAR): void {
    text($img, $s, $cx - textWidth($s, $size, $S, $font) / 2, $y, $size, $S, $color, $font);
}

function roundedRect($img, float $x1, float $y1, float $x2, float $y2, float $r, $color): void {
    [$x1, $y1, $x2, $y2, $r] = array_map(fn($v) => (int)round($v), [$x1, $y1, $x2, $y2, $r]);
    if ($r <= 0) { imagefilledrectangle($img, $x1, $y1, $x2, $y2, $color); return; }
    imagefilledrectangle($img, $x1 + $r, $y1, $x2 - $r, $y2, $color);
    imagefilledrectangle($img, $x1, $y1 + $r, $x2, $y2 - $r, $color);
    foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$cx, $cy]) {
        imagefilledellipse($img, $cx, $cy, 2 * $r, 2 * $r, $color);
    }
}

function badge($img, string $label, float $x, float $y, float $S, $bg, $fg): void {
    $w = textWidth($label, 11, $S, FONT_BOLD) + 20 * $S;
    $h = 22 * FONT_SCALE * $S;
    roundedRect($img, $x, $y, $x + $w, $y + $h, $h / 2, $bg);
    text($img, $label, $x + 10 * $S, $y + 15.5 * FONT_SCALE * $S, 11, $S, $fg, FONT_BOLD);
}

// Small lightning bolt icon in a $size box at ($x, $y)
function bolt($img, float $x, float $y, float $size, $color): void {
    $pts = [0.55, 0, 0.1, 0.58, 0.45, 0.58, 0.35, 1, 0.9, 0.38, 0.55, 0.38, 0.7, 0];
    $poly = [];
    foreach ($pts as $i => $v) $poly[] = (int)round(($i % 2 ? $y : $x) + $v * $size);
    imagefilledpolygon($img, $poly, $color);
}

// Diagonal stripes (effect hours) inside a rectangle
function stripes($img, int $x1, int $y1, int $x2, int $y2, $color, float $S): void {
    imagesetclip($img, $x1, $y1, $x2, $y2);
    imagesetthickness($img, (int)max(1, round(4 * $S * 0.7)));
    $step = (int)round(10 * $S);
    $h = $y2 - $y1;
    for ($x = $x1 - $h; $x <= $x2 + $step; $x += $step) {
        imageline($img, $x, $y2, $x + $h, $y1, $color);
    }
    imagesetthickness($img, 1);
    imagesetclip($img, 0, 0, imagesx($img) - 1, imagesy($img) - 1);
}

function dashedLine($img, float $x1, int $y, float $x2, int $y2, $color, float $S): void {
    $dash = (int)round(4 * $S);
    for ($x = (int)$x1; $x < $x2; $x += 2 * $dash) {
        imageline($img, $x, $y, (int)min($x2, $x + $dash), $y, $color);
    }
}

function outputErrorImage(Throwable $e, int $width, int $height): void {
    ob_end_clean();
    header('Content-Type: image/png');
    $img = imagecreatetruecolor($width, $height);
    imagefill($img, 0, 0, imagecolorallocate($img, 27, 30, 35));
    $red = imagecolorallocate($img, 249, 115, 22);
    $white = imagecolorallocate($img, 243, 245, 247);
    imagettftext($img, 14, 0, 20, 36, $red, FONT_BOLD, 'Elpris: kunde inte rita widgeten');
    imagettftext($img, 11, 0, 20, 62, $white, FONT_REGULAR, $e->getMessage());
    imagepng($img);
    imagedestroy($img);
    error_log('Widget error: ' . $e->getMessage());
}
