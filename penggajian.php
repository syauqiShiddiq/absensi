<?php
include 'koneksi.php';
$pesan_sukses = ''; $pesan_error = '';
$bulan_terpilih = isset($_GET['bulan']) ? (int)$_GET['bulan'] : date('m');
$tahun_terpilih = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');
$data_gaji_provisional = []; $data_gaji_terkunci = [];
$penggajian_id = null; $status_gaji = "Belum Dibuat";

$sql_check = "SELECT id, status FROM penggajian WHERE bulan = ? AND tahun = ?";
$stmt_check = $koneksi->prepare($sql_check);
$stmt_check->bind_param("ii", $bulan_terpilih, $tahun_terpilih);
$stmt_check->execute();
$result_check = $stmt_check->get_result();
if ($result_check->num_rows > 0) {
    $master_gaji = $result_check->fetch_assoc();
    $penggajian_id = $master_gaji['id'];
    $status_gaji = $master_gaji['status'];
}
$stmt_check->close();

if (isset($_POST['kunci_dan_simpan'])) {
    $koneksi->begin_transaction();
    try {
        $sql_master = "UPDATE penggajian SET status = 'Terkunci', total_gaji_dibayar = ? WHERE id = ?";
        $stmt_master = $koneksi->prepare($sql_master);
        $total_gaji_periode = 0;
        $sql_detail = "UPDATE penggajian_detail SET potongan_kasbon = ?, keterangan_kasbon = ?, total_gaji_bersih = ? WHERE id = ?";
        $stmt_detail = $koneksi->prepare($sql_detail);
        
        foreach ($_POST['detail_id'] as $pegawai_id => $detail_id) {
            $potongan = (int)$_POST['kasbon'][$pegawai_id];
            $keterangan = $_POST['keterangan'][$pegawai_id];
            $gaji_kotor = (int)$_POST['gaji_kotor'][$pegawai_id];
            $gaji_bersih = $gaji_kotor - $potongan;
            $total_gaji_periode += $gaji_bersih;
            $stmt_detail->bind_param("isii", $potongan, $keterangan, $gaji_bersih, $detail_id);
            $stmt_detail->execute();
        }
        $stmt_master->bind_param("ii", $total_gaji_periode, $penggajian_id);
        $stmt_master->execute();

        // INTEGRASI KEUANGAN
        $tanggal_awal = "$tahun_terpilih-$bulan_terpilih-01";
        $tanggal_akhir = date("Y-m-t", strtotime($tanggal_awal));
        $res_cat = $koneksi->query("SELECT id FROM kategori_keuangan WHERE nama_kategori LIKE '%Gaji%' LIMIT 1");
        $cat_row = $res_cat->fetch_assoc();
        $kategori_gaji_id = $cat_row ? $cat_row['id'] : 1; 

        $sql_distribusi = "
            SELECT COALESCE(a.siklus_id, 0) as siklus_id, s.nama_siklus,
                SUM(
                    (CASE 
                        WHEN a.status = 'Hadir' AND TIME_TO_SEC(TIMEDIFF(a.jam_pulang, a.jam_masuk)) = (5*3600) THEN 1 
                        ELSE 0 
                    END * p.gaji_harian) + 
                    (CASE 
                        WHEN a.status = 'Hadir' AND TIME_TO_SEC(TIMEDIFF(a.jam_pulang, a.jam_masuk)) < (5*3600) 
                        THEN ( (TIME_TO_SEC(TIMEDIFF(a.jam_pulang, a.jam_masuk))/3600) + 1 ) * (p.gaji_harian/6)
                        ELSE 0 
                    END) +
                    (a.jam_lembur * p.gaji_lembur_per_jam)
                ) as total_biaya_project
            FROM absensi a
            JOIN pegawai p ON a.pegawai_id = p.id
            LEFT JOIN siklus_tanam s ON a.siklus_id = s.id
            WHERE a.tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
            GROUP BY a.siklus_id";
        
        $hasil_distribusi = $koneksi->query($sql_distribusi);
        $stmt_keuangan = $koneksi->prepare("INSERT INTO transaksi_keuangan (tanggal, kategori_id, siklus_id, deskripsi, jumlah, tipe) VALUES (?, ?, ?, ?, ?, 'Keluar')");
        $tgl_transaksi = date('Y-m-d');
        
        while($row = $hasil_distribusi->fetch_assoc()) {
            $siklus_db = ($row['siklus_id'] == 0) ? NULL : $row['siklus_id'];
            $nama_project = ($row['siklus_id'] == 0) ? "Umum/Kantor" : $row['nama_siklus'];
            $deskripsi = "Gaji $bulan_terpilih/$tahun_terpilih ($nama_project)";
            $jumlah = $row['total_biaya_project'];
            if($jumlah > 0) {
                $stmt_keuangan->bind_param("siisd", $tgl_transaksi, $kategori_gaji_id, $siklus_db, $deskripsi, $jumlah);
                $stmt_keuangan->execute();
            }
        }
        
        $koneksi->commit();
        $pesan_sukses = "Gaji dikunci & Biaya tercatat di Keuangan.";
        $status_gaji = "Terkunci";
    } catch (Exception $e) {
        $koneksi->rollback();
        $pesan_error = "Error: " . $e->getMessage();
    }
} elseif (isset($_POST['generate_gaji']) && $status_gaji == "Belum Dibuat") {
    $tanggal_awal = "$tahun_terpilih-$bulan_terpilih-01";
    $tanggal_akhir = date("Y-m-t", strtotime($tanggal_awal));
    $jam_kerja_std = 5 * 3600;
    
    $sql_calc = "SELECT p.id as pegawai_id, p.nama, p.gaji_harian, p.gaji_lembur_per_jam,
                    SUM(CASE WHEN a.status = 'Hadir' AND TIME_TO_SEC(TIMEDIFF(a.jam_pulang, a.jam_masuk)) = $jam_kerja_std THEN 1 ELSE 0 END) as total_hari_penuh,
                    SUM(CASE WHEN a.status = 'Hadir' AND TIME_TO_SEC(TIMEDIFF(a.jam_pulang, a.jam_masuk)) < $jam_kerja_std THEN 1 ELSE 0 END) as total_hari_paruh_count,
                    SUM(CASE WHEN a.status = 'Hadir' AND TIME_TO_SEC(TIMEDIFF(a.jam_pulang, a.jam_masuk)) < $jam_kerja_std THEN TIME_TO_SEC(TIMEDIFF(a.jam_pulang, a.jam_masuk)) / 3600 ELSE 0 END) as total_jam_paruh_aktual,
                    SUM(a.jam_lembur) AS total_jam_lembur
                 FROM pegawai p LEFT JOIN absensi a ON p.id = a.pegawai_id AND a.tanggal BETWEEN ? AND ?
                 GROUP BY p.id, p.nama, p.gaji_harian, p.gaji_lembur_per_jam";
    $stmt_calc = $koneksi->prepare($sql_calc);
    $stmt_calc->bind_param("ss", $tanggal_awal, $tanggal_akhir);
    $stmt_calc->execute();
    $result_calc = $stmt_calc->get_result();

    $koneksi->begin_transaction();
    try {
        $koneksi->query("INSERT INTO penggajian (bulan, tahun, status) VALUES ($bulan_terpilih, $tahun_terpilih, 'Provisional')");
        $penggajian_id = $koneksi->insert_id;
        $stmt_detail = $koneksi->prepare("INSERT INTO penggajian_detail (penggajian_id, pegawai_id, nama_pegawai_saat_itu, gaji_harian_saat_itu, gaji_lembur_saat_itu, total_hari_penuh, total_jam_paruh, total_jam_lembur, subtotal_gaji_harian, subtotal_gaji_paruh, subtotal_gaji_lembur, total_gaji_bersih) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        while ($p = $result_calc->fetch_assoc()) {
            $gaji_harian = $p['gaji_harian'];
            $rate_lembur = $p['gaji_lembur_per_jam'];
            $rate_paruh = $gaji_harian / 6; // ATURAN BARU: Gaji Harian / 6
            
            $hari_penuh = (int)$p['total_hari_penuh'];
            $jam_lembur = (float)$p['total_jam_lembur'];
            $jam_paruh_dibayar = (float)$p['total_jam_paruh_aktual'] + (int)$p['total_hari_paruh_count']; // ATURAN BARU: Actual + 1 jam

            $sub_harian = $hari_penuh * $gaji_harian;
            $sub_paruh = round($jam_paruh_dibayar * $rate_paruh);
            $sub_lembur = round($jam_lembur * $rate_lembur);
            $total_kotor = $sub_harian + $sub_paruh + $sub_lembur;

            $stmt_detail->bind_param("iisiiiddiiii", $penggajian_id, $p['pegawai_id'], $p['nama'], $gaji_harian, $rate_lembur, $hari_penuh, $jam_paruh_dibayar, $jam_lembur, $sub_harian, $sub_paruh, $sub_lembur, $total_kotor);
            $stmt_detail->execute();
        }
        $koneksi->commit();
        $pesan_sukses = "Gaji provisional berhasil dibuat.";
        $status_gaji = "Provisional";
    } catch (Exception $e) {
        $koneksi->rollback();
        $pesan_error = "Error: " . $e->getMessage();
    }
}

if ($status_gaji != "Belum Dibuat") {
    $res = $koneksi->query("SELECT * FROM penggajian_detail WHERE penggajian_id = $penggajian_id ORDER BY nama_pegawai_saat_itu ASC");
    $data_gaji = $res->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Penggajian</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"> 
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <h1>Manajemen Penggajian</h1>
        <?php if($pesan_sukses) echo "<div class='alert alert-success'>$pesan_sukses</div>"; ?>
        <?php if($pesan_error) echo "<div class='alert alert-danger'>$pesan_error</div>"; ?>
        
        <div class="card card-body mb-4">
            <form method="GET" class="row g-3">
                <div class="col-md-5">
                    <select name="bulan" class="form-select">
                        <?php for($i=1;$i<=12;$i++) echo "<option value='$i' ".($i==$bulan_terpilih?'selected':'').">".date('F', mktime(0,0,0,$i,10))."</option>"; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <select name="tahun" class="form-select">
                        <?php for($i=date('Y');$i>=2020;$i--) echo "<option value='$i' ".($i==$tahun_terpilih?'selected':'').">$i</option>"; ?>
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-secondary w-100">Tampilkan</button></div>
            </form>
        </div>

        <?php if ($status_gaji == "Belum Dibuat"): ?>
            <div class="alert alert-info text-center">
                <form method="POST"><button name="generate_gaji" class="btn btn-primary btn-lg">Generate Gaji Periode Ini</button></form>
            </div>
        <?php elseif ($status_gaji == "Provisional"): ?>
            <div class="card">
                <div class="card-header bg-warning">Mode Provisional (Input Kasbon)</div>
                <div class="card-body">
                    <form method="POST">
                        <table class="table table-bordered">
                            <thead><tr><th>Nama</th><th>Total Kotor</th><th>Kasbon</th><th>Ket</th></tr></thead>
                            <tbody>
                                <?php foreach ($data_gaji as $d): 
                                    $kotor = $d['subtotal_gaji_harian']+$d['subtotal_gaji_paruh']+$d['subtotal_gaji_lembur']; ?>
                                    <tr>
                                        <td><?= $d['nama_pegawai_saat_itu'] ?></td>
                                        <td>Rp <?= number_format($kotor) ?></td>
                                        <td><input type="number" name="kasbon[<?=$d['pegawai_id']?>]" class="form-control" value="0"></td>
                                        <td><input type="text" name="keterangan[<?=$d['pegawai_id']?>]" class="form-control">
                                            <input type="hidden" name="detail_id[<?=$d['pegawai_id']?>]" value="<?=$d['id']?>">
                                            <input type="hidden" name="gaji_kotor[<?=$d['pegawai_id']?>]" value="<?=$kotor?>">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <div class="text-end"><button name="kunci_dan_simpan" class="btn btn-success">Kunci & Simpan</button></div>
                    </form>
                </div>
            </div>
        <?php else: ?>
             <div class="card">
                <div class="card-header bg-success text-white">Laporan Final (Terkunci)</div>
                <div class="card-body">
                    <table class="table table-bordered">
                        <thead><tr><th>Nama</th><th>Pendapatan</th><th>Kasbon</th><th>Bersih</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php foreach ($data_gaji as $d): 
                                $kotor = $d['subtotal_gaji_harian']+$d['subtotal_gaji_paruh']+$d['subtotal_gaji_lembur']; ?>
                                <tr>
                                    <td><?= $d['nama_pegawai_saat_itu'] ?></td>
                                    <td><?= number_format($kotor) ?></td>
                                    <td><?= number_format($d['potongan_kasbon']) ?></td>
                                    <th><?= number_format($d['total_gaji_bersih']) ?></th>
                                    <td><a href="slip_gaji.php?id=<?=$d['id']?>" target="_blank" class="btn btn-info btn-sm">Slip</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>