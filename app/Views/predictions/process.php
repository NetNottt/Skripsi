<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<div class="row g-4">
    <!-- Configuration Form -->
    <div class="col-md-7">
        <div class="dashboard-card">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-gears text-primary me-2"></i>Konfigurasi SVR</h5>
            <p class="text-muted small mb-4">Pilih produk dan tentukan parameter hyperparameter SVR untuk melakukan prediksi stok persediaan minggu depan.</p>
            
            <form action="/data-prediksi/proses" method="POST">
                <?= csrf_field() ?>
                
                <!-- Product Selection -->
                <div class="mb-4">
                    <label class="form-label fw-bold small">Pilih Produk Sasaran</label>
                    <select class="form-select" id="productId" name="product_id" required>
                        <option value="">Pilih Produk...</option>
                        <option value="all">Semua Produk (Prediksi Batch)</option>
                        <?php foreach ($products as $prod) : ?>
                            <option value="<?= $prod['id'] ?>"><?= $prod['code'] ?> - <?= $prod['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="row g-3 mb-3">
                    <!-- Kernel Selection -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Tipe Kernel</label>
                        <select class="form-select" id="kernel" name="kernel" required>
                            <option value="linear">Linear Kernel</option>
                            <option value="rbf" selected>RBF (Radial Basis Function)</option>
                            <option value="polynomial">Polynomial Kernel</option>
                        </select>
                    </div>

                    <!-- Lag Value -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Lag (Ukuran Jendela Waktu)</label>
                        <input type="number" class="form-control" name="lag" min="1" max="12" value="3" required>
                        <small class="text-muted text-xs">Jumlah minggu historis sebagai input (X).</small>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <!-- C Parameter -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Parameter C (Regularisasi)</label>
                        <input type="number" class="form-control" name="C" step="0.1" min="0.1" value="1.0" required>
                        <small class="text-muted text-xs">Semakin besar C, toleransi error melanggar batas semakin kecil.</small>
                    </div>

                    <!-- Epsilon Tube -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Epsilon (&epsilon;)</label>
                        <input type="number" class="form-control" name="epsilon" step="0.01" min="0.001" value="0.1" required>
                        <small class="text-muted text-xs">Lebar tabung toleransi loss di sekitar fungsi regresi.</small>
                    </div>
                </div>

                <!-- Extra Dynamic Params depending on Kernel -->
                <div class="row g-3 mb-4">
                    <!-- Gamma (for RBF) -->
                    <div class="col-md-6 d-none" id="gammaContainer">
                        <label class="form-label fw-bold small">Gamma (&gamma;)</label>
                        <input type="number" class="form-control" name="gamma" step="0.001" min="0.0001" placeholder="Auto (1 / fitur)">
                        <small class="text-muted text-xs">Biarkan kosong untuk default auto.</small>
                    </div>

                    <!-- Degree (for Polynomial) -->
                    <div class="col-md-6 d-none" id="degreeContainer">
                        <label class="form-label fw-bold small">Derajat Polinomial (d)</label>
                        <input type="number" class="form-control" name="degree" min="1" max="10" value="3">
                    </div>

                    <!-- Coef0 (for Polynomial) -->
                    <div class="col-md-6 d-none" id="coef0Container">
                        <label class="form-label fw-bold small">Koefisien Independen (c)</label>
                        <input type="number" class="form-control" name="coef0" step="0.1" value="1.0">
                    </div>
                </div>


                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg text-white">
                        <i class="fa-solid fa-wand-magic-sparkles me-2"></i> Latih Model & Prediksi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- History Preview Panel -->
    <div class="col-md-5">
        <div class="dashboard-card">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Histori Penjualan Mingguan</h5>
            <p class="text-muted small">Pilih barang di sebelah kiri untuk melihat ringkasan volume penjualan mingguan terdaftar sebelum memproses model prediksi.</p>
            
            <div id="historyPreview">
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-chart-bar fa-3x mb-3 text-light"></i>
                    <p class="small">Belum ada produk terpilih.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const kernelSelect = document.getElementById('kernel');
    const gammaContainer = document.getElementById('gammaContainer');
    const degreeContainer = document.getElementById('degreeContainer');
    const coef0Container = document.getElementById('coef0Container');

    function toggleKernelParams() {
        const val = kernelSelect.value;
        if (val === 'linear') {
            gammaContainer.classList.add('d-none');
            degreeContainer.classList.add('d-none');
            coef0Container.classList.add('d-none');
        } else if (val === 'rbf') {
            gammaContainer.classList.remove('d-none');
            degreeContainer.classList.add('d-none');
            coef0Container.classList.add('d-none');
        } else if (val === 'polynomial') {
            gammaContainer.classList.add('d-none');
            degreeContainer.classList.remove('d-none');
            coef0Container.classList.remove('d-none');
        }
    }

    kernelSelect.addEventListener('change', toggleKernelParams);
    toggleKernelParams(); // run initially

    // AJAX history loader
    const productSelect = document.getElementById('productId');
    const historyPreview = document.getElementById('historyPreview');

    productSelect.addEventListener('change', function () {
        const pId = productSelect.value;
        if (!pId) {
            historyPreview.innerHTML = `
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-chart-bar fa-3x mb-3 text-light"></i>
                    <p class="small">Belum ada produk terpilih.</p>
                </div>
            `;
            return;
        }

        if (pId === 'all') {
            historyPreview.innerHTML = `
                <div class="alert alert-primary border-0 text-xs mb-3 shadow-sm" style="border-radius:var(--border-radius-md)">
                    <i class="fa-solid fa-list-check me-2"></i> <strong>Mode Prediksi Batch</strong> Aktif.
                </div>
                <div class="p-3 bg-light rounded text-slate-700 text-sm">
                    <p class="mb-0">Sistem akan melatih model SVR dan meramalkan persediaan minggu depan untuk <strong>semua produk terdaftar</strong> secara otomatis.</p>
                </div>
            `;
            return;
        }

        historyPreview.innerHTML = `
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="text-muted small mt-2">Mengambil riwayat penjualan...</p>
            </div>
        `;

        fetch(`/data-prediksi/history/${pId}`)
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success' && res.data.length > 0) {
                    let rows = '';
                    res.data.forEach(item => {
                        rows += `
                            <tr>
                                <td class="fw-bold text-slate-700">${item.year_month}</td>
                                <td class="text-end fw-bold text-primary">${item.total_qty} unit</td>
                            </tr>
                        `;
                    });

                    historyPreview.innerHTML = `
                        <div class="alert alert-info border-0 text-xs mb-3 shadow-sm" style="border-radius:var(--border-radius-md)">
                            <i class="fa-solid fa-database me-2"></i> Ditemukan <strong>${res.data.length} minggu</strong> histori penjualan.
                        </div>
                        <div class="table-responsive" style="max-height: 400px; overflow-y:auto;">
                            <table class="table table-sm align-middle">
                                <thead class="sticky-top bg-light">
                                    <tr>
                                        <th>Minggu</th>
                                        <th class="text-end">Volume Penjualan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${rows}
                                </tbody>
                            </table>
                        </div>
                    `;
                } else {
                    historyPreview.innerHTML = `
                        <div class="alert alert-warning border-0 text-xs mb-3 shadow-sm" style="border-radius:var(--border-radius-md)">
                            <i class="fa-solid fa-circle-exclamation me-2"></i> Produk ini <strong>tidak memiliki data penjualan</strong> terdaftar. Harap tambahkan data transaksi penjualan di menu Data Penjualan terlebih dahulu.
                        </div>
                    `;
                }
            })
            .catch(err => {
                historyPreview.innerHTML = `<div class="alert alert-danger">Koneksi gagal saat memuat histori.</div>`;
            });
    });
});
</script>

<?= $this->endSection() ?>
