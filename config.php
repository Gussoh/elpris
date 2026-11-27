<?php
// Prices are published in Swedish local time; keep all date math in that zone.
date_default_timezone_set('Europe/Stockholm');

// Price components in öre/kWh, all EXCLUDING VAT: the total is (spot + these) * VAT_MULTIPLIER.
// Same figures as PowerScheduler (config.php, sim/bergbo/tariff.py), read 2026-10-25.
// Göteborg Energi publishes transfer and energy tax INCLUDING VAT, so they are divided by 1.25 here.
const ADDITIONAL_FEE = 14.81;  // Telinet "Rörligt förnybart - dynamiskt pris": rörliga kostnader 13.02 + elcertifikat 1.79
const ENERGY_TAX = 36.0;       // energiskatt 2026: 45 incl. VAT
const TRANSFER_CHARGE = 5.2;   // Göteborg Energi tidsindelad elnätsavgift: elöverföring 6.5 incl. VAT
const VAT_MULTIPLIER = 1.25;

// Convert öre to SEK and add all components
const PRICE_CONSTANT = (ADDITIONAL_FEE + ENERGY_TAX + TRANSFER_CHARGE) / 100;  // Convert öre to SEK

// Area configuration
const DEFAULT_AREA = 'SE3';

// Appliance consumption in kWh
// 'duration_minutes': how long one run takes (used to find the cheapest start time)
// 'start_hours': optional [from, to) local hours a start is reasonable, e.g. no 03:00 showers
const APPLIANCE_COSTS = [
    'Diskmaskin' => [
        'consumption' => 1.2,
        'unit' => 'cykel',
        'duration_minutes' => 120,
    ],
    'Tvättmaskin' => [
        'consumption' => 2.0,
        'unit' => 'cykel',
        'duration_minutes' => 120,
    ],
    'Dusch' => [
        'consumption' => 5,
        'unit' => '10 min',
        'duration_minutes' => 10,
        'start_hours' => [6, 23],
    ]
];

// Effect tariff (effektavgift) high-load hours, Göteborg Energi Elnät (valbar tidsindelad elnätsavgift):
// 1 Nov - 31 Mar, helgfria vardagar 07:00-20:00 normaltid (CET, 08-21 lokal tid under sommartid i slutet av mars).
// Weekends, julafton, nyårsafton and red days are low-load.
const EFFECT_TARIFF = [
    'enabled' => true,
    'name' => 'Göteborg Energi',
    'months' => [11, 12, 1, 2, 3],
    'start_hour' => 7,  // inclusive
    'end_hour' => 20,   // exclusive
    'price_per_kw' => 135, // kr/kW (incl. moms) on the average of the month's three highest high-load hours
];

// Time periods
const MAX_DAYS = 31;
const BASELINE_DAYS = 45; // days back used as "normal" price level for the day outlook
const UPDATE_INTERVAL_MINUTES = 5; 