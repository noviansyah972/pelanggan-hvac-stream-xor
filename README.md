# CRUD Pelanggan HVAC dengan Stream XOR

Proyek akademik PHP Native dan MySQL/MariaDB. sembilan field pelanggan dikemas sebagai JSON dan dienkripsi sebelum INSERT/UPDATE. ID dan waktu pembuatan tidak dienkripsi.

## Instalasi Windows (XAMPP)
1. Extract ZIP ke `C:\xampp\htdocs\` sehingga terdapat `C:\xampp\htdocs\nata-teknik\index.php`.
2. Start Apache dan MySQL di XAMPP Control Panel.
3. Buka http://localhost/phpmyadmin, pilih Import, pilih `database.sql`, klik Import/Go.
4. Jika konfigurasi MySQL berbeda, sesuaikan `config.php` (default root, password kosong, port 3306).
5. Buka http://localhost/nata-teknik/.
6. Tambah pelanggan contoh (nama Budi, WA 081234567890, alamat contoh, merek Daikin, unit 2, layanan Cuci AC, biaya 150000, tanggal servis, catatan opsional). Gunakan data fiktif.
7. Uji Detail, Edit, dan Hapus. Di phpMyAdmin pilih `nata_teknik_db` > `pelanggan` > Browse untuk melihat ciphertext.

## Penjelasan kode
- `index.php`: CRUD dengan PDO prepared statements, validasi form, token CSRF, dan tampilan.
- `config.php`: koneksi database dan kunci demo.
- `crypto.php`: pembentukan keystream menggunakan HMAC-SHA256(key, nonce || counter), XOR per byte, enkripsi/dekripsi JSON. Nonce acak 16 byte baru pada setiap Create/Update.
- `style.css`: desain responsif dengan format multiline.
- `database.sql`: dump skema database kosong, data dibuat melalui aplikasi.

Enkripsi C = P XOR S; dekripsi P = C XOR S. Nonce disimpan sebagai hex dan ciphertext sebagai Base64 (Base64 bukan enkripsi). Read mengambil ciphertext dan mendekripsi dengan kunci yang sama. Delete menghapus record.


## Batasan
Aplikasi lokal untuk pembelajaran, tanpa login dan tanpa autentikasi ciphertext. Kunci bawaan hanya contoh. Jangan gunakan untuk data pelanggan asli. Untuk produksi gunakan AEAD standar (ChaCha20-Poly1305 atau AES-GCM), autentikasi pengguna, HTTPS dan pengelolaan kunci yang aman. Jangan mengubah kunci setelah menyimpan data demo karena data lama tidak bisa didekripsi dengan kunci baru.
