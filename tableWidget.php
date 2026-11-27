<?php
// PNG table widget: the coming hours one per row and the cheapest hours, in the elpris.php look.
//
// Usage:
//   tableWidget.php                         500x800 (default)
//   tableWidget.php?width=600&height=1000   custom size (rows fill the height)
//   tableWidget.php?transparent=0           square card filling the whole image

// Catch the JSON that api.php prints when included
ob_start();

require_once 'config.php';
require_once 'api.php';
require_once 'widget_lib.php';

header('Content-Type: image/png');
header('Cache-Control: no-cache, must-revalidate');
error_reporting(0);
ini_set('display_errors', 0);

$width = isset($_GET['width']) ? intval($_GET['width']) : 500;
$height = isset($_GET['height']) ? intval($_GET['height']) : 800;
$width = max(350, min(1200, $width));
$height = max(500, min(1600, $height));
$transparent = !isset($_GET['transparent']) || $_GET['transparent'] !== '0';

$S = $width / 500 * SS;   // 1 design px -> canvas px
$W = $width * SS;
$H = $height * SS;

try {
    // ---------- Data (hourly averages) ----------
    $hours = loadPeriods(true);
    if (!$hours) {
        throw new Exception('Inga priser tillgängliga');
    }
    $now = time();
    $quarters = loadPeriods(false);
    $cur = null;
    foreach ($quarters as $p) {
        if ($now >= $p['start'] && $now < $p['end']) { $cur = $p; break; }
    }
    $upcoming = array_values(array_filter($hours, fn($h) => $h['end'] > $now));
    if (!$upcoming) {
        throw new Exception('Inga kommande priser');
    }
    $nowHour = $upcoming[0];
    $ref = weightedAverage(array_slice($upcoming, 0, 24));   // level reference: the coming 24 h
    $nowPrice = $cur ? $cur['price'] : $nowHour['price'];

    // Cheapest 3 h (from the quarter prices, like elpris.php)
    $curIndex = $cur ? array_search($cur, $quarters, true) : null;
    $best3 = $curIndex !== null ? cheapestWindow($quarters, $curIndex, 3 * HOUR_S) : null;

    // The three cheapest coming hours, in time order
    $cheapest = $upcoming;
    usort($cheapest, fn($a, $b) => $a['price'] <=> $b['price']);
    $cheapest = array_slice($cheapest, 0, 3);
    usort($cheapest, fn($a, $b) => $a['start'] <=> $b['start']);

    // ---------- Canvas ----------
    $c = [];
    $img = cardCanvas($W, $H, $S, $transparent, $c);
    $pad = 18 * $S;
    $right = $W - $pad;

    // Columns
    $xTime = $pad + 10 * $S;
    $xBar = $pad + 128 * $S;
    $xBarEnd = $W * 0.52;
    $xPrice = $W * 0.65;          // right-aligned
    $xDiff = $W * 0.80;           // right-aligned
    $xUntil = $right - 10 * $S;   // right-aligned
    $rowH = 40 * $S;

    // ---------- Header ----------
    $y = 36 * $S;
    $x = $pad;
    $x += text($img, 'ELPRIS', $x, $y, 14, $S, $c['text'], FONT_BOLD) + 6 * $S;
    text($img, '· ' . DEFAULT_AREA, $x, $y, 14, $S, $c['muted']);
    $clock = dayName($now) . ' ' . date('j', $now) . ' ' . monthName($now) . ' · ' . date('H:i', $now);
    textRight($img, $clock, $right, $y, 12, $S, $c['muted']);

    $y = 56 * $S;
    if (isEffectTariffTime($now)) {
        $next = nextEffectTariffChange($now);
        bolt($img, $pad, $y + 2 * $S, 12 * $S, $c['effect']);
        text($img, 'Effekttimme' . ($next ? ' till ' . date('H:i', $next) : ''), $pad + 17 * $S, $y + 13 * $S, 12, $S, $c['effect'], FONT_BOLD);
        $y += 26 * $S;
    }

    // ---------- Footer size, then as many hour rows as fit ----------
    $footerH = 34 * $S + count($cheapest) * $rowH + ($best3 ? 34 * $S : 0) + 8 * $S;
    $tableBottom = $H - $footerH;
    $max = max(1, max(array_column($upcoming, 'price')));

    $y += 6 * $S;
    foreach ($upcoming as $i => $h) {
        $isMidnight = (int)date('G', $h['start']) === 0 && $i > 0;
        $need = $rowH + ($isMidnight ? 30 * $S : 0);
        if ($y + $need > $tableBottom) break;
        if ($isMidnight) {
            $label = mb_strtoupper((date('Y-m-d', $h['start']) === date('Y-m-d', strtotime('+1 day', $now)) ? 'Imorgon · ' : '')
                . dayName($h['start']) . ' ' . date('j', $h['start']) . ' ' . monthName($h['start']));
            text($img, $label, $xTime, $y + 22 * $S, 11, $S, $c['muted'], FONT_BOLD);
            $y += 30 * $S;
        }
        hourRow($img, $c, $S, $h, $y, $rowH, $now, $nowPrice, $ref, $max,
            $xTime, $xBar, $xBarEnd, $xPrice, $xDiff, $xUntil, $pad, $right, false);
        $y += $rowH;
    }

    // ---------- Cheapest hours ----------
    $y = $tableBottom + 8 * $S;
    imageline($img, (int)$pad, (int)$y, (int)$right, (int)$y, $c['border']);
    text($img, 'BILLIGASTE TIMMARNA', $xTime, $y + 24 * $S, 11, $S, $c['cheap'], FONT_BOLD);
    $y += 34 * $S;
    foreach ($cheapest as $h) {
        hourRow($img, $c, $S, $h, $y, $rowH, $now, $nowPrice, $ref, $max,
            $xTime, $xBar, $xBarEnd, $xPrice, $xDiff, $xUntil, $pad, $right, true);
        $y += $rowH;
    }
    if ($best3) {
        $x = $xTime;
        $x += text($img, 'Billigaste 3 h ', $x, $y + 22 * $S, 13, $S, $c['muted']);
        $x += text($img, date('H:i', $best3['start']) . '–' . date('H:i', $best3['end']), $x, $y + 22 * $S, 13, $S, $c['text'], FONT_BOLD) + 8 * $S;
        $x += text($img, round($best3['avg']) . ' öre', $x, $y + 22 * $S, 13, $S, $c['cheap'], FONT_BOLD) + 8 * $S;
        textRight($img, untilText($best3['start'], $now), $xUntil, $y + 22 * $S, 12, $S, $c['muted']);
    }

    outputCanvas($img, $width, $height);
} catch (Throwable $e) {
    outputErrorImage($e, $width, $height);
}

// One table row for an hour
function hourRow($img, array $c, float $S, array $h, float $y, float $rowH, int $now, float $nowPrice, float $ref,
                 float $max, float $xTime, float $xBar, float $xBarEnd, float $xPrice, float $xDiff, float $xUntil,
                 float $pad, float $right, bool $cheapList): void {
    $isNow = $now >= $h['start'] && $now < $h['end'];
    $level = levelOf($h['price'], $ref);
    $base = $y + $rowH / 2 + 6 * $S;   // text baseline

    if ($isNow) {
        roundedRect($img, $pad, $y + 2 * $S, $right, $y + $rowH - 2 * $S, 10 * $S, $c['inset']);
    } else {
        imageline($img, (int)$xTime, (int)($y + $rowH), (int)$right, (int)($y + $rowH), $c['line']);
    }
    if ($cheapList) {
        imagefilledrectangle($img, (int)$pad, (int)($y + 6 * $S), (int)($pad + 3 * $S), (int)($y + $rowH - 6 * $S), $c['cheap']);
    }

    // Time, with the day when it is not today
    $tw = text($img, date('H', $h['start']) . '–' . date('H', $h['end']), $xTime, $base, 15, $S, $c['text'], FONT_BOLD);
    if (date('Y-m-d', $h['start']) !== date('Y-m-d', $now) && $cheapList) {
        text($img, dayName($h['start']), $xTime + $tw + 6 * $S, $base, 11, $S, $c['muted']);
    }

    // Bar
    $barH = 12 * $S;
    $by1 = (int)round($y + ($rowH - $barH) / 2);
    $by2 = (int)round($by1 + $barH);
    $bx2 = (int)round($xBar + max(4 * $S, ($xBarEnd - $xBar) * $h['price'] / $max));
    imagefilledrectangle($img, (int)$xBar, $by1, $bx2, $by2, $c[$level]);
    if (isEffectTariffTime($h['start'])) {
        stripes($img, (int)$xBar, $by1, $bx2, $by2, $c['effect'], $S * 0.8);
    }

    // Price, change vs now, time until
    textRight($img, (string)round($h['price']), $xPrice, $base + 1 * $S, 18, $S, $c['text'], FONT_BOLD);
    if (!$isNow) {
        $diff = round(($h['price'] - $nowPrice) / $nowPrice * 100);
        textRight($img, ($diff > 0 ? '+' : '−') . abs($diff) . ' %', $xDiff, $base, 13, $S,
            $diff <= 0 ? $c['cheap'] : $c['dearText'], FONT_BOLD);
        textRight($img, 'om ' . shortDuration($h['start'] - $now), $xUntil, $base, 12, $S, $c['muted']);
    } else {
        textRight($img, 'Nu', $xUntil, $base, 13, $S, $c['text'], FONT_BOLD);
    }
}

// "12 min" under an hour, otherwise whole hours ("3 h")
function shortDuration(int $seconds): string {
    $m = max(0, (int)round($seconds / 60));
    return $m < 60 ? "$m min" : intdiv($m, 60) . ' h';
}
