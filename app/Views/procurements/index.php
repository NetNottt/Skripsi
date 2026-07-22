<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<div class="dashboard-card mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h5 class="fw-bold m-0"><i class="fa-solid fa-truck-loading text-primary me-2"></i>Data Pengadaan Barang</h5>
            <small class="text-muted">Kelola pasokan stok masuk dan pemasok (supplier) Toko Pancing Rio</small>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProcurementModal">
            <i class="fa-solid fa-plus me-1"></i> Catat Pengadaan Baru
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Pemasok / Supplier</th>
                    <th>Tanggal Masuk</th>
                    <th class="text-center">Jumlah Pasokan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($procurements)) : ?>
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <i class="fa-solid fa-truck fa-3x text-muted mb-3"></i>
                            <h6 class="text-slate-600 fw-bold">Belum ada pengadaan terdaftar</h6>
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($procurements as $proc) : ?>
                        <tr>
                            <td class="fw-bold text-slate-700"><?= $proc['product_code'] ?></td>
                            <td><?= $proc['product_name'] ?></td>
                            <td>
                                <span class="fw-bold text-slate-800"><?= $proc['supplier'] ?: '-' ?></span>
                            </td>
                            <td><?= date('d-m-Y', strtotime($proc['procurement_date'])) ?></td>
                            <td class="text-center">
                                <span class="badge bg-success-soft text-success px-3 py-2" style="font-size:0.85rem; font-weight:600; border-radius:8px;">
                                    +<?= $proc['quantity'] ?> unit
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-info px-2 py-1" style="font-size: 0.75rem;">Stok Masuk</span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Procurement Modal -->
<div class="modal fade" id="addProcurementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius: var(--border-radius-lg); overflow:hidden;">
            <div class="modal-header bg-dark text-white py-3 border-0">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus me-2 text-info"></i>Catat Pengadaan Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="/data-pengadaan/store" method="POST">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Pilih Barang</label>
                        <select class="form-select" name="product_id" required>
                            <option value="">Pilih Barang...</option>
                            <?php foreach ($products as $prod) : ?>
                                <option value="<?= $prod['id'] ?>"><?= $prod['code'] ?> - <?= $prod['name'] ?> (Stok Saat Ini: <?= $prod['stock'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Jumlah Pengadaan (Qty)</label>
                        <input type="number" class="form-control" name="quantity" min="1" placeholder="Masukkan jumlah barang masuk" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Nama Supplier / Pemasok (Opsional)</label>
                        <input type="text" class="form-control" name="supplier" placeholder="Contoh: PT Sumber Pancing">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Tanggal Pengadaan</label>
                        <input type="date" class="form-control" name="procurement_date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Pengadaan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
