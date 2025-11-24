<?php
session_start();
if (!empty($_SESSION['admin'])) {
    require '../../config.php';
    require_once __DIR__.'/../csrf.php';
    csrf_guard();
    if (!function_exists('sanitize_scalar_input')) {
        function sanitize_scalar_input($value, bool $allowNewlines = false): string
        {
            $stringValue = trim((string) $value);
            $pattern = $allowNewlines ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u';
            $cleaned = preg_replace($pattern, '', $stringValue);

            return $cleaned === null ? '' : trim($cleaned);
        }
    }

    if (!function_exists('get_post_string')) {
        function get_post_string(string $key, bool $allowNewlines = false): string
        {
            $value = filter_input(
                INPUT_POST,
                $key,
                FILTER_UNSAFE_RAW,
                ['flags' => FILTER_FLAG_NO_ENCODE_QUOTES]
            );

            if ($value === null) {
                return '';
            }

            return sanitize_scalar_input($value, $allowNewlines);
        }
    }

    if (!function_exists('get_post_float')) {
        function get_post_float(string $key): float
        {
            $value = filter_input(
                INPUT_POST,
                $key,
                FILTER_SANITIZE_NUMBER_FLOAT,
                ['flags' => FILTER_FLAG_ALLOW_FRACTION]
            );

            if ($value === null || $value === false || $value === '') {
                return 0.0;
            }

            return (float) $value;
        }
    }

    if (!function_exists('get_post_int')) {
        function get_post_int(string $key): int
        {
            $value = filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT);
            if ($value === null || $value === false) {
                return 0;
            }

            return (int) $value;
        }
    }

    if (!function_exists('get_get_param')) {
        function get_get_param(string $key): string
        {
            $value = filter_input(
                INPUT_GET,
                $key,
                FILTER_UNSAFE_RAW,
                ['flags' => FILTER_FLAG_NO_ENCODE_QUOTES]
            );

            if ($value === null) {
                return '';
            }

            return sanitize_scalar_input($value);
        }
    }

    if (!function_exists('get_post_array')) {
        function get_post_array(string $key): array
        {
            $value = filter_input(
                INPUT_POST,
                $key,
                FILTER_DEFAULT,
                ['flags' => FILTER_REQUIRE_ARRAY]
            );
            if (!is_array($value)) {
                return [];
            }

            return array_map(static function ($item): string {
                return sanitize_scalar_input($item, true);
            }, $value);
        }
    }
    if (get_get_param('pengaturan') !== '') {
        $nama = get_post_string('namatoko');
        $alamat = get_post_string('alamat');
        $kontak = get_post_string('kontak');
        $pemilik = get_post_string('pemilik');
        $id = '1';

        $data = [$nama, $alamat, $kontak, $pemilik, $id];
        $sql = 'UPDATE toko SET nama_toko=?, alamat_toko=?, tlp=?, nama_pemilik=? WHERE id_toko = ?';
        $row = $config->prepare($sql);
        $row->execute($data);
        echo '<script>window.location="../../index.php?page=pengaturan&success=edit-data"</script>';
    }

    if (get_get_param('kategori') !== '') {
        $nama = get_post_string('kategori');
        $id = get_post_string('id');
        if ($id === '' || !ctype_digit($id)) {
            echo '<script>alert("Data kategori tidak valid");history.go(-1);</script>';
            exit;
        }

        $data = [$nama, $id];
        $sql = 'UPDATE kategori SET  nama_kategori=? WHERE id_kategori=?';
        $row = $config->prepare($sql);
        $row->execute($data);
        echo '<script>window.location="../../index.php?page=kategori&uid='.$id.'&success-edit=edit-data"</script>';
    }

    if (get_get_param('stok') !== '') {
        $restok = get_post_int('restok');
        $id = get_post_string('id');
        if ($id === '' || !preg_match('/^[A-Za-z0-9-]+$/', $id)) {
            echo '<script>alert("Barang tidak valid");history.go(-1);</script>';
            exit;
        }

        $sqlS = 'select*from barang WHERE id_barang=?';
        $rowS = $config->prepare($sqlS);
        $rowS->execute([$id]);
        $hasil = $rowS->fetch();

        $stok = $restok + (int) ($hasil['stok'] ?? 0);

        $sql = 'UPDATE barang SET stok=? WHERE id_barang=?';
        $row = $config->prepare($sql);
        $row->execute([$stok, $id]);
        echo '<script>window.location="../../index.php?page=barang&success-stok=stok-data"</script>';
    }

    if (get_get_param('barang') !== '') {
        $id = get_post_string('id');
        if ($id === '' || !preg_match('/^[A-Za-z0-9-]+$/', $id)) {
            echo '<script>alert("Barang tidak valid");history.go(-1);</script>';
            exit;
        }

        $kategori = get_post_string('kategori');
        $nama = get_post_string('nama');
        $merk = get_post_string('merk');
        $beli = get_post_float('beli');
        $jual = get_post_float('jual');
        $satuan = get_post_string('satuan');
        $stok = get_post_int('stok');
        $tgl = get_post_string('tgl');

        $data = [$kategori, $nama, $merk, $beli, $jual, $satuan, $stok, $tgl, $id];
        $sql = 'UPDATE barang SET id_kategori=?, nama_barang=?, merk=?,
                                harga_beli=?, harga_jual=?, satuan_barang=?, stok=?, tgl_update=?  WHERE id_barang=?';
        $row = $config->prepare($sql);
        $row->execute($data);
        echo '<script>window.location="../../index.php?page=barang/edit&barang='.$id.'&success=edit-data"</script>';
    }

    if (get_get_param('gambar') !== '') {
        $id = get_post_int('id');
        if ($id <= 0) {
            echo '<script>alert("Data pengguna tidak valid");history.go(-1);</script>';
            exit;
        }
        set_time_limit(0);
        if (!isset($_FILES['foto']) || !is_uploaded_file($_FILES['foto']['tmp_name'])) {
            echo '<script>alert("Masukan Gambar !");window.location="../../index.php?page=user"</script>';
            exit;
        }

        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            echo '<script>alert("You can only upload JPG, PNG and GIF file");window.location="../../index.php?page=user"</script>';
            exit;
        }

        $allowedTypes = [
            'image/png'   => 'png',
            'image/jpeg'  => 'jpg',
            'image/gif'   => 'gif',
            'image/jpg'   => 'jpeg',
            'image/webp'  => 'webp'
        ];

        $tmpName = $_FILES['foto']['tmp_name'];
        $fileinfo = finfo_open(FILEINFO_MIME_TYPE);
        if (!$fileinfo) {
            echo '<script>alert("You can only upload JPG, PNG and GIF file");window.location="../../index.php?page=user"</script>';
            exit;
        }

        $filetype = finfo_file($fileinfo, $tmpName);
        finfo_close($fileinfo);

        if (!isset($allowedTypes[$filetype])) {
            echo '<script>alert("You can only upload JPG, PNG and GIF file");window.location="../../index.php?page=user"</script>';
            exit;
        }

        if (round($_FILES['foto']["size"] / 1024) > 4096) {
            echo '<script>alert("WARNING !!! Besar Gambar Tidak Boleh Lebih Dari 4 MB");window.location="../../index.php?page=user"</script>';
            exit;
        }

        $uploadDir = realpath(__DIR__.'/../../assets/img/user');
        if ($uploadDir === false) {
            echo '<script>alert("Masukan Gambar !");window.location="../../index.php?page=user"</script>';
            exit;
        }

        $uploadDir .= DIRECTORY_SEPARATOR;
        $name = time().'_'.bin2hex(random_bytes(8)).'.'.$allowedTypes[$filetype];

        if (move_uploaded_file($tmpName, $uploadDir.$name)) {
            $foto2Raw = get_post_string('foto2');
            $foto2 = $foto2Raw !== '' ? basename($foto2Raw) : '';
            if ($foto2 !== '') {
                $oldFile = $uploadDir.$foto2;
                if (is_file($oldFile)) {
                    unlink($oldFile);
                }
            }

            $data = [$name, $id];
            $sql = 'UPDATE member SET gambar=?  WHERE member.id_member=?';
            $row = $config->prepare($sql);
            $row->execute($data);
            echo '<script>window.location="../../index.php?page=user&success=edit-data"</script>';
        } else {
            echo '<script>alert("Masukan Gambar !");window.location="../../index.php?page=user"</script>';
            exit;
        }
    }

    if (get_get_param('profil') !== '') {
        $id = get_post_int('id');
        if ($id <= 0) {
            echo '<script>alert("Data pengguna tidak valid");history.go(-1);</script>';
            exit;
        }

        $nama = get_post_string('nama');
        $alamat = get_post_string('alamat', true);
        $tlp = get_post_string('tlp');
        $email = get_post_string('email');
        $nik = get_post_string('nik');

        $data = [$nama, $alamat, $tlp, $email, $nik, $id];
        $sql = 'UPDATE member SET nm_member=?,alamat_member=?,telepon=?,email=?,NIK=? WHERE id_member=?';
        $row = $config->prepare($sql);
        $row->execute($data);
        echo '<script>window.location="../../index.php?page=user&success=edit-data"</script>';
    }
    
    if (get_get_param('pass') !== '') {
        $id = get_post_int('id');
        if ($id <= 0) {
            echo '<script>alert("Data pengguna tidak valid");history.go(-1);</script>';
            exit;
        }

        $user = get_post_string('user');
        $pass = get_post_string('pass');

        $data = [$user, $pass, $id];
        $sql = 'UPDATE login SET user=?,pass=md5(?) WHERE id_member=?';
        $row = $config->prepare($sql);
        $row->execute($data);
        echo '<script>window.location="../../index.php?page=user&success=edit-data"</script>';
    }

    if (get_get_param('jual') !== '') {
        // id = primary key di penjualan_detail (kolom 'id' di DB)
        $id_detail = get_post_int('id');            // expects id (detail)
        $id_barang = get_post_string('id_barang');  // kode barang (eg BR001)
        $jumlah = get_post_int('jumlah');           // jumlah baru

        // Validasi input
        if ($id_detail <= 0 || $id_barang === '' || $jumlah <= 0) {
            echo '<script>alert("Data penjualan tidak valid");history.go(-1);</script>';
            exit;
        }

        // Ambil data barang
        $sql_barang = "SELECT * FROM barang WHERE id_barang = ?";
        $stmt_barang = $config->prepare($sql_barang);
        $stmt_barang->execute([$id_barang]);
        $barang = $stmt_barang->fetch();

        if (!$barang) {
            echo '<script>alert("Barang tidak ditemukan");history.go(-1);</script>';
            exit;
        }

        // Cek stok cukup (jika Anda mengurangi stok saat checkout, sesuaikan kebijakan; di sini dicek)
        if ((int)$barang['stok'] < $jumlah) {
            echo '<script>alert("Jumlah melebihi stok!");history.go(-1);</script>';
            exit;
        }

        // Hitung subtotal baru
        $harga = (float)$barang['harga_jual'];
        $subtotal = $jumlah * $harga;

        // Update ke penjualan_detail (kolom id = PK)
        $sql_update = "UPDATE penjualan_detail SET jumlah = ?, subtotal = ? WHERE id = ?";
        $stmt_update = $config->prepare($sql_update);
        $stmt_update->execute([$jumlah, $subtotal, $id_detail]);

        echo '<script>window.location="../../index.php?page=jual#keranjang"</script>';
        exit;
    }

    if (get_get_param('user') === 'edit') {

        csrf_guard();

        $id_member = get_post_int('id_member');
        $nama      = get_post_string('nm_member');
        $email     = get_post_string('email');
        $telepon   = get_post_string('telepon');
        $role      = get_post_string('role');
        $username  = get_post_string('username');
        $password  = get_post_string('password');

        // update member table
        $sql1 = "UPDATE member SET nm_member=?, email=?, telepon=?, role=? WHERE id_member=?";
        $stmt1 = $config->prepare($sql1);
        $stmt1->execute([$nama, $email, $telepon, $role, $id_member]);

        // update username
        $sql2 = "UPDATE login SET user=? WHERE id_member=?";
        $stmt2 = $config->prepare($sql2);
        $stmt2->execute([$username, $id_member]);

        // update password only if entered
        if (!empty($password)) {
            $sql3 = "UPDATE login SET pass=MD5(?) WHERE id_member=?";
            $stmt3 = $config->prepare($sql3);
            $stmt3->execute([$password, $id_member]);
        }

        echo '<script>alert("User berhasil diperbarui!");window.location="../../index.php?page=akun";</script>';
        exit;
    }

    if (!empty($_GET['cari_barang'])) {
        $cari = trim((string) filter_input(
            INPUT_POST,
            'keyword',
            FILTER_UNSAFE_RAW,
            FILTER_FLAG_NO_ENCODE_QUOTES
        ));

        if ($cari !== '') {
            $param = "%{$cari}%";
            $sql = "SELECT barang.*, kategori.id_kategori, kategori.nama_kategori
                    FROM barang 
                    INNER JOIN kategori ON barang.id_kategori = kategori.id_kategori
                    WHERE barang.id_barang LIKE ? 
                    OR barang.nama_barang LIKE ? 
                    OR barang.merk LIKE ?";
            $row = $config->prepare($sql);
            $row->execute([$param, $param, $param]);
            $hasil1 = $row->fetchAll();
            ?>
            
            <table class="table table-stripped" width="100%" id="example2">
                <tr>
                    <th>ID Barang</th>
                    <th>Nama Barang</th>
                    <th>Merk</th>
                    <th>Harga Jual</th>
                </tr>

                <?php foreach ($hasil1 as $hasil) { ?>

                    <!-- === SELURUH BARIS BISA DIKLIK === -->
                    <tr class="pilih-barang"
                        data-id="<?php echo htmlspecialchars($hasil['id_barang']); ?>"
                        style="cursor:pointer;">

                        <td><?php echo htmlspecialchars($hasil['id_barang']); ?></td>
                        <td><?php echo htmlspecialchars($hasil['nama_barang']); ?></td>
                        <td><?php echo htmlspecialchars($hasil['merk']); ?></td>
                        <td><?php echo htmlspecialchars($hasil['harga_jual']); ?></td>
                    </tr>

                <?php } ?>
            </table>

            <!-- === SCRIPT: KLIK BARIS = TAMBAH BARANG === -->
            <script>
            function pilihBarangHandler(e) {
                const row = e.target.closest(".pilih-barang");
                if (!row) return;

                e.stopPropagation();

                const id = row.dataset.id;

                window.location.href =
                    "fungsi/tambah/tambah.php?jual=jual&id=" + encodeURIComponent(id)
                    + "&id_kasir=<?php echo urlencode($_SESSION['admin']['id_member']); ?>"
                    + "&csrf_token=<?php echo urlencode(csrf_get_token()); ?>";
            }

            // pastikan handler tidak double
            document.removeEventListener("click", pilihBarangHandler);
            document.addEventListener("click", pilihBarangHandler);
            </script>

            <style>
            .pilih-barang:hover {
                background: #f1f1f1;
                cursor: pointer;
            }
            </style>

            <?php
        }
    }
}
