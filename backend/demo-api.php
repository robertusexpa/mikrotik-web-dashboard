
<?php

header('Content-Type: application/json; charset=utf-8');

header('Cache-Control: no-store');

$resource = $_GET['resource'] ?? '';

$demoData = [
    'system-resource' => [
        'cpu-load' => '15',
        'uptime' => '3d 5h 24m',
        'total-memory' => '268435456',
        'free-memory' => '154140672',
        'version' => '7.23.3',
        'board-name' => 'MikroTik Router',
        'architecture-name' => 'arm64'
    ],

    'system-identity' => [
        'name' => 'MikroTik-Demo'
    ],

    'system-clock' => [
        'date' => 'Nov/19/2026',
        'time' => '15:00:00',
        'time-zone-name' => 'Asia/Jakarta'
    ],

    'interface' => [
        [
            'name' => 'ether1',
            'type' => 'ether',
            'running' => 'true',
            'disabled' => 'false'
        ],
        [
            'name' => 'ether2',
            'type' => 'ether',
            'running' => 'true',
            'disabled' => 'false'
        ],
        [
            'name' => 'wlan1',
            'type' => 'wlan',
            'running' => 'false',
            'disabled' => 'false'
        ]
    ],

    'ip-address' => [
        [
            'address' => '192.168.10.254/24',
            'interface' => 'ether2',
            'network' => '192.168.10.0'
        ]
    ],

    'dhcp-leases' => [
        [
            'address' => '192.168.10.100',
            'mac-address' => 'AA:BB:CC:DD:EE:01',
            'status' => 'bound'
        ],
        [
            'address' => '192.168.10.101',
            'mac-address' => 'AA:BB:CC:DD:EE:02',
            'status' => 'bound'
        ]
    ]
];

if (!array_key_exists($resource, $demoData)) {
    http_response_code(404);

    echo json_encode([
        'success' => false,
        'message' => 'Data demo tidak ditemukan.'
    ]);

    exit;
}

echo json_encode($demoData[$resource], JSON_PRETTY_PRINT);
