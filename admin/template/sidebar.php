<!--sidebar start-->
<?php 
// --- Ambil role dari session ---
$role = $_SESSION['admin']['role'] ?? 'kasir';

// --- Path file menu sesuai role ---
$menuPath = __DIR__ . "/menu/menu_{$role}.php";

// --- Ambil profil ---
$id = $_SESSION['admin']['id_member'];
$hasil_profil = $lihat->member_edit($id);
?>

<!-- Sidebar -->
<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

    <!-- Sidebar - Brand / LOGO (TETAP DISINI) -->
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="index.php">
        <div class="sidebar-brand-icon rotate-n-15">
            <i class="fas fa-cash-register"></i>
        </div>
        <div class="sidebar-brand-text mx-3">GigaCashier</div>
    </a>

    <!-- Divider -->
    <hr class="sidebar-divider my-0">

    <!-- === LOAD MENU BERDASARKAN ROLE === -->
    <?php 
        if (file_exists($menuPath)) {
            include $menuPath;
        } else {
            echo "<li class='nav-item'><span class='nav-link text-danger'>Menu untuk role '$role' belum dibuat.</span></li>";
        }
    ?>

    <!-- Divider -->
    <hr class="sidebar-divider d-none d-md-block">

    <!-- Sidebar Toggler -->
    <div class="text-center d-none d-md-inline">
        <button class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>
</ul>
<!-- End of Sidebar -->

<!-- Content Wrapper -->
<div id="content-wrapper" class="d-flex flex-column">

    <!-- Main Content -->
    <div id="content">

        <!-- Topbar (TETAP DISINI) -->
        <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

            <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                <i class="fa fa-bars"></i>
            </button>

            <ul class="navbar-nav ml-auto">
                <li class="nav-item dropdown no-arrow">
                    <a class="nav-link dropdown-toggle" href="#" data-toggle="dropdown">
                        <img class="img-profile rounded-circle" 
                             src="assets/img/user/<?php echo $hasil_profil['gambar']; ?>">
                        <span class="mr-2 d-none d-lg-inline text-gray-600 small ml-2">
                            <?php echo $hasil_profil['nm_member']; ?>
                        </span>
                    </a>

                    <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in">
                        <a class="dropdown-item" href="index.php?page=user">
                            <i class="fas fa-user fa-sm fa-fw mr-2 text-gray-400"></i> Profile
                        </a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="logout.php">
                            <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i> Logout
                        </a>
                    </div>
                </li>
            </ul>
        </nav>

        <div class="container-fluid">