<?php
// Prices are published in Swedish local time; keep all date math in that zone.
date_default_timezone_set('Europe/Stockholm');

// Price components (all in öre/kWh)
const ADDITIONAL_FEE = 13.6; // elcertifikat, urspringsgarantier, omkostnader elköp, avgift för balansansvar.
const ENERGY_TAX = 54.88;
const TRANSFER_CHARGE = 7.5;
const VAT_MULTIPLIER = 1.25;

// Convert öre to SEK and add all components
const PRICE_CONSTANT = (ADDITIONAL_FEE + ENERGY_TAX + TRANSFER_CHARGE) / 100;  // Convert öre to SEK

// Area configuration
const DEFAULT_AREA = 'SE3';

// Appliance consumption in kWh
const APPLIANCE_COSTS = [
    'Diskmaskin' => [
        'consumption' => 1.2,
        'unit' => 'cykel'
    ],
    'Tvättmaskin' => [
        'consumption' => 2.0,
        'unit' => 'cykel'
    ],
    'Dusch' => [
        'consumption' => 5,
        'unit' => '10 min'
    ]
];

// Effect tariff (effektavgift) high-load hours, Göteborg Energi Elnät (valbar tidsindelad elnätsavgift):
// 1 Nov - 31 Mar, helgfria vardagar 07:00-20:00. Weekends and holidays are low-load.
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
const UPDATE_INTERVAL_MINUTES = 5; 