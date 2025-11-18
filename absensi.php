<?php
include 'koneksi.php';
$pesan_sukses = '';
$pesan_error = '';

$tanggal_terpilih = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['simpan_absensi'])) {
    $tanggal_input = $_POST['tanggal_absensi'];
    
    $sql_upsert = "INSERT INTO absensi (pegawai_id, siklus_id, tanggal, status, jam_masuk, jam_pulang, jam_lembur) 
                   VALUES (?, ?, ?, ?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE 
                   siklus_id = VALUES(siklus_id),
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
            $siklus_id = !empty($_POST['siklus_id'][$pegawai_id]) ? $_POST['siklus_id'][$pegawai_id] : NULL;
            
            $stmt_upsert->bind_param("iissssd", $pegawai_id, $siklus_id, $tanggal_input, $status, $jam_masuk, $jam_pulang, $jam_lembur);
            if ($stmt_upsert->execute()) {
                $sukses_count++;
            }
        }
        $pesan_sukses = "Berhasil menyimpan data absensi untuk $sukses_count pegawai.";
    }
    $stmt_upsert->close();
    $tanggal_terpilih = $tanggal_input;
}

$sql_pegawai = "SELECT id, nama FROM pegawai ORDER BY nama ASC";
$result_pegawai = $koneksi->query($sql_pegawai);
$semua_pegawai = $result_pegawai->fetch_all(MYSQLI_ASSOC);

$sql_siklus = "SELECT id, nama_siklus FROM siklus_tanam WHERE status = 'Aktif' ORDER BY nama_siklus ASC";
$result_siklus = $koneksi->query($sql_siklus);
$daftar_siklus = $result_siklus->fetch_all(MYSQLI_ASSOC);

$sql_absensi_existing = "SELECT pegawai_id, siklus_id, status, jam_masuk, jam_pulang, jam_lembur FROM absensi WHERE tanggal = ?";
$stmt_absensi = $koneksi->prepare($sql_absensi_existing);
$stmt_absensi->bind_param("s", $tanggal_terpilih);
$stmt_absensi->execute();
$result_absensi = $stmt_absensi->get_result();

$absensi_existing = [];
while ($row = $result_absensi->fetch_assoc()) {
    $absensi_existing[$row['pegawai_id']] = $row;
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
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <h1>Manajemen Absensi</h1>
        <?php if (!empty($pesan_sukses)) : ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $pesan_sukses; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form action="absensi.php" method="POST" class="card card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label"><b>Pilih Tanggal:</b></label>
                    <input type="date" class="form-control" name="tanggal_absensi" value="<?php echo $tanggal_terpilih; ?>" onchange="window.location.href='absensi.php?tanggal='+this.value">
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Nama Pegawai</th>
                            <th>Lahan / Project</th>
                            <th>Status</th>
                            <th>Masuk</th>
                            <th>Pulang</th>
                            <th>Lembur (Jam)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($semua_pegawai as $pegawai) : ?>
                            <?php
                                $id = $pegawai['id'];
                                $status_db = 'Tidak Hadir'; $masuk_db = '07:00'; $pulang_db = '12:00'; 
                                $lembur_db = 0.0; $siklus_db = '';
                                if (isset($absensi_existing[$id])) {
                                    $d = $absensi_existing[$id];
                                    $status_db = $d['status'];
                                    $masuk_db = $d['jam_masuk'] ? date('H:i', strtotime($d['jam_masuk'])) : '07:00';
                                    $pulang_db = $d['jam_pulang'] ? date('H:i', strtotime($d['jam_pulang'])) : '12:00';
                                    $lembur_db = $d['jam_lembur'];
                                    $siklus_db = $d['siklus_id'];
                                }
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($pegawai['nama']); ?></td>
                                <td>
                                    <select class="form-select form-select-sm" name="siklus_id[<?php echo $id; ?>]">
                                        <option value="">-- Umum / Kantor --</option>
                                        <?php foreach ($daftar_siklus as $siklus): ?>
                                            <option value="<?php echo $siklus['id']; ?>" <?php echo ($siklus_db == $siklus['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($siklus['nama_siklus']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="status[<?php echo $id; ?>]" value="Hadir" <?php echo ($status_db == 'Hadir') ? 'checked' : ''; ?>> Hadir
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="status[<?php echo $id; ?>]" value="Tidak Hadir" <?php echo ($status_db == 'Tidak Hadir') ? 'checked' : ''; ?>> Tdk Hadir
                                    </div>
                                </td>
                                <td><input type="time" class="form-control form-control-sm" name="jam_masuk[<?php echo $id; ?>]" value="<?php echo $masuk_db; ?>"></td>
                                <td><input type="time" class="form-control form-control-sm" name="jam_pulang[<?php echo $id; ?>]" value="<?php echo $pulang_db; ?>"></td>
                                <td><input type="number" class="form-control form-control-sm" name="jam_lembur[<?php echo $id; ?>]" value="<?php echo $lembur_db; ?>" min="0" step="0.1"></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="text-end mt-3">
                <button type="submit" name="simpan_absensi" class="btn btn-primary">Simpan Absensi</button>
            </div>
        </form>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $koneksi->close(); ?>