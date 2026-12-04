
# Progress Pengembangan MikroTik Web Dashboard

## 1. Tujuan
Menghubungkan MikroTik RouterOS 7 dengan
Postman menggunakan REST API sebagai dasar
pengembangan website pengelolaan jaringan.

## 2. Konfigurasi MikroTik

| Komponen | Konfigurasi |
|---|---|
| RouterOS | 7.23.3 Stable |
| IP Address | 192.168.10.254/24 |
| Network | 192.168.10.0/24 |
| Interface | ether2 |

## 3. Konfigurasi REST API

- Mengaktifkan layanan www.
- Membuat grup pengguna webapi-read.
- Mengatur hak akses read, api, rest-api.
- Membuat akun khusus REST API.

## 4. Konfigurasi Postman

- Membuat Environment MikroTik-Lab.
- Membuat variabel router_ip.
- Membuat variabel router_user.
- Menggunakan Basic Auth.

## 5. Pengujian REST API

### A. System Resource
Method: GET

Endpoint:
http://192.168.10.254/rest/system/resource

Hasil: 200 OK

Fungsi:
Mengambil informasi CPU, RAM, uptime,
versi RouterOS, dan kapasitas penyimpanan.

### B. IP Address
Method: GET

Endpoint:
http://192.168.10.254/rest/ip/address

Hasil: 200 OK

Fungsi:
Mengambil informasi IP Address, network,
dan interface yang digunakan router.

## 6. Kesimpulan

Koneksi antara MikroTik RouterOS 7 dengan
Postman berhasil dilakukan melalui REST API.
Dua endpoint berhasil diuji dengan respons
200 OK, yaitu System Resource dan IP Address.

Pengembangan selanjutnya akan difokuskan
pada pengujian endpoint lainnya dan
pembuatan aplikasi web dashboard.
