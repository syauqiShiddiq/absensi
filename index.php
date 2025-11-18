<?php
// 1. Masukkan file koneksi
include 'koneksi.php';

// --- Inisialisasi Variabel Dasbor ---
$total_pegawai = 0;
$total_gaji_lalu = 0;
$persentase_hadir = 0;
$status_gaji_bulan_ini = "Belum Dibuat";

// PERUBAHAN: Inisialisasi hanya untuk 'Hadir' dan 'Tidak Hadir'
$kehadiran_hari_ini = [
    'Hadir' => 0,
    'Tidak Hadir' => 0
];

// Variabel Waktu
$hari_ini = date('Y-m-d');
$bulan_ini = date('m');
$tahun_ini = date('Y');
$bulan_lalu = date('m', strtotime('-1 month'));
$tahun_lalu = date('Y', strtotime('-1 month'));

// --- Kueri 1: Total Pegawai Aktif ---
$sql_pegawai = "SELECT COUNT(id) as total FROM pegawai";
$result_pegawai = $koneksi->query($sql_pegawai);
if ($result_pegawai) $total_pegawai = $result_pegawai->fetch_assoc()['total'];

// --- Kueri 2: Total Gaji Bulan Lalu ---
$sql_gaji_lalu = "SELECT total_gaji_dibayar FROM penggajian WHERE bulan = ? AND tahun = ?";
$stmt_gaji_lalu = $koneksi->prepare($sql_gaji_lalu);
$stmt_gaji_lalu->bind_param("ii", $bulan_lalu, $tahun_lalu);
$stmt_gaji_lalu->execute();
$result_gaji_lalu = $stmt_gaji_lalu->get_result();
if ($result_gaji_lalu->num_rows > 0) $total_gaji_lalu = $result_gaji_lalu->fetch_assoc()['total_gaji_dibayar'];
$stmt_gaji_lalu->close();

// --- Kueri 3: Persentase Kehadiran ---
$sql_persen = "SELECT COUNT(CASE WHEN status = 'Hadir' THEN 1 END) as total_hadir, COUNT(id) as total_entri 
               FROM absensi WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ?";
$stmt_persen = $koneksi->prepare($sql_persen);
$stmt_persen->bind_param("ii", $bulan_ini, $tahun_ini);
$stmt_persen->execute();
$data_persen = $stmt_persen->get_result()->fetch_assoc();
if ($data_persen['total_entri'] > 0) $persentase_hadir = ($data_persen['total_hadir'] / $data_persen['total_entri']) * 100;
$stmt_persen->close();

// --- Kueri 4: Kehadiran Hari Ini ---
$sql_hari_ini = "SELECT status, COUNT(id) as total FROM absensi WHERE tanggal = ? GROUP BY status";
$stmt_hari_ini = $koneksi->prepare($sql_hari_ini);
$stmt_hari_ini->bind_param("s", $hari_ini);
$stmt_hari_ini->execute();
$result_hari_ini = $stmt_hari_ini->get_result();
while ($row = $result_hari_ini->fetch_assoc()) {
    // Pastikan key status ada di array inisialisasi untuk menghindari warning
    if (isset($kehadiran_hari_ini[$row['status']])) {
        $kehadiran_hari_ini[$row['status']] = $row['total'];
    }
}
$stmt_hari_ini->close();

// --- Kueri 5: Status Gaji ---
$sql_cek_gaji = "SELECT id FROM penggajian WHERE bulan = ? AND tahun = ?";
$stmt_cek_gaji = $koneksi->prepare($sql_cek_gaji);
$stmt_cek_gaji->bind_param("ii", $bulan_ini, $tahun_ini);
$stmt_cek_gaji->execute();
if ($stmt_cek_gaji->get_result()->num_rows > 0) $status_gaji_bulan_ini = "Sudah Dibuat & Terkunci";
$stmt_cek_gaji->close();

// --- KUERI: DAFTAR PENANAMAN AKTIF & BIAYA ---
$sql_proyek = "SELECT 
                p.id, p.nama_siklus, p.created_at,
                COALESCE(SUM(t.jumlah), 0) as total_biaya
               FROM siklus_tanam p
               LEFT JOIN transaksi_keuangan t ON p.id = t.siklus_id AND t.tipe = 'Keluar'
               WHERE p.status = 'Aktif'
               GROUP BY p.id
               ORDER BY p.created_at DESC";
$result_proyek = $koneksi->query($sql_proyek);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SiManGa - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"> 
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"> 
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-5 mb-5">
    
        <div class="row row-cols-1 row-cols-md-3 g-4 mb-4">
            <div class="col">
                <div class="card h-100 border-primary border-start border-4 shadow-sm">
                    <div class="card-body">
                        <h6 class="card-title text-muted">Total Pegawai Aktif</h6>
                        <p class="card-text fs-3 fw-bold text-primary"><?php echo $total_pegawai; ?> <span class="fs-6 text-muted fw-normal">Orang</span></p>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card h-100 border-success border-start border-4 shadow-sm">
                    <div class="card-body">
                        <h6 class="card-title text-muted">Gaji Bulan Lalu</h6>
                        <p class="card-text fs-3 fw-bold text-success">Rp <?php echo number_format($total_gaji_lalu); ?></p>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card h-100 border-info border-start border-4 shadow-sm">
                    <div class="card-body">
                        <h6 class="card-title text-muted">Kehadiran (Bulan Ini)</h6>
                        <p class="card-text fs-3 fw-bold text-info"><?php echo number_format($persentase_hadir, 1); ?>%</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold"><i class="bi bi-tree-fill text-success me-2"></i> Penanaman & Proyek Aktif</h5>
                        <a href="proyek.php" class="btn btn-sm btn-outline-success">Kelola Lahan</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Nama Lahan / Proyek</th>
                                        <th>Mulai Tanam</th>
                                        <th>Durasi</th>
                                        <th class="text-end pe-4">Biaya Berjalan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result_proyek->num_rows > 0): ?>
                                        <?php while($p = $result_proyek->fetch_assoc()): 
                                            $tgl_mulai = new DateTime($p['created_at']);
                                            $tgl_skrg = new DateTime();
                                            $durasi = $tgl_skrg->diff($tgl_mulai);
                                            $durasi_str = $durasi->days . " Hari";
                                        ?>
                                        <tr>
                                            <td class="ps-4 fw-bold text-dark"><?php echo htmlspecialchars($p['nama_siklus']); ?></td>
                                            <td class="text-muted small"><?php echo date('d M Y', strtotime($p['created_at'])); ?></td>
                                            <td><span class="badge bg-light text-dark border"><?php echo $durasi_str; ?></span></td>
                                            <td class="text-end pe-4 fw-bold text-danger">Rp <?php echo number_format($p['total_biaya']); ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">Belum ada penanaman aktif.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-white text-center small text-muted">
                        Biaya mencakup Gaji, Pupuk, Bibit, dll yang tercatat di Keuangan.
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card mb-4 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3">Kehadiran Hari Ini</h5>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="bi bi-check-circle-fill text-success me-2"></i> Hadir</span>
                                <span class="badge bg-success rounded-pill"><?php echo $kehadiran_hari_ini['Hadir']; ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="bi bi-x-circle-fill text-danger me-2"></i> Tidak Hadir</span>
                                <span class="badge bg-danger rounded-pill"><?php echo $kehadiran_hari_ini['Tidak Hadir']; ?></span>
                            </li>
                        </ul>
                        <div class="d-grid gap-2 mt-3">
                            <a href="absensi.php" class="btn btn-outline-primary">Input Absensi</a>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h6 class="text-muted">Status Gaji <?php echo date('F Y'); ?></h6>
                        <div class="my-3">
                            <?php if ($status_gaji_bulan_ini == "Belum Dibuat"): ?>
                                <i class="bi bi-hourglass-split text-warning fs-1"></i>
                                <h4 class="mt-2">Belum Dibuat</h4>
                            <?php else: ?>
                                <i class="bi bi-lock-fill text-success fs-1"></i>
                                <h4 class="mt-2">Terkunci</h4>
                            <?php endif; ?>
                        </div>
                        <div class="d-grid gap-2">
                            <a href="penggajian.php" class="btn btn-primary">Kelola Gaji</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $koneksi->close(); ?>