# Sistem Informasi KSM Multimedia

Website showcase dan pengelolaan capstone project Kelompok Studi Mahasiswa (KSM) Multimedia, Fakultas Ilmu Komputer, UPN "Veteran" Jakarta.

Peserta mengajukan karya, mentor memberi nilai dan feedback, pengurus memutuskan publikasi, lalu karya tampil di galeri publik.

**Demo:** https://sistem-informasi-ksm-multimedia-six.vercel.app

## Fitur

| Role | Fitur |
|---|---|
| Pengunjung | Informasi KSM dan mentoring, showcase, detail project, pencarian kata kunci dan filter bidang |
| Peserta | Mengajukan project (bisa disimpan sebagai draft), memantau status dan feedback, mengirim revisi, mengelola profil |
| Mentor | Antrean review, memberi nilai 0–100 dan feedback, riwayat evaluasi, mengelola profil |
| Pengurus KSM | Keputusan publikasi, arsip dan pemulihan, riwayat versi, audit trail, analitik, rekap PDF, kelola pengguna dan periode mentoring |

Alur status project:

```text
Draft → Submitted → Approved (oleh mentor) → Published (oleh pengurus)
             ↓              ↓
          Revision Required → Resubmitted → Approved
```

Project dapat diarsipkan dan dipulihkan oleh pengurus.

## Teknologi

- **Backend:** PHP 8.4, Laravel 13, DomPDF
- **Frontend:** Blade, Tailwind CSS, JavaScript, Vite, Chart.js
- **Database:** MySQL (lokal) atau TiDB Cloud (hosting)
- **Penyimpanan berkas:** disk lokal atau Supabase Storage (S3 API)
- **Hosting:** Vercel (container Docker, `Dockerfile.vercel`)

## Prasyarat

- PHP 8.4 atau lebih baru (ekstensi `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `bcmath`)
- Composer
- Node.js 22 dan npm
- MySQL
- Git

## Instalasi Lokal

1. Clone repository.

   ```bash
   git clone https://github.com/abcdefall/sistem-informasi-ksm-multimedia.git
   cd sistem-informasi-ksm-multimedia
   ```

2. Install dependency.

   ```bash
   composer install
   npm install
   ```

3. Buat file environment dan application key.

   ```bash
   cp .env.example .env        # PowerShell: Copy-Item .env.example .env
   php artisan key:generate
   ```

4. Buat database MySQL bernama `ksm_multimedia`, lalu sesuaikan `DB_*` di `.env`.

5. Buat tabel, isi data contoh, dan hubungkan folder penyimpanan.

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

6. Build aset dan jalankan aplikasi.

   ```bash
   npm run build
   php artisan serve
   ```

   Buka http://127.0.0.1:8000.

Tidak ada pendaftaran mandiri. Akun contoh untuk pengujian lokal dibuat oleh `database/seeders/DatabaseSeeder.php`. Jangan memakai akun dan kata sandi contoh di server publik.

## Environment Variables

Contoh dasar ada di `.env.example`. Isi nilai asli hanya di `.env` atau di pengaturan Vercel, jangan di repository.

| Variabel | Kegunaan |
|---|---|
| `APP_KEY`, `APP_URL`, `APP_ENV`, `APP_DEBUG` | Konfigurasi aplikasi (`APP_DEBUG=false` di server) |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Koneksi database |
| `MYSQL_ATTR_SSL_CA` | Sertifikat TLS untuk TiDB Cloud |
| `SESSION_DRIVER`, `CACHE_STORE` | Penyimpanan session dan cache |
| `PROJECT_MEDIA_DISK` | `public` (lokal) atau `s3` (Supabase Storage) |
| `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_URL`, `AWS_USE_PATH_STYLE_ENDPOINT` | Akses Supabase Storage lewat S3 API |

## Pengujian

```bash
php artisan test
```

## Deployment

1. Hubungkan repository ke project Vercel. Build memakai `Dockerfile.vercel`.
2. Isi environment variables di pengaturan project Vercel.
3. Jalankan migrasi ke database hosting secara manual (`php artisan migrate --force`); container tidak menjalankannya otomatis.
4. Pilih Function Region yang dekat dengan database (misalnya Singapore).

## Struktur Folder

| Folder | Isi |
|---|---|
| `app/` | Controller, model, middleware, service |
| `resources/` | Tampilan Blade, CSS, JavaScript |
| `routes/` | Daftar route |
| `database/` | Migration dan seeder |
| `tests/` | Pengujian otomatis |


### 3. Buat File Environment

Salin file `.env.example` menjadi `.env`.

**Windows PowerShell:**

```powershell
Copy-Item .env.example .env
```

### 4. Generate Application Key

Jalankan perintah:

```bash
php artisan key:generate
```

### Siapkan Database

Buat database, isi konfigurasinya di `.env`, lalu jalankan:

```bash
php artisan migrate --seed
npm install
npm run build
```

### 5. Jalankan Aplikasi

Jalankan server development Laravel:

```bash
php artisan serve
```

Buka alamat berikut di browser:

```text
http://127.0.0.1:8000
```

Untuk menghentikan server, tekan `Ctrl + C` pada terminal.


## Catatan Pengembangan

- Gunakan repository GitHub sebagai tempat penyimpanan kode bersama.
- File `.env` berisi konfigurasi lokal dan tidak boleh diunggah ke repository.
- Folder `vendor` dan `node_modules` tidak perlu diunggah ke repository.
- Pengembangan fitur dilakukan secara bertahap sesuai pembagian tugas tim.

## Tim Pengembang (Kelompok 9)

| Nama | NIM | Peran |
|---|---|---|
| Naflah Thifal Afaf | 2310512063 | Project Manager & Back-End Developer |
| Najwa Khairina Fadhilah | 2310512058 | System Analyst, Database & Technical Designer |
| Nadia Fadhilatun Nisa | 2310512064 | UI/UX Designer & Front-End Developer |
