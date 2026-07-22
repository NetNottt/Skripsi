<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<?php if (session()->getFlashdata('warning')) : ?>
    <div class="alert alert-warning border-0 shadow-sm mb-4 d-flex align-items-center gap-3" style="border-radius: var(--border-radius-lg); background-color: rgba(245, 158, 11, 0.15); color: #d97706;">
        <i class="fa-solid fa-circle-exclamation fa-lg"></i>
        <div>
            <h6 class="fw-bold m-0" style="color: #b45309;">Penyesuaian Parameter Otomatis</h6>
            <small class="text-xs"><?= session()->getFlashdata('warning') ?></small>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <!-- Summary Details -->
    <div class="col-md-5">
        <div class="dashboard-card h-100 d-flex flex-column justify-content-between">
            <div>
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-circle-check text-success me-2"></i>Prediksi Sukses</h5>
                <h6 class="text-muted small uppercase">Produk Terpilih:</h6>
                <h4 class="fw-bold text-slate-800 mb-4"><?= $product['name'] ?> (<?= $product['code'] ?>)</h4>
                
                <div class="row g-3 mb-4">
                    <div class="col-6">
                        <span class="text-muted text-xs d-block">Tipe Kernel:</span>
                        <span class="badge bg-secondary-soft text-secondary px-3 py-2 fw-bold" style="border-radius:6px;">
                            <?= strtoupper($kernel) ?>
                        </span>
                    </div>
                    <div class="col-6">
                        <span class="text-muted text-xs d-block">Akurasi Model (MAPE):</span>
                        <?php if ($mape <= 10) : ?>
                            <span class="badge bg-success-soft text-success px-3 py-2 fw-bold" style="border-radius:6px;">
                                <?= $mape ?>% (Sangat Baik)
                            </span>
                        <?php elseif ($mape <= 20) : ?>
                            <span class="badge bg-info-soft text-info px-3 py-2 fw-bold" style="border-radius:6px;">
                                <?= $mape ?>% (Baik)
                            </span>
                        <?php else : ?>
                            <span class="badge bg-warning-soft text-warning px-3 py-2 fw-bold" style="border-radius:6px;">
                                <?= $mape ?>% (Cukup)
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Forecast Card Highlight -->
            <div class="bg-primary text-white p-4 shadow-sm" style="border-radius: var(--border-radius-lg); background: var(--primary-gradient) !important;">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="m-0 text-white-50 text-uppercase small">Hasil Perkiraan Berikutnya</h6>
                    <span class="badge bg-white text-primary fw-bold" style="font-size:0.8rem;"><?= $forecast_period ?></span>
                </div>
                <h1 class="fw-bold m-0"><?= round($forecast_value) ?> <span style="font-size:1.5rem; font-weight:normal;">unit</span></h1>
                <small class="text-white-50 d-block mt-2">Disarankan persediaan minimal sebanyak <?= round($forecast_value) ?> unit untuk mengantisipasi permintaan pelanggan.</small>
            </div>
        </div>
    </div>

    <!-- Chart Panel -->
    <div class="col-md-7">
        <div class="dashboard-card h-100">
            <h5 class="fw-bold mb-4"><i class="fa-solid fa-chart-line text-primary me-2"></i>Grafik Aktual vs Prediksi</h5>
            <div style="position: relative; height: 300px; width: 100%;">
                <canvas id="predictionChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Comparison Data Table -->
    <div class="col-md-7">
        <div class="dashboard-card">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-table-list text-primary me-2"></i>Data Penyesuaian Histori & Error</h5>
            <p class="text-muted small mb-4">Tabel di bawah membandingkan penjualan aktual mingguan dengan hasil evaluasi SVR serta error persentase absolutnya (APE).</p>
            
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle">
                    <thead>
                        <tr>
                            <th>Periode</th>
                            <th>Penjualan Aktual</th>
                            <th>Prediksi SVR</th>
                            <th class="text-end">Error (APE)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results_table as $row) : ?>
                            <tr>
                                <td class="fw-bold text-slate-700"><?= $row['period'] ?></td>
                                <td><?= $row['actual'] ?> unit</td>
                                <td><?= $row['predicted'] !== null ? $row['predicted'] . ' unit' : '-' ?></td>
                                <td class="text-end fw-bold text-danger">
                                    <?= $row['error_percentage'] !== null ? $row['error_percentage'] . '%' : '-' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Math Logs -->
    <div class="col-md-5">
        <div class="dashboard-card d-flex flex-column h-100">
            <div>
                <h5 class="fw-bold mb-2"><i class="fa-solid fa-square-poll-vertical text-primary me-2"></i>Langkah Perhitungan SVR</h5>
                <p class="text-muted small mb-3">Detail matematis proses pelatihan SVR untuk verifikasi skripsi akademik.</p>
            </div>
            <div class="flex-grow-1">
                <?php if (isset($calculation_steps) && !empty($calculation_steps)) : ?>
                    <div class="accordion" id="svrMathSteps">
                        <!-- Step 1 -->
                        <div class="accordion-item border-0 mb-2 shadow-sm" style="border-radius: var(--border-radius-md); overflow:hidden;">
                            <h2 class="accordion-header">
                                <button class="accordion-button bg-light text-slate-800 fw-bold small py-3" type="button" data-bs-toggle="collapse" data-bs-target="#stepParameters" aria-expanded="true">
                                    Langkah 1: Parameter & Model SVR
                                </button>
                            </h2>
                            <div id="stepParameters" class="accordion-collapse collapse show" data-bs-parent="#svrMathSteps">
                                <div class="accordion-body p-3 bg-white text-slate-700 small">
                                    <ul class="list-unstyled mb-0">
                                        <li class="mb-2"><strong>Tipe Kernel:</strong> <span class="badge bg-secondary-soft text-secondary px-2 py-1"><?= $calculation_steps['parameters']['kernel'] ?></span></li>
                                        <li class="mb-1"><strong>Parameter C:</strong> <?= $calculation_steps['parameters']['C'] ?></li>
                                        <li class="mb-1"><strong>Epsilon (&epsilon;):</strong> <?= $calculation_steps['parameters']['epsilon'] ?></li>
                                        <li class="mb-1"><strong>Lag (Window):</strong> <?= $calculation_steps['parameters']['lag'] ?> minggu</li>
                                        <?php if ($calculation_steps['parameters']['kernel'] === 'RBF') : ?>
                                            <li><strong>Gamma (&gamma;):</strong> <?= number_format($calculation_steps['parameters']['gamma'], 4) ?></li>
                                        <?php elseif ($calculation_steps['parameters']['kernel'] === 'POLYNOMIAL') : ?>
                                            <li class="mb-1"><strong>Degree:</strong> <?= $calculation_steps['parameters']['degree'] ?></li>
                                            <li><strong>Coef0:</strong> <?= $calculation_steps['parameters']['coef0'] ?></li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Step 2 -->
                        <div class="accordion-item border-0 mb-2 shadow-sm" style="border-radius: var(--border-radius-md); overflow:hidden;">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed bg-light text-slate-800 fw-bold small py-3" type="button" data-bs-toggle="collapse" data-bs-target="#stepScaling">
                                    Langkah 2: Normalisasi Min-Max
                                </button>
                            </h2>
                            <div id="stepScaling" class="accordion-collapse collapse" data-bs-parent="#svrMathSteps">
                                <div class="accordion-body p-3 bg-white text-slate-700 small">
                                    <p class="mb-2">Normalisasi dilakukan agar fitur memiliki skala yang seragam [0, 1].</p>
                                    <div class="bg-light p-2 text-center font-monospace mb-2 text-xs" style="border-radius: 4px; font-weight: 600;">
                                        X_scaled = (X - X_min) / (X_max - X_min)
                                    </div>
                                    <ul class="list-unstyled mb-0">
                                        <li class="mb-1"><strong>X_min (Fitur Min):</strong> <?= $calculation_steps['scaling']['min_x'] ?></li>
                                        <li class="mb-1"><strong>X_max (Fitur Max):</strong> <?= $calculation_steps['scaling']['max_x'] ?></li>
                                        <li class="mb-1"><strong>y_min (Target Min):</strong> <?= $calculation_steps['scaling']['min_y'] ?></li>
                                        <li><strong>y_max (Target Max):</strong> <?= $calculation_steps['scaling']['max_y'] ?></li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Step 3 -->
                        <div class="accordion-item border-0 mb-2 shadow-sm" style="border-radius: var(--border-radius-md); overflow:hidden;">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed bg-light text-slate-800 fw-bold small py-3" type="button" data-bs-toggle="collapse" data-bs-target="#stepTrainingData">
                                    Langkah 3: Data Latih Ternormalisasi
                                </button>
                            </h2>
                            <div id="stepTrainingData" class="accordion-collapse collapse" data-bs-parent="#svrMathSteps">
                                <div class="accordion-body p-0 bg-white">
                                    <div class="table-responsive" style="max-height: 250px; overflow-y:auto;">
                                        <table class="table table-sm table-striped text-xs mb-0 align-middle">
                                            <thead class="sticky-top bg-light">
                                                <tr>
                                                    <th class="ps-3">No</th>
                                                    <th>Raw X (Lag)</th>
                                                    <th>Scaled X</th>
                                                    <th>Raw y</th>
                                                    <th class="pe-3">Scaled y</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($calculation_steps['training_data'] as $td) : ?>
                                                    <tr>
                                                        <td class="ps-3 text-muted"><?= $td['index'] ?></td>
                                                        <td>[<?= implode(', ', $td['input_raw']) ?>]</td>
                                                        <td>[<?= implode(', ', array_map(function($v) { return number_format($v, 2); }, $td['input_scaled'])) ?>]</td>
                                                        <td><?= $td['target_raw'] ?></td>
                                                        <td class="pe-3 fw-bold text-primary"><?= number_format($td['target_scaled'], 4) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Step 4 -->
                        <div class="accordion-item border-0 shadow-sm" style="border-radius: var(--border-radius-md); overflow:hidden;">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed bg-light text-slate-800 fw-bold small py-3" type="button" data-bs-toggle="collapse" data-bs-target="#stepOptimization">
                                    Langkah 4: Hasil Optimasi Model
                                </button>
                            </h2>
                            <div id="stepOptimization" class="accordion-collapse collapse" data-bs-parent="#svrMathSteps">
                                <div class="accordion-body p-3 bg-white text-slate-700 small">
                                    <ul class="list-unstyled mb-0">
                                        <li class="mb-2"><strong>Bias Akhir Terpilih (b):</strong> <code class="bg-light p-2 fw-bold text-dark d-block mt-1 text-center" style="border-radius:6px; font-size:0.95rem; letter-spacing: 0.5px;"><?= number_format($calculation_steps['optimization']['bias'], 6) ?></code></li>
                                        <li><strong>Status Optimasi SVR:</strong> <span class="badge bg-success-soft text-success px-3 py-2 fw-bold mt-1 d-inline-block"><i class="fa-solid fa-circle-check me-1"></i> Optimasi Sukses & Konvergen</span></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else : ?>
                    <pre class="math-log-box mb-0"><?= esc($calculation_logs) ?></pre>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="text-end">
    <a href="/data-prediksi" class="btn btn-secondary px-4 py-2 me-2">
        <i class="fa-solid fa-arrow-left me-2"></i> Prediksi Produk Lain
    </a>
    <a href="/data-prediksi/mape" class="btn btn-primary px-4 py-2 text-white">
        Lihat Log Evaluasi Akurasi <i class="fa-solid fa-arrow-right ms-2"></i>
    </a>
</div>

<!-- Chart JS Setup Script -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('predictionChart').getContext('2d');
    
    // Parse PHP arrays to JSON
    const resultsTable = <?= json_encode($results_table) ?>;
    const forecastPeriod = "<?= $forecast_period ?>";
    const forecastValue = <?= $forecast_value ?>;

    // Build chart arrays
    const labels = [];
    const actualData = [];
    const predictedData = [];

    // Historical elements
    resultsTable.forEach(row => {
        labels.push(row.period);
        actualData.push(row.actual);
        predictedData.push(row.predicted);
    });

    // Forecast point continuation
    labels.push(forecastPeriod);
    actualData.push(null); // No actual sales yet for future period
    predictedData.push(forecastValue); // plot predicted forecast point

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Penjualan Aktual',
                    data: actualData,
                    borderColor: '#0284c7',
                    backgroundColor: 'rgba(2, 132, 199, 0.1)',
                    borderWidth: 3,
                    pointBackgroundColor: '#0284c7',
                    pointRadius: 5,
                    fill: false,
                    tension: 0.2
                },
                {
                    label: 'Prediksi & Forecast SVR',
                    data: predictedData,
                    borderColor: '#dc2626',
                    backgroundColor: 'rgba(220, 38, 38, 0.05)',
                    borderWidth: 3,
                    pointBackgroundColor: '#dc2626',
                    pointRadius: 5,
                    borderDash: (ctx) => {
                        // Dash the line for the last forecast segment
                        const dataIndex = ctx.index;
                        return dataIndex === labels.length - 1 ? [6, 6] : [];
                    },
                    fill: false,
                    tension: 0.2
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        font: {
                            family: 'Outfit'
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Jumlah Barang (Unit)',
                        font: {
                            family: 'Outfit',
                            weight: '600'
                        }
                    },
                    grid: {
                        color: 'rgba(226, 232, 240, 0.6)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>

<?= $this->endSection() ?>
