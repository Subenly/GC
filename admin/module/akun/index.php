<?php
if (($_SESSION['admin']['role'] ?? '') !== 'owner') {
    echo "<script>alert('Akses ditolak!');window.location='index.php'</script>";
    exit;
}

$daftarUser = $lihat->semua_user();

if (isset($_GET['tambah']) && $_GET['tambah'] === 'baru') {
    include 'tambah.php';
    return;
}

if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {
    include 'edit.php';
    return;
}
?>

<div class="card shadow-sm p-4">
    <h4>Manajemen User</h4>
    <hr>

    <a href="index.php?page=akun&tambah=baru" class="btn btn-primary mb-3">
        <i class="fa fa-plus"></i> Tambah User
    </a>

    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Role</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($daftarUser as $u): ?>
            <tr>
                <td><?= htmlspecialchars($u['id_member']) ?></td>
                <td><?= htmlspecialchars($u['role']) ?></td>
                <td><?= htmlspecialchars($u['nm_member']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td>
                    <a href="index.php?page=akun&edit=<?= $u['id_user'] ?>" class="btn btn-warning btn-sm">
                        Edit
                    </a>
                    <a href="fungsi/hapus/hapus.php?user=<?= $u['id_user'] ?>&csrf_token=<?= csrf_get_token() ?>"
                        onclick="return confirm('Hapus user?')"
                        class="btn btn-danger btn-sm">
                        Hapus
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
