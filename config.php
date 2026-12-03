<?php
// Sesuaikan jika konfigurasi MySQL XAMPP berbeda.
$key = getenv('XOR_KEY') ?: 'kunci-demo-tugas-stream-xor';
$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=nata_teknik_db;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
