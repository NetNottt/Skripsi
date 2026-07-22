<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<div class="dashboard-card mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h5 class="fw-bold m-0"><i class="fa-solid fa-percent text-primary me-2"></i>Evaluasi Akurasi Prediksi (MAPE)</h5>
            <small class="text-muted">Riwayat log model pelatihan SVR beserta tingkat akurasi Mean Absolute Percentage Error (MAPE)</small>
        </div>
        <a href="/data-prediksi" class="btn btn-primary">
            <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Mulai Prediksi Baru
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Waktu Latih</th>
                    <th>Kode</th>
                    <th>Nama Produk</th>
                    <th>Minggu Target</th>
                    <th>Kernel</th>
                    <th>Hyperparameters</th>
                    <th>Hasil Prediksi</th>
                    <th>Akurasi MAPE</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($predictions)) : ?>
                    <tr>
                        <td colspan="9" class="text-center py-5">
                            <i class="fa-solid fa-square-poll-vertical fa-3x text-muted mb-3"></i>
                            <h6 class="text-slate-600 fw-bold">Belum ada riwayat perhitungan prediksi</h6>
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($predictions as $pred) : ?>
                        <tr>
                            <td class="text-muted small"><?= date('d-m-Y H:i', strtotime($pred['created_at'])) ?></td>
                            <td class="fw-bold text-slate-700"><?= $pred['product_code'] ?></td>
                            <td><?= $pred['product_name'] ?></td>
                            <td class="fw-bold text-primary"><?= $pred['prediction_period'] ?></td>
                            <td>
                                <span class="badge bg-secondary-soft text-secondary px-2 py-1">
                                    <?= strtoupper($pred['kernel']) ?>
                                </span>
                            </td>
                            <td class="small text-muted">
                                C = <?= $pred['c_parameter'] ?> | &epsilon; = <?= $pred['epsilon'] ?>
                                <?php if ($pred['kernel'] === 'rbf') : ?>
                                    | &gamma; = <?= $pred['gamma'] ?: 'auto' ?>
                                <?php elseif ($pred['kernel'] === 'polynomial') : ?>
                                    | d = <?= $pred['degree'] ?>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold"><?= round($pred['predicted_quantity']) ?> unit</td>
                            <td class="fw-bold">
                                <?php if ($pred['mape'] <= 10) : ?>
                                    <span class="badge bg-success-soft text-success px-3 py-2" style="border-radius:6px;">
                                        <?= $pred['mape'] ?>% (Sangat Akurat)
                                    </span>
                                <?php elseif ($pred['mape'] <= 20) : ?>
                                    <span class="badge bg-info-soft text-info px-3 py-2" style="border-radius:6px;">
                                        <?= $pred['mape'] ?>% (Akurat)
                                    </span>
                                <?php else : ?>
                                    <span class="badge bg-warning-soft text-warning px-3 py-2" style="border-radius:6px;">
                                        <?= $pred['mape'] ?>% (Cukup)
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="/data-prediksi/detail/<?= $pred['id'] ?>" class="btn btn-sm btn-outline-primary py-1 px-3">
                                    <i class="fa-solid fa-eye me-1"></i> Detail
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
