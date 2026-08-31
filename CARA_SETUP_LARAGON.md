# Setup Scan Resi RJ BIKE (Database MySQL + Laragon)

`index.html` sekarang **sudah terhubung penuh ke database MySQL** lewat folder
`api/` — login, daftar cabang, daftar user, dan setiap resi yang di-scan semua
tersimpan di server (bukan lagi di `localStorage`/`window.storage` browser).
Jadi tiap cabang bisa scan dari HP/komputer masing-masing dan datanya ketemu
di satu tempat yang sama.

## 1. Taruh folder ini di Laragon
Copy semua file di sini ke:
```
C:\laragon\www\resi-rj-bike\
```
Struktur akhirnya:
```
C:\laragon\www\resi-rj-bike\
  ├─ index.html
  ├─ style.css
  ├─ database\
  │   └─ schema.sql
  └─ api\
      ├─ db.php
      ├─ setup.php
      ├─ login.php
      ├─ logout.php
      ├─ session.php
      ├─ cabang.php
      ├─ users.php
      └─ resi.php        (BARU — simpan/ambil/edit/hapus hasil scan)
```

## 2. Buat database
1. Buka Laragon → klik **Start All**.
2. Klik menu **Database** (buka HeidiSQL) — atau buka `http://localhost/phpmyadmin`.
3. Buka file `database/schema.sql`, jalankan/execute isinya (bikin database `resi_rj_bike` + tabel `cabang`, `users`, `resi`, `courier_prefixes`).

## 3. Cek koneksi
Buka `api/db.php` — default Laragon biasanya:
- host: `127.0.0.1`
- user: `root`
- password: `` (kosong)

Kalau MySQL Laragon kamu beda setting, sesuaikan 4 baris di atas file `db.php`.

## 4. Bikin akun admin default
Buka di browser:
```
http://localhost/resi-rj-bike/api/setup.php
```
Ini otomatis bikin akun **admin / admin123** (password di-hash aman pakai bcrypt, bukan plain text).
⚠️ Setelah ini jalan sekali, **hapus file `api/setup.php`** supaya tidak bisa dipanggil orang lain.

## 5. Buka aplikasinya
```
http://localhost/resi-rj-bike/
```
Login pakai `admin` / `admin123`, lalu di menu **"🛠 Kelola Cabang & User"**:
- Tambah cabang dulu (mis. "Cabang Bandung", "Cabang Jakarta")
- Baru tambah user staf per cabang (username + password + pilih cabangnya)

Segera ganti password admin & buat akun baru — jangan pakai admin123 terus-terusan.

## Ringkasan tabel

| Tabel | Isi |
|---|---|
| `cabang` | daftar cabang (id, nama) |
| `users` | akun login: admin (cabang_id NULL, lihat semua) atau user (terikat 1 cabang_id) |
| `resi` | data manifest hasil scan, tertaut ke cabang_id & user_id — **ini yang dulu kesimpen di browser, sekarang di sini** |
| `courier_prefixes` | kode unik kurir untuk auto-deteksi (opsional, tabel ini ada tapi belum dipakai — lihat catatan di bawah) |

## Apa saja yang sekarang beneran nyambung ke MySQL

- **Login & sesi**: `api/login.php` / `api/session.php` / `api/logout.php` — pakai cookie sesi PHP asli, bukan hash sederhana di browser.
- **Cabang**: tambah/ubah nama/hapus cabang lewat `api/cabang.php`. Karena sekarang cabang punya `id` tetap di database, ganti nama cabang tidak lagi butuh migrasi data manual — history resi otomatis ikut karena tertaut lewat `cabang_id`, bukan nama teks.
- **User**: kelola staf per cabang lewat `api/users.php`.
- **Resi hasil scan**: tambah, edit detail pesanan, hapus satu/bulk/semua-per-tanggal — semua lewat `api/resi.php` (baru dibuat), langsung ke tabel `resi`.

## Yang MASIH disimpan lokal di browser (bukan MySQL)

Dua hal ini sengaja **tidak** dipindah ke database karena sifatnya cuma
pengaturan perangkat, bukan data bisnis yang perlu dibagi lintas cabang:
- **Kode unik kurir** (buat auto-deteksi ekspedisi dari awalan nomor resi)
- **File suara notifikasi custom (.mp3)** yang diupload per kurir

Kalau suatu saat kamu mau kode unik kurir ini juga dibagi/disamakan ke semua
cabang lewat database (tabel `courier_prefixes` sudah ada di schema, tinggal
dibikinkan endpoint API-nya kayak `resi.php`), tinggal bilang.
