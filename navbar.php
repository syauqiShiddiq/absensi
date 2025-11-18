<?php
// Dapatkan nama file yang sedang dibuka (misal: index.php)
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav class="navbar navbar-expand-lg navbar-light bg-light mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php"><b>SiManGa</b></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNavDropdown">
            <ul class="navbar-nav ms-auto">
                
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'index.php') ? 'fw-bold active' : '' ?>" href="index.php">Dashboard</a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'proyek.php') ? 'fw-bold active' : '' ?>" href="proyek.php">Lahan & Proyek</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'kategori.php') ? 'fw-bold active' : '' ?>" href="kategori.php">Kategori</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'kepegawaian.php') ? 'fw-bold active' : '' ?>" href="kepegawaian.php">Kepegawaian</a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'absensi.php') ? 'fw-bold active' : '' ?>" href="absensi.php">Absensi</a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'penggajian.php') ? 'fw-bold active' : '' ?>" href="penggajian.php">Penggajian</a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'keuangan.php') ? 'fw-bold active' : '' ?>" href="keuangan.php">Keuangan</a>
                </li>
                
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= (strpos($current_page, 'laporan') !== false) ? 'active fw-bold' : '' ?>" href="#" role="button" data-bs-toggle="dropdown">
                        Laporan
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="laporan_absensi.php">Laporan Absensi</a></li>
                        <li><a class="dropdown-item" href="laporan_keuangan.php">Laporan Keuangan</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>