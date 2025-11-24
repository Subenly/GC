<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

role_require(['owner']);

// === Query data utama ===
$sql = "SELECT * FROM barang WHERE stok <= 3";
$row = $config->prepare($sql);
$row->execute();
$r = $row->rowCount();

$hasil_barang = $lihat->barang_row();
$hasil_kategori = $lihat->kategori_row();
$stok = $lihat->barang_stok_row();
$jual = $lihat->jual_row();

// === Top Product (produk terlaris) ===
$topProduk = $config->prepare("
    SELECT b.nama_barang, SUM(n.jumlah) AS total_terjual
    FROM nota n
    JOIN barang b ON n.id_barang = b.id_barang
    GROUP BY n.id_barang
    ORDER BY total_terjual DESC
    LIMIT 5
");
$topProduk->execute();
$topList = $topProduk->fetchAll(PDO::FETCH_ASSOC);

// Ambil total penjualan per minggu
$query = $config->prepare("
  SELECT WEEK(tanggal_input) AS minggu, SUM(total) AS total
  FROM penjualan
  GROUP BY WEEK(tanggal_input)
  ORDER BY minggu ASC
");
$query->execute();
$data = $query->fetchAll(PDO::FETCH_ASSOC);

// Siapkan label dan data untuk chart
$labels = array_map(fn($r) => 'Minggu ' . $r['minggu'], $data);
$values = array_column($data, 'total');

// Default ambil per minggu
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'week';

if ($filter == 'month') {
    $sql = "
        SELECT DATE_FORMAT(tanggal_input, '%Y-%m') AS label, SUM(total) AS total
        FROM penjualan
        GROUP BY DATE_FORMAT(tanggal_input, '%Y-%m')
        ORDER BY label ASC
    ";
} elseif ($filter == 'year') {
    $sql = "
        SELECT YEAR(tanggal_input) AS label, SUM(total) AS total
        FROM penjualan
        GROUP BY YEAR(tanggal_input)
        ORDER BY label ASC
    ";
} else {
    // week
    $sql = "
        SELECT WEEK(tanggal_input) AS label, SUM(total) AS total
        FROM penjualan
        GROUP BY WEEK(tanggal_input)
        ORDER BY label ASC
    ";
}

$stmt = $config->prepare($sql);
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$labels = array_column($data, 'label');
$values = array_column($data, 'total');

// === Risk Management (stok rendah & kadaluarsa) ===
$riskQuery = $config->prepare("
  SELECT nama_barang, stok, tanggal_kadaluarsa
  FROM barang
  WHERE stok <= 3 OR (tanggal_kadaluarsa IS NOT NULL AND tanggal_kadaluarsa <= DATE_ADD(CURDATE(), INTERVAL 7 DAY))
  ORDER BY tanggal_kadaluarsa ASC
  LIMIT 5
");
$riskQuery->execute();
$riskList = $riskQuery->fetchAll(PDO::FETCH_ASSOC);

$aktivitas = $lihat->aktivitas_terbaru();
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $weeks = floor($diff->days / 7);
    $days  = $diff->days - ($weeks * 7); 

    // Buat array nilai waktu
    $string = [
        'y' => $diff->y,
        'm' => $diff->m,
        'w' => $weeks,
        'd' => $days,
        'h' => $diff->h,
        'i' => $diff->i,
        's' => $diff->s,
    ];

    // Label untuk output
    $labels = [
        'y' => 'tahun',
        'm' => 'bulan',
        'w' => 'minggu',
        'd' => 'hari',
        'h' => 'jam',
        'i' => 'menit',
        's' => 'detik',
    ];

    $result = [];
    foreach ($string as $k => $v) {
        if ($v > 0) {
            $result[] = "$v {$labels[$k]}";
        }
    }

    if (!$full) {
        $result = array_slice($result, 0, 1);
    }
    
    return $result ? $result[0] . ' lalu' : 'baru saja';
}

// --- Default filter (minggu ini)
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'week';

if ($filter == 'week') {
  $range = "YEARWEEK(tanggal_input, 1) = YEARWEEK(CURDATE(), 1)";
  $periode = "Minggu Ini";
} elseif ($filter == 'month') {
  $range = "MONTH(tanggal_input) = MONTH(CURDATE()) AND YEAR(tanggal_input) = YEAR(CURDATE())";
  $periode = "Bulan Ini";
} else {
  $range = "YEAR(tanggal_input) = YEAR(CURDATE())";
  $periode = "Tahun Ini";
}

// --- Query Pendapatan Kotor (total semua transaksi)
$sqlKotor = $config->prepare("
   SELECT SUM(total) AS pendapatan_kotor
   FROM penjualan
   WHERE $range
");
$sqlKotor->execute();
$dataKotor = $sqlKotor->fetch(PDO::FETCH_ASSOC);
$pendapatanKotor = (float)($dataKotor['pendapatan_kotor'] ?? 0);

// --- Query Pendapatan Bersih (penjualan - modal)
$sqlModal = $config->prepare("
   SELECT SUM(n.jumlah * b.harga_beli) AS total_modal
   FROM nota n
   JOIN barang b ON n.id_barang = b.id_barang
   WHERE $range
");
$sqlModal->execute();
$dataModal = $sqlModal->fetch(PDO::FETCH_ASSOC);
$totalModal = (float)($dataModal['total_modal'] ?? 0);

$pendapatanBersih = $pendapatanKotor - $totalModal;

?>

<!-- ======== Dashboard Start ======== -->
<div class="dashboard-container">

  <!-- Judul Halaman -->
  <div class="dashboard-header mb-4">
    <h3 class="fw-bold">Dashboard</h3>
    <p class="text-muted">Selamat datang di sistem informasi kasir GigaCashier</p>
  </div>

  <!-- Notifikasi stok minim -->
  <?php if ($r > 0): ?>
  <div class="alert alert-warning d-flex align-items-center" role="alert">
    <i class="fas fa-exclamation-triangle me-2"></i>
    <div>
      Ada <b style="color:red;"><?php echo $r; ?></b> barang yang stoknya hampir habis!
      <a href="index.php?page=barang&stok=yes" class="alert-link">Cek stok sekarang</a>
    </div>
  </div>
  <?php endif; ?>

  <!-- Statistik Utama -->
  <div class="stats-grid">
    <a href="index.php?page=barang" class="text-decoration-none" style="color: inherit;">
      <div class="stat-card bg-white shadow-sm rounded">
        <div class="stat-icon bg-primary text-white">
          <i class="fas fa-cubes"></i>
        </div>
        <div class="stat-info">
          <h6>Total Barang</h6>
          <h3><?php echo number_format($hasil_barang); ?></h3>
        </div>
      </div>
    </a>

    <a href="index.php?page=laporan" class="text-decoration-none" style="color: inherit;">
      <div class="stat-card bg-white shadow-sm rounded">
        <div class="stat-icon bg-success text-white">
          <i class="fas fa-chart-bar"></i>
        </div>
        <div class="stat-info">
          <h6>Total Stok</h6>
          <h3><?php echo number_format($stok['jml']); ?></h3>
        </div>
      </div>
    </a>

    <a href="index.php?page=laporan" class="text-decoration-none" style="color: inherit;">
      <div class="stat-card bg-white shadow-sm rounded">
        <div class="stat-icon bg-info text-white">
          <i class="fas fa-upload"></i>
        </div>
        <div class="stat-info">
          <h6>Telah Terjual</h6>
          <h3><?php echo number_format($jual['stok'] ?? 0); ?></h3>
        </div>
      </div>
    </a>

    <a href="index.php?page=kategori" class="text-decoration-none" style="color: inherit;">
      <div class="stat-card bg-white shadow-sm rounded">
        <div class="stat-icon bg-warning text-white">
          <i class="fas fa-bookmark"></i>
        </div>
        <div class="stat-info">
          <h6>Kategori Barang</h6>
          <h3><?php echo number_format($hasil_kategori); ?></h3>
        </div>
      </div>
    </a>

  </div>

  <!-- Placeholder Section (Chart & Table) -->
  <div class="dashboard-section mt-5">
    <div class="row">
      <!-- Grafik Penjualan -->
        <div class="col-12 mb-4">
            <div class="card shadow-sm rounded p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Grafik Penjualan</h5>
                <form method="GET" class="d-inline">
                    <input type="hidden" name="page" value="dashboard">
                      <select name="filter" class="form-select form-select-sm" onchange="this.form.submit()">
                          <option value="week"  <?= ($filter=='week')?'selected':''; ?>>Per Minggu</option>
                          <option value="month" <?= ($filter=='month')?'selected':''; ?>>Per Bulan</option>
                          <option value="year"  <?= ($filter=='year')?'selected':''; ?>>Per Tahun</option>
                      </select>
                </form>
                </div>
                <div style="height: 350px;">
                <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>
    </div>
  </div>

  <div class="row mt-4">

      <!-- KOLOM KIRI: Ringkasan Pendapatan (Lebar Besar) -->
      <div class="col-md-8">

          <!-- Pendapatan Section -->
          <div class="dashboard-section mb-4">
              <div class="d-flex justify-content-between align-items-center mb-3">
                  <h5><i class="fas fa-coins me-2"></i>Ringkasan Pendapatan</h5>

                  <form method="GET" class="d-inline">
                      <select name="filter" class="form-select form-select-sm d-inline-block w-auto"
                              onchange="this.form.submit()">
                          <option value="week" <?php echo ($filter == 'week') ? 'selected' : ''; ?>>Per Minggu</option>
                          <option value="month" <?php echo ($filter == 'month') ? 'selected' : ''; ?>>Per Bulan</option>
                          <option value="year" <?php echo ($filter == 'year') ? 'selected' : ''; ?>>Per Tahun</option>
                      </select>
                  </form>
              </div>

              <div class="row">

                  <!-- Pendapatan Kotor (FULL WIDTH) -->
                  <div class="col-md-12 mb-4">
                      <div class="card shadow-sm p-3 border-left-warning">
                          <h6 class="text-muted">Pendapatan Kotor (<?php echo $periode; ?>)</h6>
                          <h3 class="fw-bold text-warning mt-2">
                              Rp <?php echo number_format($pendapatanKotor, 0, ',', '.'); ?>
                          </h3>
                      </div>
                  </div>

                  <!-- Pendapatan Bersih (FULL WIDTH) -->
                  <div class="col-md-12 mb-4">
                      <div class="card shadow-sm p-3 border-left-success">
                          <h6 class="text-muted">Pendapatan Bersih (<?php echo $periode; ?>)</h6>
                          <h3 class="fw-bold text-success mt-2">
                              Rp <?php echo number_format($pendapatanBersih, 0, ',', '.'); ?>
                          </h3>
                      </div>
                  </div>

              </div>
          </div>

      </div>

      <!-- KOLOM KANAN: Aktivitas Terbaru -->
      <div class="col-md-4 mb-4">
        <div class="card shadow-sm rounded p-3">
          <h5 class="mb-3"><i class="fas fa-history me-2"></i>Aktivitas Terbaru</h5>
          <ul class="list-group list-group-flush">

            <?php foreach ($aktivitas as $act) : ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <?= htmlspecialchars($act['pesan'], ENT_QUOTES, 'UTF-8'); ?>

              <span class="badge bg-<?= $act['badge']; ?> rounded-pill" style="color:white;">
                <?= time_elapsed_string($act['waktu']); ?>
              </span>
            </li>
            <?php endforeach; ?>

            <?php if (count($aktivitas) === 0): ?>
            <li class="list-group-item text-muted">Belum ada aktivitas.</li>
            <?php endif; ?>

          </ul>
        </div>
      </div>

  </div>

    <!-- Top Product & Risk Management -->
  <div class="row mt-4">
    <!-- Top Product -->
    <div class="col-md-7 mb-4">
      <div class="card shadow-sm rounded p-3">
        <h5 class="mb-3"><i class="fas fa-trophy me-2"></i>Top Product</h5>
        <table class="table table-sm table-hover">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Nama Barang</th>
              <th>Total Terjual</th>
            </tr>
          </thead>
          <tbody>
            <?php $i=1; foreach ($topList as $p): ?>
            <tr>
              <td><?php echo $i++; ?></td>
              <td><?php echo htmlspecialchars($p['nama_barang']); ?></td>
              <td><?php echo number_format($p['total_terjual']); ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Risk Management -->
    <div class="col-md-5 mb-4">
      <div class="card shadow-sm rounded p-3">
        <h5 class="mb-3"><i class="fas fa-exclamation-circle me-2"></i>Risk Management</h5>
        <table class="table table-sm table-hover">
          <thead class="table-light">
            <tr>
              <th>Nama Barang</th>
              <th>Stok</th>
              <th>Kadaluarsa</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($riskList) > 0): ?>
              <?php foreach ($riskList as $r): ?>
              <tr class="<?php echo ($r['stok'] <= 3) ? 'table-warning' : 'table-danger'; ?>">
                <td><?php echo htmlspecialchars($r['nama_barang']); ?></td>
                <td><?php echo $r['stok']; ?></td>
                <td><?php echo $r['tanggal_kadaluarsa'] ?: '-'; ?></td>
              </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada risiko terdeteksi</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>