# Fin Kerjawan (Financial Kerjawan)

**Kelola Keuangan, Pantau Keuntungan, Bangun Transparansi.**

Aplikasi web manajemen keuangan untuk **BUMKalurahan Triharjo, Sleman** yang dirancang agar mudah digunakan oleh pengelola tanpa latar belakang akuntansi maupun IT, dengan ketepatan perhitungan akuntansi, transparansi audit, dan laporan siap cetak.

---

## Fitur Utama

1. **Dashboard Keuangan Utama**
   - Ringkasan 5 metrik utama: Total Pemasukan, Total Pengeluaran, Laba/Rugi Bersih, Total Saldo Kas & Bank, dan Jumlah Transaksi.
   - Grafik interaktif (Chart.js): Pemasukan vs Pengeluaran bulanan, tren Laba/Rugi, dan kontribusi pendapatan tiap Unit Usaha.
   - Filter periode: Hari Ini, Minggu Ini, Bulan Ini, Tahun Ini, dan Rentang Tanggal Khusus.
   - Peringatan otomatis saldo kas/bank rendah dan daftar transaksi menunggu persetujuan.

2. **Pencatatan Transaksi Sederhana**
   - Tombol cepat **Tambah Pemasukan** dan **Tambah Pengeluaran** dengan format Rupiah otomatis (`Rp 1.500.000`).
   - Nomor transaksi otomatis & unik serta pencegahan transaksi ganda (*idempotency*).
   - Upload bukti transaksi (JPG, PNG, PDF).
   - Mekanisme pembatalan/reversal beralasan (transaksi yang sudah disetujui tidak dihapus permanen) dan cetak bukti transaksi (PDF).

3. **Manajemen Unit Usaha**
   - Fleksibel menambah, mengubah nama, atau menonaktifkan unit usaha.
   - Pemantauan unit paling menguntungkan, unit yang mengalami kerugian, serta laporan per unit usaha.

4. **Manajemen Kas & Rekening Bank**
   - Saldo dihitung otomatis: `Saldo Akhir = Saldo Awal + Total Uang Masuk - Total Uang Keluar`.
   - Transfer antar rekening / kas ke bank tanpa memengaruhi total pendapatan atau pengeluaran BUMKalurahan.
   - Riwayat mutasi dan rekonsiliasi saldo fisik/bank.

5. **Laporan Keuangan & Ekspor**
   - Laporan Laba Rugi (memisahkan Pembelian Aset dari Beban Operasional).
   - Laporan Arus Kas, Laporan Transaksi, Laporan Per Unit Usaha, dan Laporan Tahunan.
   - Cetak langsung, unduh **PDF**, dan ekspor **Excel (.xlsx)**.

6. **Aset & Modal, Persetujuan, RBAC & Audit Log**
   - Inventaris aset dengan penyusutan garis lurus dan riwayat penyertaan modal.
   - Alur persetujuan transaksi oleh Direktur (dapat diaktifkan/nonaktifkan di Pengaturan).
   - 5 Role dengan hak akses fleksibel: Direktur, Bendahara, Admin Keuangan, Pengelola Unit Usaha, dan Pengawas.
   - Audit Log lengkap untuk login, logout, transaksi, pembatalan, persetujuan, dan perubahan saldo awal.

---

## Prasyarat Sistem

- PHP >= 8.2 (ekstensi: `pdo_sqlite` atau `pdo_mysql`, `mbstring`, `xml`, `zip`, `fileinfo`, `bcmath`)
- Composer
- Node.js & npm

---

## Instalasi & Konfigurasi

1. **Instal dependensi PHP dan JavaScript:**
   ```bash
   composer install
   npm install
   npm run build
   ```

2. **Konfigurasi file `.env`:**
   Salin `.env.example` menjadi `.env` jika belum ada, lalu generate application key:
   ```bash
   php artisan key:generate
   ```
   Secara bawaan aplikasi menggunakan **SQLite** (`DB_CONNECTION=sqlite`) yang siap pakai tanpa instalasi database tambahan. Jika ingin menggunakan **MySQL**, ubah konfigurasi berikut di `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=fin_kerjawan
   DB_USERNAME=root
   DB_PASSWORD=
   ```

3. **Migrasi database & seeder awal:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

4. **Menjalankan aplikasi:**
   ```bash
   php artisan serve
   ```
   Buka browser dan akses `http://127.0.0.1:8000`.

---

## Akun Awal (Default)

Kata sandi bawaan seluruh akun demo adalah: `password` *(segera ganti setelah login pertama di menu Pengguna & Akses)*.

| Role | Email | Kewenangan Utama |
| :--- | :--- | :--- |
| **Direktur** | `direktur@finkerjawan.id` | Akses penuh, persetujuan transaksi, kelola pengguna & pengaturan |
| **Bendahara** | `bendahara@finkerjawan.id` | Kelola transaksi, kas & bank, aset, dan laporan |
| **Admin Keuangan** | `admin@finkerjawan.id` | Input transaksi dan unggah bukti |
| **Pengelola Unit 1** | `unit1@finkerjawan.id` | Kelola transaksi & lihat laporan Unit Usaha 1 |
| **Pengawas** | `pengawas@finkerjawan.id` | Akses baca Dashboard, Laporan Keuangan, dan Audit Log |

---

## Menghapus Data Simulasi (Demo)

Aplikasi menyertakan data simulasi awal yang ditandai sebagai `[SIMULASI]` agar pengurus dapat langsung mencoba fitur. Saat siap beroperasi dengan data keuangan riil BUMKalurahan Triharjo:

1. Masuk sebagai **Direktur**.
2. Buka menu **Pengaturan**.
3. Klik tombol **Hapus Semua Data Simulasi**.
4. Atur **Saldo Awal** masing-masing kas dan rekening bank di menu **Kas & Bank**.

---

## Backup & Restore Database

### Backup
- **Melalui Aplikasi (SQLite):** Masuk sebagai Direktur &rarr; **Pengaturan** &rarr; klik **Unduh Backup Database**.
- **MySQL (Command Line):**
  ```bash
  mysqldump -u root -p fin_kerjawan > backup_finkerjawan_$(date +%Y%m%d).sql
  ```

### Restore
- **SQLite:** Hentikan server, salin file backup `.sqlite` ke `database/database.sqlite`, lalu jalankan kembali server.
- **MySQL:**
  ```bash
  mysql -u root -p fin_kerjawan < backup_finkerjawan_YYYYMMDD.sql
  ```

---

## Pengujian Otomatis

Jalankan seluruh pengujian otomatis untuk memastikan perhitungan saldo, laba rugi, transfer, persetujuan, pembatalan, hak akses, dan ekspor PDF/Excel berjalan akurat:

```bash
php artisan test
```
