<?php
include 'koneksi.php';
$data = $koneksi->query("SELECT pd.*, p.bulan, p.tahun FROM penggajian_detail pd JOIN penggajian p ON pd.penggajian_id=p.id WHERE pd.id=". (int)$_GET['id'])->fetch_assoc();
if(!$data) die("Data tidak ditemukan");

function baris($lbl, $val) {
    $spasi = 32 - strlen($lbl) - strlen($val);
    return $lbl . str_repeat('.', max(1,$spasi)) . $val . "\n";
}
function rp($n) { return number_format($n,0,',','.'); }
?>
<!DOCTYPE html>
<html>
<head>
<style>
    body { font-family: 'monospace'; margin:0; padding:0; background:#eee; }
    .struk { width: 55mm; background:#fff; margin: 20px auto; padding: 5px; font-size: 10pt; }
    pre { white-space: pre-wrap; }
    @media print { .no-print { display:none; } body { background:#fff; } .struk { margin:0; width:100%; } }
</style>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <div class="no-print" style="text-align:center; margin-top:10px;">
        <button onclick="window.print()">Cetak</button>
    </div>
    <div class="struk">
<pre>
   SLIP GAJI KARYAWAN
--------------------------------
Periode: <?= date('M Y', mktime(0,0,0,$data['bulan'],1,$data['tahun'])) ."\n" ?>
Nama   : <?= $data['nama_pegawai_saat_itu'] ."\n" ?>
--------------------------------
PENDAPATAN:
<?= baris("Gaji Harian", rp($data['subtotal_gaji_harian'])) ?>
<?= baris(" (".$data['total_hari_penuh']." hari)", "") ?>
<?= baris("Gaji Paruh", rp($data['subtotal_gaji_paruh'])) ?>
<?= baris(" (".$data['total_jam_paruh']." jam)", "") ?>
<?= baris("Lembur", rp($data['subtotal_gaji_lembur'])) ?>
<?= baris(" (".$data['total_jam_lembur']." jam)", "") ?>
--------------------------------
<?= baris("Total", rp($data['subtotal_gaji_harian']+$data['subtotal_gaji_paruh']+$data['subtotal_gaji_lembur'])) ?>
--------------------------------
POTONGAN:
<?= baris("Kasbon", rp($data['potongan_kasbon'])) ?>
--------------------------------
GAJI BERSIH:
   Rp <?= rp($data['total_gaji_bersih']) ?>
</pre>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>