<?php
// --- TAMBAHAN DEBUGGING ---
error_reporting(E_ALL);
ini_set('display_errors', 1);
// ---------------------------

include 'koneksi.php';
$pesan_sukses = '';
$pesan_error = '';

$bulan_terpilih = isset($_GET['bulan']) ? (int)$_GET['bulan'] : date('m');
$tahun_terpilih = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');

$data_gaji_provisional = [];
$data_gaji_terkunci = [];
$penggajian_id = null;
$status_gaji = "Belum Dibuat";

// --- Cek Status Gaji (Apakah sudah dikunci?) ---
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

// --- LOGIKA UTAMA ---

if (isset($_POST['kunci_dan_simpan'])) {
    // --- AKSI 2: KUNCI & SIMPAN GAJI (FINAL) ---
    // (Logika ini TIDAK BERUBAH)
    $koneksi->begin_transaction();
    try {
        $sql_master = "UPDATE penggajian SET status = 'Terkunci', total_gaji_dibayar = ? WHERE id = ?";
        $stmt_master = $koneksi->prepare($sql_master);
        $total_gaji_periode = 0;
        $sql_detail = "UPDATE penggajian_detail SET 
                        potongan_kasbon = ?, 
                        keterangan_kasbon = ?, 
                        total_gaji_bersih = ? 
                       WHERE id = ?";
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
        $koneksi->commit();
        $pesan_sukses = "Gaji periode ini berhasil dikunci.";
        $status_gaji = "Terkunci";
    } catch (Exception $e) {
        $koneksi->rollback();
        $pesan_error = "Error saat mengunci gaji: " . $e->getMessage();
    }

} else if (isset($_POST['generate_gaji']) && $status_gaji == "Belum Dibuat") {
    // --- AKSI 1: GENERATE DATA PROVISIONAL ---
    $tanggal_awal = "$tahun_terpilih-$bulan_terpilih-01";
    $tanggal_akhir = date("Y-m-t", strtotime($tanggal_awal));
    $jam_kerja_standar_detik = 5 * 3600; // 5 jam
    
    // --- PERUBAHAN KUERI SQL ---
    // Kita tambahkan total_hari_paruh_count
    $sql_calc = "SELECT
                    p.id as pegawai_id, p.nama, p.gaji_harian, p.gaji_lembur_per_jam,
                    
                    SUM(CASE WHEN a.status = 'Hadir' AND TIME_TO_SEC(TIMEDIFF(a.jam_pulang, a.jam_masuk)) = $jam_kerja_standar_detik THEN 1 ELSE 0 END) as total_hari_penuh,
                    
                    -- Hitung JUMLAH HARI dia kerja paruh waktu
                    SUM(CASE WHEN a.status = 'Hadir' AND TIME_TO_SEC(TIMEDIFF(a.jam_pulang, a.jam_masuk)) < $jam_kerja_standar_detik THEN 1 ELSE 0 END) as total_hari_paruh_count,
                    
                    -- Hitung TOTAL JAM AKTUAL dia kerja paruh waktu
                    SUM(CASE WHEN a.status = 'Hadir' AND TIME_TO_SEC(TIMEDIFF(a.jam_pulang, a.jam_masuk)) < $jam_kerja_standar_detik THEN TIME_TO_SEC(TIMEDIFF(a.jam_pulang, a.jam_masuk)) / 3600 ELSE 0 END) as total_jam_paruh_aktual,
                    
                    SUM(a.jam_lembur) AS total_jam_lembur
                 FROM pegawai p
                 LEFT JOIN absensi a ON p.id = a.pegawai_id AND a.tanggal BETWEEN ? AND ?
                 GROUP BY p.id, p.nama, p.gaji_harian, p.gaji_lembur_per_jam"; // Tambahkan p.gaji_lembur_per_jam
                    
    $stmt_calc = $koneksi->prepare($sql_calc);
    $stmt_calc->bind_param("ss", $tanggal_awal, $tanggal_akhir);
    $stmt_calc->execute();
    $result_calc = $stmt_calc->get_result();

    $koneksi->begin_transaction();
    try {
        $sql_master = "INSERT INTO penggajian (bulan, tahun, status) VALUES (?, ?, 'Provisional')";
        $stmt_master = $koneksi->prepare($sql_master);
        $stmt_master->bind_param("ii", $bulan_terpilih, $tahun_terpilih);
        $stmt_master->execute();
        $penggajian_id = $koneksi->insert_id;
        $stmt_master->close();

        $sql_detail = "INSERT INTO penggajian_detail 
                       (penggajian_id, pegawai_id, nama_pegawai_saat_itu, gaji_harian_saat_itu, gaji_lembur_saat_itu, 
                        total_hari_penuh, total_jam_paruh, total_jam_lembur, 
                        subtotal_gaji_harian, subtotal_gaji_paruh, subtotal_gaji_lembur, 
                        total_gaji_bersih)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_detail = $koneksi->prepare($sql_detail);
        
        while ($p = $result_calc->fetch_assoc()) {
            
            // --- PERUBAHAN LOGIKA KALKULASI ---
            
            // 1. Tentukan Rate Gaji
            $gaji_harian_pegawai = $p['gaji_harian'];
            $rate_lembur = $p['gaji_lembur_per_jam']; // Rate lembur dari DB (Gaji Harian / 5)
            $rate_paruh = $gaji_harian_pegawai / 6;  // Rate paruh baru (Gaji Harian / 6)

            // 2. Ambil Data Kalkulasi
            $hari_penuh = (int)$p['total_hari_penuh'];
            $jam_lembur_manual = (float)$p['total_jam_lembur'];
            $hari_paruh_count = (int)$p['total_hari_paruh_count'];     // Baru
            $jam_paruh_aktual = (float)$p['total_jam_paruh_aktual']; // Baru

            // 3. Terapkan Aturan "+1 jam" untuk kerja paruh waktu
            // Jam paruh yang dibayar = (Total jam aktual) + (1 jam * jumlah hari dia kerja paruh)
            $jam_paruh_dibayar = $jam_paruh_aktual + $hari_paruh_count;
            
            // --- AKHIR PERUBAHAN LOGIKA ---

            // 4. Hitung Subtotal
            $sub_harian = $hari_penuh * $gaji_harian_pegawai;
            $sub_paruh = $jam_paruh_dibayar * $rate_paruh; // Gunakan rate dan jam baru
            $sub_lembur = $jam_lembur_manual * $rate_lembur;

            // 5. Pembulatan & Persiapan DB
            $sub_paruh_bulat = round($sub_paruh);
            $sub_lembur_bulat = round($sub_lembur);
            $total_kotor = $sub_harian + $sub_paruh_bulat + $sub_lembur_bulat; 
            
            // 6. Bind Param (Sudah benar dari perbaikan sebelumnya)
            $stmt_detail->bind_param("iisiiiddiiii",
                $penggajian_id, $p['pegawai_id'], $p['nama'], 
                $gaji_harian_pegawai, // gaji_harian_saat_itu
                $rate_lembur,         // gaji_lembur_saat_itu (rate lembur)
                
                $hari_penuh,          // total_hari_penuh (int)
                $jam_paruh_dibayar,   // total_jam_paruh (double) <-- Simpan jam yg sudah ditambah
                $jam_lembur_manual,   // total_jam_lembur (double)
                
                $sub_harian,          // subtotal_gaji_harian (int)
                $sub_paruh_bulat,     // subtotal_gaji_paruh (int)
                $sub_lembur_bulat,    // subtotal_gaji_lembur (int)
                $total_kotor          // total_gaji_bersih (int)
            );
            $stmt_detail->execute();
        }
        $stmt_detail->close();
        $koneksi->commit();
        $pesan_sukses = "Data gaji provisional berhasil dibuat. Silakan input kasbon jika ada.";
        $status_gaji = "Provisional";
        
    } catch (Exception $e) {
        $koneksi->rollback();
        if ($koneksi->errno == 1062) {
            $pesan_error = "Error: Penggajian untuk periode ini SUDAH PERNAH dibuat.";
        } else {
            $pesan_error = "Error: " . $e->getMessage();
        }
    }
}

// --- LOGIKA TAMPILKAN (READ) ---
if ($status_gaji == "Provisional" || $status_gaji == "Terkunci") {
    $sql_get = "SELECT * FROM penggajian_detail WHERE penggajian_id = ? ORDER BY nama_pegawai_saat_itu ASC";
    $stmt_get = $koneksi->prepare($sql_get);
    $stmt_get->bind_param("i", $penggajian_id);
    $stmt_get->execute();
    $result_get = $stmt_get->get_result();
    if ($status_gaji == "Provisional") {
        $data_gaji_provisional = $result_get->fetch_all(MYSQLI_ASSOC);
    } else {
        $data_gaji_terkunci = $result_get->fetch_all(MYSQLI_ASSOC);
    }
    $stmt_get->close();
}

// Ambil pesan dari URL
if (isset($_GET['pesan_sukses'])) $pesan_sukses = htmlspecialchars($_GET['pesan_sukses']);
if (isset($_GET['pesan_error'])) $pesan_error = htmlspecialchars($_GET['pesan_error']);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Penggajian</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"> 
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand" href="index.php"><b>SiManGa</b></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown" aria-controls="navbarNavDropdown" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNavDropdown">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="kepegawaian.php">Kepegawaian</a></li>
                    <li class="nav-item"><a class="nav-link" href="absensi.php">Absensi</a></li>
                    <li class="nav-item"><a class="nav-link fw-bold active" href="penggajian.php">Penggajian</a></li>
                    <li class="nav-item"><a class="nav-link" href="laporan_absensi.php">Laporan Absensi</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h1>Manajemen Penggajian</h1>

        <?php if (!empty($pesan_sukses)) : ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $pesan_sukses; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($pesan_error)) : ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $pesan_error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card card-body mb-4">
            <form action="penggajian.php" method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="bulan" class="form-label"><b>Pilih Bulan</b></label>
                    <select name="bulan" id="bulan" class="form-select">
                        <?php for ($i = 1; $i <= 12; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo ($i == $bulan_terpilih) ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $i, 10)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label for="tahun" class="form-label"><b>Pilih Tahun</b></label>
                    <select name="tahun" id="tahun" class="form-select">
                        <?php for ($i = date('Y'); $i >= date('Y') - 5; $i--): ?>
                            <option value="<?php echo $i; ?>" <?php echo ($i == $tahun_terpilih) ? 'selected' : ''; ?>>
                                <?php echo $i; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Tampilkan</button>
                </div>
            </form>
        </div>

        <?php if ($status_gaji == "Terkunci"): ?>
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h3 class="mb-0">Laporan Gaji Periode: <?php echo date('F', mktime(0, 0, 0, $bulan_terpilih, 10)) . " " . $tahun_terpilih; ?></h3>
                    <p class="mb-0">Status: <strong>Terkunci (Final)</strong></p>
                </div>
                <div class="card-body">
                    <table class="table table-bordered table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Nama Pegawai</th>
                                <th>Gaji (Hari Penuh + Paruh + Lembur)</th>
                                <th>Potongan Kasbon</th>
                                <th>Total Gaji Bersih</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $total_final = 0; ?>
                            <?php foreach ($data_gaji_terkunci as $detail): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($detail['nama_pegawai_saat_itu']); ?></td>
                                    <td><?php echo number_format($detail['subtotal_gaji_harian'] + $detail['subtotal_gaji_paruh'] + $detail['subtotal_gaji_lembur']); ?></td>
                                    <td><?php echo number_format($detail['potongan_kasbon']); ?> (<?php echo htmlspecialchars($detail['keterangan_kasbon']); ?>)</td>
                                    <td><strong><?php echo number_format($detail['total_gaji_bersih']); ?></strong></td>
                                    <td>
                                        <a href="slip_gaji.php?id=<?php echo $detail['id']; ?>" class="btn btn-sm btn-info" target="_blank">Print Slip</a>
                                    </td>
                                </tr>
                                <?php $total_final += $detail['total_gaji_bersih']; ?>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="3" class="text-end"><strong>TOTAL KESELURUHAN DIBAYAR:</strong></td>
                                <td colspan="2"><strong>Rp <?php echo number_format($total_final); ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

        <?php elseif ($status_gaji == "Provisional"): ?>
            <div class="card">
                <div class="card-header bg-warning">
                    <h3 class="mb-0">Proses Gaji: <?php echo date('F', mktime(0, 0, 0, $bulan_terpilih, 10)) . " " . $tahun_terpilih; ?></h3>
                    <p class="mb-0">Status: <strong>Provisional (Silakan Input Kasbon)</strong></p>
                </div>
                <div class="card-body">
                    <form action="penggajian.php?bulan=<?php echo $bulan_terpilih; ?>&tahun=<?php echo $tahun_terpilih; ?>" method="POST">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Nama Pegawai</th>
                                    <th>Total Gaji Kotor</th>
                                    <th>Potongan Kasbon (Rp)</th>
                                    <th>Keterangan Kasbon</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($data_gaji_provisional as $detail): ?>
                                    <?php $gaji_kotor = $detail['subtotal_gaji_harian'] + $detail['subtotal_gaji_paruh'] + $detail['subtotal_gaji_lembur']; ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($detail['nama_pegawai_saat_itu']); ?></td>
                                        <td>Rp <?php echo number_format($gaji_kotor); ?></td>
                                        <td>
                                            <input type="number" name="kasbon[<?php echo $detail['pegawai_id']; ?>]" class="form-control" value="0">
                                        </td>
                                        <td>
                                            <input type="text" name="keterangan[<?php echo $detail['pegawai_id']; ?>]" class="form-control" placeholder="Cth: Bayar kasbon tgl 5">
                                        </td>
                                        <input type="hidden" name="detail_id[<?php echo $detail['pegawai_id']; ?>]" value="<?php echo $detail['id']; ?>">
                                        <input type="hidden" name="gaji_kotor[<?php echo $detail['pegawai_id']; ?>]" value="<?php echo $gaji_kotor; ?>">
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <div class="text-end">
                            <button type="submit" name="kunci_dan_simpan" class="btn btn-success btn-lg" onclick="return confirm('Anda yakin ingin MENGUNCI gaji ini? Data tidak dapat diubah lagi.')">
                                Kunci & Simpan Gaji
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        <?php else: // --- JIKA BELUM DIBUAT --- ?>
            <div class="alert alert-info text-center">
                <h4>Data Gaji Belum Dibuat</h4>
                <p>Belum ada data penggajian yang tersimpan untuk periode 
                   <strong><?php echo date('F', mktime(0, 0, 0, $bulan_terpilih, 10)) . " " . $tahun_terpilih; ?></strong>.
                </p>
                <form action="penggajian.php?bulan=<?php echo $bulan_terpilih; ?>&tahun=<?php echo $tahun_terpilih; ?>" method="POST">
                    <button type="submit" name="generate_gaji" class="btn btn-primary btn-lg">
                        Generate Gaji Periode Ini
                    </button>
                </form>
            </div>
        <?php endif; ?>

    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php 
if (isset($koneksi)) {
    $koneksi->close();
}
?>