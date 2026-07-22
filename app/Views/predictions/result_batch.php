<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold m-0 text-slate-800"><i class="fa-solid fa-list-check text-primary me-2"></i>Hasil Prediksi SVR (Batch Mode)</h4>
        <p class="text-muted small m-0">Ringkasan hasil peramalan untuk semua produk menggunakan parameter terpilih.</p>
    </div>
    <a href="/data-prediksi" class="btn btn-secondary px-4">
        <i class="fa-solid fa-arrow-left me-2"></i> Kembali ke Konfigurasi
    </a>
</div>

<div class="row g-4 mb-4">
    <!-- Parameters Card -->
    <div class="col-md-4">
        <div class="dashboard-card">
            <h5 class="fw-bold mb-4"><i class="fa-solid fa-sliders text-primary me-2"></i>Parameter Terpilih</h5>
            <ul class="list-unstyled mb-0" style="font-size: 0.95rem;">
                <li class="mb-3 d-flex justify-content-between">
                    <span class="text-muted">Tipe Kernel:</span>
                    <span class="badge bg-secondary-soft text-secondary px-2 py-1"><?= strtoupper($kernel) ?></span>
                </li>
                <li class="mb-3 d-flex justify-content-between">
                    <span class="text-muted">Parameter C:</span>
                    <span class="fw-bold text-slate-700"><?= $C ?></span>
                </li>
                <li class="mb-3 d-flex justify-content-between">
                    <span class="text-muted">Epsilon (&epsilon;):</span>
                    <span class="fw-bold text-slate-700"><?= $epsilon ?></span>
                </li>
                <li class="d-flex justify-content-between">
                    <span class="text-muted">Lag (Window):</span>
                    <span class="fw-bold text-slate-700"><?= $lag ?> minggu</span>
                </li>
            </ul>
        </div>
    </div>

    <!-- Batch Summary Metrics -->
    <div class="col-md-8">
        <div class="dashboard-card d-flex flex-column justify-content-between">
            <div>
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-circle-info text-primary me-2"></i>Informasi Proses</h5>
                <p class="text-slate-600 small mb-3">Model SVR telah dilatih secara independen untuk setiap produk yang memiliki riwayat penjualan cukup di database. Hasil estimasi stok barang untuk minggu berikutnya tercantum pada tabel di bawah.</p>
            </div>
            
            <?php
            $successCount = 0;
            $errorCount = 0;
            $avgMape = 0.0;
            $mapeSum = 0.0;
            
            foreach ($results as $res) {
                if ($res['status'] === 'success') {
                    $successCount++;
                    $mapeSum += $res['mape'];
                } else {
                    $errorCount++;
                }
            }
            if ($successCount > 0) {
                $avgMape = $mapeSum / $successCount;
            }
            ?>
            <div class="row g-3 text-center mt-2">
                <div class="col-md-4">
                    <div class="p-3 bg-success-soft rounded-3">
                        <small class="text-muted text-xs d-block mb-1">PRODUK BERHASIL</small>
                        <h4 class="fw-bold text-success m-0"><?= $successCount ?></h4>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 bg-danger-soft rounded-3">
                        <small class="text-muted text-xs d-block mb-1">PRODUK GAGAL</small>
                        <h4 class="fw-bold text-danger m-0"><?= $errorCount ?></h4>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 bg-primary-soft rounded-3">
                        <small class="text-muted text-xs d-block mb-1">RATA-RATA MAPE</small>
                        <h4 class="fw-bold text-primary m-0"><?= $successCount > 0 ? round($avgMape, 2) . '%' : '-' ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="dashboard-card mb-4">
    <h5 class="fw-bold mb-4"><i class="fa-solid fa-table-list text-primary me-2"></i>Daftar Estimasi Stok Semua Produk</h5>
    
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Akurasi (MAPE)</th>
                    <th>Minggu Target</th>
                    <th>Estimasi Persediaan</th>
                    <th>Status SVR</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $res) : ?>
                    <tr>
                        <td class="fw-bold text-slate-700"><?= $res['product']['code'] ?></td>
                        <td><?= $res['product']['name'] ?></td>
                        <td>
                            <?php if ($res['status'] === 'success') : ?>
                                <span class="fw-bold text-slate-800"><?= $res['mape'] ?>%</span>
                                <br>
                                <?php
                                if ($res['mape'] < 10) {
                                    echo '<span class="badge bg-success-soft text-success px-2 py-0.5 text-xs">Sangat Baik</span>';
                                } elseif ($res['mape'] <= 20) {
                                    echo '<span class="badge bg-info-soft text-info px-2 py-0.5 text-xs">Baik</span>';
                                } elseif ($res['mape'] <= 50) {
                                    echo '<span class="badge bg-warning-soft text-warning px-2 py-0.5 text-xs">Wajar</span>';
                                } else {
                                    echo '<span class="badge bg-danger-soft text-danger px-2 py-0.5 text-xs">Buruk</span>';
                                }
                                ?>
                                <?php if (!empty($res['warning'])) : ?>
                                    <span class="d-block text-warning text-xs mt-1" style="font-size:0.75rem;"><i class="fa-solid fa-circle-exclamation"></i> <?= $res['warning'] ?></span>
                                <?php endif; ?>
                            <?php else : ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="fw-bold text-slate-700"><?= $res['status'] === 'success' ? $res['forecast_period'] : '-' ?></span>
                        </td>
                        <td>
                            <?php if ($res['status'] === 'success') : ?>
                                <h6 class="fw-bold text-primary mb-1"><?= $res['forecast_value'] ?> unit</h6>
                                <small class="text-muted text-xs">Rekomendasi persediaan</small>
                            <?php else : ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($res['status'] === 'success') : ?>
                                <span class="badge bg-success px-2 py-1 text-white"><i class="fa-solid fa-circle-check me-1"></i> Sukses</span>
                            <?php else : ?>
                                <span class="badge bg-danger px-2 py-1 text-white" data-bs-toggle="tooltip" title="<?= $res['message'] ?>">
                                    <i class="fa-solid fa-triangle-exclamation me-1"></i> Gagal
                                </span>
                                <span class="d-block text-xs text-danger mt-1" style="font-size:0.75rem;"><?= $res['message'] ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
