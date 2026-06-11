# 📘 Quiz App — Latihan Soal Online

Aplikasi latihan soal berbasis web dengan PHP & MySQL. Dilengkapi dengan pilihan jawaban acak (A/B/C), soal bergambar, soal audio (maksimal pemutaran 2x), serta dashboard admin untuk mengelola project dan soal secara mandiri.

---

## ✨ Fitur Utama

- **Acak Pilihan Jawaban**: Posisi A/B/C diacak setiap kali halaman dimuat.
- **3 Tipe Soal**:
  - Teks biasa
  - Bergambar (upload gambar)
  - Audio (upload audio, pemutaran dibatasi maksimal 2 kali)
- **Dashboard Admin**:
  - Login aman dengan session
  - Kelola project soal (CRUD)
  - Input soal secara mandiri dengan pilihan tipe soal & media
- **Tampilan Modern**: Palet warna biru muda (sky blue) dan putih, responsif.

---

## 🚀 Cara Instalasi

### 1. Persyaratan
- PHP 7.4 atau lebih baru
- MySQL / MariaDB
- Web server (Apache/Nginx)

### 2. Setup Database
1. Buat database baru, misalnya `quiz_app`.
2. Import file `db.sql` ke database tersebut:
   ```bash
   mysql -u root -p quiz_app < db.sql
   ```

### 3. Konfigurasi Koneksi
Buka file `config.php` dan sesuaikan kredensial database:
```php
$host = 'localhost';
$dbname = 'quiz_app';
$username = 'root';
$password = '';
```

### 4. Folder Uploads (Keamanan)
Pastikan folder berikut bisa ditulis oleh web server:
- `uploads/images/` — untuk gambar soal
- `uploads/audio/` — untuk audio soal

Folder `uploads/` sudah dilengkapi `.htaccess` untuk mencegah eksekusi PHP & directory listing.

### 5. Akses Aplikasi
- **Beranda (Peserta)**: `http://localhost/quiz-app/`
- **Admin Dashboard**: `http://localhost/quiz-app/admin/login.php`

### 6. Login Default
| Username | Password |
|----------|----------|
| admin    | password |

> **Saran:** Segera ubah password default setelah login pertama kali untuk keamanan.

---

## 📁 Struktur File

```
quiz-app/
├── admin/
│   ├── login.php       # Halaman login admin
│   ├── dashboard.php   # Dashboard utama admin
│   ├── projects.php    # Kelola project soal
│   ├── questions.php   # Kelola soal per project
│   └── logout.php      # Proses logout
├── assets/
│   └── css/
│       └── style.css   # Styling utama (biru muda & putih)
├── uploads/
│   ├── images/         # Upload gambar soal
│   ├── audio/          # Upload audio soal
│   └── .htaccess       # Proteksi folder uploads
├── config.php          # Koneksi database
├── db.sql              # Skema database & data awal
├── index.php           # Beranda / daftar project
├── quiz.php            # Halaman latihan soal
├── result.php          # Halaman hasil latihan
└── README.md           # Dokumentasi ini
```

---

## 🎨 Tampilan

- **Warna utama**: Biru langit (`#0ea5e9`) dengan kombinasi putih bersih.
- **Tipografi**: Modern sans-serif, rata kiri, mudah dibaca.
- **Responsif**: Tampilan menyesuaikan perangkat mobile maupun desktop.

---

## 🛠 Teknologi

- **Backend**: PHP 7.4+ (Native, tanpa framework)
- **Database**: MySQL / MariaDB
- **Frontend**: HTML5, CSS3, Vanilla JavaScript
- **Keamanan**: Prepared statements PDO, password hashing bcrypt, output escaping

---

## 📝 Catatan Penggunaan

1. **Maksimal Audio 2x**: Pembatasan audio menggunakan `localStorage` di browser. Jika ingin mengatur ulang, hapus data localStorage atau buka mode penyamaran / incognito.
2. **Acak Jawaban**: Jawaban A/B/C diacak secara server-side (PHP `shuffle`) setiap halaman direfresh. Jawaban benar tetap tercatat dengan aman di server.
3. **Upload Gambar/Audio**: Dukungan format umum:
   - Gambar: JPG, JPEG, PNG, GIF, WEBP
   - Audio: MP3, WAV, OGG, M4A

---

Selamat mencoba dan semoga bermanfaat untuk kegiatan belajar! 💙
