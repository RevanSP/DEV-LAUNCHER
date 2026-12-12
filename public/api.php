<?php
declare(strict_types=1);

/**
 * API lokal untuk menyalakan/mematikan service Windows (Apache, MySQL).
 * Hanya boleh dipanggil dari halaman launcher sendiri:
 *  - Host harus 127.0.0.1:PORT atau localhost:PORT (anti DNS-rebinding)
 *  - Wajib header X-Launcher: 1 (memicu preflight CORS, jadi situs lain tidak bisa memanggil)
 *  - Origin (jika ada) harus launcher sendiri
 *  - Aksi start/stop hanya lewat POST
 */

const PORT = 8765;

// Ubah nama service di sini jika berbeda.
const SERVICES = [
    'mysql'  => 'MySQL',
    'apache' => 'Apache2.4',
];

const STATE_LABEL = [
    1 => 'STOPPED',
    2 => 'START_PENDING',
    3 => 'STOP_PENDING',
    4 => 'RUNNING',
];

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(int $code, array $data): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// ---------------------------------------------------------------- Guards
$allowedHosts   = ['127.0.0.1:' . PORT, 'localhost:' . PORT];
$allowedOrigins = ['http://127.0.0.1:' . PORT, 'http://localhost:' . PORT];

$host = strtolower($_SERVER['HTTP_HOST'] ?? '');
if (!in_array($host, $allowedHosts, true)) {
    respond(403, ['ok' => false, 'error' => 'Host tidak diizinkan.']);
}

if (($_SERVER['HTTP_X_LAUNCHER'] ?? '') !== '1') {
    respond(403, ['ok' => false, 'error' => 'Permintaan tidak valid.']);
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && !in_array($origin, $allowedOrigins, true)) {
    respond(403, ['ok' => false, 'error' => 'Origin tidak diizinkan.']);
}

// ---------------------------------------------------------------- Helpers
function service_state(string $svc): string
{
    $out = [];
    exec('sc query ' . escapeshellarg($svc) . ' 2>&1', $out, $code);

    if ($code === 1060) {
        return 'NOT_INSTALLED';
    }
    if (preg_match('/STATE\s*:\s*(\d+)/i', implode("\n", $out), $m)) {
        return STATE_LABEL[(int) $m[1]] ?? 'UNKNOWN';
    }
    return 'UNKNOWN';
}

function service_control(string $verb, string $svc): string
{
    if (!in_array($verb, ['start', 'stop'], true)) {
        return '';
    }
    $out = [];
    exec('net ' . $verb . ' ' . escapeshellarg($svc) . ' 2>&1', $out);
    $lines = array_values(array_filter(array_map('trim', $out), static fn ($l) => $l !== ''));
    return $lines ? (string) end($lines) : '';
}

function all_states(): array
{
    $states = [];
    foreach (SERVICES as $key => $svc) {
        $states[$key] = ['name' => $svc, 'state' => service_state($svc)];
    }
    return $states;
}

// ---------------------------------------------------------------- Routing
$action  = $_GET['action'] ?? $_POST['action'] ?? 'status';
$service = $_GET['service'] ?? $_POST['service'] ?? 'all';

if ($action === 'status') {
    respond(200, ['ok' => true, 'services' => all_states(), 'time' => date('H:i:s')]);
}

if (!in_array($action, ['start', 'stop'], true)) {
    respond(400, ['ok' => false, 'error' => 'Aksi tidak dikenal.']);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(405, ['ok' => false, 'error' => 'Gunakan POST.']);
}

set_time_limit(90);

if ($service === 'all') {
    // Start: MySQL dulu, lalu Apache. Stop: Apache dulu, lalu MySQL.
    $targets = $action === 'start' ? ['mysql', 'apache'] : ['apache', 'mysql'];
} elseif (isset(SERVICES[$service])) {
    $targets = [$service];
} else {
    respond(400, ['ok' => false, 'error' => 'Service tidak dikenal.']);
}

$messages = [];
foreach ($targets as $key) {
    $svc   = SERVICES[$key];
    $state = service_state($svc);

    if ($state === 'NOT_INSTALLED') {
        $messages[] = "$svc: service belum terpasang.";
        continue;
    }
    if ($action === 'start' && $state === 'RUNNING') {
        $messages[] = "$svc: sudah berjalan.";
        continue;
    }
    if ($action === 'stop' && $state === 'STOPPED') {
        $messages[] = "$svc: sudah mati.";
        continue;
    }

    $result     = service_control($action, $svc);
    $messages[] = "$svc: " . ($result !== '' ? $result : 'selesai.');
}

respond(200, [
    'ok'       => true,
    'services' => all_states(),
    'messages' => $messages,
    'time'     => date('H:i:s'),
]);
