<?php
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="utf-8">
    <title>Elpris</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#101215">
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="alternate icon" type="image/png" href="price.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #101215;
            --card: #1b1e23;
            --inset: #101215;
            --border: #2a2e35;
            --line: #262a30;
            --text: #f3f5f7;
            --text2: #d6dbe0;
            --muted: #a0a8b2;
            --faint: #8a929c;
            --cheap: #4ade80;
            --normal: #7c8794;
            --dear: #f97316;
            --dear-text: #fb923c;
            --effect: #4da3ff;
            --display: 'Space Grotesk', Inter, system-ui, sans-serif;
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: Inter, system-ui, -apple-system, 'Segoe UI', sans-serif;
            font-variant-numeric: tabular-nums;
            -webkit-text-size-adjust: 100%;
        }

        .page {
            max-width: 560px;
            margin: 0 auto;
            padding: 20px 16px 32px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        header.top {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
        }

        .brand {
            font-family: var(--display);
            font-weight: 700;
            font-size: 18px;
            letter-spacing: 0.5px;
        }

        .brand span, .clock { color: var(--muted); font-weight: 500; }
        .clock { font-size: 13px; }

        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
        }

        .label {
            font-size: 12px;
            font-weight: 600;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .muted { color: var(--muted); }

        /* Hero */
        .hero {
            border-radius: 20px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .hero-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }

        .badge {
            color: var(--bg);
            font-size: 13px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 999px;
            white-space: nowrap;
        }

        .bg-cheap { background: var(--cheap); }
        .bg-normal { background: var(--normal); }
        .bg-dear { background: var(--dear); }

        .big-price {
            display: flex;
            align-items: baseline;
            gap: 8px;
        }

        .big-price .num {
            font-family: var(--display);
            font-size: 84px;
            font-weight: 700;
            line-height: 0.95;
            letter-spacing: -2px;
        }

        .big-price .unit { font-size: 16px; color: var(--muted); }

        .vs-avg { font-size: 15px; line-height: 1.4; color: var(--text2); }

        .trend {
            display: flex;
            align-items: center;
            gap: 12px;
            background: var(--inset);
            border-radius: 12px;
            padding: 10px 12px;
        }

        .trend[hidden] { display: none; }
                .trend-text { display: flex; flex-direction: column; gap: 3px; font-size: 14px; line-height: 1.35; }
        .trend-head { font-weight: 600; font-size: 15px; }
        .trend-detail { font-size: 14px; color: var(--text2); }
        .trend-detail:empty, .trend-sub:empty { display: none; }
        .trend-sub { font-size: 13px; color: var(--muted); margin-top: 4px; }

        .effect-pill {
            display: flex;
            align-items: center;
            gap: 8px;
            border-radius: 12px;
            padding: 10px 12px;
            font-size: 14px;
            line-height: 1.35;
            border: 1px solid var(--border);
            color: var(--muted);
        }

        .effect-pill svg { flex: none; stroke: var(--muted); }

        .effect-pill.active {
            background: rgba(77, 163, 255, 0.12);
            border-color: rgba(77, 163, 255, 0.45);
            color: #cfe5ff;
        }

        .effect-pill.active svg { stroke: var(--effect); }
        .effect-pill.active strong { color: var(--effect); }

        /* Cheapest cards */
        .duo {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .mini {
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .mini .when {
            font-family: var(--display);
            font-size: 24px;
            font-weight: 700;
        }

        .mini .until { font-size: 14px; color: var(--text2); }

        .price-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            font-size: 14px;
        }

        .pct {
            border-radius: 999px;
            padding: 2px 8px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .pct.down { background: rgba(74, 222, 128, 0.15); color: var(--cheap); }
        .pct.up { background: rgba(249, 115, 22, 0.15); color: var(--dear-text); }
        .txt-cheap { color: var(--cheap); font-weight: 700; }

        .effect-note { font-size: 12px; font-weight: 600; color: var(--effect); }
        .effect-note:empty { display: none; }

        /* Chart */
        .chart-card {
            border-radius: 20px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .chart-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }

        h2 { margin: 0; font-size: 16px; font-weight: 600; }

        .seg {
            display: flex;
            gap: 4px;
            background: var(--inset);
            border-radius: 10px;
            padding: 3px;
        }

        .seg button {
            border: 0;
            background: transparent;
            color: var(--muted);
            font: 600 13px Inter, sans-serif;
            padding: 8px 12px;
            border-radius: 8px;
            min-height: 36px;
            cursor: pointer;
        }

        .seg button[aria-pressed="true"] { background: var(--border); color: var(--text); }

        .day { display: flex; flex-direction: column; gap: 4px; }

        .day-head {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
            font-size: 13px;
        }

        .day-head .name { font-weight: 600; }
        .day-head .sum { color: var(--muted); text-align: right; }

        .bars {
            position: relative;
            display: flex;
            align-items: flex-end;
            gap: 2px;
            touch-action: pan-y;
            user-select: none;
            -webkit-user-select: none;
        }

        .bars .avg-line {
            position: absolute;
            left: 0;
            right: 0;
            border-top: 1px dashed #5b636e;
            pointer-events: none;
        }

        .col {
            flex: 1;
            min-width: 0;
            height: 100%;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 0;
            border: 0;
            background: transparent;
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
        }

        .col:focus-visible { outline: 2px solid var(--effect); outline-offset: 1px; border-radius: 2px; }

        .col.selected::before {
            content: '';
            position: absolute;
            top: 0;
            bottom: 0;
            left: -2px;
            right: -2px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
        }

        .bar {
            display: block;
            position: relative;
            border-radius: 2px 2px 0 0;
            background-color: var(--normal);
        }

        .bar.lv-cheap { background-color: var(--cheap); }
        .bar.lv-dear { background-color: var(--dear); }
        .bar.effect { background-image: repeating-linear-gradient(135deg, rgba(77, 163, 255, 0.95) 0 4px, transparent 4px 10px); }
        .col.past .bar { opacity: 0.3; }
        .col.now .bar { box-shadow: 0 0 0 1.5px var(--text); }

        .col .val {
            position: absolute;
            left: 50%;
            writing-mode: vertical-rl;
            transform: translateX(-50%) rotate(180deg);
            font-size: 10px;
            line-height: 1;
            color: var(--faint);
            white-space: nowrap;
            pointer-events: none;
        }

        .col .val.strong, .col.now .val, .col.selected .val { color: var(--text); font-weight: 700; }
        .col.past .val { opacity: 0.5; }
        .axis b { color: var(--text); }

        .col .now-label {
            position: absolute;
            top: -20px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 10px;
            font-weight: 700;
            color: var(--text);
            white-space: nowrap;
        }

        .col .best-line {
            position: absolute;
            top: -6px;
            left: 0;
            right: -2px;
            height: 3px;
            background: var(--cheap);
        }

        .col .best-label.end { left: auto; right: 0; }

        .col .best-label {
            position: absolute;
            top: -21px;
            left: 0;
            font-size: 10px;
            font-weight: 700;
            color: var(--cheap);
            white-space: nowrap;
        }

        .axis {
            display: flex;
            gap: 2px;
            font-size: 11px;
            color: var(--muted);
        }

        .axis div { flex: 1; width: 0; white-space: nowrap; overflow: visible; }

        .week-row {
            display: grid;
            grid-template-columns: 48px minmax(0, 1fr) 36px;
            align-items: end;
            gap: 8px;
            font-size: 12px;
        }

        .week-row .wd { color: var(--muted); padding-bottom: 2px; }
        .week-row .col .best-line { top: -4px; }
        .week-row.today .wd { color: var(--text); font-weight: 600; }
        .week-row .wavg { text-align: right; color: var(--muted); padding-bottom: 2px; }

        .legend {
            display: flex;
            flex-wrap: wrap;
            gap: 6px 14px;
            font-size: 12px;
            color: var(--muted);
        }

        .legend span { display: flex; align-items: center; gap: 6px; }
        .legend i { display: inline-block; width: 10px; height: 10px; border-radius: 2px; }

        .hint { font-size: 12px; color: var(--faint); }
        .hint[hidden] { display: none; }

        /* Selected hour */
        .detail {
            background: var(--inset);
            border-radius: 12px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .detail[hidden] { display: none; }

        .detail-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .detail .sub { font-size: 13px; color: var(--muted); }
        .detail .avg { display: flex; align-items: baseline; gap: 6px; }
        .detail .avg strong { font-family: var(--display); font-size: 30px; line-height: 1; }
        .detail-right { display: flex; flex-direction: column; align-items: flex-end; gap: 6px; }

        .quarters {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 6px;
        }

        .quarters div {
            background: var(--card);
            border-radius: 10px;
            padding: 8px 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
            border-bottom: 3px solid var(--normal);
        }

        .quarters div.lv-cheap { border-bottom-color: var(--cheap); }
        .quarters div.lv-dear { border-bottom-color: var(--dear); }
        .quarters span { font-size: 11px; color: var(--muted); }
        .quarters strong { font-family: var(--display); font-size: 18px; }

        /* More */
        .more { overflow: hidden; }

        .more details + details { border-top: 1px solid var(--border); }

        .more summary {
            list-style: none;
            min-height: 56px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 500;
        }

        .more summary::-webkit-details-marker { display: none; }
        .more summary .s { display: flex; flex-direction: column; gap: 2px; }
        .more summary .s small { font-size: 13px; color: var(--muted); font-weight: 400; }
        .more summary svg { flex: none; transition: transform 0.2s; }
        .more details[open] summary svg { transform: rotate(90deg); }

        .more .body { padding: 0 16px 16px; display: flex; flex-direction: column; gap: 14px; }

        .appl { display: flex; flex-direction: column; gap: 8px; }
        .appl-head { display: flex; justify-content: space-between; align-items: baseline; font-size: 15px; font-weight: 600; }
        .appl-head span { font-size: 13px; color: var(--muted); font-weight: 400; }

        .appl-opts {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .opt {
            background: var(--inset);
            border-radius: 12px;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            gap: 2px;
            font-size: 12px;
            color: var(--muted);
        }

        .opt strong { font-family: var(--display); font-size: 20px; color: var(--text); }
        .opt.best { background: rgba(74, 222, 128, 0.1); border: 1px solid rgba(74, 222, 128, 0.35); }
        .opt.best strong { color: var(--cheap); }
        .opt .save { color: var(--cheap); font-weight: 600; }

        .breakdown { display: flex; flex-direction: column; gap: 6px; font-size: 14px; }
        .breakdown div { display: flex; justify-content: space-between; }
        .breakdown .total { border-top: 1px solid var(--border); padding-top: 8px; margin-top: 4px; font-weight: 700; }

        .foot { font-size: 12px; color: var(--faint); text-align: center; }

        .error {
            background: #5c1f1f;
            border: 1px solid #ff5252;
            border-radius: 12px;
            padding: 16px;
            font-size: 14px;
            line-height: 1.5;
        }

        .error pre { background: rgba(0, 0, 0, 0.3); padding: 12px; border-radius: 8px; overflow-x: auto; }

        @media (max-width: 360px) {
            .big-price .num { font-size: 68px; }
            .mini .when { font-size: 20px; }
        }
    </style>
</head>
<body>
<div class="page">
    <header class="top">
        <div class="brand">Elpris <span>· <?= htmlspecialchars(DEFAULT_AREA) ?></span></div>
        <div class="clock" id="clock"></div>
    </header>

    <div id="error-container"></div>

    <section class="card hero" aria-label="Pris just nu">
        <div class="hero-head">
            <div class="label" id="now-label">Just nu</div>
            <div class="badge bg-normal" id="now-level">--</div>
        </div>
        <div class="big-price">
            <div class="num" id="now-price">--</div>
            <div class="unit">öre/kWh</div>
        </div>
        <div class="vs-avg" id="now-vs-avg"></div>
        <div class="trend" id="trend" hidden>
            <div class="trend-text">
                <span class="trend-head" id="trend-head"></span>
                <span class="trend-detail" id="trend-detail"></span>
                <span class="trend-sub" id="trend-sub"></span>
            </div>
        </div>
<?php if (EFFECT_TARIFF['enabled']): ?>
        <div class="effect-pill" id="effect-pill">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 9-12h-7z"></path></svg>
            <span id="effect-text"></span>
        </div>
<?php endif; ?>
    </section>

    <section class="duo" aria-label="Billigast härnäst">
        <div class="card mini">
            <div class="label">Billigaste 3 h</div>
            <div class="when" id="best3-when">--</div>
            <div class="until" id="best3-until"></div>
            <div class="price-row" id="best3-price"></div>
            <div class="effect-note" id="best3-effect"></div>
        </div>
        <div class="card mini">
            <div class="label" id="lowest-label">Lägsta kvart</div>
            <div class="when" id="lowest-when">--</div>
            <div class="until" id="lowest-until"></div>
            <div class="price-row" id="lowest-price"></div>
            <div class="effect-note" id="lowest-effect"></div>
        </div>
    </section>

    <section class="card chart-card" aria-label="Priser per timme">
        <div class="chart-head">
            <h2 id="chart-title">Idag &amp; imorgon</h2>
            <div class="seg" role="group" aria-label="Period">
                <button type="button" data-view="day" aria-pressed="true">Dygn</button>
                <button type="button" data-view="week" aria-pressed="false">Vecka</button>
            </div>
        </div>
        <div id="chart"></div>
        <div class="detail" id="detail" hidden></div>
        <div class="legend">
            <span><i style="background: var(--cheap)"></i>Billigt</span>
            <span><i style="background: var(--normal)"></i>Normalt</span>
            <span><i style="background: var(--dear)"></i>Dyrt</span>
<?php if (EFFECT_TARIFF['enabled']): ?>
            <span><i style="width: 12px; height: 12px; background: repeating-linear-gradient(135deg, var(--effect) 0 4px, var(--normal) 4px 10px)"></i>Effekttimme</span>
<?php endif; ?>
            <span><i style="width: 14px; height: 3px; background: var(--cheap)"></i>Billigaste 3 h</span>
        </div>
        <div class="hint" id="chart-hint">En stapel = timsnitt. Tryck på en stapel för kvartar och detaljer.</div>
    </section>

    <section class="card more" aria-label="Mer information">
        <details>
            <summary>
                <span class="s"><span>Kostnad att köra</span><small id="appl-summary"></small></span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#a0a8b2" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"></path></svg>
            </summary>
            <div class="body" id="appl-body"></div>
        </details>
        <details>
            <summary>
                <span class="s"><span>Prisuppdelning</span><small id="breakdown-summary"></small></span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#a0a8b2" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"></path></svg>
            </summary>
            <div class="body"><div class="breakdown" id="breakdown"></div></div>
        </details>
    </section>

    <div class="foot" id="foot">Laddar priser…</div>
</div>

<script>
    const APPLIANCE_COSTS = <?= json_encode(APPLIANCE_COSTS) ?>;
    const UPDATE_INTERVAL = <?= UPDATE_INTERVAL_MINUTES ?> * 60 * 1000;
    const DEFAULT_AREA = '<?= DEFAULT_AREA ?>';
    const EFFECT_TARIFF = <?= json_encode(EFFECT_TARIFF) ?>;

    const LEVEL_NAMES = { cheap: 'Billigt', normal: 'Normalt', dear: 'Dyrt' };
    const HOUR = 3600 * 1000;

    let periods = [];        // [{start: Date, end: Date, price: number}] sorted by start
    let constants = null;
    let baseline = null;     // average price over the last BASELINE_DAYS days
    let lastFetch = null;
    let view = 'day';
    let selectedKey = null;  // hour start (ms) of the tapped bar
    let lastHours = [];      // hours and level reference from the last chart render (for scrubbing)
    let lastRef = 0;
    let scrub = null;        // active finger drag over the bars

    // ---------- Formatting ----------

    const pad = n => String(n).padStart(2, '0');
    const hhmm = d => `${pad(d.getHours())}:${pad(d.getMinutes())}`;
    const weekday = d => d.toLocaleString('sv-SE', { weekday: 'short' }).replace('.', '');
    const monthShort = d => d.toLocaleString('sv-SE', { month: 'short' }).replace('.', '');
    const sameDay = (a, b) => a.toDateString() === b.toDateString();
    const round = v => Math.round(v);
    const kr = v => v.toFixed(1).replace('.', ',') + ' kr';

    function formatDuration(ms) {
        const totalMin = Math.max(0, Math.round(ms / 60000));
        const d = Math.floor(totalMin / 1440);
        const h = Math.floor((totalMin % 1440) / 60);
        const m = totalMin % 60;
        if (d > 0) return `${d} d ${h} h`;
        if (h > 0) return m > 0 ? `${h} h ${m} min` : `${h} h`;
        return `${m} min`;
    }

    // "18:00", "imorgon 02:00" or "mån 7 dec 07:00"
    function formatWhen(date, now = new Date()) {
        if (sameDay(date, now)) return hhmm(date);
        const tomorrow = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);
        if (sameDay(date, tomorrow)) return `imorgon ${hhmm(date)}`;
        return `${weekday(date)} ${date.getDate()} ${monthShort(date)} ${hhmm(date)}`;
    }

    function pctBadge(price, ref, suffix = '') {
        if (!ref) return '';
        const diff = round((price - ref) / ref * 100);
        const cls = diff <= 0 ? 'down' : 'up';
        return `<span class="pct ${cls}">${diff > 0 ? '+' : '−'}${Math.abs(diff)} %${suffix}</span>`;
    }

    // ---------- Effect tariff (effektavgift) ----------

    function easterSunday(year) {
        const a = year % 19, b = Math.floor(year / 100), c = year % 100;
        const d = Math.floor(b / 4), e = b % 4, f = Math.floor((b + 8) / 25);
        const g = Math.floor((b - f + 1) / 3);
        const h = (19 * a + b - d - g + 15) % 30;
        const i = Math.floor(c / 4), k = c % 4;
        const l = (32 + 2 * e + 2 * i - h - k) % 7;
        const m = Math.floor((a + 11 * h + 22 * l) / 451);
        const month = Math.floor((h + l - 7 * m + 114) / 31);
        const day = ((h + l - 7 * m + 114) % 31) + 1;
        return new Date(year, month - 1, day);
    }

    const holidayCache = {};
    // Swedish public holidays plus julafton/nyårsafton (counted as helgdagar by Göteborg Energi)
    function swedishHolidays(year) {
        if (holidayCache[year]) return holidayCache[year];
        const key = d => `${d.getMonth() + 1}-${d.getDate()}`;
        const easter = easterSunday(year);
        const offset = days => new Date(year, easter.getMonth(), easter.getDate() + days);
        const set = new Set(['1-1', '1-6', '5-1', '6-6', '12-24', '12-25', '12-26', '12-31']);
        [-2, 1, 39].forEach(o => set.add(key(offset(o)))); // långfredag, annandag påsk, Kristi himmelsfärd
        holidayCache[year] = set;
        return set;
    }

    // The grid measures in normal time (CET, UTC+1) all year, so 07–20 is 08–21 local while
    // summer time runs (end of March). Read the date's parts in CET via UTC + 1 h.
    function isEffectTariffTime(date) {
        if (!EFFECT_TARIFF.enabled) return false;
        const cet = new Date(date.getTime() + HOUR);
        const month = cet.getUTCMonth() + 1, day = cet.getUTCDate();
        if (!EFFECT_TARIFF.months.includes(month)) return false;
        const dow = cet.getUTCDay();
        if (dow === 0 || dow === 6) return false;
        if (swedishHolidays(cet.getUTCFullYear()).has(`${month}-${day}`)) return false;
        const h = cet.getUTCHours();
        return h >= EFFECT_TARIFF.start_hour && h < EFFECT_TARIFF.end_hour;
    }

    // Next whole hour where the tariff state differs from now
    function nextEffectTariffChange(from) {
        const state = isEffectTariffTime(from);
        const t = new Date(from);
        t.setMinutes(0, 0, 0);
        for (let i = 0; i < 24 * 400; i++) {
            t.setHours(t.getHours() + 1);
            if (isEffectTariffTime(t) !== state) return new Date(t);
        }
        return null;
    }

    // '' | 'Effekttimme' | 'Delvis effekttimme' for the span [start, end)
    function effectLabel(start, end) {
        let total = 0, hits = 0;
        for (let t = new Date(start); t < end; t = new Date(t.getTime() + 15 * 60 * 1000)) {
            total++;
            if (isEffectTariffTime(t)) hits++;
        }
        if (hits === 0) return '';
        return hits === total ? 'Effekttimme' : 'Delvis effekttimme';
    }

    // ---------- Price helpers ----------

    function levelOf(price, ref) {
        if (price < ref * 0.85) return 'cheap';
        if (price > ref * 1.15) return 'dear';
        return 'normal';
    }

    // Time-weighted average price of a list of periods
    function average(list) {
        if (!list.length) return null;
        let sum = 0, dur = 0;
        list.forEach(p => { const d = p.end - p.start; sum += p.price * d; dur += d; });
        return sum / dur;
    }

    function currentPeriod(now) {
        return periods.find(p => now >= p.start && now < p.end) || null;
    }

    // Group periods into whole hours (works for both 15-min and hourly data)
    function groupHours(list) {
        const map = new Map();
        list.forEach(p => {
            const h = new Date(p.start);
            h.setMinutes(0, 0, 0);
            const key = h.getTime();
            if (!map.has(key)) map.set(key, { key, start: h, end: new Date(key + HOUR), parts: [] });
            map.get(key).parts.push(p);
        });
        return [...map.values()].map(h => ({ ...h, price: average(h.parts) }));
    }

    // Group hours by local calendar day
    function groupDays(hours) {
        const map = new Map();
        hours.forEach(h => {
            const key = h.start.toDateString();
            if (!map.has(key)) map.set(key, { date: new Date(h.start.getFullYear(), h.start.getMonth(), h.start.getDate()), hours: [] });
            map.get(key).hours.push(h);
        });
        return [...map.values()];
    }

    // Cheapest consecutive window of `ms` length starting at periods[fromIndex] or later
    function cheapestWindow(fromIndex, ms) {
        let best = null;
        for (let i = fromIndex; i < periods.length; i++) {
            const window = [];
            let covered = 0;
            for (let j = i; j < periods.length && covered < ms; j++) {
                if (j > i && periods[j].start.getTime() !== periods[j - 1].end.getTime()) break;
                window.push(periods[j]);
                covered += periods[j].end - periods[j].start;
            }
            if (covered < ms) continue;
            const avg = average(window);
            if (!best || avg < best.avg) best = { start: window[0].start, end: window[window.length - 1].end, avg };
        }
        return best;
    }

    // Cost in kr of using `kwh` spread evenly over `minutes` from `start`; null if prices are missing
    function runCost(start, minutes, kwh) {
        const end = new Date(start.getTime() + minutes * 60000);
        let cost = 0, covered = 0;
        for (const p of periods) {
            if (p.end <= start || p.start >= end) continue;
            const overlap = Math.min(p.end, end) - Math.max(p.start, start);
            cost += p.price / 100 * kwh * (overlap / (minutes * 60000));
            covered += overlap;
        }
        return covered >= minutes * 60000 - 1000 ? cost : null;
    }

    // ---------- Rendering ----------

    function render() {
        const now = new Date();
        document.getElementById('clock').textContent =
            `${weekday(now)} ${now.getDate()} ${monthShort(now)} · ${hhmm(now)}`;

        if (!periods.length) return;

        const cur = currentPeriod(now);
        const curIndex = cur ? periods.indexOf(cur) : periods.findIndex(p => p.start > now);
        const upcoming = periods.filter(p => p.end > now && p.start < now.getTime() + 24 * HOUR);
        const avg = average(upcoming) || average(periods);
        const bestWin = curIndex >= 0 ? cheapestWindow(curIndex, 3 * HOUR) : null;

        renderHero(now, cur, avg);
        renderOutlook(now);
        renderCheapest(now, cur, bestWin);
        renderChart(now, avg, bestWin);
        renderMore(now, cur);

        if (lastFetch) {
            document.getElementById('foot').textContent =
                `Uppdaterad ${hhmm(lastFetch)} · priser inkl. skatt, avgifter och moms`;
        }
    }

    function renderHero(now, cur, avg) {
        renderEffectPill(now);
        if (!cur) {
            document.getElementById('now-price').textContent = '--';
            return;
        }
        const price = cur.price;
        const level = levelOf(price, avg);
        document.getElementById('now-label').textContent = `Just nu · ${hhmm(cur.start)}–${hhmm(cur.end)}`;
        document.getElementById('now-price').textContent = round(price);
        const badge = document.getElementById('now-level');
        badge.textContent = LEVEL_NAMES[level];
        badge.className = `badge bg-${level}`;

        const diff = round((price - avg) / avg * 100);
        document.getElementById('now-vs-avg').textContent = diff === 0
            ? `Samma som snittet för kommande 24 h (${round(avg)} öre)`
            : `${Math.abs(diff)} % ${diff > 0 ? 'över' : 'under'} snittet för kommande 24 h (${round(avg)} öre)`;
    }

    // ---------- Day outlook ("Billigt hela dagen idag", "Ovanligt dyrt med topp kl 08–10" …) ----------

    // Consecutive hours where pred(h) holds, as [{from, to, hours}]
    function hourRuns(hours, pred) {
        const runs = [];
        let run = null;
        hours.forEach(h => {
            if (!pred(h)) { run = null; return; }
            if (run && run.to.getTime() === h.start.getTime()) {
                run.to = h.end;
                run.hours.push(h);
            } else {
                run = { from: h.start, to: h.end, hours: [h] };
                runs.push(run);
            }
        });
        return runs;
    }

    const hourEnd = d => (d.getHours() === 0 && d.getMinutes() === 0 ? '24' : pad(d.getHours()));
    const runText = r => `kl ${pad(r.from.getHours())}–${hourEnd(r.to)}`;

    // Price scale relative to the long-term baseline
    const SCALE = [
        { max: 0.6, word: 'mycket billigt', tone: 'cheap' },
        { max: 0.8, word: 'billigt', tone: 'cheap' },
        { max: 0.9, word: 'ganska billigt', tone: 'cheap' },
        { max: 1.1, word: 'normalt', tone: 'normal' },
        { max: 1.3, word: 'ganska dyrt', tone: 'dear' },
        { max: 1.6, word: 'dyrt', tone: 'dear' },
        { max: Infinity, word: 'mycket dyrt', tone: 'dear' }
    ];

    // Parts of the day used to describe long highs and lows
    const DAY_PARTS = [
        { key: 'natt', name: 'natten', from: 0, to: 6 },
        { key: 'fm', name: 'förmiddagen', from: 6, to: 12 },
        { key: 'em', name: 'eftermiddagen', from: 12, to: 17 },
        { key: 'kvall', name: 'kvällen', from: 17, to: 24 }
    ];

    // "förmiddagen + eftermiddagen" reads better as "dagen"
    function partNames(keys) {
        const names = [];
        const has = k => keys.includes(k);
        if (has('fm') && has('em')) names.push('dagen');
        else {
            if (has('fm')) names.push('förmiddagen');
            if (has('em')) names.push('eftermiddagen');
        }
        if (has('kvall')) names.push('kvällen');
        if (has('natt')) names.push('natten');
        return names.length > 1 ? `${names.slice(0, -1).join(', ')} och ${names[names.length - 1]}` : names[0];
    }

    // Classify a set of hours against the long-term baseline
    function describeDay(hours, baselineAvg) {
        const prices = hours.map(h => h.price);
        const avg = average(hours.flatMap(h => h.parts));
        const max = Math.max(...prices), min = Math.min(...prices);
        const ratio = baselineAvg ? avg / baselineAvg : 1;
        const scale = SCALE.find(x => ratio < x.max);
        const flat = (max - min) / avg < 0.25;
        const weight = r => r.hours.reduce((sum, h) => sum + Math.abs(h.price - avg), 0);
        const peaks = hourRuns(hours, h => h.price > avg * 1.15)
            .sort((a, b) => weight(b) - weight(a)).slice(0, 2).sort((a, b) => a.from - b.from);
        const valleys = hourRuns(hours, h => h.price < avg * 0.85)
            .sort((a, b) => weight(b) - weight(a)).slice(0, 1);
        const longest = Math.max(0, ...peaks.map(r => r.hours.length));

        // High and low parts of the day (only parts with at least 2 hours in the set)
        const hi = [], lo = [];
        DAY_PARTS.forEach(part => {
            const inPart = hours.filter(h => h.start.getHours() >= part.from && h.start.getHours() < part.to);
            if (inPart.length < 2) return;
            const partAvg = average(inPart.flatMap(h => h.parts));
            if (partAvg > avg * 1.12) hi.push(part.key);
            else if (partAvg < avg * 0.88) lo.push(part.key);
        });

        const effectPeaks = peaks.length > 0 && peaks.every(r => r.hours.some(h => isEffectTariffTime(h.start)));
        return { avg, ratio, scale, flat, peaks, valleys, longest, hi, lo, hours: hours.length, effectPeaks };
    }

    // Where in the day the highs and lows are, e.g. "Dyrast på dagen (kl 08–19), billigast på natten."
    function dayShape(d) {
        if (d.flat) return d.scale.tone === 'normal' ? `Priset ligger jämnt runt ${round(d.avg)} öre.` : '';
        const valleyRun = d.valleys.length ? runText(d.valleys[0]) : '';
        const longPeak = d.longest >= 5;

        // A peak covering most of the hours
        if (longPeak && d.longest >= d.hours * 0.5) {
            const r = d.peaks.find(p => p.hours.length === d.longest);
            const low = d.lo.length ? `, billigare på ${partNames(d.lo)}` : (valleyRun ? `, billigast ${valleyRun}` : '');
            return `Dyrt större delen av dagen (${runText(r)})${low}.`;
        }
        // Long peak: name the part(s) of the day it mostly covers, e.g. "på dagen (kl 08–19)"
        if (longPeak) {
            const r = d.peaks.find(p => p.hours.length === d.longest);
            const keys = DAY_PARTS.filter(part => {
                const covered = r.hours.filter(h => h.start.getHours() >= part.from && h.start.getHours() < part.to).length;
                return covered >= (part.to - part.from) * 0.5;
            }).map(part => part.key);
            const where = keys.length ? `på ${partNames(keys)} ` : '';
            const loKeys = d.lo.filter(k => !keys.includes(k));
            const low = loKeys.length ? `, billigast på ${partNames(loKeys)}` : (valleyRun ? `, billigast ${valleyRun}` : '');
            return `Dyrast ${where}(${runText(r)})${low}.`;
        }
        // Short, actionable peaks
        const parts = [];
        if (d.peaks.length) parts.push(`dyrast ${d.peaks.map(runText).join(' och ')}`);
        if (valleyRun) parts.push(`billigast ${valleyRun}`);
        if (!parts.length) return '';
        const text = parts.join(', ');
        return text.charAt(0).toUpperCase() + text.slice(1) + '.';
    }

    // subject: 'Idag' | 'Resten av dagen' | 'Imorgon' | 'Ikväll'
    function levelSentence(subject, d, wholeDay) {
        if (d.scale.tone === 'normal') return `${subject} är priset normalt.`;
        return `${subject} är det ${d.scale.word}${wholeDay && d.flat ? ' hela dagen' : ''}.`;
    }

    function effectSentence(d) {
        return d.effectPeaks && d.scale.tone !== 'cheap' ? 'Topparna ligger på effekttimmar.' : '';
    }

    // Returns {head, detail, tone, sub} describing the rest of today and/or tomorrow
    function outlook(now, baselineAvg) {
        const hours = groupHours(periods);
        const day0 = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        const day1 = new Date(day0.getFullYear(), day0.getMonth(), day0.getDate() + 1);
        const day2 = new Date(day0.getFullYear(), day0.getMonth(), day0.getDate() + 2);
        const todayAll = hours.filter(h => h.start >= day0 && h.start < day1);
        const rest = todayAll.filter(h => h.end > now);
        const tomorrow = hours.filter(h => h.start >= day1 && h.start < day2);
        const hasTomorrow = tomorrow.length >= 20;
        const evening = now.getHours() >= 18;
        const join = list => list.filter(Boolean).join(' ');

        const comparison = t => {
            const todayAvg = average(todayAll.flatMap(h => h.parts));
            if (!todayAvg) return '';
            const diff = round((t.avg - todayAvg) / todayAvg * 100);
            if (Math.abs(diff) < 15) return '';
            return `${Math.abs(diff)} % ${diff < 0 ? 'billigare' : 'dyrare'} än idag.`;
        };

        if (!evening && rest.length >= 3) {
            const d = describeDay(rest, baselineAvg);
            const morning = now.getHours() < 9;
            const sub = [];
            if (hasTomorrow) {
                const t = describeDay(tomorrow, baselineAvg);
                sub.push(levelSentence('Imorgon', t, true), dayShape(t), comparison(t));
            }
            return {
                head: levelSentence(morning ? 'Idag' : 'Resten av dagen', d, morning),
                detail: join([dayShape(d), effectSentence(d)]),
                tone: d.scale.tone,
                sub: join(sub)
            };
        }
        if (hasTomorrow) {
            const t = describeDay(tomorrow, baselineAvg);
            return {
                head: levelSentence('Imorgon', t, true),
                detail: join([dayShape(t), comparison(t), effectSentence(t)]),
                tone: t.scale.tone,
                sub: rest.length >= 2 ? join([levelSentence('Ikväll', describeDay(rest, baselineAvg), false)]) : ''
            };
        }
        if (rest.length) {
            const d = describeDay(rest, baselineAvg);
            return {
                head: levelSentence(evening ? 'Ikväll' : 'Resten av dagen', d, false),
                detail: dayShape(d),
                tone: d.scale.tone,
                sub: 'Morgondagens priser kommer ca 13:45.'
            };
        }
        return null;
    }

    function renderOutlook(now) {
        const el = document.getElementById('trend');
        const o = outlook(now, baseline);
        if (!o) { el.hidden = true; return; }
        el.hidden = false;
        const head = document.getElementById('trend-head');
        head.textContent = o.head;
        head.style.color = o.tone === 'cheap' ? 'var(--cheap)' : (o.tone === 'dear' ? 'var(--dear-text)' : 'var(--text)');
        document.getElementById('trend-detail').textContent = o.detail;
        document.getElementById('trend-sub').textContent = o.sub;
    }

    function renderEffectPill(now) {
        const el = document.getElementById('effect-pill');
        if (!el) return;
        const active = isEffectTariffTime(now);
        const next = nextEffectTariffChange(now);
        el.classList.toggle('active', active);
        const text = document.getElementById('effect-text');
        if (active) {
            text.innerHTML = `<strong>Effekttimme</strong> till ${next ? formatWhen(next, now) : '?'} – undvik att köra mycket samtidigt`;
        } else {
            text.textContent = next
                ? `Ingen effekttimme nu · nästa ${formatWhen(next, now)} (om ${formatDuration(next - now)})`
                : 'Ingen effekttimme';
        }
    }

    function untilText(start, now) {
        if (start <= now) return 'pågår nu';
        return `${sameDay(start, now) ? '' : 'imorgon · '}om ${formatDuration(start - now)}`;
    }

    function renderCheapest(now, cur, best) {
        const ref = cur ? cur.price : null;

        if (best) {
            const eff = effectLabel(best.start, best.end);
            document.getElementById('best3-when').textContent = `${hhmm(best.start)}–${hhmm(best.end)}`;
            document.getElementById('best3-until').textContent = untilText(best.start, now);
            document.getElementById('best3-price').innerHTML =
                `<span class="txt-cheap">${round(best.avg)} öre</span>${pctBadge(best.avg, ref)}`;
            document.getElementById('best3-effect').textContent = eff ? '⚡ ' + eff : '';
        }

        const future = periods.filter(p => p.start >= now);
        if (future.length) {
            const low = future.reduce((a, b) => (b.price < a.price ? b : a));
            const eff = effectLabel(low.start, low.end);
            const quarter = (low.end - low.start) <= 15 * 60 * 1000;
            document.getElementById('lowest-label').textContent = quarter ? 'Lägsta kvart' : 'Lägsta timme';
            document.getElementById('lowest-when').textContent = hhmm(low.start);
            document.getElementById('lowest-until').textContent = untilText(low.start, now);
            document.getElementById('lowest-price').innerHTML =
                `<span class="txt-cheap">${round(low.price)} öre</span>${pctBadge(low.price, ref)}`;
            document.getElementById('lowest-effect').textContent = eff ? '⚡ ' + eff : '';
        }
    }

    const inWindow = (h, w) => !!w && h.end > w.start && h.start < w.end;

    // One clickable bar for an hour
    function barColumn(h, ref, max, height, now, bestWin, prevInBest, compact = false, strong = false) {
        const level = levelOf(h.price, ref);
        const past = h.end <= now;
        const isNow = now >= h.start && now < h.end;
        const inBest = inWindow(h, bestWin);
        const effect = isEffectTariffTime(h.start);
        const barH = Math.max(2, round(h.price / max * height));
        const cls = ['col', past ? 'past' : '', isNow ? 'now' : '', selectedKey === h.key ? 'selected' : ''].join(' ');
        const label = `${weekday(h.start)} ${pad(h.start.getHours())}–${pad(h.end.getHours())}, ${round(h.price)} öre${effect ? ', effekttimme' : ''}`;
        return `<button type="button" class="${cls}" data-key="${h.key}" aria-label="${label}">`
            + (inBest ? '<span class="best-line"></span>' : '')
            + (inBest && !prevInBest && !compact
                ? `<span class="best-label${h.start.getHours() >= 18 ? ' end' : ''}">Billigast 3 h</span>` : '')
            + (compact ? '' : `<span class="val${strong ? ' strong' : ''}" style="bottom: ${barH + 3}px">${round(h.price)}</span>`)
            + `<span class="bar lv-${level}${effect ? ' effect' : ''}" style="height: ${barH}px"></span>`
            + '</button>';
    }

    function renderChart(now, upcomingAvg, bestWin) {
        const chart = document.getElementById('chart');
        const hours = groupHours(periods);
        const days = groupDays(hours);
        const ref = view === 'day' ? upcomingAvg : average(periods);

        if (view === 'day') {
            const startOfToday = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            const shownDays = days.filter(d => d.date >= startOfToday).slice(0, 2);
            const max = Math.max(...shownDays.flatMap(d => d.hours).map(h => h.price), 1);
            const height = 80;
            document.getElementById('chart-title').innerHTML = 'Idag &amp; imorgon';

            let html = '';
            shownDays.forEach(d => {
                const isToday = sameDay(d.date, now);
                const rest = isToday ? d.hours.filter(h => h.end > now) : d.hours;
                const prices = rest.map(h => h.price);
                const lo = prices.length ? round(Math.min(...prices)) : 0;
                const hi = prices.length ? round(Math.max(...prices)) : 0;
                const sum = prices.length
                    ? `${isToday ? 'resten av dagen ' : ''}${lo === hi ? lo : `${lo}–${hi}`} öre`
                    : '';
                const name = `${isToday ? 'Idag' : 'Imorgon'} ${weekday(d.date)} ${d.date.getDate()} ${monthShort(d.date)}`;
                // Emphasise the cheapest and dearest remaining hour of the day
                const minH = rest.reduce((a, b) => (!a || b.price < a.price ? b : a), null);
                const maxH = rest.reduce((a, b) => (!a || b.price > a.price ? b : a), null);
                let cols = '', axis = '', prevInBest = false;
                d.hours.forEach(h => {
                    const strong = h === minH || h === maxH;
                    cols += barColumn(h, ref, max, height, now, bestWin, prevInBest, false, strong);
                    prevInBest = inWindow(h, bestWin);
                    const isNow = now >= h.start && now < h.end;
                    axis += `<div>${isNow ? '<b>Nu</b>' : (h.start.getHours() % 6 === 0 ? pad(h.start.getHours()) : '')}</div>`;
                });
                html += `<div class="day">
                    <div class="day-head"><span class="name">${name}</span><span class="sum">${sum}</span></div>
                    <div class="bars" style="height: ${height + 28}px; padding-top: 28px">
                        <div class="avg-line" style="bottom: ${round(ref / max * height)}px"></div>
                        ${cols}
                    </div>
                    <div class="axis">${axis}</div>
                </div>`;
            });
            if (shownDays.length < 2) {
                html += `<div class="day-head"><span class="name">Imorgon</span>
                    <span class="sum">Priserna publiceras ca 13:45</span></div>`;
            }
            chart.innerHTML = `<div style="display: flex; flex-direction: column; gap: 14px">${html}</div>`;
        } else {
            const max = Math.max(...hours.map(h => h.price), 1);
            const height = 34;
            document.getElementById('chart-title').textContent = 'Vecka';
            let html = '';
            days.forEach(d => {
                const isToday = sameDay(d.date, now);
                let cols = '', prevInBest = false;
                d.hours.forEach(h => {
                    cols += barColumn(h, ref, max, height, now, bestWin, prevInBest, true);
                    prevInBest = inWindow(h, bestWin);
                });
                html += `<div class="week-row${isToday ? ' today' : ''}">
                    <span class="wd">${weekday(d.date)} ${d.date.getDate()}</span>
                    <div class="bars" style="height: ${height}px">${cols}</div>
                    <span class="wavg">${round(average(d.hours.flatMap(h => h.parts)))}</span>
                </div>`;
            });
            let axis = '';
            for (let h = 0; h < 24; h++) axis += `<div>${h % 6 === 0 ? pad(h) : ''}</div>`;
            html += `<div class="week-row"><span></span><div class="axis">${axis}</div><span class="wavg">snitt</span></div>`;
            chart.innerHTML = `<div style="display: flex; flex-direction: column; gap: 8px">${html}</div>`;
        }

        lastHours = hours;
        lastRef = ref;
        renderDetail(now, hours, ref);
    }

    function renderDetail(now, hours, ref) {
        const el = document.getElementById('detail');
        const h = hours.find(x => x.key === selectedKey);
        document.getElementById('chart-hint').hidden = !!h;
        if (!h) { el.hidden = true; return; }
        el.hidden = false;
        const cur = currentPeriod(now);
        const level = levelOf(h.price, ref);
        const when = h.end <= now ? 'har varit' : (h.start <= now ? 'pågår nu' : `om ${formatDuration(h.start - now)}`);
        const eff = isEffectTariffTime(h.start)
            ? '<span style="color: var(--effect); font-weight: 600">effekttimme</span>'
            : 'ingen effekttimme';
        const quarters = h.parts.length > 1
            ? `<div class="quarters">${h.parts.map(p =>
                `<div class="lv-${levelOf(p.price, ref)}"><span>${hhmm(p.start)}</span><strong>${round(p.price)}</strong></div>`).join('')}</div>`
            : '';
        el.innerHTML = `
            <div class="detail-head">
                <div style="display: flex; flex-direction: column; gap: 4px">
                    <div class="sub">${weekday(h.start)} ${pad(h.start.getHours())}–${pad(h.end.getHours())} · ${when} · ${eff}</div>
                    <div class="avg"><span class="sub">snitt</span><strong>${round(h.price)}</strong><span class="sub">öre/kWh</span></div>
                </div>
                <div class="detail-right">
                    <span class="badge bg-${level}">${LEVEL_NAMES[level]}</span>
                    ${cur && h.end > now ? pctBadge(h.price, cur.price, ' mot nu') : ''}
                </div>
            </div>
            ${quarters}`;
    }

    function renderMore(now, cur) {
        // Appliances: cost if started now vs the cheapest start among the known prices
        const summary = [];
        let html = '';
        Object.entries(APPLIANCE_COSTS).forEach(([name, a]) => {
            const minutes = a.duration_minutes || 60;
            const nowCost = runCost(now, minutes, a.consumption);
            if (nowCost === null) return;
            let best = null;
            periods.filter(p => p.start > now).forEach(p => {
                const hr = p.start.getHours();
                if (a.start_hours && (hr < a.start_hours[0] || hr >= a.start_hours[1])) return;
                const c = runCost(p.start, minutes, a.consumption);
                if (c !== null && (!best || c < best.cost)) best = { start: p.start, cost: c };
            });
            summary.push(`${name} ${kr(nowCost)}`);
            const nowEffect = effectLabel(now, new Date(now.getTime() + minutes * 60000));
            const bestBox = best && best.cost < nowCost - 0.05
                ? `<div class="opt best">Bäst: <span style="color: var(--text)">${formatWhen(best.start, now)}</span>
                       <strong>${kr(best.cost)}</strong><span class="save">spara ${kr(nowCost - best.cost)}</span></div>`
                : `<div class="opt best">Bäst<strong>Nu</strong><span class="save">billigare blir det inte</span></div>`;
            const dur = minutes >= 60 ? `${String(minutes / 60).replace('.', ',')} h` : `${minutes} min`;
            html += `<div class="appl">
                <div class="appl-head">${name}<span>${String(a.consumption).replace('.', ',')} kWh · ${dur}</span></div>
                <div class="appl-opts">
                    <div class="opt">Starta nu<strong>${kr(nowCost)}</strong><span class="effect-note">${nowEffect}</span></div>
                    ${bestBox}
                </div>
            </div>`;
        });
        document.getElementById('appl-body').innerHTML = html || '<div class="muted">Inga priser att räkna på.</div>';
        document.getElementById('appl-summary').textContent = summary.length ? 'Starta nu: ' + summary.join(' · ') : '';

        // Price breakdown for the current period
        if (cur && constants) {
            const beforeVat = cur.price / constants.vat_multiplier;
            const fees = constants.additional_fee + constants.energy_tax + constants.transfer_charge;
            const spot = beforeVat - fees;
            const vat = cur.price - beforeVat;
            document.getElementById('breakdown-summary').textContent =
                `Spot ${round(spot)} · avgifter ${round(fees)} · moms ${round(vat)} öre`;
            document.getElementById('breakdown').innerHTML = `
                <div class="muted" style="font-size: 12px">Exkl. moms, momsen läggs på alla delar</div>
                <div><span>Spotpris</span><span>${spot.toFixed(1)} öre</span></div>
                <div><span>Påslag och elcertifikat</span><span>${constants.additional_fee.toFixed(1)} öre</span></div>
                <div><span>Energiskatt</span><span>${constants.energy_tax.toFixed(1)} öre</span></div>
                <div><span>Elöverföring</span><span>${constants.transfer_charge.toFixed(1)} öre</span></div>
                <div><span>Moms (25 %)</span><span>${vat.toFixed(1)} öre</span></div>
                <div class="total"><span>Totalt</span><span>${cur.price.toFixed(1)} öre/kWh</span></div>`;
        }
    }

    // ---------- Data ----------

    function showPermissionError(error) {
        document.getElementById('error-container').innerHTML = `
            <div class="error">
                <strong>Cachekatalogen går inte att skriva till</strong>
                <p>${error.message} (${error.cache_dir})</p>
                <pre>mkdir -p ${error.cache_dir}
sudo chown www-data:www-data ${error.cache_dir}
sudo chmod 755 ${error.cache_dir}</pre>
            </div>`;
    }

    async function fetchData() {
        try {
            // 7 days back plus tomorrow: covers both the day and the week view
            const response = await fetch(`api.php?days=7&area=${DEFAULT_AREA}&baseline=1`);
            const data = await response.json();
            if (data.error) {
                if (data.type === 'permission_error') showPermissionError(data);
                else console.error('API Error:', data.message);
                return;
            }
            constants = data.constants;
            baseline = data.baseline ? data.baseline.avg : null;
            periods = data.prices.map(p => {
                const start = new Date(p.time_start);
                const end = p.time_end ? new Date(p.time_end) : new Date(start.getTime() + 15 * 60 * 1000);
                return { start, end, price: p.total_price };
            }).sort((a, b) => a.start - b.start);
            lastFetch = new Date();
            if (!scrub) render();
        } catch (error) {
            console.error('Failed to fetch data:', error);
            document.getElementById('foot').textContent = 'Kunde inte hämta priser';
        }
    }

    // ---------- Events ----------

    document.querySelectorAll('.seg button').forEach(btn => {
        btn.addEventListener('click', () => {
            view = btn.dataset.view;
            document.querySelectorAll('.seg button').forEach(b => b.setAttribute('aria-pressed', String(b === btn)));
            render();
        });
    });

    // Tap a bar to select it, drag sideways to scrub; tap the selected bar again to close
    const chartEl = document.getElementById('chart');

    function colAtX(bars, x) {
        let best = null, bestDist = Infinity;
        bars.querySelectorAll('.col').forEach(c => {
            const r = c.getBoundingClientRect();
            const dist = x < r.left ? r.left - x : (x > r.right ? x - r.right : 0);
            if (dist < bestDist) { bestDist = dist; best = c; }
        });
        return best;
    }

    function selectCol(col) {
        const key = Number(col.dataset.key);
        if (key === selectedKey) return;
        selectedKey = key;
        chartEl.querySelectorAll('.col.selected').forEach(c => c.classList.remove('selected'));
        chartEl.querySelectorAll(`.col[data-key="${key}"]`).forEach(c => c.classList.add('selected'));
        renderDetail(new Date(), lastHours, lastRef);
    }

    chartEl.addEventListener('pointerdown', e => {
        const col = e.target.closest('.col');
        if (!col) return;
        const bars = col.closest('.bars');
        scrub = { bars, id: e.pointerId, startX: e.clientX, prevKey: selectedKey, moved: false };
        if (bars.setPointerCapture) bars.setPointerCapture(e.pointerId);
        selectCol(col);
    });

    chartEl.addEventListener('pointermove', e => {
        if (!scrub || e.pointerId !== scrub.id) return;
        if (Math.abs(e.clientX - scrub.startX) > 4) scrub.moved = true;
        const col = colAtX(scrub.bars, e.clientX);
        if (col) selectCol(col);
    });

    chartEl.addEventListener('pointerup', e => {
        if (!scrub || e.pointerId !== scrub.id) return;
        if (!scrub.moved && scrub.prevKey === selectedKey) {
            selectedKey = null;
            render();
        }
        scrub = null;
    });

    chartEl.addEventListener('pointercancel', () => { scrub = null; });

    // Keyboard (Enter/Space on a focused bar) fires click without a pointer
    chartEl.addEventListener('click', e => {
        if (e.detail !== 0) return;
        const col = e.target.closest('.col');
        if (!col) return;
        const key = Number(col.dataset.key);
        selectedKey = selectedKey === key ? null : key;
        render();
    });

    render();
    fetchData();
    setInterval(fetchData, UPDATE_INTERVAL);
    setInterval(() => { if (!scrub) render(); }, 60 * 1000);
</script>
</body>
</html>
