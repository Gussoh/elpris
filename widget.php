<?php
// PNG widget with the current price, the cheapest windows and the coming hours,
// in the same look as elpris.php.
//
// Usage:
//   widget.php                       550x200 (default)
//   widget.php?width=600             600x218 (height follows the width)
//   widget.php?width=600&height=300  600x300
//   widget.php?transparent=1         rounded card on a transparent background (default)
//   widget.php?transparent=0         square card filling the whole image

// Catch the JSON that api.php prints when included
ob_start();

require_once 'config.php';
require_once 'api.php';
require_once 'widget_lib.php';

header('Content-Type: image/png');
header('Cache-Control: no-cache, must-revalidate');
error_reporting(0);
ini_set('display_errors', 0);

$width = isset($_GET['width']) ? intval($_GET['width']) : 550;
$width = max(400, min(1200, $width));
$height = isset($_GET['height']) ? intval($_GET['height']) : round($width * 200 / 550);
$height = max(180, min(800, $height));
$transparent = !isset($_GET['transparent']) || $_GET['transparent'] !== '0';

$S = $width / 550 * SS;   // 1 design px -> canvas px (SS: render scale, widget_lib.php)
$W = $width * SS;
$H = $height * SS;

try {
    // ---------- Data ----------
    $periods = loadPeriods();
    if (!$periods) {
        throw new Exception('Inga priser tillgängliga');
    }

    $now = time();
    $curIndex = null;
    foreach ($periods as $i => $p) {
        if ($now >= $p['start'] && $now < $p['end']) { $curIndex = $i; break; }
    }
    if ($curIndex === null) {
        throw new Exception('Inget pris för just nu');
    }
    $cur = $periods[$curIndex];

    $upcoming = array_values(array_filter($periods, fn($p) => $p['end'] > $now && $p['start'] < $now + 24 * HOUR_S));
    $avg = weightedAverage($upcoming);
    $best3 = cheapestWindow($periods, $curIndex, 3 * HOUR_S);
    $future = array_values(array_filter($periods, fn($p) => $p['start'] >= $now));
    $lowest = null;
    foreach ($future as $p) {
        if (!$lowest || $p['price'] < $lowest['price']) $lowest = $p;
    }

    // Hours from the current hour, at most 24
    $hours = array_slice(array_filter(groupHours($periods), fn($k) => $k + HOUR_S > $now, ARRAY_FILTER_USE_KEY), 0, 24, true);

    // ---------- Canvas ----------
    $c = [];
    $img = cardCanvas($W, $H, $S, $transparent, $c);

    $pad = 18 * $S;

    // ---------- Top left: brand, time and price ----------
    $y = 26 * $S;
    $x = $pad;
    $x += text($img, 'ELPRIS', $x, $y, 11, $S, $c['text'], FONT_BOLD) + 6 * $S;
    $x += text($img, '· ' . DEFAULT_AREA . ' · ' . date('H:i', $cur['start']) . '–' . date('H:i', $cur['end']), $x, $y, 11, $S, $c['muted']);

    $level = levelOf($cur['price'], $avg);
    $priceText = (string)round($cur['price']);
    $y = 78 * $S;
    $x = $pad;
    $x += text($img, $priceText, $x - 2 * $S, $y, 40, $S, $c['text'], FONT_BOLD) + 6 * $S;
    $x += text($img, 'öre/kWh', $x, $y, 12, $S, $c['muted']) + 10 * $S;
    badge($img, LEVEL_NAMES[$level], $x, $y - 24 * $S, $S, $c[$level], $c['inset']);

    // Effect hour status under the price
    $y = 106 * $S;
    // Only shown during an effect hour
    if (isEffectTariffTime($now)) {
        $next = nextEffectTariffChange($now);
        bolt($img, $pad, $y - 13 * $S, 14 * $S, $c['effect']);
        text($img, 'Effekttimme' . ($next ? ' till ' . date('H:i', $next) : ''), $pad + 18 * $S, $y, 11, $S, $c['effect'], FONT_BOLD);
    }

    // ---------- Top right: cheapest 3 h and lowest quarter ----------
    $colLeft = $W * 0.47;
    $colW = ($W - $pad - $colLeft) / 2;
    $stats = [];
    if ($best3) {
        $stats[] = ['BILLIGASTE 3 H', date('H:i', $best3['start']) . '–' . date('H:i', $best3['end']),
            $best3['avg'], untilShort($best3['start'], $now)];
    }
    if ($lowest) {
        $quarter = ($lowest['end'] - $lowest['start']) <= 900;
        $stats[] = [$quarter ? 'LÄGSTA KVART' : 'LÄGSTA TIMME', date('H:i', $lowest['start']),
            $lowest['price'], untilShort($lowest['start'], $now)];
    }
    foreach ($stats as $i => [$label, $when, $price, $until]) {
        $x = $colLeft + $i * $colW;
        text($img, $label, $x, 26 * $S, 9, $S, $c['muted'], FONT_BOLD);
        text($img, $when, $x, 52 * $S, 15, $S, $c['text'], FONT_BOLD);
        $dx = text($img, round($price) . ' öre', $x, 75 * $S, 12, $S, $c['cheap'], FONT_BOLD) + 6 * $S;
        $diff = round(($price - $cur['price']) / $cur['price'] * 100);
        text($img, ($diff > 0 ? '+' : '−') . abs($diff) . ' %', $x + $dx, 75 * $S, 11, $S,
            $diff <= 0 ? $c['cheap'] : $c['dearText'], FONT_BOLD);
        text($img, $until, $x, 96 * $S, 10, $S, $c['muted']);
    }

    // ---------- Bars for the coming hours ----------
    $chartLeft = $pad;
    $chartRight = $W - $pad;
    $axisY = $H - 10 * $S;            // hour label baseline
    $barBottom = $H - 24 * $S;
    $barTop = 142 * $S;               // tallest bar reaches here; price labels above
    $barMaxH = max(20 * $S, $barBottom - $barTop);
    $n = count($hours);
    $gap = 3 * $S;
    $barW = min(40 * $S, ($chartRight - $chartLeft - ($n - 1) * $gap) / max(1, $n));

    $hourAvgs = [];
    foreach ($hours as $key => $parts) $hourAvgs[$key] = weightedAverage($parts);
    $max = max(1, max($hourAvgs));
    $minKey = array_search(min($hourAvgs), $hourAvgs);
    $maxKey = array_search(max($hourAvgs), $hourAvgs);

    // Average line
    $avgY = (int)round($barBottom - $avg / $max * $barMaxH);
    dashedLine($img, $chartLeft, $avgY, $chartLeft + $n * ($barW + $gap) - $gap, $avgY, $c['avgLine'], $S);

    // The cheapest 3 h line sits just above the highest bar it covers
    $bestTop = null;
    foreach ($hours as $key => $parts) {
        if ($best3 && $key + HOUR_S > $best3['start'] && $key < $best3['end']) {
            $top = $barBottom - max(2 * $S, $hourAvgs[$key] / $max * $barMaxH);
            $bestTop = $bestTop === null ? $top : min($bestTop, $top);
        }
    }

    $i = 0;
    // Price labels: on every bar when they fit, otherwise only now, cheapest and dearest
    $allPrices = textWidth('888', 9, $S) + 8 * $S <= $barW + $gap;
    $showPrices = true;
    foreach ($hours as $key => $parts) {
        $price = $hourAvgs[$key];
        $x1 = (int)round($chartLeft + $i * ($barW + $gap));
        $x2 = (int)round($x1 + $barW - 1);
        $h = max(2 * $S, $price / $max * $barMaxH);
        $y1 = (int)round($barBottom - $h);
        $lvl = levelOf($price, $avg);
        imagefilledrectangle($img, $x1, $y1, $x2, (int)$barBottom, $c[$lvl]);

        if (isEffectTariffTime($key)) {
            stripes($img, $x1, $y1, $x2, (int)$barBottom, $c['effect'], $S);
        }
        $isNow = $now >= $key && $now < $key + HOUR_S;
        if ($isNow) {
            imagesetthickness($img, (int)max(2, round(1.5 * $S)));
            imagerectangle($img, $x1 - SS, $y1 - SS, $x2 + SS, (int)$barBottom, $c['text']);
            imagesetthickness($img, 1);
        }

        // Cheapest 3 h marker above the bars
        if ($best3 && $key + HOUR_S > $best3['start'] && $key < $best3['end']) {
            $ly = (int)round($bestTop - ($showPrices ? 20 : 8) * $S);
            imagefilledrectangle($img, $x1, $ly, (int)round($x2 + $gap), (int)round($ly + 3 * $S), $c['cheap']);
        }

        $strong = $isNow || $key === $minKey || $key === $maxKey;
        if ($allPrices || $strong) {
            textCentered($img, (string)round($price), ($x1 + $x2) / 2, $y1 - 5 * $S, 9, $S,
                $strong ? $c['text'] : $c['faint'], $strong ? FONT_BOLD : FONT_REGULAR);
        }

        $hr = (int)date('G', $key);
        if ($isNow) {
            textCentered($img, 'Nu', ($x1 + $x2) / 2, $axisY, 10, $S, $c['text'], FONT_BOLD);
        } elseif ($hr % 3 === 0) {
            textCentered($img, sprintf('%02d', $hr), ($x1 + $x2) / 2, $axisY, 10, $S, $c['muted']);
        }
        $i++;
    }

    outputCanvas($img, $width, $height);
} catch (Throwable $e) {
    outputErrorImage($e, $width, $height);
}
