<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap.php';

$db = Database::connection();
$db->exec('
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    role TEXT NOT NULL CHECK (role IN ("wisatawan", "penyedia", "admin")),
    verification_status TEXT NOT NULL DEFAULT "pending" CHECK (verification_status IN ("pending", "verified", "rejected")),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS market_standards (
    category TEXT PRIMARY KEY,
    daily_price REAL NOT NULL CHECK (daily_price > 0)
);
CREATE TABLE IF NOT EXISTS vehicles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    provider_id INTEGER NOT NULL REFERENCES users(id),
    name TEXT NOT NULL,
    category TEXT NOT NULL,
    description TEXT NOT NULL DEFAULT "",
    transmission TEXT NOT NULL,
    seats INTEGER NOT NULL CHECK (seats > 0),
    fuel TEXT NOT NULL,
    battery_ok INTEGER NOT NULL DEFAULT 1 CHECK (battery_ok IN (0, 1)),
    fuel_ok INTEGER NOT NULL DEFAULT 1 CHECK (fuel_ok IN (0, 1)),
    wiper_ok INTEGER NOT NULL DEFAULT 1 CHECK (wiper_ok IN (0, 1)),
    daily_price REAL NOT NULL CHECK (daily_price > 0),
    market_price REAL NOT NULL CHECK (market_price > 0),
    available INTEGER NOT NULL DEFAULT 1 CHECK (available IN (0, 1)),
    highlight INTEGER NOT NULL DEFAULT 0 CHECK (highlight IN (0, 1)),
    verification_status TEXT NOT NULL DEFAULT "verified" CHECK (verification_status IN ("pending", "verified", "rejected")),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS promos (
    code TEXT PRIMARY KEY,
    discount_percent REAL NOT NULL CHECK (discount_percent > 0 AND discount_percent <= 100),
    valid_until TEXT NOT NULL,
    active INTEGER NOT NULL DEFAULT 1 CHECK (active IN (0, 1)),
    provider_id INTEGER NOT NULL REFERENCES users(id)
);
CREATE TABLE IF NOT EXISTS bookings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(id),
    vehicle_id INTEGER NOT NULL REFERENCES vehicles(id),
    start_date TEXT NOT NULL,
    end_date TEXT NOT NULL,
    duration_days INTEGER NOT NULL CHECK (duration_days > 0),
    pickup_required INTEGER NOT NULL DEFAULT 0 CHECK (pickup_required IN (0, 1)),
    pickup_fee REAL NOT NULL DEFAULT 0 CHECK (pickup_fee >= 0),
    promo_code TEXT REFERENCES promos(code),
    total_cost REAL NOT NULL CHECK (total_cost >= 0),
    status TEXT NOT NULL DEFAULT "confirmed" CHECK (status IN ("confirmed", "completed", "cancelled")),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (end_date >= start_date)
);
CREATE INDEX IF NOT EXISTS bookings_vehicle_dates ON bookings(vehicle_id, start_date, end_date, status);
CREATE TABLE IF NOT EXISTS payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    booking_id INTEGER NOT NULL UNIQUE REFERENCES bookings(id) ON DELETE CASCADE,
    method TEXT NOT NULL CHECK (method IN ("QRIS", "Transfer Bank", "E-Wallet")),
    status TEXT NOT NULL DEFAULT "pending" CHECK (status IN ("pending", "paid")),
    proof_path TEXT,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS reviews (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    booking_id INTEGER NOT NULL UNIQUE REFERENCES bookings(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id),
    vehicle_id INTEGER NOT NULL REFERENCES vehicles(id),
    rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT NOT NULL,
    photo_path TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
');
$promoColumns = $db->query('PRAGMA table_info(promos)')->fetchAll();
if (!in_array('provider_id', array_column($promoColumns, 'name'), true)) {
    $db->exec('ALTER TABLE promos ADD COLUMN provider_id INTEGER REFERENCES users(id)');
}
$db->exec('CREATE INDEX IF NOT EXISTS promos_provider_validity ON promos(provider_id, active, valid_until)');
echo "Migrasi SQLite selesai: " . PROJECT_ROOT . DIRECTORY_SEPARATOR . "storage" . DIRECTORY_SEPARATOR . "database.sqlite" . PHP_EOL;
