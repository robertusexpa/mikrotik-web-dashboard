# LabNet FTI - MikroTik Web Dashboard

Website dashboard untuk monitoring dan pengelolaan jaringan MikroTik melalui **RouterOS REST API**.
Proyek kuliah dengan satu router MikroTik hAP lite.

## Teknologi

- Router: MikroTik hAP lite, RouterOS 7.23.3 (stable)
- Backend: PHP (cURL) dengan PHP Built-in Server
- Frontend: HTML, CSS, JavaScript
- API: MikroTik RouterOS REST API lewat **HTTPS** (`www-ssl`) dengan sertifikat buatan CA lokal (OpenSSL di Linux)
- Pengujian API: Postman
- Referensi REST API: https://mikrotik.co.id/artikel/475/

## Struktur Proyek

```text
mikrotik-web-dashboard/
├── backend/
│   ├── api.php               # Backend REST API (GET monitoring, POST kontrol)
│   ├── config.example.php    # Template konfigurasi (tanpa data asli)
│   ├── demo-api.php
│   └── test-connection.php
├── frontend/
│   ├── index.html            # Kontrol LabNet (buka/tutup internet, bandwidth)
│   ├── monitoring.html       # Monitoring CPU, RAM, uptime, interface, perangkat, log
│   └── konfigurasi.html      # Menu seperti Winbox (Interfaces, IP, Queues, Log, System)
├── docs/
├── postman/
└── README.md
```

## Fitur dan Status Pengujian

| Fitur | Status |
|---|---|
| Monitoring CPU, RAM, uptime, versi RouterOS | Teruji pada router asli |
| Daftar interface, alamat IP, ARP, DHCP lease, log | Teruji pada router asli |
| Tombol Buka/Tutup Internet (mengubah aturan firewall `*2`) | Teruji: status aturan berubah di Winbox |
| Pengaturan bandwidth (mengubah Simple Queue `*1`) | Teruji: Max Limit berubah di Winbox |
| Koneksi backend ke router lewat HTTPS dengan verifikasi sertifikat | Teruji |
| Pemblokiran internet yang sesungguhnya pada perangkat | **Belum diuji** (ether1 belum tersambung ke jaringan kampus) |
| Pembatasan kecepatan yang sesungguhnya | **Belum diuji** (alasan sama) |
| Kartu VLAN lain di halaman Kontrol LabNet | **Data contoh**, VLAN belum dibuat di router |
| Pemisahan VLAN fisik | **Belum diuji** (butuh managed switch) |
| Login admin web | Belum ada (pengembangan lanjutan) |

Catatan: aturan firewall `LABNET - Block Internet` adalah aturan DROP. Saat aturan **disabled**, internet terbuka. Saat **enabled**, internet diblokir.

## Cara Menjalankan

1. Salin `backend/config.example.php` menjadi `backend/config.local.php`, lalu isi `host`, `username`, dan `password` akun REST API router. File `config.local.php` tidak di-upload ke GitHub.
2. Siapkan sertifikat HTTPS: buat CA dan sertifikat router dengan OpenSSL (SAN berisi IP router), import ke router, lalu aktifkan `www-ssl` di **IP > Services**. Simpan sertifikat CA publik di `backend/certs/ca.crt` (folder ini tidak di-upload).
3. Pastikan grup user API di router memiliki policy `read`, `write`, `api`, `rest-api`, `policy`, dan `test`.
4. Jalankan server dari folder proyek:

```bash
php -S 127.0.0.1:8000
```

5. Buka `http://127.0.0.1:8000/frontend/index.html`.

## Keamanan

- Password, kunci privat, dan sertifikat tidak disimpan di repository (`.gitignore`).
- Backend memverifikasi sertifikat HTTPS router (`CURLOPT_SSL_VERIFYPEER` aktif).
- Backend hanya mengizinkan daftar endpoint GET tertentu dan dua aksi POST (`toggle-internet`, `set-bandwidth`).
- Pengaturan sensitif (user, sertifikat, service, terminal) sengaja tetap dilakukan lewat Winbox.

## Penggunaan AI

Proyek ini dikembangkan dengan bantuan AI **Claude Sonnet 5.5 (Anthropic)**.

Bagian yang dibantu AI:
- Penelusuran error `not enough permissions (9)` pada REST API.
- Penulisan dan perbaikan `backend/api.php` (HTTPS, aksi POST, endpoint monitoring).
- Pembuatan halaman `frontend/index.html`, `monitoring.html`, dan `konfigurasi.html`.
- Panduan pembuatan sertifikat HTTPS dengan OpenSSL dan konfigurasi `www-ssl`.
- Penyusunan README ini.

Seluruh konfigurasi di router dilakukan dan diuji sendiri oleh penulis melalui Winbox dan Postman.