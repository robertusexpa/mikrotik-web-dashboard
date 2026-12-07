<?php
// Dikembangkan dengan bantuan AI: Claude Sonnet 5.5 (Anthropic)
// Membuat backend/users.local.php berisi HASH password (bukan password asli).
// Jalankan dari Terminal:  php backend/make-users.php

if (PHP_SAPI !== 'cli') {
    exit('Jalankan lewat Terminal.');
}

$users = ["expa", "radit", "jona"];

function readHidden(string $prompt): string
{
    echo $prompt;
    system('stty -echo');
    $line = rtrim((string) fgets(STDIN), "\r\n");
    system('stty echo');
    echo "\n";
    return $line;
}

$out = [];
foreach ($users as $user) {
    while (true) {
        $p1 = readHidden("Password untuk $user (minimal 8 karakter): ");
        if (strlen($p1) < 8) {
            echo "Terlalu pendek, ulangi.\n";
            continue;
        }
        $p2 = readHidden("Ulangi password untuk $user: ");
        if ($p1 !== $p2) {
            echo "Tidak sama, ulangi.\n";
            continue;
        }
        $out[$user] = password_hash($p1, PASSWORD_DEFAULT);
        break;
    }
}

$file = __DIR__ . '/users.local.php';
file_put_contents($file, "<?php\nreturn " . var_export($out, true) . ";\n");
chmod($file, 0600);
echo "Selesai. " . count($out) . " pengguna disimpan di backend/users.local.php\n";
