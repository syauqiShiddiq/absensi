<?php
include 'koneksi.php';
$tgl_awal = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-m-01');
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-t');

$pegs = $koneksi->query("SELECT id, nama FROM pegawai ORDER BY nama")->fetch_all(MYSQLI_ASSOC);
$res = $koneksi->query("SELECT pegawai_id, tanggal, status FROM absensi WHERE tanggal BETWEEN '$tgl_awal' AND '$tgl_akhir'");
$lookup = [];
while($r = $res->fetch_assoc()) $lookup[$r['pegawai_id']][$r['tanggal']] = $r['status'];

$dates = [];
$curr = new DateTime($tgl_awal); $end = new DateTime($tgl_akhir); $end->modify('+1 day');
foreach(new DatePeriod($curr, new DateInterval('P1D'), $end) as $d) $dates[] = $d->format('Y-m-d');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Laporan Absensi</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"> 
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <h1>Laporan Matriks Absensi</h1>
        <form class="row mb-3">
            <div class="col"><input type="date" name="tgl_awal" value="<?=$tgl_awal?>" class="form-control"></div>
            <div class="col"><input type="date" name="tgl_akhir" value="<?=$tgl_akhir?>" class="form-control"></div>
            <div class="col"><button class="btn btn-secondary">Filter</button></div>
        </form>
        <div class="table-responsive">
            <table class="table table-bordered text-center table-hover">
                <thead class="table-dark">
                    <tr><th class="sticky-col">Nama</th><?php foreach($dates as $d) echo "<th>".date('d',strtotime($d))."</th>"; ?></tr>
                </thead>
                <tbody>
                    <?php foreach($pegs as $p): ?>
                    <tr>
                        <td class="sticky-col text-start"><?=$p['nama']?></td>
                        <?php foreach($dates as $d): 
                            $s = $lookup[$p['id']][$d] ?? '';
                            echo "<td>".($s=='Hadir' ? '<i class="bi bi-check-lg text-success"></i>' : ($s=='Tidak Hadir'?'<i class="bi bi-x-lg text-danger"></i>':'-'))."</td>";
                        endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>