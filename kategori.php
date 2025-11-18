<?php
include 'koneksi.php';
$pesan_sukses = '';
$pesan_error = '';

// --- LOGIKA TAMBAH KATEGORI ---
if (isset($_POST['tambah_kategori'])) {
    $nama = trim($_POST['nama_kategori']);
    $jenis = $_POST['jenis'];
    
    if (!empty($nama) && !empty($jenis)) {
        $stmt = $koneksi->prepare("INSERT INTO kategori_keuangan (nama_kategori, jenis) VALUES (?, ?)");
        $stmt->bind_param("ss", $nama, $jenis);
        if ($stmt->execute()) {
            $pesan_sukses = "Kategori baru berhasil ditambahkan.";
        } else {
            $pesan_error = "Gagal menyimpan: " . $stmt->error;
        }
        $stmt->close();
    }
}

// --- LOGIKA EDIT KATEGORI ---
if (isset($_POST['update_kategori'])) {
    $id = (int)$_POST['id_kategori'];
    $nama = trim($_POST['nama_kategori']);
    $jenis = $_POST['jenis'];
    
    if (!empty($nama) && !empty($jenis)) {
        $stmt = $koneksi->prepare("UPDATE kategori_keuangan SET nama_kategori = ?, jenis = ? WHERE id = ?");
        $stmt->bind_param("ssi", $nama, $jenis, $id);
        if ($stmt->execute()) {
            $pesan_sukses = "Data kategori berhasil diperbarui.";
        } else {
            $pesan_error = "Gagal update: " . $stmt->error;
        }
        $stmt->close();
    }
}

// --- LOGIKA HAPUS KATEGORI ---
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    
    // Cek dulu apakah kategori ini sudah dipakai di transaksi
    $cek = $koneksi->query("SELECT COUNT(*) as total FROM transaksi_keuangan WHERE kategori_id = $id");
    $count = $cek->fetch_assoc()['total'];

    if ($count > 0) {
        $pesan_error = "Gagal menghapus! Kategori ini sudah digunakan dalam $count transaksi keuangan. Hapus transaksinya terlebih dahulu.";
    } else {
        $stmt = $koneksi->prepare("DELETE FROM kategori_keuangan WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $pesan_sukses = "Kategori berhasil dihapus.";
        } else {
            $pesan_error = "Error database: " . $stmt->error;
        }
        $stmt->close();
    }
}

// AMBIL DATA UNTUK TABEL
$data_kategori = $koneksi->query("SELECT * FROM kategori_keuangan ORDER BY jenis ASC, nama_kategori ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Kategori Keuangan</title>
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
                <h1>Kategori Keuangan</h1>
                <p class="text-muted">Kelola jenis pemasukan dan pengeluaran (Chart of Accounts).</p>
            </div>
            <div class="col-md-4 text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                    + Tambah Kategori
                </button>
            </div>
        </div>

        <?php if ($pesan_sukses): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $pesan_sukses ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($pesan_error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $pesan_error ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>No</th>
                            <th>Nama Kategori</th>
                            <th>Jenis</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no=1; while($row = $data_kategori->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= htmlspecialchars($row['nama_kategori']) ?></strong></td>
                            <td>
                                <?php if($row['jenis'] == 'Pemasukan'): ?>
                                    <span class="badge bg-success"><i class="bi bi-arrow-down"></i> Pemasukan</span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><i class="bi bi-arrow-up"></i> Pengeluaran</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-warning edit-btn" 
                                        data-bs-toggle="modal" data-bs-target="#modalEdit"
                                        data-id="<?= $row['id'] ?>"
                                        data-nama="<?= htmlspecialchars($row['nama_kategori']) ?>"
                                        data-jenis="<?= $row['jenis'] ?>">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                
                                <a href="kategori.php?hapus=<?= $row['id'] ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Yakin ingin menghapus kategori ini?')">
                                   <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Kategori Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Kategori</label>
                            <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Pembelian Pestisida" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jenis</label>
                            <select name="jenis" class="form-select" required>
                                <option value="Pengeluaran">Pengeluaran (Uang Keluar)</option>
                                <option value="Pemasukan">Pemasukan (Uang Masuk)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_kategori" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEdit" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="id_kategori" id="edit_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Kategori</label>
                            <input type="text" name="nama_kategori" id="edit_nama" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jenis</label>
                            <select name="jenis" id="edit_jenis" class="form-select" required>
                                <option value="Pengeluaran">Pengeluaran</option>
                                <option value="Pemasukan">Pemasukan</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="update_kategori" class="btn btn-success">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Script untuk mengisi data ke Modal Edit secara otomatis
        const editModal = document.getElementById('modalEdit');
        editModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            
            // Ambil data dari atribut tombol
            const id = button.getAttribute('data-id');
            const nama = button.getAttribute('data-nama');
            const jenis = button.getAttribute('data-jenis');
            
            // Isi inputan modal
            editModal.querySelector('#edit_id').value = id;
            editModal.querySelector('#edit_nama').value = nama;
            editModal.querySelector('#edit_jenis').value = jenis;
        });
    </script>
</body>
</html>