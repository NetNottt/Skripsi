<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>


<div class="dashboard-card mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h5 class="fw-bold m-0"><i class="fa-solid fa-cash-register text-primary me-2"></i>Transaksi Penjualan</h5>
            <small class="text-muted">Catat dan tinjau transaksi keluar Toko Pancing Rio</small>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSaleModal">
            <i class="fa-solid fa-cart-plus me-1"></i> Catat Transaksi Baru
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Tanggal Transaksi</th>
                    <th>Metode Pembayaran</th>
                    <th>Total Belanja</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($sales)) : ?>
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <i class="fa-solid fa-receipt fa-3x text-muted mb-3"></i>
                            <h6 class="text-slate-600 fw-bold">Belum ada transaksi penjualan terdaftar</h6>
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($sales as $sale) : ?>
                        <tr>
                            <td class="fw-bold text-primary"><?= $sale['sale_code'] ?></td>
                            <td><?= date('d-m-Y H:i', strtotime($sale['sale_date'])) ?></td>
                            <td>
                                <span class="badge bg-light text-dark border px-2 py-1">
                                    <?= $sale['payment_name'] ?: 'Tunai' ?>
                                </span>
                            </td>
                            <td class="fw-bold">Rp<?= number_format($sale['total_amount'], 0, ',', '.') ?></td>
                            <td>
                                <span class="badge bg-success px-2 py-1" style="font-size: 0.75rem;">Selesai</span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary py-1 px-3" onclick="showSaleDetails(<?= $sale['id'] ?>)">
                                    <i class="fa-solid fa-circle-info"></i> Detail
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Sale Modal -->
<div class="modal fade" id="addSaleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius: var(--border-radius-lg); overflow:hidden;">
            <div class="modal-header bg-dark text-white py-3 border-0">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-cart-plus me-2 text-info"></i>Catat Transaksi Penjualan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="/data-penjualan/store" method="POST">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Pilih Barang</label>
                        <select class="form-select" name="product_id" required>
                            <option value="">Pilih Barang...</option>
                            <?php foreach ($products as $prod) : ?>
                                <option value="<?= $prod['id'] ?>"><?= $prod['code'] ?> - <?= $prod['name'] ?> (Stok: <?= $prod['stock'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Jumlah Penjualan (Qty)</label>
                        <input type="number" class="form-control" name="quantity" min="1" value="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Metode Pembayaran</label>
                        <select class="form-select" name="payment_method_id" required>
                            <option value="">Pilih Metode...</option>
                            <?php foreach ($paymentMethods as $pay) : ?>
                                <option value="<?= $pay['id'] ?>"><?= $pay['name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Tanggal Transaksi (Opsional)</label>
                        <input type="datetime-local" class="form-control" name="sale_date" value="<?= date('Y-m-d\TH:i') ?>">
                        <small class="text-muted text-xs">Biarkan kosong untuk menggunakan waktu server saat ini.</small>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Transaksi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius: var(--border-radius-lg); overflow:hidden;">
            <div class="modal-header bg-dark text-white py-3 border-0">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-receipt me-2 text-info"></i>Detail Invoice</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="detailsBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
function showSaleDetails(saleId) {
    const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
    const body = document.getElementById('detailsBody');
    body.innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    `;
    modal.show();

    fetch(`/data-penjualan/details/${saleId}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const sale = data.sale;
                const details = data.details;
                
                let detailsHtml = '';
                details.forEach(item => {
                    detailsHtml += `
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <div class="fw-bold">${item.product_name}</div>
                                <small class="text-muted">${item.product_code} | Rp ${new Intl.NumberFormat('id-ID').format(item.unit_price)} x ${item.quantity}</small>
                            </div>
                            <div class="fw-bold">Rp ${new Intl.NumberFormat('id-ID').format(item.subtotal)}</div>
                        </div>
                    `;
                });

                body.innerHTML = `
                    <div class="mb-4">
                        <div class="text-center">
                            <h6 class="text-uppercase text-muted small m-0">No Invoice</h6>
                            <h4 class="fw-bold text-primary">${sale.sale_code}</h4>
                        </div>
                    </div>
                    <div class="row g-3 mb-4 text-xs">
                        <div class="col-6">
                            <span class="text-muted d-block">Tanggal:</span>
                            <span class="fw-bold">${new Date(sale.sale_date).toLocaleString('id-ID')}</span>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Metode:</span>
                            <span class="fw-bold">${sale.payment_name || 'Tunai'}</span>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Status:</span>
                            <span class="badge bg-success-soft text-success">Sukses</span>
                        </div>
                    </div>
                    <h6 class="fw-bold border-bottom pb-2">Rincian Barang</h6>
                    <div class="mb-4">
                        ${detailsHtml}
                    </div>
                    <div class="d-flex justify-content-between align-items-center bg-light p-3 rounded" style="border-radius: var(--border-radius-md)">
                        <span class="fw-bold text-slate-800">Total Transaksi</span>
                        <h4 class="fw-bold text-danger mb-0">Rp ${new Intl.NumberFormat('id-ID').format(sale.total_amount)}</h4>
                    </div>
                `;
            } else {
                body.innerHTML = `<div class="alert alert-danger">Gagal mengambil data detail transaksi.</div>`;
            }
        })
        .catch(err => {
            body.innerHTML = `<div class="alert alert-danger">Terjadi kesalahan koneksi.</div>`;
        });
}
</script>

<?= $this->endSection() ?>
