<?php
$id = $_GET['edit'];
$dataUser = $lihat->user_detail($id);   // Buat fungsi ini di view.php
?>

<h3>Edit User</h3>
<hr>

<form method="POST" action="fungsi/edit/user.php" enctype="multipart/form-data">
    <?php echo csrf_field(); ?>

    <input type="hidden" name="id_member" value="<?php echo $dataUser['id_member']; ?>">

    <div class="form-group">
        <label>Nama Lengkap</label>
        <input type="text" name="nm_member" value="<?php echo htmlspecialchars($dataUser['nm_member']); ?>" class="form-control" required>
    </div>

    <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($dataUser['email']); ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>No. Telepon</label>
        <input type="text" name="telepon" value="<?php echo htmlspecialchars($dataUser['telepon']); ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Role</label>
        <select name="role" class="form-control">
            <option value="owner"   <?= $dataUser['role']=='owner'?'selected':''; ?>>Owner</option>
            <option value="manager" <?= $dataUser['role']=='manager'?'selected':''; ?>>Manager</option>
            <option value="kasir"   <?= $dataUser['role']=='kasir'?'selected':''; ?>>Kasir</option>
        </select>
    </div>

    <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" value="<?php echo htmlspecialchars($dataUser['user']); ?>" class="form-control">
    </div>

    <div class="form-group">
        <label>Password (kosongkan jika tidak diganti)</label>
        <input type="password" name="password" class="form-control">
    </div>

    <button type="submit" class="btn btn-primary mt-3">Update</button>
    <a href="index.php?page=akun" class="btn btn-secondary mt-3">Kembali</a>
</form>
