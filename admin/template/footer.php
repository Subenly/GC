    </div>
    <!-- /.container-fluid -->

    </div>
    <!-- End of Main Content -->
    <!-- Footer -->
    <footer class="sticky-footer bg-white">
        <div class="container my-auto">
            <div class="copyright text-center my-auto">
                <span>
                    <?php echo date('Y');?> - Sistem Penjualan Barang Berbasis Web |
                     <b><a href="https://codekop.com" target="_blank">-</a></b>
                </span>
            </div>
        </div>
    </footer>
    <!-- End of Footer -->

    </div>
    <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->

    <!-- Scroll to Top Button-->
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>
    <!-- Custom scripts for all pages-->
    <script src="sb-admin/js/sb-admin-2.min.js"></script>
    <script src="sb-admin/vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="sb-admin/vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Datatable Init -->
    <script>
    $(function () {
        $("#example1").DataTable();
        $("#example2").DataTable();
    });
    </script>

    <!-- Chart.js Dashboard -->
    <?php if (!empty($labels) && !empty($values)) : ?>
    <script>
    const labels = <?= json_encode($labels); ?>;
    const values = <?= json_encode($values); ?>;

    const ctx = document.getElementById('salesChart')?.getContext('2d');

    if (ctx) {
        const salesChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Total Penjualan',
                    data: values,
                    borderColor: '#4e73df',
                    backgroundColor: 'rgba(78,115,223,0.1)',
                    tension: 0.3,
                    fill: true,
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { 
                    legend: { display: false }
                },
                scales: {
                    y: { ticks: { callback: v => 'Rp ' + v.toLocaleString('id-ID') } },
                    x: { grid: { display: false } }
                }
            }
        });

        // Resize ketika sidebar di toggle
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            setTimeout(() => salesChart.resize(), 300);
        });

        document.getElementById('filterPeriode').addEventListener('change', function() {
            const value = this.value;
            window.location.href = `index.php?page=dashboard&periode=${value}`;
        });
    }
    </script>
    <?php endif; ?>

    <!-- Notifikasi Stok Rendah -->
    <?php
    $sql = "SELECT COUNT(*) as jml FROM barang WHERE stok <= 3";
    $row = $config->prepare($sql);
    $row->execute();
    $q = $row->fetch(PDO::FETCH_ASSOC);

    if ($q['jml'] > 0) :
    ?>
    <script>
    $(document).ready(function () {
        $.gritter.add({
            title: 'Peringatan !',
            text: 'Ada barang dengan stok kurang dari 3. Silahkan restock!',
            image: 'assets/img/seru.png',
            sticky: true,
            class_name: 'my-sticky-class'
        });
    });
    </script>
    <?php endif; ?>

    <!-- Alert Fade Effect -->
    <script>
    $(".alert-danger, .alert-success, .alert-warning").each(function () {
        const el = $(this);
        setTimeout(() => el.fadeIn('slow'), 500);
        setTimeout(() => el.fadeOut('slow'), 5000);
    });
    </script>

    <!-- Modal Handler -->
    <script>
    $(".modal-create, .bg-shadow").hide();

    function clickModals() {
        $(".bg-shadow").fadeIn();
        $(".modal-create").fadeIn();
    }

    function cancelModals() {
        $(".modal-create").hide();
        $(".bg-shadow").hide();
        $(".modal-view")?.fadeIn();
    }
    </script>

   </body>

   </html>