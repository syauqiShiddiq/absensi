<?php
include 'koneksi.php';
$pesan_sukses = '';
$pesan_error = '';

// --- LOGIKA TAMBAH PROYEK ---
if (isset($_POST['tambah_proyek'])) {
    $nama_siklus = trim($_POST['nama_siklus']);
    if (!empty($nama_siklus)) {
        $stmt = $koneksi->prepare("INSERT INTO siklus_tanam (nama_siklus, status) VALUES (?, 'Aktif')");
        $stmt->bind_param("s", $nama_siklus);
        if ($stmt->execute()) {
            $pesan_sukses = "Proyek/Lahan baru berhasil ditambahkan.";
        } else {
            $pesan_error = "Gagal menambahkan: " . $stmt->error;
        }
        $stmt->close();
    }
}

// --- LOGIKA GANTI STATUS (AKTIF <-> SELESAI) ---
if (isset($_GET['aksi']) && $_GET['aksi'] == 'ganti_status' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $status_baru = ($_GET['status_sekarang'] == 'Aktif') ? 'Selesai' : 'Aktif';
    
    $stmt = $koneksi->prepare("UPDATE siklus_tanam SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status_baru, $id);
    $stmt->execute();
    $stmt->close();
    header("Location: proyek.php"); // Refresh halaman
    exit;
}

// Ambil Data
$data_proyek = $koneksi->query("SELECT * FROM siklus_tanam ORDER BY status ASC, created_at DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Proyek / Lahan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"> 
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col-md-8">
                <h1>Manajemen Lahan & Musim Tanam</h1>
                <p class="text-muted">Tambahkan siklus tanam baru di sini agar muncul di menu Absensi dan Keuangan.</p>
            </div>
            <div class="col-md-4 text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalProyek">
                    + Tambah Proyek Baru
                </button>
            </div>
        </div>

        <?php if ($pesan_sukses): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $pesan_sukses ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>No</th>
                            <th>Nama Lahan / Siklus Tanam</th>
                            <th>Tanggal Dibuat</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no=1; while($row = $data_proyek->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= htmlspecialchars($row['nama_siklus']) ?></strong></td>
                            <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                            <td>
                                <?php if($row['status'] == 'Aktif'): ?>
                                    <span class="badge bg-success">Sedang Berjalan</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Selesai/Panen</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($row['status'] == 'Aktif'): ?>
                                    <a href="proyek.php?aksi=ganti_status&id=<?= $row['id'] ?>&status_sekarang=Aktif" 
                                       class="btn btn-sm btn-warning"
                                       onclick="return confirm('Apakah musim tanam ini sudah selesai? Data akan diarsipkan.')">
                                       <i class="bi bi-check-circle"></i> Tandai Selesai
                                    </a>
                                <?php else: ?>
                                    <a href="proyek.php?aksi=ganti_status&id=<?= $row['id'] ?>&status_sekarang=Selesai" 
                                       class="btn btn-sm btn-outline-secondary">
                                       Aktifkan Kembali
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalProyek" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Siklus Tanam Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Lahan / Proyek</label>
                            <input type="text" name="nama_siklus" class="form-control" placeholder="Contoh: Jagung Hibrida - Lahan Atas" required>
                            <div class="form-text">Gunakan nama yang spesifik agar mudah dikenali saat input gaji/keuangan.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_proyek" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>