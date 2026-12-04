
<?php

// Memuat konfigurasi MikroTik
$config = require __DIR__ . '/config.local.php';

$host = $config['router']['host'];
$username = $config['router']['username'];
$password = $config['router']['password'];

// Endpoint untuk mengambil informasi resource sistem
$url = "http://{$host}/rest/system/resource";

// Membuat koneksi HTTP menggunakan cURL
$curl = curl_init($url);

curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
    CURLOPT_USERPWD => $username . ':' . $password,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json'
    ],
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 15,
]);

$response = curl_exec($curl);
$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
$error = curl_error($curl);

curl_close($curl);

// Memeriksa koneksi
if ($response === false) {
    echo "Koneksi gagal: " . $error . PHP_EOL;
    exit;
}

echo "HTTP Status: " . $httpCode . PHP_EOL;

if ($httpCode === 200) {
    echo "Koneksi ke MikroTik berhasil!" . PHP_EOL;

    $data = json_decode($response, true);

    echo PHP_EOL . "Data Resource MikroTik:" . PHP_EOL;
    echo json_encode(
        $data,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
    ) . PHP_EOL;
} else {
    echo "Permintaan gagal. Periksa konfigurasi dan autentikasi." . PHP_EOL;
    echo $response . PHP_EOL;
}
