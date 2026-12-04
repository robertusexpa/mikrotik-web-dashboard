
# Progress 2 - Pengujian MikroTik REST API

## 1. Tujuan
Melakukan pengujian komunikasi antara Postman dengan MikroTik RouterOS 7 menggunakan REST API.

## 2. Tools yang Digunakan
- MikroTik RouterOS 7
- Postman
- GitHub
- Ubuntu Linux

## 3. Konfigurasi Pengujian
- IP Address MikroTik: 192.168.10.254
- Protokol: HTTP
- Authentication: Basic Auth
- HTTP Method: GET

## 4. Daftar Endpoint yang Diuji

| No. | Endpoint | Keterangan |
|---|---|---|
| 1 | /rest/system/resource | Informasi resource sistem |
| 2 | /rest/ip/address | Informasi IP Address |
| 3 | /rest/interface | Informasi interface |
| 4 | /rest/interface/ethernet | Informasi Ethernet |
| 5 | /rest/ip/dhcp-server | Informasi DHCP Server |
| 6 | /rest/ip/dhcp-server/lease | Informasi DHCP Lease |
| 7 | /rest/ip/route | Informasi routing |
| 8 | /rest/ip/dns | Informasi DNS |
| 9 | /rest/ip/firewall/filter | Informasi firewall filter |
| 10 | /rest/ip/firewall/nat | Informasi NAT |
| 11 | /rest/ip/arp | Informasi ARP |
| 12 | /rest/interface/wireless | Informasi wireless |
| 13 | /rest/system/identity | Identitas perangkat |
| 14 | /rest/system/clock | Informasi waktu sistem |
| 15 | /rest/system/package | Informasi paket RouterOS |

## 5. Metode Pengujian
Setiap endpoint diuji menggunakan HTTP GET melalui Postman dengan autentikasi Basic Auth.

## 6. Hasil Pengujian
Hasil pengujian dan screenshot akan dilengkapi berdasarkan hasil aktual dari masing-masing request.

## 7. Kesimpulan
Pengujian REST API merupakan tahap awal untuk memastikan aplikasi dapat mengambil informasi dari MikroTik RouterOS 7. Data yang diperoleh nantinya akan digunakan sebagai sumber informasi pada web dashboard.
