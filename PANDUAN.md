# Dashboard Ritel 2026

## Menjalankan aplikasi

1. Buka folder proyek dan klik dua kali `start.bat`.
2. Tunggu hingga terminal menampilkan alamat `http://127.0.0.1:8000`.
3. Buka alamat tersebut di browser.

### Memindahkan aplikasi ke laptop lain

Database aplikasi menggunakan SQLite dan tersimpan di `database/database.sqlite`,
sehingga seluruh data ikut berpindah bersama folder proyek. Salin seluruh folder
proyek, termasuk file tersembunyi `.env` dan folder `vendor`, lalu jalankan
`start.bat`. Script akan membuat `.env` dan database jika belum ada, menjaga
`APP_KEY` yang sudah ada, serta menjalankan migrasi yang diperlukan tanpa
menghapus data.

Jika folder `vendor` tidak ikut disalin, laptop tujuan memerlukan PHP dan Composer;
`start.bat` akan menjalankan `composer install` secara otomatis.

## Sesi rapat (reset otomatis)

Untuk memulai sesi rapat dengan data kosong, jalankan:

```powershell
php artisan dashboard:meeting
```

Perintah ini menghapus data dashboard terlebih dahulu, lalu otomatis menjalankan server di `http://127.0.0.1:8000`. Gunakan `start.bat` untuk menjalankan server tanpa reset.

Penggunaan MySQL tidak diperlukan untuk instalasi portabel. Jika sengaja memakai
MySQL, buat database `ritel_dashboard`, lalu ubah `DB_CONNECTION`, `DB_DATABASE`,
`DB_USERNAME`, dan `DB_PASSWORD` di `.env`, kemudian jalankan `php artisan migrate`.

## Tahapan pengembangan berdasarkan Excel

1. Periksa kolom sheet `DATA`; tentukan kolom unik, tanggal, channel, sub-channel, metode bayar, produk, kuantitas, dan nilai transaksi.
2. Buat tabel `transactions`, `products`, `channels`, dan `targets`; sheet PIVOT/REKAP tidak menjadi tabel transaksi.
3. Jalankan `composer install`, lalu `php artisan migrate`.
4. Buka halaman awal, unggah workbook `.xlsx`, lalu sistem akan membaca sheet `DATA` secara otomatis.
5. Dashboard menampilkan total transaksi, omzet, grafik harian, channel, metode pembayaran, serta pelanggan yang bertransaksi. Filter periode, channel, dan pembayaran sudah tersedia.
