<?php
// Dikembangkan dengan bantuan AI: Claude Sonnet 5.5 (Anthropic)
// Pengelolaan konfigurasi router dari web. Hanya untuk admin yang sudah login.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$config = require __DIR__ . '/config.local.php';
require __DIR__ . '/auth.php';
$user = requireLogin();

$host = $config['router']['host'];
$username = $config['router']['username'];
$password = $config['router']['password'];
$caCert = __DIR__ . '/certs/ca.crt';

const TAG = 'LabNet-web';

$ENT = [
    'ip-address'   => '/rest/ip/address',
    'vlan'         => '/rest/interface/vlan',
    'dns-static'   => '/rest/ip/dns/static',
    'firewall'     => '/rest/ip/firewall/filter',
    'address-list' => '/rest/ip/firewall/address-list',
    'nat'          => '/rest/ip/firewall/nat',
];

function out(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

function fail(int $status, string $message): void
{
    out($status, ['success' => false, 'message' => $message]);
}

function router(string $path, string $method = 'GET', ?array $data = null): array
{
    global $host, $username, $password, $caCert;
    if (!is_readable($caCert)) {
        return [500, ['detail' => 'File backend/certs/ca.crt tidak ditemukan.']];
    }
    $c = curl_init("https://{$host}{$path}");
    $opt = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_USERPWD => $username . ':' . $password,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json'],
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CAINFO => $caCert,
    ];
    if ($data !== null) {
        $opt[CURLOPT_POSTFIELDS] = json_encode($data);
    }
    curl_setopt_array($c, $opt);
    $raw = curl_exec($c);
    $code = curl_getinfo($c, CURLINFO_HTTP_CODE);
    $err = curl_error($c);
    curl_close($c);
    if ($raw === false) {
        return [502, ['detail' => $err]];
    }
    $decoded = json_decode($raw, true);
    return [$code, $decoded ?? ['raw' => $raw]];
}

function ok(int $code): bool
{
    return $code >= 200 && $code < 300;
}

function routerFail(int $code, $data): void
{
    $detail = is_array($data) ? (string) ($data['detail'] ?? $data['message'] ?? '') : '';
    fail($code >= 400 && $code < 600 ? $code : 502, 'Router menolak permintaan: ' . $detail);
}

function inputStr(array $in, string $key): string
{
    $v = $in[$key] ?? '';
    return is_scalar($v) ? trim((string) $v) : '';
}

function isIp($s): bool
{
    return is_string($s) && filter_var($s, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
}

function isCidr($s, int $minPrefix = 0): bool
{
    if (!is_string($s) || substr_count($s, '/') !== 1) {
        return false;
    }
    [$ip, $p] = explode('/', $s);
    return isIp($ip) && ctype_digit($p) && (int) $p >= $minPrefix && (int) $p <= 32;
}

// Jaringan manajemen 192.168.10.0/24 dan alamat khusus tidak boleh dipakai
function protectedAddress(string $cidr): bool
{
    [$ip, $p] = explode('/', $cidr);
    $n = ip2long($ip);
    $p = (int) $p;
    $mgmt = ip2long('192.168.10.0');
    $mask = $p === 0 ? 0 : (0xFFFFFFFF << (32 - $p)) & 0xFFFFFFFF;
    $overlap = $p <= 24 ? (($mgmt & $mask) === ($n & $mask)) : (($n & 0xFFFFFF00) === $mgmt);
    return $overlap
        || ($n & 0xFF000000) === ip2long('127.0.0.0')
        || ($n & 0xFF000000) === 0
        || $n >= ip2long('224.0.0.0');
}

function ifaceNames(): array
{
    static $names = null;
    if ($names === null) {
        [$c, $d] = router('/rest/interface');
        if (!ok($c) || !is_array($d)) {
            routerFail($c, $d);
        }
        $names = array_column($d, 'name');
    }
    return $names;
}

function needIface(string $name, array $deny, string $label): void
{
    if (!in_array($name, ifaceNames(), true)) {
        fail(400, "$label: interface '$name' tidak ditemukan di router.");
    }
    if (in_array($name, $deny, true)) {
        fail(403, "$label: interface $name dilindungi dan tidak boleh dipakai dari web.");
    }
}

function commentOf(array $in): string
{
    $t = inputStr($in, 'comment');
    if ($t !== '' && !preg_match('/^[A-Za-z0-9 .,_\/()-]{1,60}$/', $t)) {
        fail(400, 'Keterangan hanya boleh huruf, angka, spasi, dan . , _ / ( ) - (maksimal 60 karakter).');
    }
    return TAG . ($t !== '' ? ': ' . $t : '');
}

function logChange(string $user, string $what): void
{
    $line = date('Y-m-d H:i:s') . ' | ' . $user . ' | ' . $what . "\n";
    @file_put_contents(__DIR__ . '/aktivitas.log', $line, FILE_APPEND | LOCK_EX);
}

$method = $_SERVER['REQUEST_METHOD'];

// ---------------- Baca data (GET) ----------------
if ($method === 'GET') {
    $res = $_GET['resource'] ?? '';
    if ($res === 'interface') {
        [$c, $d] = router('/rest/interface');
        if (!ok($c) || !is_array($d)) {
            routerFail($c, $d);
        }
        out(200, ['success' => true, 'data' => array_map(
            fn($i) => ['name' => $i['name'] ?? '', 'type' => $i['type'] ?? ''], $d)]);
    }
    if ($res === 'dns') {
        [$c, $d] = router('/rest/ip/dns');
        if (!ok($c)) {
            routerFail($c, $d);
        }
        out(200, ['success' => true, 'data' => $d]);
    }
    if (!isset($ENT[$res])) {
        fail(400, 'Resource tidak dikenal.');
    }
    [$c, $d] = router($ENT[$res]);
    if (!ok($c) || !is_array($d)) {
        routerFail($c, $d);
    }
    $rows = array_map(function ($r) {
        $r['_web'] = str_starts_with((string) ($r['comment'] ?? ''), TAG);
        return $r;
    }, array_values($d));
    out(200, ['success' => true, 'data' => $rows]);
}

// ---------------- Ubah data (POST) ----------------
if ($method !== 'POST') {
    fail(405, 'Method tidak diizinkan.');
}
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === false) {
    fail(415, 'Content-Type harus application/json.');
}
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) {
    $in = [];
}
$action = $_GET['action'] ?? '';
$type = $_GET['type'] ?? '';

if ($action === 'dns-set') {
    $servers = $in['servers'] ?? [];
    if (!is_array($servers)) {
        $servers = [];
    }
    $servers = array_values(array_filter(array_map('trim', array_map('strval', $servers))));
    if (count($servers) < 1 || count($servers) > 4) {
        fail(400, 'Isi 1 sampai 4 server DNS.');
    }
    foreach ($servers as $s) {
        if (!isIp($s)) {
            fail(400, "Server DNS '$s' bukan alamat IPv4 yang valid.");
        }
    }
    $allow = !empty($in['allowRemote']);
    [$c, $d] = router('/rest/ip/dns/set', 'POST', [
        'servers' => implode(',', $servers),
        'allow-remote-requests' => $allow ? 'true' : 'false',
    ]);
    if (!ok($c)) {
        routerFail($c, $d);
    }
    logChange($user, 'dns-set ' . implode(',', $servers) . ' allow-remote=' . ($allow ? 'ya' : 'tidak'));
    out(200, ['success' => true, 'message' => 'Pengaturan DNS disimpan.']);
}

if (!isset($ENT[$type])) {
    fail(400, 'Jenis konfigurasi tidak dikenal.');
}
$path = $ENT[$type];

if ($action === 'add') {
    $body = [];
    switch ($type) {
        case 'ip-address':
            $addr = inputStr($in, 'address');
            $if = inputStr($in, 'interface');
            if (!isCidr($addr, 8) || (int) explode('/', $addr)[1] > 30) {
                fail(400, 'Alamat harus berformat CIDR, misalnya 172.17.10.1/24 (prefix 8 sampai 30).');
            }
            if (protectedAddress($addr)) {
                fail(403, 'Alamat itu bertabrakan dengan jaringan manajemen 192.168.10.0/24 atau alamat khusus, jadi ditolak.');
            }
            needIface($if, ['ether1', 'ether2'], 'Interface');
            $body = ['address' => $addr, 'interface' => $if];
            break;

        case 'vlan':
            $name = inputStr($in, 'name');
            $if = inputStr($in, 'interface');
            $vid = filter_var($in['vlan-id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4094]]);
            if (!preg_match('/^[A-Za-z0-9_-]{1,15}$/', $name)) {
                fail(400, 'Nama VLAN hanya huruf, angka, _ dan -, maksimal 15 karakter.');
            }
            if ($vid === false) {
                fail(400, 'VLAN ID harus angka 1 sampai 4094.');
            }
            needIface($if, ['ether1'], 'Interface induk');
            if (!str_starts_with($if, 'ether')) {
                fail(400, 'Interface induk harus port ether.');
            }
            if (in_array($name, ifaceNames(), true)) {
                fail(409, "Nama '$name' sudah dipakai interface lain.");
            }
            $body = ['name' => $name, 'vlan-id' => (string) $vid, 'interface' => $if];
            break;

        case 'dns-static':
            $name = inputStr($in, 'name');
            $addr = inputStr($in, 'address');
            if (!preg_match('/^[A-Za-z0-9.-]{1,63}$/', $name)) {
                fail(400, 'Nama host hanya huruf, angka, titik, dan -.');
            }
            if (!isIp($addr)) {
                fail(400, 'Alamat harus IPv4 yang valid.');
            }
            $body = ['name' => $name, 'address' => $addr];
            break;

        case 'address-list':
            $list = inputStr($in, 'list');
            $addr = inputStr($in, 'address');
            if (!preg_match('/^[A-Za-z0-9_-]{1,30}$/', $list)) {
                fail(400, 'Nama daftar hanya huruf, angka, _ dan -, maksimal 30 karakter.');
            }
            if (!isIp($addr) && !isCidr($addr)) {
                fail(400, 'Alamat harus IPv4 atau CIDR yang valid.');
            }
            $body = ['list' => $list, 'address' => $addr];
            break;

        case 'firewall':
            $act = inputStr($in, 'action');
            if (inputStr($in, 'chain') !== '' && inputStr($in, 'chain') !== 'forward') {
                fail(403, 'Hanya chain forward yang boleh diatur dari web.');
            }
            if (!in_array($act, ['accept', 'drop', 'reject'], true)) {
                fail(400, 'Aksi harus accept, drop, atau reject.');
            }
            $body = ['chain' => 'forward', 'action' => $act];
            $match = 0;
            foreach (['src-address', 'dst-address'] as $k) {
                $v = inputStr($in, $k);
                if ($v !== '') {
                    if (!isIp($v) && !isCidr($v)) {
                        fail(400, "$k bukan IPv4 atau CIDR yang valid.");
                    }
                    $body[$k] = $v;
                    $match++;
                }
            }
            foreach (['src-address-list', 'dst-address-list'] as $k) {
                $v = inputStr($in, $k);
                if ($v !== '') {
                    if (!preg_match('/^[A-Za-z0-9_-]{1,30}$/', $v)) {
                        fail(400, "Nama $k tidak valid.");
                    }
                    $body[$k] = $v;
                    $match++;
                }
            }
            $proto = inputStr($in, 'protocol');
            if ($proto !== '') {
                if (!in_array($proto, ['tcp', 'udp', 'icmp'], true)) {
                    fail(400, 'Protocol harus tcp, udp, atau icmp.');
                }
                $body['protocol'] = $proto;
                $match++;
            }
            $port = inputStr($in, 'dst-port');
            if ($port !== '') {
                if (!in_array($proto, ['tcp', 'udp'], true)) {
                    fail(400, 'Port hanya bisa dipakai bersama protocol tcp atau udp.');
                }
                if (!preg_match('/^\d{1,5}(-\d{1,5})?(,\d{1,5}(-\d{1,5})?)*$/', $port)) {
                    fail(400, 'Port tidak valid. Contoh: 80,443 atau 8000-8100.');
                }
                $body['dst-port'] = $port;
            }
            foreach (['in-interface', 'out-interface'] as $k) {
                $v = inputStr($in, $k);
                if ($v !== '') {
                    needIface($v, [], $k);
                    $body[$k] = $v;
                    $match++;
                }
            }
            if ($match === 0) {
                fail(400, 'Isi minimal satu kondisi (alamat, daftar alamat, protocol, atau interface) agar aturan tidak berlaku untuk semua lalu lintas.');
            }
            break;

        case 'nat':
            $o = inputStr($in, 'out-interface');
            needIface($o, [], 'Out. Interface');
            $body = ['chain' => 'srcnat', 'action' => 'masquerade', 'out-interface' => $o];
            $s = inputStr($in, 'src-address');
            if ($s !== '') {
                if (!isIp($s) && !isCidr($s)) {
                    fail(400, 'Src. Address bukan IPv4 atau CIDR yang valid.');
                }
                $body['src-address'] = $s;
            }
            break;
    }
    $body['comment'] = commentOf($in);
    [$c, $d] = router($path, 'PUT', $body);
    if (!ok($c)) {
        routerFail($c, $d);
    }
    logChange($user, "tambah $type " . json_encode($body));
    out(200, ['success' => true, 'message' => 'Berhasil ditambahkan.', 'item' => $d]);
}

if ($action === 'remove' || $action === 'toggle') {
    $id = inputStr($in, 'id');
    if (!preg_match('/^\*[0-9A-F]+$/', $id)) {
        fail(400, 'ID tidak valid.');
    }
    [$c, $item] = router($path . '/' . $id);
    if (!ok($c)) {
        routerFail($c, $item);
    }
    if (!is_array($item) || !str_starts_with((string) ($item['comment'] ?? ''), TAG)) {
        fail(403, 'Hanya entri yang dibuat lewat web yang boleh diubah atau dihapus.');
    }
    if ($action === 'remove') {
        [$c, $d] = router($path . '/' . $id, 'DELETE');
        $msg = 'Berhasil dihapus.';
    } else {
        if (!isset($in['enabled']) || !is_bool($in['enabled'])) {
            fail(400, 'Nilai enabled harus true atau false.');
        }
        [$c, $d] = router($path . '/' . $id, 'PATCH', ['disabled' => $in['enabled'] ? 'false' : 'true']);
        $msg = $in['enabled'] ? 'Entri diaktifkan.' : 'Entri dinonaktifkan.';
    }
    if (!ok($c)) {
        routerFail($c, $d);
    }
    logChange($user, "$action $type $id");
    out(200, ['success' => true, 'message' => $msg]);
}

fail(400, 'Aksi tidak dikenal.');