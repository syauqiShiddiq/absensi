<?php
// 1. Masukkan file koneksi
include 'koneksi.php';

$pesan_sukses = '';
$pesan_error = '';

// --- LOGIKA PHP (DIEKSEKUSI SAAT HALAMAN DILOAD) ---

// Cek jika ada aksi POST (Tambah atau Update)
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- LOGIKA UNTUK MENAMBAH DATA (CREATE) ---
    if (isset($_POST['tambah_pegawai'])) {
        $nama = $_POST['nama'];
        $kontak = $_POST['kontak'];
        $gaji_harian = (int)$_POST['gaji_harian'];
        $gaji_lembur = (int)($gaji_harian / 5); 

        $sql = "INSERT INTO pegawai (nama, kontak, gaji_harian, gaji_lembur_per_jam) VALUES (?, ?, ?, ?)";
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param("ssii", $nama, $kontak, $gaji_harian, $gaji_lembur);

        if ($stmt->execute()) {
            $pesan_sukses = "Pegawai baru berhasil ditambahkan.";
        } else {
            $pesan_error = "Error saat menambah data: " . $stmt->error;
        }
        $stmt->close();
    }

    // --- LOGIKA UNTUK MEMPERBARUI DATA (UPDATE) ---
    if (isset($_POST['update_pegawai'])) {
        $id_update = (int)$_POST['id_pegawai'];
        $nama = $_POST['nama'];
        $kontak = $_POST['kontak'];
        $gaji_harian = (int)$_POST['gaji_harian'];
        $gaji_lembur = (int)($gaji_harian / 5);

        $sql_update = "UPDATE pegawai SET nama = ?, kontak = ?, gaji_harian = ?, gaji_lembur_per_jam = ? WHERE id = ?";
        $stmt_update = $koneksi->prepare($sql_update);
        $stmt_update->bind_param("ssiii", $nama, $kontak, $gaji_harian, $gaji_lembur, $id_update);

        if ($stmt_update->execute()) {
            $pesan_sukses = "Data pegawai berhasil diperbarui.";
        } else {
            $pesan_error = "Error saat memperbarui data: " . $stmt_update->error;
        }
        $stmt_update->close();
    }
}

// --- LOGIKA UNTUK MENGHAPUS DATA (DELETE) ---
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];

    $sql_delete = "DELETE FROM pegawai WHERE id = ?";
    $stmt_delete = $koneksi->prepare($sql_delete);
    $stmt_delete->bind_param("i", $id_hapus); 

    if ($stmt_delete->execute()) {
        $pesan_sukses = "Data pegawai berhasil dihapus.";
    } else {
        $pesan_error = "Error saat menghapus data: " . $stmt_delete->error;
    }
    $stmt_delete->close();
    
    // --- PERUBAHAN ---
    // Buat URL redirect, tambahkan parameter search jika ada
    $redirect_url = "kepegawaian.php?pesan_sukses=" . urlencode($pesan_sukses) . "&pesan_error=" . urlencode($pesan_error);
    if (isset($_GET['search'])) {
        $redirect_url .= "&search=" . urlencode($_GET['search']);
    }
    
    header("Location: " . $redirect_url);
    exit;
}

// Ambil pesan dari URL (setelah redirect atau submit)
if (isset($_GET['pesan_sukses'])) {
    $pesan_sukses = htmlspecialchars($_GET['pesan_sukses']);
}
if (isset($_GET['pesan_error'])) {
    $pesan_error = htmlspecialchars($_GET['pesan_error']);
}

// --- LOGIKA UNTUK PENCARIAN & MENAMPILKAN DATA (READ) ---

$search_query = ""; // Kueri WHERE (default kosong)
$search_param = "";   // Parameter untuk bind (default kosong)
$search_term = "";    // Istilah pencarian (default kosong)

// Cek jika ada parameter GET 'search'
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_term = trim($_GET['search']);
    // Siapkan parameter untuk LIKE ( %istilah% )
    $search_param = "%" . $search_term . "%";
    // Siapkan bagian WHERE dari kueri
    $search_query = " WHERE nama LIKE ? OR kontak LIKE ?";
}

// Gabungkan kueri SQL utama dengan kueri pencarian
$sql_select = "SELECT id, nama, kontak, gaji_harian, gaji_lembur_per_jam 
               FROM pegawai" . $search_query . " ORDER BY nama ASC"; // Diurutkan berdasarkan nama

$stmt_select = $koneksi->prepare($sql_select);

// Bind parameter pencarian HANYA JIKA pencarian aktif
if (!empty($search_query)) {
    // 'ss' karena kita mencari di 2 kolom string (nama, kontak)
    $stmt_select->bind_param("ss", $search_param, $search_param);
}

// Eksekusi kueri SELECT
$stmt_select->execute();
$result = $stmt_select->get_result();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pegawai (Search & Modal)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand" href="index.php"><b>SiManGa</b></a>
            <div class="collapse navbar-collapse" id="navbarNavDropdown">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link fw-bold active" href="kepegawaian.php">Kepegawaian</a></li>
                    <li class="nav-item"><a class="nav-link" href="absensi.php">Absensi</a></li>
                    <li class="nav-item"><a class="nav-link" href="penggajian.php">Penggajian</a></li>
                    <li class="nav-item"><a class="nav-link" href="laporan_absensi.php">Laporan Absensi</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h1>Manajemen Pegawai</h1>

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

        <form action="kepegawaian.php" method="GET" class="my-3">
            <div class="input-group">
                <input type="text" class="form-control" placeholder="Cari nama atau kontak pegawai..." name="search" 
                       value="<?php echo htmlspecialchars($search_term); ?>">
                <button class="btn btn-outline-secondary" type="submit">Cari</button>
                <?php if (!empty($search_term)): // Tampilkan tombol Reset jika sedang mencari ?>
                    <a href="kepegawaian.php" class="btn btn-outline-danger">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <table class="table table-striped table-bordered table-hover">
            <thead class="table">
                <tr>
                    <th>No.</th> <th>Nama</th>
                    <th>Kontak</th>
                    <th>Gaji Harian</th>
                    <th>Gaji Lembur/Jam</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // --- PERUBAHAN: Inisialisasi nomor urut ---
                $nomor_urut = 1; 
                
                if ($result && $result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        // --- PERUBAHAN: Tampilkan nomor urut ---
                        echo "<td>" . $nomor_urut . "</td>"; 
                        echo "<td>" . htmlspecialchars($row["nama"]) . "</td>";
                        echo "<td>" . htmlspecialchars($row["kontak"]) . "</td>";
                        echo "<td>Rp " . number_format($row["gaji_harian"]) . "</td>";
                        echo "<td>Rp " . number_format($row["gaji_lembur_per_jam"]) . "</td>";
                        echo "<td>";
                        
                        // Tombol Edit (data-id tetap menggunakan ID asli dari database)
                        echo "<button type='button' class='btn btn-warning btn-sm aksi-btn edit-btn mx-2' 
                                 data-bs-toggle='modal' 
                                 data-bs-target='#editModal'
                                 data-id='" . $row["id"] . "'
                                 data-nama='" . htmlspecialchars($row["nama"]) . "'
                                 data-kontak='" . htmlspecialchars($row["kontak"]) . "'
                                 data-gaji='" . $row["gaji_harian"] . "'> <i class='bi bi-pencil-square'></i>
                                 Edit
                              </button>";
                        
                        // Tombol Hapus (href tetap menggunakan ID asli dari database)
                        // --- PERUBAHAN: Tambahkan &search= ke link Hapus ---
                        $link_hapus = "kepegawaian.php?hapus=" . $row["id"];
                        if (!empty($search_term)) {
                            $link_hapus .= "&search=" . urlencode($search_term);
                        }
                        echo "<a href='" . $link_hapus . "' class='btn btn-danger btn-sm aksi-btn' 
                                 onclick='return confirm(\"Apakah Anda yakin ingin menghapus data ini?\");'>
                                 <i class='bi bi-trash'></i> Hapus
                              </a>";
                        
                        echo "</td>";
                        echo "</tr>";
                        
                        // --- PERUBAHAN: Increment nomor urut ---
                        $nomor_urut++; 
                    }
                } else {
                    echo "<tr><td colspan='6' class='text-center'>Data tidak ditemukan.</td></tr>";
                }
                ?>
            </tbody>
        </table>
        <button type="button" class="btn btn-green" data-bs-toggle="modal" data-bs-target="#tambahModal">
            + Tambah Pegawai Baru
        </button>
    </div>

    <div class="modal fade" id="tambahModal" tabindex="-1" aria-labelledby="tambahModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tambahModalLabel">Tambah Pegawai Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="kepegawaian.php<?php echo !empty($search_term) ? '?search=' . htmlspecialchars($search_term) : ''; ?>" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="tambah_nama" class="form-label">Nama Pegawai:</label>
                            <input type="text" class="form-control" id="tambah_nama" name="nama" required>
                        </div>
                        <div class="mb-3">
                            <label for="tambah_kontak" class="form-label">Kontak (Telepon/Email):</label>
                            <input type="text" class="form-control" id="tambah_kontak" name="kontak">
                        </div>
                        <div class="mb-3">
                            <label for="tambah_gaji_harian" class="form-label">Gaji Harian (Rp):</label>
                            <input type="number" class="form-control" id="tambah_gaji_harian" name="gaji_harian" required>
                        </div>
                        <div class="mb-3">
                            <label for="tambah_gaji_lembur" class="form-label">Gaji Lembur per Jam (Rp):</label>
                            <input type="number" class="form-control" id="tambah_gaji_lembur" name="gaji_lembur" readonly>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_pegawai" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Edit Data Pegawai</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="kepegawaian.php<?php echo !empty($search_term) ? '?search=' . htmlspecialchars($search_term) : ''; ?>" method="POST">
                    <input type="hidden" name="id_pegawai" id="edit_id_pegawai">
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_nama" class="form-label">Nama Pegawai:</label>
                            <input type="text" class="form-control" id="edit_nama" name="nama" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_kontak" class="form-label">Kontak (Telepon/Email):</label>
                            <input type="text" class="form-control" id="edit_kontak" name="kontak">
                        </div>
                        <div class="mb-3">
                            <label for="edit_gaji_harian" class="form-label">Gaji Harian (Rp):</label>
                            <input type="number" class="form-control" id="edit_gaji_harian" name="gaji_harian" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_gaji_lembur" class="form-label">Gaji Lembur per Jam (Rp):</label>
                            <input type="number" class="form-control" id="edit_gaji_lembur" name="gaji_lembur" readonly>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="update_pegawai" class="btn btn-primary">Perbarui Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // --- Skrip untuk Hitung Otomatis Gaji Lembur (MODAL TAMBAH) ---
        const tambahGajiHarian = document.getElementById('tambah_gaji_harian');
        const tambahGajiLembur = document.getElementById('tambah_gaji_lembur');

        tambahGajiHarian.addEventListener('input', function() {
            const gajiHarian = parseFloat(this.value) || 0;
            tambahGajiLembur.value = Math.floor(gajiHarian / 5);
        });

        // --- Skrip untuk Hitung Otomatis Gaji Lembur (MODAL EDIT) ---
        const editGajiHarian = document.getElementById('edit_gaji_harian');
        const editGajiLembur = document.getElementById('edit_gaji_lembur');

        editGajiHarian.addEventListener('input', function() {
            const gajiHarian = parseFloat(this.value) || 0;
            editGajiLembur.value = Math.floor(gajiHarian / 5);
        });

        // --- Skrip untuk Mengisi Data ke Modal Edit ---
        const editModal = document.getElementById('editModal');
        editModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');
            const nama = button.getAttribute('data-nama');
            const kontak = button.getAttribute('data-kontak');
            const gaji = button.getAttribute('data-gaji');

            const modalIdInput = editModal.querySelector('#edit_id_pegawai');
            const modalNamaInput = editModal.querySelector('#edit_nama');
            const modalKontakInput = editModal.querySelector('#edit_kontak');
            const modalGajiHarianInput = editModal.querySelector('#edit_gaji_harian');
            const modalGajiLemburInput = editModal.querySelector('#edit_gaji_lembur');

            modalIdInput.value = id;
            modalNamaInput.value = nama;
            modalKontakInput.value = kontak;
            modalGajiHarianInput.value = gaji;
            modalGajiLemburInput.value = Math.floor(parseFloat(gaji) / 5) || 0;
        });
    </script>

</body>
</html>

<?php
// Tutup kueri statement dan koneksi database
$stmt_select->close();
$koneksi->close();
?>