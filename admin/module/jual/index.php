<?php
$id = $_SESSION['admin']['id_member'];
$hasil = $lihat->member_edit($id);
$successParam = filter_input(INPUT_GET, 'success', FILTER_UNSAFE_RAW, ['flags' => FILTER_FLAG_NO_ENCODE_QUOTES]);
$showSuccess = is_string($successParam) && $successParam !== '';

$removeParam = filter_input(INPUT_GET, 'remove', FILTER_UNSAFE_RAW, ['flags' => FILTER_FLAG_NO_ENCODE_QUOTES]);
$showRemove = is_string($removeParam) && $removeParam !== '';

$notaParamRaw = filter_input(INPUT_GET, 'nota', FILTER_UNSAFE_RAW, ['flags' => FILTER_FLAG_NO_ENCODE_QUOTES]);
$notaAction = is_string($notaParamRaw) ? trim($notaParamRaw) : '';
$isNotaYes = ($notaAction === 'yes');
?>

<h4>Keranjang Penjualan</h4>
<br>
<?php if($showSuccess){?>
<div class="alert alert-success">
  <p>Edit Data Berhasil !</p>
</div>
<?php }?>
<?php if($showRemove){?>
<div class="alert alert-danger">
  <p>Hapus Data Berhasil !</p>
</div>
<?php }?>

<div class="row">

  <!-- 🔍 Cari Barang + Hasil Pencarian dalam satu card -->
  <div class="col-sm-12">
    <div class="card card-primary mb-3">
      <div class="card-header bg-primary text-white">
        <h5><i class="fa fa-search"></i> Cari Barang</h5>
      </div>
      <div class="card-body">
        <input type="text" id="cari" class="form-control mb-3" placeholder="Masukan Kode / Nama Barang...">

        <div class="table-responsive">
          <div id="tunggu"></div>
          <div id="hasil_cari"></div>
        </div>
      </div>
    </div>
  </div>
  <!-- 🔍 END -->

  <div class="col-sm-12">
    <div class="card card-primary">
      <div class="card-header bg-primary text-white">
        <h5><i class="fa fa-shopping-cart"></i> KASIR
          <a class="btn btn-danger float-right"
            onclick="javascript:return confirm('Apakah anda ingin reset keranjang ?');"
            href="fungsi/hapus/hapus.php?penjualan=jual&csrf_token=<?php echo urlencode(csrf_get_token());?>">
            <b>RESET KERANJANG</b>
          </a>
        </h5>
      </div>
      <div class="card-body">
        <div id="keranjang" class="table-responsive">
          <table class="table table-bordered">
            <tr>
              <td><b>Tanggal</b></td>
              <td><input type="text" readonly="readonly" class="form-control"
                  value="<?= htmlspecialchars(date('j F Y, G:i'), ENT_QUOTES, 'UTF-8');?>" name="tgl"></td>
            </tr>
          </table>

          <table class="table table-bordered w-100" id="example1">
            <thead>
              <tr>
                <td>No</td>
                <td>Nama Barang</td>
                <td style="width:10%;">Jumlah</td>
                <td style="width:20%;">Total</td>
                <td>Kasir</td>
                <td>Aksi</td>
              </tr>
            </thead>
            <tbody>
              <?php $total_bayar=0; $no=1; $hasil_penjualan = $lihat -> penjualan();?>
              <?php foreach($hasil_penjualan as $isi){?>
              <tr>
                <td><?= htmlspecialchars((string) $no, ENT_QUOTES, 'UTF-8');?></td>
                <td><?= htmlspecialchars($isi['nama_barang'], ENT_QUOTES, 'UTF-8');?></td>
                <td>
                  <form method="POST" action="fungsi/edit/edit.php?jual=jual">
                    <?php echo csrf_field(); ?>
                    <input type="number" name="jumlah" value="<?= htmlspecialchars($isi['jumlah'], ENT_QUOTES, 'UTF-8');?>" class="form-control">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($isi['id'], ENT_QUOTES, 'UTF-8');?>">
                    <input type="hidden" name="id_barang" value="<?= htmlspecialchars($isi['id_barang'], ENT_QUOTES, 'UTF-8');?>">
                </td>
                <td>Rp.<?php echo number_format($isi['total']);?>,-</td>
                <td><?= htmlspecialchars($isi['nm_member'], ENT_QUOTES, 'UTF-8');?></td>
                <td>
                  <button type="submit" class="btn btn-warning">Update</button>
                  </form>
                  <a href="fungsi/hapus/hapus.php?jual=jual&id=<?= htmlspecialchars($isi['id'], ENT_QUOTES, 'UTF-8');?>&brg=<?= htmlspecialchars($isi['id_barang'], ENT_QUOTES, 'UTF-8');?>&jml=<?= urlencode($isi['jumlah']); ?>&csrf_token=<?php echo urlencode(csrf_get_token());?>" class="btn btn-danger"><i class="fa fa-times"></i></a>
                </td>
              </tr>
              <?php $no++; $total_bayar += $isi['total']; }?>
            </tbody>
          </table>
          <br/>

          <?php
          $hasil = $lihat->jumlah();
          $total = 0.0; $bayar = 0.0; $hitung = 0.0;
          // ==== PROCESS PAYMENT & STORE TRANSACTION ====
          if ($isNotaYes && $_SERVER['REQUEST_METHOD'] === 'POST') {
              // CSRF check (jika fungsi tersedia)
              $postedCsrf = filter_input(INPUT_POST, 'csrf_token', FILTER_UNSAFE_RAW, ['flags' => FILTER_FLAG_NO_ENCODE_QUOTES]);
              if (function_exists('csrf_require_token')) {
                  csrf_require_token($postedCsrf ?? '');
              }

              // ambil input array
              $idBarangList  = filter_input(INPUT_POST, 'id_barang', FILTER_DEFAULT, ['flags' => FILTER_REQUIRE_ARRAY]) ?? [];
              $idMemberList  = filter_input(INPUT_POST, 'id_member', FILTER_DEFAULT, ['flags' => FILTER_REQUIRE_ARRAY]) ?? [];
              $jumlahList    = filter_input(INPUT_POST, 'jumlah', FILTER_VALIDATE_INT, ['flags' => FILTER_REQUIRE_ARRAY]) ?? [];
              $totalList     = filter_input(INPUT_POST, 'total1', FILTER_SANITIZE_NUMBER_FLOAT, ['flags' => FILTER_REQUIRE_ARRAY | FILTER_FLAG_ALLOW_FRACTION]) ?? [];
              $tglInputList  = filter_input(INPUT_POST, 'tgl_input', FILTER_UNSAFE_RAW, ['flags' => FILTER_REQUIRE_ARRAY | FILTER_FLAG_NO_ENCODE_QUOTES]) ?? [];
              $periodeList   = filter_input(INPUT_POST, 'periode', FILTER_UNSAFE_RAW, ['flags' => FILTER_REQUIRE_ARRAY | FILTER_FLAG_NO_ENCODE_QUOTES]) ?? [];

              // Validasi: jumlah elemen harus sama dan tidak kosong
              $nItems = is_array($idBarangList) ? count($idBarangList) : 0;
              if ($nItems === 0 || $nItems !== count($jumlahList) || $nItems !== count($totalList) || $nItems !== count($idMemberList)) {
                  echo '<script>alert("Data transaksi tidak lengkap.");window.location="index.php?page=jual#keranjang"</script>';
                  exit;
              }

              // Hitung total (jangan hanya mengandalkan input client)
              $computedTotal = 0.0;
              for ($i = 0; $i < $nItems; $i++) {
                  $qty = (int)($jumlahList[$i] ?? 0);
                  $sub = (float)($totalList[$i] ?? 0.0);
                  $computedTotal += $sub;
              }

              // Ambil id_member utama (pakai first item atau session)
              $id_member_main = (int)($idMemberList[0] ?? ($_SESSION['admin']['id_member'] ?? 0));
              if ($id_member_main <= 0) {
                  echo '<script>alert("Member / kasir tidak valid.");window.location="index.php?page=jual"</script>';
                  exit;
              }

              try {
                  // mulai transaksi DB
                  $config->beginTransaction();

                  // 1) insert header penjualan
                  $sqlInsHeader = "INSERT INTO penjualan (id_member, tanggal_input, total) VALUES (?, ?, ?)";
                  $stmtHeader = $config->prepare($sqlInsHeader);
                  $now = date('Y-m-d H:i:s');
                  $stmtHeader->execute([$id_member_main, $now, $computedTotal]);
                  $id_penjualan = $config->lastInsertId();

                  // 2) insert detail per item, dan update stok
                  $sqlInsDetail = "INSERT INTO penjualan_detail (id_penjualan, id_barang, jumlah, subtotal) VALUES (?, ?, ?, ?)";
                  $stmtDet = $config->prepare($sqlInsDetail);

                  $sqlGetBarang = "SELECT stok, harga_jual FROM barang WHERE id_barang = ? FOR UPDATE";
                  $stmtGetBarang = $config->prepare($sqlGetBarang);

                  $sqlUpdateStok = "UPDATE barang SET stok = ? WHERE id_barang = ?";
                  $stmtUpdateStok = $config->prepare($sqlUpdateStok);

                  for ($i = 0; $i < $nItems; $i++) {
                      $barangId = (string)($idBarangList[$i] ?? '');
                      $qty = max(0, (int)($jumlahList[$i] ?? 0));
                      $subtotal = (float)($totalList[$i] ?? 0.0);

                      if ($barangId === '' || $qty <= 0) {
                          // skip invalid
                          continue;
                      }

                      // cek stok sekarang (lock row)
                      $stmtGetBarang->execute([$barangId]);
                      $rowBarang = $stmtGetBarang->fetch(PDO::FETCH_ASSOC);
                      if (!$rowBarang) {
                          throw new Exception("Barang $barangId tidak ditemukan.");
                      }

                      $stokSekarang = (int)$rowBarang['stok'];
                      if ($stokSekarang < $qty) {
                          throw new Exception("Stok barang {$barangId} tidak mencukupi (tersisa: {$stokSekarang}).");
                      }

                      // masukkan detail
                      $stmtDet->execute([$id_penjualan, $barangId, $qty, $subtotal]);

                      // insert riwayat ke tabel nota (dipakai dashboard & laporan)
                      $sqlNota = "INSERT INTO nota (id_barang, id_member, jumlah, total, tanggal_input, periode)
                                  VALUES (?, ?, ?, ?, ?, ?)";
                      $stmtNota = $config->prepare($sqlNota);
                      $stmtNota->execute([
                          $barangId,
                          $id_member_main,
                          $qty,
                          $subtotal,
                          $now,
                          date('m-Y')
                      ]);

                      // update stok
                      $newStok = $stokSekarang - $qty;
                      $stmtUpdateStok->execute([$newStok, $barangId]);
                  }

                  // 3) commit jika semua ok
                  $config->commit();

                  // 4) Kosongkan keranjang
                  // NOTE: implementasi ini menghapus SEMUA baris penjualan_detail lama (jika Anda menggunakan
                  // penjualan_detail sebagai 'cart' sebelum checkout). Jika Anda punya cart per-user, ganti
                  // kondisi DELETE agar hanya menghapus baris cart milik kasir/penjualan tersebut.
                  $config->exec("DELETE FROM penjualan_detail");

                  echo '<script>alert("Belanjaan Berhasil Di Bayar !");window.location="index.php?page=jual"</script>';
                  exit;

              } catch (Exception $e) {
                  // rollback dan tampilkan pesan aman (jangan leak SQL)
                  if ($config->inTransaction()) $config->rollBack();
                  $msg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
                  echo '<script>alert("Transaksi gagal: '.$msg.'");window.location="index.php?page=jual#keranjang"</script>';
                  exit;
              }
          }
          ?>

          <form method="POST" action="index.php?page=jual&nota=yes#kasirnya">
            <?php echo csrf_field(); ?>
            <?php foreach($hasil_penjualan as $isi){;?>
            <input type="hidden" name="id_barang[]" value="<?= htmlspecialchars($isi['id_barang'], ENT_QUOTES, 'UTF-8');?>">
            <input type="hidden" name="id_member[]" value="<?= htmlspecialchars($isi['id_member'], ENT_QUOTES, 'UTF-8');?>">
            <input type="hidden" name="jumlah[]" value="<?= htmlspecialchars($isi['jumlah'], ENT_QUOTES, 'UTF-8');?>">
            <input type="hidden" name="total1[]" value="<?= htmlspecialchars($isi['total'], ENT_QUOTES, 'UTF-8');?>">
            <input type="hidden" name="tgl_input[]" value="<?= htmlspecialchars($isi['tanggal_input'], ENT_QUOTES, 'UTF-8');?>">
            <input type="hidden" name="periode[]" value="<?= htmlspecialchars(date('m-Y'), ENT_QUOTES, 'UTF-8');?>">
            <?php $no++; }?>
            <table class="table table-stripped">
              <tr>
                <td>Total Semua</td>
                <td><input type="text" class="form-control" name="total" value="<?= htmlspecialchars((string)$total_bayar, ENT_QUOTES, 'UTF-8');?>"></td>
                <td>Bayar</td>
                <td><input type="text" class="form-control" name="bayar" value="<?= htmlspecialchars((string)$bayar, ENT_QUOTES, 'UTF-8');?>"></td>
                <td><button class="btn btn-success"><i class="fa fa-shopping-cart"></i> Bayar</button>
                  <?php if($isNotaYes){?>
                  <a class="btn btn-danger" href="fungsi/hapus/hapus.php?penjualan=jual&csrf_token=<?php echo urlencode(csrf_get_token());?>"><b>RESET</b></a>
                  <?php }?>
                </td>
              </tr>
            </table>
          </form>

          <table class="table table-stripped">
            <tr>
              <td>Kembali</td>
              <td><input type="text" class="form-control" value="<?= htmlspecialchars((string)$hitung, ENT_QUOTES, 'UTF-8');?>"></td>
              <td></td>
              <td>
                <a href="print.php?nm_member=<?php echo urlencode($_SESSION['admin']['nm_member']);?>&bayar=<?php echo urlencode($bayar);?>&kembali=<?php echo urlencode($hitung);?>" target="_blank">
                  <button class="btn btn-secondary"><i class="fa fa-print"></i> Print Bukti Pembayaran</button>
                </a>
              </td>
            </tr>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ✅ AJAX pencarian otomatis -->
<script>
$(document).ready(function(){
  let timer = null;
  $("#cari").on("keyup", function(){
    clearTimeout(timer);
    var keyword = $(this).val();

    timer = setTimeout(function(){
      if(keyword.length > 0){
        $.ajax({
          type: "POST",
          url: "fungsi/edit/edit.php?cari_barang=yes",
          data:{ keyword: keyword, csrf_token: window.csrfToken || '' },
          beforeSend: function(){
            $("#hasil_cari").hide();
            $("#tunggu").html('<p style="color:green">Mencari...</p>');
          },
          success: function(html){
            $("#tunggu").html('');
            $("#hasil_cari").show().html(html);
          }
        });
      } else {
        $("#hasil_cari").html('');
      }
    }, 400); // jeda 400ms setelah user berhenti mengetik
  });
});
</script>
