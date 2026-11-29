<?php
declare(strict_types=1);

const APP_NAME = 'APK Market';
const ADMIN_LOGIN = 'admin';
const ADMIN_PASSWORD = 'admin123'; // ОБЯЗАТЕЛЬНО поменяйте перед публикацией.
const MAX_APK_SIZE = 2000 * 1024 * 1024; // 2000 MB
const MAX_ICON_SIZE = 10 * 1024 * 1024;   // 10 MB
const MAX_SCREENSHOT_SIZE = 5 * 1024 * 1024; // 5 MB each
const MAX_SCREENSHOTS = 5;
const SCREENSHOT_DIR = __DIR__ . '/storage/screenshots/';

const DB_FILE = __DIR__ . '/storage/db/market.sqlite';
const APK_DIR = __DIR__ . '/storage/apk/';
const ICON_DIR = __DIR__ . '/storage/icons/';

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    if (!is_dir(dirname(DB_FILE))) mkdir(dirname(DB_FILE), 0775, true);
    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("PRAGMA foreign_keys = ON");
    $pdo->exec("CREATE TABLE IF NOT EXISTS apps (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        market_name TEXT NOT NULL,
        description TEXT NOT NULL,
        category TEXT NOT NULL,
        icon TEXT NOT NULL,
        apk_file TEXT NOT NULL,
        apk_original TEXT NOT NULL,
        apk_size INTEGER NOT NULL,
        sha256 TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'pending',
        scan_status TEXT NOT NULL DEFAULT 'not_scanned',
        scan_score INTEGER NOT NULL DEFAULT 0,
        scan_report TEXT NOT NULL DEFAULT '',
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        downloads INTEGER NOT NULL DEFAULT 0
    )");
    return $pdo;
}
function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function json_out(array $data): never {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function check_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) json_out(['ok'=>false,'error'=>'Неверный CSRF-токен']);
}
function admin(): bool { return !empty($_SESSION['admin']); }
function require_admin(): void { if (!admin()) { http_response_code(403); exit('Forbidden'); } }
function safe_name(string $name): string {
    $name = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $name) ?? 'file';
    return trim($name, '._') ?: 'file';
}
function categories(): array {
    return ['games'=>'Игры','apps'=>'Приложения','social'=>'Соцсети','tools'=>'Инструменты','other'=>'Другое'];
}
