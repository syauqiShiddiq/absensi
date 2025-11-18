<?php
include 'koneksi.php';
$pesan_sukses = ''; $pesan_error = '';

if (isset($_POST['tambah_transaksi'])) {
    $cek = $koneksi->query("SELECT jenis FROM kategori_keuangan WHERE id = ".$_POST['kategori_id'])->fetch_assoc();
    $tipe = $cek['jenis'] == 'Pemasukan' ? 'Masuk' : 'Keluar';
    $siklus = !empty($_POST['siklus_id']) ? $_POST['siklus_id'] : NULL;
    
    $stmt = $koneksi->prepare("INSERT INTO transaksi_keuangan (tanggal, kategori_id, siklus_id, deskripsi, jumlah, tipe) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("siisds", $_POST['tanggal'], $_POST['kategori_id'], $siklus, $_POST['deskripsi'], $_POST['jumlah'], $tipe);
    if ($stmt->execute()) $pesan_sukses = "Transaksi disimpan.";
}

$kategori = $koneksi->query("SELECT * FROM kategori_keuangan ORDER BY jenis");
$siklus = $koneksi->query("SELECT * FROM siklus_tanam WHERE status='Aktif'");
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

$q = "SELECT t.*, k.nama_kategori, s.nama_siklus FROM transaksi_keuangan t JOIN kategori_keuangan k ON t.kategori_id=k.id LEFT JOIN siklus_tanam s ON t.siklus_id=s.id";
if($filter != 'all') $q .= " WHERE t.siklus_id = $filter";
$q .= " ORDER BY t.tanggal DESC LIMIT 50";
$list = $koneksi->query($q);

$q_saldo = "SELECT SUM(CASE WHEN tipe='Masuk' THEN jumlah ELSE -jumlah END) as saldo FROM transaksi_keuangan";
if($filter != 'all') $q_saldo .= " WHERE siklus_id = $filter";
$saldo = $koneksi->query($q_saldo)->fetch_assoc()['saldo'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Keuangan</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"> 
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <div class="row mb-3">
            <div class="col-8"><h1>Keuangan</h1></div>
            <div class="col-4 text-end"><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTrx">+ Transaksi</button></div>
        </div>
        
        <div class="card bg-secondary text-white mb-3">
            <div class="card-body"><h3>Saldo: Rp <?= number_format($saldo) ?></h3></div>
        </div>

        <form class="mb-3"><select name="filter" class="form-select" onchange="this.form.submit()">
            <option value="all">Semua Lahan</option>
            <?php $siklus->data_seek(0); while($s=$siklus->fetch_assoc()): ?>
                <option value="<?=$s['id']?>" <?=($filter==$s['id'])?'selected':''?>><?=$s['nama_siklus']?></option>
            <?php endwhile; ?>
        </select></form>

        <table class="table table-striped">
            <thead><tr><th>Tgl</th><th>Kat</th><th>Lahan</th><th>Ket</th><th>Masuk</th><th>Keluar</th></tr></thead>
            <tbody>
                <?php while($r=$list->fetch_assoc()): ?>
                    <tr>
                        <td><?= date('d/m/y', strtotime($r['tanggal'])) ?></td>
                        <td><?= $r['nama_kategori'] ?></td>
                        <td><?= $r['nama_siklus'] ?: 'Umum' ?></td>
                        <td><?= $r['deskripsi'] ?></td>
                        <td class="text-success"><?= ($r['tipe']=='Masuk')?number_format($r['jumlah']):'-' ?></td>
                        <td class="text-danger"><?= ($r['tipe']=='Keluar')?number_format($r['jumlah']):'-' ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="modal fade" id="modalTrx"><div class="modal-dialog"><div class="modal-content">
        <form method="POST">
            <div class="modal-header"><h5>Input Transaksi</h5></div>
            <div class="modal-body">
                <input type="date" name="tanggal" class="form-control mb-2" required>
                <select name="kategori_id" class="form-select mb-2" required>
                    <option value="">Pilih Kategori</option>
                    <?php $kategori->data_seek(0); while($k=$kategori->fetch_assoc()) echo "<option value='$k[id]'>$k[nama_kategori]</option>"; ?>
                </select>
                <select name="siklus_id" class="form-select mb-2">
                    <option value="">-- Umum --</option>
                    <?php $siklus->data_seek(0); while($s=$siklus->fetch_assoc()) echo "<option value='$s[id]'>$s[nama_siklus]</option>"; ?>
                </select>
                <input type="text" name="deskripsi" class="form-control mb-2" placeholder="Keterangan" required>
                <input type="number" name="jumlah" class="form-control" placeholder="Nominal" required>
            </div>
            <div class="modal-footer"><button name="tambah_transaksi" class="btn btn-primary">Simpan</button></div>
        </form>
    </div></div></div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>