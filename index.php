<?php
session_start();
require __DIR__.'/crypto.php';
try { require __DIR__.'/config.php'; } catch (PDOException $e) { exit('Koneksi gagal. Aktifkan MySQL dan import database.sql.'); }
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function go() { header('Location: index.php'); exit; }
$fields = ['nama'=>'Nama pelanggan','wa'=>'Nomor WhatsApp','alamat'=>'Alamat pelanggan','merek'=>'Merek AC','unit'=>'Jumlah unit AC','layanan'=>'Jenis layanan','biaya'=>'Biaya layanan (Rp)','tanggal'=>'Tanggal servis','catatan'=>'Catatan teknisi'];
$data = array_fill_keys(array_keys($fields), '');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$mode = $_GET['mode'] ?? 'list';
$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$error = '';
if (in_array($mode, ['edit','detail'], true)) {
    $q = $pdo->prepare('SELECT * FROM pelanggan WHERE id=?');
    $q->execute([$id]);
    $record = $q->fetch();
    if (!$record) { http_response_code(404); exit('Pelanggan tidak ditemukan.'); }
    try { $data = decrypt_contact($record['nonce'], $record['ciphertext'], $key); }
    catch (Throwable $e) { exit('Dekripsi gagal. Periksa kunci.'); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { http_response_code(403); exit('Token tidak valid.'); }
    if ($mode === 'delete') {
        $q = $pdo->prepare('DELETE FROM pelanggan WHERE id=?');
        $q->execute([$id]);
        $_SESSION['msg'] = 'Data pelanggan dihapus.';
        go();
    }
    if (in_array($mode, ['create','edit'], true)) {
        foreach ($fields as $f => $label) {
            $data[$f] = trim((string)($_POST[$f] ?? ''));
            if (($f !== 'catatan' && $data[$f] === '') || strlen($data[$f]) > 2000) $error = 'Lengkapi data dengan benar (maksimal 2000 byte per kolom).';
        }
        if (!preg_match('/^\+?[0-9]{8,16}$/', $data['wa']) || !filter_var($data['unit'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) || !preg_match('/^[0-9]{1,12}$/', $data['biaya'])) $error = 'Periksa nomor WhatsApp, jumlah unit dan biaya.';
        $date = DateTime::createFromFormat('!Y-m-d', $data['tanggal']);
        if (!$date || $date->format('Y-m-d') !== $data['tanggal']) $error = 'Tanggal servis tidak valid.';
        if (!$error) {
            // Enkripsi semua field sebelum INSERT atau UPDATE.
            [$nonce, $cipher] = encrypt_contact($data, $key);
            if ($mode === 'create') {
                $q = $pdo->prepare('INSERT INTO pelanggan(nonce,ciphertext) VALUES (?,?)');
                $q->execute([$nonce,$cipher]);
            } else {
                $q = $pdo->prepare('UPDATE pelanggan SET nonce=?,ciphertext=? WHERE id=?');
                $q->execute([$nonce,$cipher,$id]);
            }
            $_SESSION['msg'] = 'Data berhasil disimpan dalam bentuk terenkripsi.';
            go();
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nata Teknik | Data Pelanggan AC</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header><div class="brand">❄ NATA TEKNIK <small>AC SERVICE & MAINTENANCE</small></div><span>Simulasi Stream XOR</span></header>
<main>
    <p class="eyebrow">MANAJEMEN PELANGGAN</p>
    <h1><?= $mode==='create'?'Tambah pelanggan':($mode==='edit'?'Edit pelanggan':($mode==='detail'?'Detail pelanggan':'Data pelanggan AC')) ?></h1>
    <p class="muted">PHP Native · MySQL · Kriptografi simetris</p>
    <?php if (isset($_SESSION['msg'])): ?><p class="notice"><?=h($_SESSION['msg'])?></p><?php unset($_SESSION['msg']); endif; ?>
    <?php if ($error): ?><p class="notice error"><?=h($error)?></p><?php endif; ?>
    <?php if (in_array($mode,['create','edit'],true)): ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
            <div class="grid">
            <?php foreach ($fields as $f=>$label): ?>
                <label><?=h($label)?>
                <?php if (in_array($f,['alamat','catatan'])): ?>
                    <textarea name="<?=h($f)?>" maxlength="500" <?=$f==='alamat'?'required':''?>><?=h($data[$f])?></textarea>
                <?php else: ?>
                    <input name="<?=h($f)?>" type="<?= $f==='tanggal'?'date':(in_array($f,['unit','biaya'])?'number':($f==='wa'?'tel':'text')) ?>" <?= $f==='unit'?'min="1"':($f==='biaya'?'min="0"':'') ?> required value="<?=h($data[$f])?>">
                <?php endif; ?></label>
            <?php endforeach; ?>
            </div>
            <button>Simpan terenkripsi</button> <a href="index.php">Kembali</a>
        </form>
    <?php elseif ($mode==='detail'): ?>
        <h2>Plaintext hasil dekripsi #<?=h($id)?></h2>
        <dl class="grid">
        <?php foreach ($fields as $f=>$label): ?><div><dt><?=h($label)?></dt><dd><?=h($data[$f] ?? '')?></dd></div><?php endforeach; ?>
        </dl>
        <h2>Data tersimpan di MySQL</h2>
        <p>Nonce (hex)</p><code><?=h($record['nonce'])?></code>
        <p>Ciphertext (Base64)</p><code><?=h($record['ciphertext'])?></code>
        <p><a class="button" href="?mode=edit&id=<?=h($id)?>">Edit</a> <a href="index.php">Kembali</a></p>
    <?php else: ?>
        <a class="button" href="?mode=create">+ Tambah pelanggan</a>
        <div class="table"><table><thead><tr><th>ID</th><th>Nama</th><th>WhatsApp</th><th>Layanan</th><th>Unit</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>
        <?php $rows = $pdo->query('SELECT * FROM pelanggan ORDER BY id DESC')->fetchAll(); ?>
        <?php if (!$rows): ?><tr><td colspan="7">Belum ada pelanggan. Tambahkan data pertama.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <?php try { $d = decrypt_contact($r['nonce'],$r['ciphertext'],$key); } catch (Throwable $e) { $d=['nama'=>'Gagal dekripsi']; } ?>
            <tr><td><?=h($r['id'])?></td><?php foreach (['nama','wa','layanan','unit','tanggal'] as $f): ?><td><?=h($d[$f] ?? '—')?></td><?php endforeach; ?>
            <td class="actions"><a href="?mode=detail&id=<?=h($r['id'])?>">Detail</a> <a href="?mode=edit&id=<?=h($r['id'])?>">Edit</a>
            <form method="post" action="?mode=delete&id=<?=h($r['id'])?>" onsubmit="return confirm('Hapus pelanggan ini?')"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><button class="danger">Hapus</button></form></td></tr>
        <?php endforeach; ?></tbody></table></div>
        <p class="muted">Data ditampilkan setelah dekripsi. Klik Detail untuk melihat ciphertext.</p>
    <?php endif; ?>
</main>
<footer>Nata Teknik · Proyek simulasi kriptografi</footer>
</body>
</html>
