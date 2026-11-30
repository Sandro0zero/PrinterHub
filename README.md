# Printer Hub

Printer Hub menerima data printer Xerox dari agent, menyimpan pembacaan meter, toner, dan status, lalu menampilkannya di dashboard web.

## Kebutuhan

- PHP 8.2 atau lebih baru dengan ekstensi Laravel yang dibutuhkan.
- Composer.
- MySQL atau SQLite.
- XAMPP/Apache untuk menjalankan aplikasi lokal di Windows (opsional; `php artisan serve` juga tersedia).

Aplikasi memakai Laravel 12, Sanctum, Blade, dan CSS bawaan. Tidak perlu Node.js atau proses build frontend.

## Setup lokal

1. Pasang dependency PHP:

   ```powershell
   composer install
   ```

2. Buat `.env` dari contoh Printer Hub hanya jika file `.env` belum ada:

   ```powershell
   Copy-Item .env.printerhub.example .env
   ```

   Isi koneksi database di `.env`. Buat database MySQL terlebih dahulu jika menggunakan MySQL. Untuk SQLite, set `DB_CONNECTION=sqlite` dan pastikan file database ada.

3. Buat kunci aplikasi, migrasikan skema, dan masukkan data contoh:

   ```powershell
   php artisan key:generate
   php artisan migrate --seed
   ```

4. Buat akun admin. Perintah meminta kata sandi secara interaktif:

   ```powershell
   php artisan user:create "Admin Printer Hub" admin@example.com admin
   ```

5. Jalankan server lokal:

   ```powershell
   php artisan serve
   ```

   Buka `http://127.0.0.1:8000` dan login. Jika memakai Apache XAMPP, arahkan document root virtual host ke folder `public` proyek, bukan root proyek.

### Jika login menampilkan “Page Expired”

Laravel menolak formulir login jika token CSRF atau sesi browser sudah tidak cocok. Untuk server lokal, pastikan alamat yang dipakai konsisten: gunakan `http://127.0.0.1:8000` setiap kali, jangan berpindah-pindah antara `localhost` dan `127.0.0.1` karena browser menyimpan cookie sesi terpisah untuk tiap host.

Jika konfigurasi lokal masih memakai `APP_URL=http://localhost`, ubah di `.env` menjadi:

```dotenv
APP_URL=http://127.0.0.1:8000
```

Lalu jalankan dari folder proyek dan mulai ulang `php artisan serve`:

```powershell
php artisan config:clear
```

Hapus cookie situs untuk `localhost` dan `127.0.0.1`, buka kembali `http://127.0.0.1:8000/login`, lalu coba masuk lagi. Pastikan folder `storage/framework/sessions` dapat ditulis oleh akun yang menjalankan PHP. Pada deployment HTTPS, `APP_URL` harus memakai domain HTTPS yang benar dan konfigurasi proxy/HTTPS harus membuat Laravel mengenali permintaan sebagai HTTPS.

Jika masalah tetap terjadi, periksa status permintaan `POST /login` di tab **Network** browser dan log Laravel. Respons `419` biasanya menandakan sesi/CSRF; jangan membagikan nilai cookie atau token CSRF saat mengirim detail diagnostik.

Seeder membuat dua site, empat printer contoh, dan riwayat meter 14 hari. Seeder dapat dijalankan berulang kali dan tidak membuat akun dengan kata sandi bawaan.

## Menyiapkan agent

Pasang LocalPH di PC kantor lalu isi alamat server Printer Hub. Contoh dari Command Prompt:

```powershell
"%LOCALAPPDATA%\Programs\LocalPH\LocalPH.exe" --server-url "https://hub.perusahaan.id"
```

LocalPH mendaftarkan perangkat melalui API. Agent muncul di **Sites → Agent menunggu persetujuan**; setelah admin menyetujui, site dibuat otomatis dan token API dikirim ke LocalPH di belakang layar. Admin tidak perlu memasukkan atau menyalin pairing code/token. Setiap instalasi LocalPH menjadi satu site. Printer yang meminta login Web UI tetap dikonfigurasi satu per satu secara lokal di LocalPH.

Agent mengirim batch JSON melalui `POST /api/v1/readings` dengan bearer token Sanctum yang diterima setelah persetujuan admin. Endpoint pendaftaran `POST /api/v1/agent/connect` tidak memerlukan login; perangkat membuktikan identitas memakai rahasia lokal acak. Baca API printer tetap memakai token Sanctum:

- `GET /api/v1/printers`
- `GET /api/v1/printers/{id}`
- `GET /api/v1/printers/{id}/usage?period=day|week|month&from=YYYY-MM-DD&to=YYYY-MM-DD`

Server mengembalikan `201` untuk payload baru, `409` untuk `payload_id` duplikat, `401` jika token tidak berlaku, `422` untuk payload tidak valid, dan `429` saat batas permintaan terlampaui. Payload online menyimpan pembacaan; laporan offline hanya memperbarui status. Kiriman kosong berfungsi sebagai heartbeat site.

## Dashboard

- Admin dan teknisi dapat melihat daftar, detail, status, toner, grafik pemakaian, dan riwayat printer.
- Admin dapat melihat data mentah agent, menghapus printer, dan mengelola pengguna serta site melalui menu terpisah.
- Semua user dapat mengganti kata sandi sendiri melalui menu **Kata sandi**.
- Daftar printer dan pemakaian pada halaman detail dapat diekspor ke CSV.

## Konfigurasi

Pengaturan utama di `config/printerhub.php` dapat ditimpa lewat `.env`:

| Variabel | Bawaan | Fungsi |
| --- | ---: | --- |
| `APP_TIMEZONE` | `Asia/Jakarta` | Zona waktu aplikasi |
| `TRUSTED_PROXIES` | kosong | IP proxy reverse tepercaya, dipisah koma, bila aplikasi berada di belakang proxy |
| `PRINTERHUB_STALE_AFTER_MINUTES` | `45` | Batas laporan sebelum status dianggap basi |
| `PRINTERHUB_LOW_TONER_PCT` | `15` | Ambang toner rendah |
| `PRINTERHUB_ANOMALY_MAX_PER_DAY` | `30000` | Ambang lonjakan meter per hari |
| `PRINTERHUB_PAYLOAD_RETENTION_DAYS` | `180` | Lama catatan idempotensi disimpan |

Pemetaan label meter Xerox ada di `config/printerhub.php`, pada bagian `labels`. Sesuaikan setelah memeriksa label billing yang dikirim model printer sebenarnya.

## Pemeliharaan

Snapshot meter disimpan satu kali per printer per hari; laporan 5-menit memperbarui snapshot hari berjalan. Pembacaan lama yang pernah tersimpan diringkas oleh scheduler Laravel setiap hari pukul 02:20. Pemakaian bisa dilihat harian (30 hari), mingguan (12 minggu), bulanan (12 bulan), dan tahunan (5 tahun). Catatan idempotensi payload dibersihkan setiap hari pukul 02:15 oleh scheduler Laravel. Pada Windows, buat tugas di Task Scheduler yang menjalankan `php artisan schedule:run` setiap menit dari folder proyek. Untuk pembersihan manual:

```powershell
php artisan printerhub:prune-payloads
php artisan printerhub:prune-payloads --days=90
php artisan printerhub:prune-readings
```

Dalam satu hari, laporan terbaru menggantikan snapshot hari itu; snapshot hari-hari sebelumnya tetap tersimpan untuk grafik pemakaian. Laporan retry atau terlambat tidak dapat menimpa snapshot yang lebih baru. Catatan idempotensi payload tetap dibersihkan sesuai masa retensi; payload lama yang dikirim ulang setelah catatan itu dibersihkan dapat diproses kembali.

## Status verifikasi

Struktur fitur dan test otomatis tersedia di proyek. Pengujian dengan agent dan printer Xerox sungguhan belum dilakukan; lakukan validasi payload, label meter, koneksi jaringan, dan HTTPS sebelum dipakai lintas kantor.
