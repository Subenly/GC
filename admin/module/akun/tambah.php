<?php
if (($_SESSION['admin']['role'] ?? '') !== 'owner') {
    echo "<script>alert('Akses ditolak!');window.location='index.php'</script>";
    exit;
}
?>

<div class="card shadow-sm p-4">
    <h4><i class="fa fa-user-plus"></i> Tambah User Baru</h4>
    <hr>

    <form method="POST" action="fungsi/tambah/user.php">
        <?= csrf_field(); ?>

        <div class="form-group mb-3">
            <label>Nama Lengkap</label>
            <input type="text" name="nm_member" class="form-control" required>
        </div>

        <div class="form-group mb-3">
            <label>Username</label>
            <input type="text" name="username" class="form-control" required>
        </div>

        <div class="form-group mb-3">
            <label>Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>

        <div class="form-group mb-3">
            <label>Role</label>
            <select name="role" class="form-control" required>
                <option value="manager">Manager</option>
                <option value="kasir">Kasir</option>
            </select>
        </div>

        <div class="form-group mb-3">
            <label>Alamat</label>
            <input type="text" name="alamat_member" class="form-control">
        </div>

        <div class="form-group mb-3">
            <label>Telepon</label>
            <input type="text" name="telepon" class="form-control">
        </div>

        <div class="form-group mb-3">
            <label>Email</label>
            <input type="text" name="email" class="form-control">
        </div>

        <div class="form-group mb-3">
            <label>NIK</label>
            <input type="text" name="NIK" class="form-control">
        </div>

        <button class="btn btn-success"><i class="fa fa-save"></i> Simpan User</button>
        <a href="index.php?page=akun" class="btn btn-secondary">Kembali</a>
    </form>
</div>
