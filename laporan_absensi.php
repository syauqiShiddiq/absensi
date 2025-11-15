<?php
include 'koneksi.php';

// Default: bulan ini
$tanggal_awal_terpilih = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-m-01');
$tanggal_akhir_terpilih = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-t');

// --- LOGIKA BARU UNTUK MEMBUAT MATRIKS ---

// 1. Ambil semua pegawai
$sql_pegawai = "SELECT id, nama FROM pegawai ORDER BY nama ASC";
$result_pegawai = $koneksi->query($sql_pegawai);
$semua_pegawai = $result_pegawai->fetch_all(MYSQLI_ASSOC);

// 2. Ambil semua data absensi dalam rentang tanggal
$sql_absensi = "SELECT pegawai_id, tanggal, status 
                FROM absensi 
                WHERE tanggal BETWEEN ? AND ?";
$stmt_absensi = $koneksi->prepare($sql_absensi);
$stmt_absensi->bind_param("ss", $tanggal_awal_terpilih, $tanggal_akhir_terpilih);
$stmt_absensi->execute();
$result_absensi = $stmt_absensi->get_result();

// 3. Ubah data absensi menjadi array lookup yang efisien
// Format: $absensi_lookup[PEGAWAI_ID][TANGGAL] = STATUS
$absensi_lookup = [];
while ($row = $result_absensi->fetch_assoc()) {
    $absensi_lookup[$row['pegawai_id']][$row['tanggal']] = $row['status'];
}
$stmt_absensi->close();

// 4. Buat array berisi semua tanggal dalam rentang (untuk kolom header)
$date_range = [];
$current_date = new DateTime($tanggal_awal_terpilih);
$end_date = new DateTime($tanggal_akhir_terpilih);
$end_date->modify('+1 day'); // Tambah 1 hari agar inklusif

$interval = new DateInterval('P1D'); // Interval 1 hari
$period = new DatePeriod($current_date, $interval, $end_date);

foreach ($period as $date) {
    $date_range[] = $date->format('Y-m-d');
}
// --- AKHIR LOGIKA BARU ---

$koneksi->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Absensi Matriks</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Memastikan ikon pas di tengah sel */
        .table td, .table th {
            vertical-align: middle;
            text-align: center;
        }
        /* Mengunci kolom nama pegawai di kiri saat scroll horizontal */
        .table th:first-child,
        .table td:first-child {
            position: sticky;
            left: 0;
            background-color: white; /* Ganti jika tabel Anda bergaris */
            z-index: 1;
        }
    </style>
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
                    <li class="nav-item"><a class="nav-link" href="penggajian.php">Penggajian</a></li>
                    <li class="nav-item"><a class="nav-link fw-bold active" href="laporan_absensi.php">Laporan Absensi</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h1>Laporan Absensi (Format Matriks)</h1>
        
        <div class="card card-body mb-4">
            <form action="laporan_absensi.php" method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="tgl_awal" class="form-label"><b>Dari Tanggal</b></label>
                    <input type="date" name="tgl_awal" id="tgl_awal" class="form-control" value="<?php echo $tanggal_awal_terpilih; ?>">
                </div>
                <div class="col-md-5">
                    <label for="tgl_akhir" class="form-label"><b>Sampai Tanggal</b></label>
                    <input type="date" name="tgl_akhir" id="tgl_akhir" class="form-control" value="<?php echo $tanggal_akhir_terpilih; ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Tampilkan</button>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-dark">
                    <tr>
                        <th style="min-width: 200px;">Nama Pegawai</th>
                        
                        <?php foreach ($date_range as $tanggal): ?>
                            <th><?php echo date('d M', strtotime($tanggal)); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($semua_pegawai as $pegawai): ?>
                        <tr>
                            <td class="text-start"><?php echo htmlspecialchars($pegawai['nama']); ?></td>

                            <?php foreach ($date_range as $tanggal): ?>
                                <?php
                                // Cek status dari array lookup
                                $status = $absensi_lookup[$pegawai['id']][$tanggal] ?? null;
                                ?>
                                
                                <td>
                                    <?php if ($status == 'Hadir'): ?>
                                        <i class="bi bi-check-circle-fill text-success" title="Hadir"></i>
                                    <?php elseif ($status == 'Tidak Hadir'): ?>
                                        <i class="bi bi-x-circle-fill text-danger" title="Tidak Hadir"></i>
                                    <?php else: ?>
                                        <span class="text-muted">-</span> <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>