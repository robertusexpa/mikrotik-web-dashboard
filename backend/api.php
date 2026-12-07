<?php
// Dikembangkan dengan bantuan AI: Claude Sonnet 5.5 (Anthropic)

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/auth.php';
requireLogin();

$config = require __DIR__ . '/config.local.php';

$host = $config['router']['host'];
$username = $config['router']['username'];
$password = $config['router']['password'];

// Sertifikat CA (buatan Linux) untuk memverifikasi HTTPS MikroTik
$caCertPath = __DIR__ . '/certs/ca.crt';

// Endpoint GET yang diizinkan
$endpoints = [
    'system-resource' => '/rest/system/resource',
    'system-identity' => '/rest/system/identity',
    'system-clock' => '/rest/system/clock',
    'system-package' => '/rest/system/package',
    'ip-address' => '/rest/ip/address',
    'interface' => '/rest/interface',
    'ethernet' => '/rest/interface/ethernet',
    'vlan-interface' => '/rest/interface/vlan',
    'dhcp-server' => '/rest/ip/dhcp-server',
    'dhcp-leases' => '/rest/ip/dhcp-server/lease',
    'ip-routes' => '/rest/ip/route',
    'dns' => '/rest/ip/dns',
    'firewall-filter' => '/rest/ip/firewall/filter',
    'nat' => '/rest/ip/firewall/nat',
    'arp' => '/rest/ip/arp',
    'simple-queue' => '/rest/queue/simple',
    'log' => '/rest/log',
];

// ID konfigurasi yang sudah ditemukan di MikroTik
$firewallId = '*2';
$queueId = '*1';

$method = $_SERVER['REQUEST_METHOD'];

// Ambil data JSON dari frontend
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = [];
}

// Fungsi komunikasi dengan MikroTik (HTTPS + verifikasi sertifikat)
function mikrotikRequest($path, $method = 'GET', $data = null)
{
    global $host, $username, $password, $caCertPath;

    if (!is_readable($caCertPath)) {
        return [
            'success' => false,
            'status' => 500,
            'message' => 'File sertifikat CA tidak ditemukan.',
            'data' => ['detail' => 'File backend/certs/ca.crt tidak ada atau tidak bisa dibaca.']
        ];
    }

    $url = "https://{$host}{$path}";
    $curl = curl_init($url);

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_USERPWD => $username . ':' . $password,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json'
        ],
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CUSTOMREQUEST => $method,

        // Verifikasi sertifikat HTTPS (jangan dimatikan)
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CAINFO => $caCertPath,
    ];

    if ($data !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($data);
    }

    curl_setopt_array($curl, $options);

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);

    curl_close($curl);

    if ($response === false) {
        return [
            'success' => false,
            'status' => 502,
            'message' => 'Gagal menghubungi MikroTik.',
            'data' => ['detail' => $error]
        ];
    }

    $decoded = json_decode($response, true);

    return [
        'success' => $httpCode >= 200 && $httpCode < 300,
        'status' => $httpCode,
        'data' => $decoded ?? $response
    ];
}

// ======================================
// ACTION 1: KONTROL AKSES INTERNET
// ======================================

if ($method === 'POST' && ($_GET['action'] ?? '') === 'toggle-internet') {

    if (!isset($input['enabled']) || !is_bool($input['enabled'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Nilai enabled harus true atau false.'
        ]);
        exit;
    }

    // enabled=true berarti internet dibuka.
    // Karena firewall ini adalah aturan DROP,
    // aturan harus dinonaktifkan agar internet terbuka.
    $disabled = $input['enabled'] ? 'true' : 'false';

    $result = mikrotikRequest(
        '/rest/ip/firewall/filter/' . $firewallId,
        'PATCH',
        ['disabled' => $disabled]
    );

    http_response_code($result['status']);

    echo json_encode([
        'success' => $result['success'],
        'message' => $input['enabled']
            ? 'Permintaan membuka akses internet dikirim.'
            : 'Permintaan menutup akses internet dikirim.',
        'router' => $result['data']
    ]);

    exit;
}

// ======================================
// ACTION 2: UBAH BATAS BANDWIDTH
// ======================================

if ($method === 'POST' && ($_GET['action'] ?? '') === 'set-bandwidth') {

    $limit = $input['limit_mbps'] ?? null;

    if (!is_numeric($limit) || $limit < 1 || $limit > 100) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Bandwidth harus antara 1 sampai 100 Mbps.'
        ]);
        exit;
    }

    $limit = (int) $limit;
    $maxLimit = $limit . 'M/' . $limit . 'M';

    $result = mikrotikRequest(
        '/rest/queue/simple/' . $queueId,
        'PATCH',
        ['max-limit' => $maxLimit]
    );

    http_response_code($result['status']);

    echo json_encode([
        'success' => $result['success'],
        'message' => 'Permintaan perubahan bandwidth dikirim.',
        'bandwidth' => $maxLimit,
        'router' => $result['data']
    ]);

    exit;
}

// ======================================
// ENDPOINT GET UNTUK MONITORING
// ======================================

if ($method === 'GET') {

    $resource = $_GET['resource'] ?? '';

    if (!isset($endpoints[$resource])) {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'Resource tidak dikenal.'
        ]);

        exit;
    }

    $result = mikrotikRequest($endpoints[$resource]);

    http_response_code($result['status']);

    if ($result['success']) {
        echo json_encode($result['data']);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Gagal mengambil data MikroTik.',
            'error' => $result['data']
        ]);
    }

    exit;
}

// Method selain GET dan POST ditolak
http_response_code(405);

echo json_encode([
    'success' => false,
    'message' => 'Method tidak diizinkan.'
]);