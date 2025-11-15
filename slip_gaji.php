<?php
include 'koneksi.php';

// Ambil ID detail gaji dari URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID Slip Gaji tidak valid.");
}
$detail_id = (int)$_GET['id'];

// Ambil data detail
$sql = "SELECT 
            pd.*, 
            p.bulan, 
            p.tahun 
        FROM 
            penggajian_detail pd 
        JOIN 
            penggajian p ON pd.penggajian_id = p.id 
        WHERE 
            pd.id = ?";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param("i", $detail_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Data slip gaji tidak ditemukan.");
}

$data = $result->fetch_assoc();
$stmt->close();
$koneksi->close();

$gaji_kotor = $data['subtotal_gaji_harian'] + $data['subtotal_gaji_paruh'] + $data['subtotal_gaji_lembur'];
$periode = date('F Y', mktime(0, 0, 0, $data['bulan'], 1, $data['tahun']));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji - <?php echo htmlspecialchars($data['nama_pegawai_saat_itu']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f4f4; }
        .slip-gaji {
            width: 800px;
            margin: 40px auto;
            background: #fff;
            border: 1px solid #ccc;
            padding: 30px;
        }
        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .header h2 { margin: 0; }
        .info { margin-top: 20px; }
        .info table { width: 100%; }
        .rincian { margin-top: 20px; }
        .rincian table { width: 100%; }
        .rincian th { background-color: #f9f9f9; }
        .total { font-weight: bold; }
        @media print {
            body { background-color: #fff; }
            .slip-gaji { width: 100%; margin: 0; border: none; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="text-center mt-3 no-print">
        <button onclick="window.print()" class="btn btn-primary">Cetak Slip Gaji</button>
        <a href="penggajian.php?bulan=<?php echo $data['bulan']; ?>&tahun=<?php echo $data['tahun']; ?>" class="btn btn-secondary">Kembali ke Laporan</a>
    </div>

    <div class="slip-gaji">
        <div class="header">
            <h2>SLIP GAJI KARYAWAN</h2>
            <h4>Nama Usaha Anda</h4>
        </div>
        
        <div class="info">
            <table class="table table-borderless">
                <tr>
                    <td><strong>Nama Pegawai</strong></td>
                    <td>: <?php echo htmlspecialchars($data['nama_pegawai_saat_itu']); ?></td>
                    <td><strong>Periode Gaji</strong></td>
                    <td>: <?php echo $periode; ?></td>
                </tr>
            </table>
        </div>

        <div class="rincian">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th colspan="2">PENDAPATAN</th>
                        <th colspan="2">POTONGAN</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Gaji Hari Penuh (<?php echo $data['total_hari_penuh']; ?> hari)</td>
                        <td class="text-end"><?php echo number_format($data['subtotal_gaji_harian']); ?></td>
                        <td>Potongan Kasbon</td>
                        <td class="text-end"><?php echo number_format($data['potongan_kasbon']); ?></td>
                    </tr>
                    <tr>
                        <td>Gaji Paruh Waktu (<?php echo number_format($data['total_jam_paruh'], 2); ?> jam)</td>
                        <td class="text-end"><?php echo number_format($data['subtotal_gaji_paruh']); ?></td>
                        <td>(<?php echo htmlspecialchars($data['keterangan_kasbon']); ?>)</td>
                        <td></td>
                    </tr>
                    <tr>
                        <td>Gaji Lembur (<?php echo number_format($data['total_jam_lembur'], 2); ?> jam)</td>
                        <td class="text-end"><?php echo number_format($data['subtotal_gaji_lembur']); ?></td>
                        <td></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td class="total">Total Pendapatan (Kotor)</td>
                        <td class="text-end total"><?php echo number_format($gaji_kotor); ?></td>
                        <td class="total">Total Potongan</td>
                        <td class="text-end total"><?php echo number_format($data['potongan_kasbon']); ?></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="table-success">
                        <td colspan="3" class="text-end total fs-5">GAJI BERSIH (TAKE HOME PAY)</td>
                        <td class="text-end total fs-5">Rp <?php echo number_format($data['total_gaji_bersih']); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</body>
</html>