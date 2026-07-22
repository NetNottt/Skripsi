<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<div class="row g-4 mb-4">
    <!-- Total Products -->
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="card-stat-icon bg-primary-soft">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>
            <h6 class="text-muted fw-normal text-uppercase small">Total Produk</h6>
            <h3 class="fw-bold mb-0 text-slate-800"><?= number_format($totalProducts) ?></h3>
            <small class="text-muted">Item terdaftar aktif</small>
        </div>
    </div>
    
    <!-- Total Sales -->
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="card-stat-icon bg-success-soft">
                <i class="fa-solid fa-cash-register"></i>
            </div>
            <h6 class="text-muted fw-normal text-uppercase small">Transaksi Penjualan</h6>
            <h3 class="fw-bold mb-0 text-slate-800"><?= number_format($totalSales) ?></h3>
            <small class="text-muted">Invoice sukses diselesaikan</small>
        </div>
    </div>

    <!-- Total Procurement -->
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="card-stat-icon bg-danger-soft">
                <i class="fa-solid fa-truck-loading"></i>
            </div>
            <h6 class="text-muted fw-normal text-uppercase small">Log Pengadaan</h6>
            <h3 class="fw-bold mb-0 text-slate-800"><?= number_format($totalProcurements) ?></h3>
            <small class="text-muted">Transaksi pasokan barang</small>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Low Stock Alert Panel -->
    <div class="col-md-8">
        <div class="dashboard-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-circle-exclamation text-warning me-2"></i>Peringatan Stok Rendah</h5>
                    <small class="text-muted">Daftar barang dengan stok di bawah 15 unit</small>
                </div>
                <a href="/data-barang" class="btn btn-sm btn-outline-primary py-1 px-3">Lihat Semua</a>
            </div>

            <?php if (empty($lowStockProducts)) : ?>
                <div class="text-center py-5">
                    <div class="text-muted mb-3"><i class="fa-solid fa-circle-check fa-3x text-success"></i></div>
                    <h6 class="fw-bold text-slate-700">Semua stok barang aman!</h6>
                    <p class="text-muted small">Tidak ada produk dengan stok kritis saat ini.</p>
                </div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Barang</th>
                                <th>Harga</th>
                                <th class="text-center">Sisa Stok</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lowStockProducts as $prod) : ?>
                                <tr>
                                    <td class="fw-bold text-slate-700"><?= $prod['code'] ?></td>
                                    <td><?= $prod['name'] ?></td>
                                    <td>Rp<?= number_format($prod['price'], 0, ',', '.') ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-danger-soft px-3 py-2 text-danger" style="font-size:0.85rem; font-weight:600; border-radius:8px;">
                                            <?= $prod['stock'] ?> unit
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="/data-pengadaan" class="btn btn-sm btn-outline-primary py-1 px-3">
                                            <i class="fa-solid fa-plus me-1"></i> Restock
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick SVR forecast panel -->
    <div class="col-md-4">
        <div class="dashboard-card">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-wand-magic-sparkles text-primary me-2"></i>Prediksi Instan</h5>
            <p class="text-muted small mb-4">Ingin memprediksi persediaan barang untuk bulan berikutnya menggunakan SVR? Anda dapat langsung membuka menu konfigurasi prediksi.</p>
            
            <div class="d-grid gap-3">
                <a href="/data-prediksi" class="btn btn-primary py-3">
                    <i class="fa-solid fa-calculator me-2"></i> Mulai Prediksi SVR
                </a>
                <a href="/data-penjualan" class="btn btn-secondary py-3">
                    <i class="fa-solid fa-plus me-2"></i> Input Transaksi Baru
                </a>
            </div>
            
            <div class="mt-4 pt-4 border-top">
                <div class="d-flex gap-3 align-items-start">
                    <div class="bg-primary-soft p-2 rounded-circle">
                        <i class="fa-solid fa-percent text-primary"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold m-0 small">Evaluasi Model</h6>
                        <small class="text-muted d-block mt-1">Anda juga dapat mengevaluasi akurasi MAPE dari model-model SVR yang telah Anda latih sebelumnya.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
