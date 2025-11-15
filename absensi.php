<?php
include 'koneksi.php';
$pesan_sukses = '';
$pesan_error = '';
$pesan_info = ''; // Variabel baru untuk pesan info

$tanggal_terpilih = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

// --- LOGIKA UNTUK MENYIMPAN/UPDATE ABSENSI (UPSERT) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['simpan_absensi'])) {
    
    $tanggal_input = $_POST['tanggal_absensi'];
    
    $sql_upsert = "INSERT INTO absensi (pegawai_id, tanggal, status, jam_masuk, jam_pulang, jam_lembur) 
                   VALUES (?, ?, ?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE 
                   status = VALUES(status), 
                   jam_masuk = VALUES(jam_masuk), 
                   jam_pulang = VALUES(jam_pulang),
                   jam_lembur = VALUES(jam_lembur)";
    
    $stmt_upsert = $koneksi->prepare($sql_upsert);
    
    $sukses_count = 0;
    
    if (isset($_POST['status'])) {
        foreach ($_POST['status'] as $pegawai_id => $status) {
            
            $jam_masuk = NULL;
            $jam_pulang = NULL;
            $jam_lembur = 0.0; 

            if ($status == 'Hadir') {
                $jam_masuk = !empty($_POST['jam_masuk'][$pegawai_id]) ? $_POST['jam_masuk'][$pegawai_id] : NULL;
                $jam_pulang = !empty($_POST['jam_pulang'][$pegawai_id]) ? $_POST['jam_pulang'][$pegawai_id] : NULL;
            }
            
            $jam_lembur = (float)$_POST['jam_lembur'][$pegawai_id];
            
            $stmt_upsert->bind_param("issssd", $pegawai_id, $tanggal_input, $status, $jam_masuk, $jam_pulang, $jam_lembur);
            
            if ($stmt_upsert->execute()) {
                $sukses_count++;
            }
        }
        // --- PERUBAHAN PESAN SUKSES ---
        $pesan_sukses = "Berhasil menyimpan/memperbarui $sukses_count data absensi.";
    } else {
        $pesan_error = "Tidak ada data pegawai untuk disimpan.";
    }
    
    $stmt_upsert->close();
    $tanggal_terpilih = $tanggal_input;
}

// --- LOGIKA UNTUK MENAMPILKAN FORM (READ) ---
$sql_pegawai = "SELECT id, nama FROM pegawai ORDER BY nama ASC";
$result_pegawai = $koneksi->query($sql_pegawai);
$semua_pegawai = $result_pegawai->fetch_all(MYSQLI_ASSOC);

$sql_absensi_existing = "SELECT pegawai_id, status, jam_masuk, jam_pulang, jam_lembur FROM absensi WHERE tanggal = ?";
$stmt_absensi = $koneksi->prepare($sql_absensi_existing);
$stmt_absensi->bind_param("s", $tanggal_terpilih);
$stmt_absensi->execute();
$result_absensi = $stmt_absensi->get_result();
$absensi_existing = [];
while ($row = $result_absensi->fetch_assoc()) {
    $absensi_existing[$row['pegawai_id']] = $row;
}

// --- PENAMBAHAN LOGIKA ALERT INFO ---
// Cek jika data sudah ada DAN ini bukan hasil dari POST (agar tidak tumpang tindih)
if (!empty($absensi_existing) && $_SERVER["REQUEST_METHOD"] != "POST") {
    $pesan_info = "Anda sedang melihat/mengedit data untuk tanggal " . date_format(date_create($tanggal_terpilih), 'd F Y') . " yang sudah pernah diisi.";
}
$stmt_absensi->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Absensi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"> 
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    </head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand" href="index.php"><b>SiManGa</b></a>
            <div class="collapse navbar-collapse" id="navbarNavDropdown">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="kepegawaian.php">Kepegawaian</a></li>
                    <li class="nav-item"><a class="nav-link fw-bold active" href="absensi.php">Absensi</a></li>
                    <li class="nav-item"><a class="nav-link" href="penggajian.php">Penggajian</a></li>
                    <li class="nav-item"><a class="nav-link" href="laporan_absensi.php">Laporan Absensi</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h1>Manajemen Absensi</h1>
        
        <?php if (!empty($pesan_sukses)) : ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>Absensi Selesai!</strong> <?php echo $pesan_sukses; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($pesan_error)) : ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Error!</strong> <?php echo $pesan_error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($pesan_info)) : ?>
            <div class="alert alert-info" role="alert">
                <?php echo $pesan_info; ?>
            </div>
        <?php endif; ?>
        <form action="absensi.php" method="POST" class="card card-body">
            <div class="row">
                <div class="col-md-6">
                    <label for="tanggal_absensi" class="form-label"><b>Pilih Tanggal Absensi:</b></label>
                    <input type="date" class="form-control" id="tanggal_absensi" name="tanggal_absensi" 
                           value="<?php echo $tanggal_terpilih; ?>" onchange="gantiTanggal(this.value)">
                </div>
            </div>

            <h3 class="mt-4">Daftar Pegawai</h3>
            <p>Input absensi untuk tanggal: <strong><?php echo date_format(date_create($tanggal_terpilih), 'd F Y'); ?></strong></p>
            
            <table class="table table-bordered align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Nama Pegawai</th>
                        <th>Status</th>
                        <th>Jam Masuk</th>
                        <th>Jam Pulang</th>
                        <th>Jam Lembur (Manual)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($semua_pegawai as $pegawai) : ?>
                        <?php
                            $id = $pegawai['id'];
                            $status_tersimpan = 'Tidak Hadir';
                            $jam_masuk_tersimpan = '07:00';
                            $jam_pulang_tersimpan = '12:00';
                            $jam_lembur_tersimpan = 0.0;
                            
                            if (isset($absensi_existing[$id])) {
                                $status_tersimpan = $absensi_existing[$id]['status'];
                                $jam_masuk_tersimpan = $absensi_existing[$id]['jam_masuk'] ? date('H:i', strtotime($absensi_existing[$id]['jam_masuk'])) : '07:00';
                                $jam_pulang_tersimpan = $absensi_existing[$id]['jam_pulang'] ? date('H:i', strtotime($absensi_existing[$id]['jam_pulang'])) : '12:00';
                                $jam_lembur_tersimpan = $absensi_existing[$id]['jam_lembur'];
                            }
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($pegawai['nama']); ?></td>
                            <td>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="status[<?php echo $id; ?>]" id="hadir_<?php echo $id; ?>" value="Hadir" <?php echo ($status_tersimpan == 'Hadir') ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="hadir_<?php echo $id; ?>">Hadir</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="status[<?php echo $id; ?>]" id="tidakhadir_<?php echo $id; ?>" value="Tidak Hadir" <?php echo ($status_tersimpan == 'Tidak Hadir') ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="tidakhadir_<?php echo $id; ?>">Tidak Hadir</label>
                                </div>
                            </td>
                            <td>
                                <input type="time" class="form-control" name="jam_masuk[<?php echo $id; ?>]" value="<?php echo $jam_masuk_tersimpan; ?>">
                            </td>
                            <td>
                                <input type="time" class="form-control" name="jam_pulang[<?php echo $id; ?>]" value="<?php echo $jam_pulang_tersimpan; ?>">
                            </td>
                            <td>
                                <input type="number" class="form-control" name="jam_lembur[<?php echo $id; ?>]" 
                                       value="<?php echo $jam_lembur_tersimpan; ?>" min="0" step="0.1" style="width: 100px;">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="text-end">
                <button type="submit" name="simpan_absensi" class="btn btn-primary btn-lg">
                    Simpan Absensi
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function gantiTanggal(tanggalBaru) {
            window.location.href = 'absensi.php?tanggal=' + tanggalBaru;
        }
    </script>
</body>
</html>
<?php $koneksi->close(); ?>