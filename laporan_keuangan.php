<?php
include 'koneksi.php';

// --- 1. TENTUKAN MODE LAPORAN ---
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'bulanan'; // Default: Bulanan

// --- 2. SIAPKAN VARIABEL FILTER ---
$siklus_id = isset($_GET['siklus_id']) ? $_GET['siklus_id'] : 'all';
$bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('m');
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');

// --- 3. BANGUN KUERI SQL BERDASARKAN MODE ---
$sql = "SELECT t.*, k.nama_kategori, k.jenis, s.nama_siklus 
        FROM transaksi_keuangan t 
        JOIN kategori_keuangan k ON t.kategori_id = k.id 
        LEFT JOIN siklus_tanam s ON t.siklus_id = s.id 
        WHERE 1=1 ";

$judul_laporan = "";

// Logika Filter Query
if ($mode == 'siklus') {
    // Mode Proyek / Siklus Tanam
    if ($siklus_id != 'all') {
        $sql .= " AND t.siklus_id = " . (int)$siklus_id;
        // Ambil nama siklus untuk judul
        $res_nama = $koneksi->query("SELECT nama_siklus FROM siklus_tanam WHERE id = ".(int)$siklus_id);
        $judul_laporan = "Laporan Proyek: " . ($res_nama->fetch_assoc()['nama_siklus'] ?? '-');
    } else {
        $judul_laporan = "Laporan Semua Proyek";
    }
} 
elseif ($mode == 'bulanan') {
    // Mode Bulanan
    $sql .= " AND MONTH(t.tanggal) = $bulan AND YEAR(t.tanggal) = $tahun";
    $judul_laporan = "Laporan Bulan " . date('F', mktime(0, 0, 0, $bulan, 10)) . " " . $tahun;
} 
elseif ($mode == 'tahunan') {
    // Mode Tahunan
    $sql .= " AND YEAR(t.tanggal) = $tahun";
    $judul_laporan = "Laporan Tahun " . $tahun;
}

$sql .= " ORDER BY t.tanggal DESC";

// Eksekusi Query & Simpan ke Array (Agar bisa dihitung dulu totalnya)
$result = $koneksi->query($sql);
$transaksi = $result->fetch_all(MYSQLI_ASSOC);

// --- 4. HITUNG RINGKASAN (SUM) ---
$total_masuk = 0;
$total_keluar = 0;

foreach ($transaksi as $t) {
    if ($t['tipe'] == 'Masuk') {
        $total_masuk += $t['jumlah'];
    } else {
        $total_keluar += $t['jumlah'];
    }
}
$saldo_akhir = $total_masuk - $total_keluar;

// --- 5. AMBIL DATA UNTUK DROPDOWN ---
$data_siklus = $koneksi->query("SELECT * FROM siklus_tanam ORDER BY created_at DESC"); // Ambil SEMUA (Aktif & Selesai)
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan Detail</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"> 
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-4 mb-5">
        <div class="row align-items-center mb-3">
            <div class="col-md-6">
                <h1>Laporan Keuangan</h1>
                <p class="text-muted">Analisis arus kas berdasarkan proyek atau periode waktu.</p>
            </div>
        </div>

        <ul class="nav nav-pills mb-4">
            <li class="nav-item">
                <a class="nav-link <?php echo ($mode == 'siklus') ? 'active fw-bold' : ''; ?>" href="laporan_keuangan.php?mode=siklus">
                    <i class="bi bi-tree"></i> Per Lahan/Proyek
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($mode == 'bulanan') ? 'active fw-bold' : ''; ?>" href="laporan_keuangan.php?mode=bulanan">
                    <i class="bi bi-calendar-month"></i> Bulanan
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($mode == 'tahunan') ? 'active fw-bold' : ''; ?>" href="laporan_keuangan.php?mode=tahunan">
                    <i class="bi bi-calendar3"></i> Tahunan
                </a>
            </li>
        </ul>

        <div class="card card-body bg-light mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <input type="hidden" name="mode" value="<?php echo $mode; ?>">

                <?php if ($mode == 'siklus'): ?>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Pilih Proyek (Aktif & Selesai)</label>
                        <select name="siklus_id" class="form-select" onchange="this.form.submit()">
                            <option value="all">-- Tampilkan Semua Transaksi Proyek --</option>
                            <?php while($s = $data_siklus->fetch_assoc()): ?>
                                <option value="<?php echo $s['id']; ?>" <?php echo ($siklus_id == $s['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($s['nama_siklus']); ?> 
                                    (<?php echo $s['status']; ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                <?php elseif ($mode == 'bulanan'): ?>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Bulan</label>
                        <select name="bulan" class="form-select">
                            <?php for($i=1; $i<=12; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo ($i == $bulan) ? 'selected' : ''; ?>>
                                    <?php echo date('F', mktime(0,0,0,$i,10)); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Tahun</label>
                        <select name="tahun" class="form-select">
                            <?php for($i=date('Y'); $i>=2020; $i--): ?>
                                <option value="<?php echo $i; ?>" <?php echo ($i == $tahun) ? 'selected' : ''; ?>>
                                    <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Tampilkan</button>
                    </div>
                <?php elseif ($mode == 'tahunan'): ?>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Pilih Tahun Laporan</label>
                        <select name="tahun" class="form-select" onchange="this.form.submit()">
                            <?php for($i=date('Y'); $i>=2020; $i--): ?>
                                <option value="<?php echo $i; ?>" <?php echo ($i == $tahun) ? 'selected' : ''; ?>>
                                    <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <h4 class="mb-3"><?php echo $judul_laporan; ?></h4>
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-white bg-success mb-3 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-arrow-down-circle"></i> Total Pemasukan</h5>
                        <h3 class="fw-bold">Rp <?php echo number_format($total_masuk); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-danger mb-3 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-arrow-up-circle"></i> Total Pengeluaran</h5>
                        <h3 class="fw-bold">Rp <?php echo number_format($total_keluar); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white <?php echo ($saldo_akhir >= 0) ? 'bg-primary' : 'bg-warning'; ?> mb-3 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-wallet2"></i> Laba / Rugi Bersih</h5>
                        <h3 class="fw-bold">Rp <?php echo number_format($saldo_akhir); ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">
                Rincian Transaksi
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Tanggal</th>
                                <th>Kategori</th>
                                <th>Deskripsi</th>
                                <th>Terkait Proyek</th>
                                <th class="text-end">Masuk (Rp)</th>
                                <th class="text-end">Keluar (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transaksi)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">Tidak ada transaksi pada periode/filter ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($transaksi as $row): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                        <td>
                                            <span class="badge bg-secondary bg-opacity-25 text-dark border">
                                                <?php echo htmlspecialchars($row['nama_kategori']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['deskripsi']); ?></td>
                                        <td>
                                            <?php if ($row['nama_siklus']): ?>
                                                <span class="badge bg-info text-dark"><?php echo htmlspecialchars($row['nama_siklus']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted small">- Umum -</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end text-success fw-bold">
                                            <?php echo ($row['tipe'] == 'Masuk') ? number_format($row['jumlah']) : '-'; ?>
                                        </td>
                                        <td class="text-end text-danger fw-bold">
                                            <?php echo ($row['tipe'] == 'Keluar') ? number_format($row['jumlah']) : '-'; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $koneksi->close(); ?>