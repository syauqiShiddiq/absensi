<?php
// 1. Masukkan file koneksi
include 'koneksi.php';

// --- Inisialisasi Variabel Dasbor ---
$total_pegawai = 0;
$total_gaji_lalu = 0;
$persentase_hadir = 0;
$status_gaji_bulan_ini = "Belum Dibuat";
$kehadiran_hari_ini = [
    'Hadir' => 0,
    'Izin' => 0,
    'Sakit' => 0,
    'Alpa' => 0
];

// Tentukan tanggal hari ini dan bulan ini
$hari_ini = date('Y-m-d');
$bulan_ini = date('m');
$tahun_ini = date('Y');

// Tentukan bulan lalu
$bulan_lalu = date('m', strtotime('-1 month'));
$tahun_lalu = date('Y', strtotime('-1 month'));


// --- Kueri 1: Total Pegawai Aktif ---
$sql_pegawai = "SELECT COUNT(id) as total FROM pegawai";
$result_pegawai = $koneksi->query($sql_pegawai);
if ($result_pegawai) {
    $total_pegawai = $result_pegawai->fetch_assoc()['total'];
}

// --- Kueri 2: Total Gaji Bulan Lalu ---
$sql_gaji_lalu = "SELECT total_gaji_dibayar FROM penggajian WHERE bulan = ? AND tahun = ?";
$stmt_gaji_lalu = $koneksi->prepare($sql_gaji_lalu);
$stmt_gaji_lalu->bind_param("ii", $bulan_lalu, $tahun_lalu);
$stmt_gaji_lalu->execute();
$result_gaji_lalu = $stmt_gaji_lalu->get_result();
if ($result_gaji_lalu->num_rows > 0) {
    $total_gaji_lalu = $result_gaji_lalu->fetch_assoc()['total_gaji_dibayar'];
}
$stmt_gaji_lalu->close();

// --- Kueri 3: Persentase Kehadiran Rata-rata (Bulan Ini) ---
$sql_persen = "SELECT 
                 COUNT(CASE WHEN status = 'Hadir' THEN 1 END) as total_hadir,
                 COUNT(id) as total_entri
               FROM absensi 
               WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ?";
$stmt_persen = $koneksi->prepare($sql_persen);
$stmt_persen->bind_param("ii", $bulan_ini, $tahun_ini);
$stmt_persen->execute();
$result_persen = $stmt_persen->get_result();
$data_persen = $result_persen->fetch_assoc();

if ($data_persen['total_entri'] > 0) {
    // Hitung persentase (Hadir / Total Entri)
    $persentase_hadir = ($data_persen['total_hadir'] / $data_persen['total_entri']) * 100;
}
$stmt_persen->close();

// --- Kueri 4: Kehadiran Hari Ini ---
$sql_hari_ini = "SELECT status, COUNT(id) as total FROM absensi WHERE tanggal = ? GROUP BY status";
$stmt_hari_ini = $koneksi->prepare($sql_hari_ini);
$stmt_hari_ini->bind_param("s", $hari_ini);
$stmt_hari_ini->execute();
$result_hari_ini = $stmt_hari_ini->get_result();
while ($row = $result_hari_ini->fetch_assoc()) {
    $kehadiran_hari_ini[$row['status']] = $row['total'];
}
$stmt_hari_ini->close();

// --- Kueri 5: Pengingat (Status Gaji Bulan Ini) ---
$sql_cek_gaji = "SELECT id FROM penggajian WHERE bulan = ? AND tahun = ?";
$stmt_cek_gaji = $koneksi->prepare($sql_cek_gaji);
$stmt_cek_gaji->bind_param("ii", $bulan_ini, $tahun_ini);
$stmt_cek_gaji->execute();
$result_cek_gaji = $stmt_cek_gaji->get_result();
if ($result_cek_gaji->num_rows > 0) {
    $status_gaji_bulan_ini = "Sudah Dibuat & Terkunci";
}
$stmt_cek_gaji->close();

?>

<!DOCTYPE html>
<html lang="id"> <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SiManGa - Sistem Informasi Manajemen Pegawai</title>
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
                    <li class="nav-item"><a class="nav-link fw-bold active" href="index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="kepegawaian.php">Kepegawaian</a></li>
                    <li class="nav-item"><a class="nav-link" href="absensi.php">Absensi</a></li>
                    <li class="nav-item"><a class="nav-link" href="penggajian.php">Penggajian</a></li>
                    <li class="nav-item"><a class="nav-link" href="laporan_absensi.php">Laporan Absensi</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
    
        <div class="row row-cols-1 row-cols-md-3 g-4">
            
            <div class="col">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title">Total Pegawai Aktif</h5>
                        <p class="card-text fs-4 fw-bold"><?php echo $total_pegawai; ?> Pegawai</p>
                    </div>
                </div>
            </div>
            
            <div class="col">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title">Total Gaji Bulan Lalu</h5>
                        <p class="card-text fs-4 fw-bold">Rp <?php echo number_format($total_gaji_lalu); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="col">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title">Kehadiran Rata-rata (Bulan Ini)</h5>
                        <p class="card-text fs-4 fw-bold"><?php echo number_format($persentase_hadir, 1); ?>%</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row row-cols-1 row-cols-md-2 g-4 mt-4">
            
            <div class="col"> 
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title">Kehadiran Hari Ini (<?php echo date('d M Y'); ?>)</h5>
                        <p class="card-text">Hadir: <?php echo $kehadiran_hari_ini['Hadir']; ?></p>
                        <p class="card-text">Izin: <?php echo $kehadiran_hari_ini['Izin']; ?></p>
                        <p class="card-text">Sakit: <?php echo $kehadiran_hari_ini['Sakit']; ?></p>
                        <p class="card-text">Alpa: <?php echo $kehadiran_hari_ini['Alpa']; ?></p>
                        <a href="absensi.php" class="btn btn-sm btn-outline-primary mt-2">Kelola Absensi</a>
                    </div>
                </div>
            </div>
            
            <div class="col"> 
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title">Pengingat</h5>
                        <p class="card-text">Status Gaji Bulan Ini (<?php echo date('F Y'); ?>):</p>
                        <p class="card-text fs-5 fw-bold">
                            <?php if ($status_gaji_bulan_ini == "Belum Dibuat"): ?>
                                <span class="badge bg-warning text-dark"><?php echo $status_gaji_bulan_ini; ?></span>
                            <?php else: ?>
                                <span class="badge bg-success"><?php echo $status_gaji_bulan_ini; ?></span>
                            <?php endif; ?>
                        </p>
                        <a href="penggajian.php" class="btn btn-sm btn-outline-primary mt-2">Kelola Gaji</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
// Tutup koneksi
$koneksi->close();
?>