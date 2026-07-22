<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<div class="dashboard-card mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h5 class="fw-bold m-0"><i class="fa-solid fa-boxes-stacked text-primary me-2"></i>Daftar Barang</h5>
            <small class="text-muted">Kelola persediaan barang dan informasi harga barang Toko Pancing Rio</small>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fa-solid fa-plus me-1"></i> Tambah Barang
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Harga Jual</th>
                    <th class="text-center">Stok</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)) : ?>
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <i class="fa-solid fa-folder-open fa-3x text-muted mb-3"></i>
                            <h6 class="text-slate-600 fw-bold">Belum ada barang terdaftar</h6>
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($products as $prod) : ?>
                        <tr>
                            <td class="fw-bold text-slate-700"><?= $prod['code'] ?></td>
                            <td>
                                <div>
                                    <div class="fw-bold"><?= $prod['name'] ?></div>
                                    <small class="text-muted"><?= $prod['description'] ?: '-' ?></small>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-secondary-soft text-secondary px-3 py-2" style="border-radius:6px; font-weight:600;">
                                    <?= $prod['category_name'] ?: 'Tanpa Kategori' ?>
                                </span>
                            </td>
                            <td>Rp<?= number_format($prod['price'], 0, ',', '.') ?></td>
                            <td class="text-center">
                                <?php if ($prod['stock'] < 15) : ?>
                                    <span class="badge bg-danger-soft text-danger px-3 py-2" style="font-size:0.85rem; font-weight:600; border-radius:8px;">
                                        <?= $prod['stock'] ?> unit
                                    </span>
                                <?php else : ?>
                                    <span class="badge bg-success-soft text-success px-3 py-2" style="font-size:0.85rem; font-weight:600; border-radius:8px;">
                                        <?= $prod['stock'] ?> unit
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($prod['is_active']) : ?>
                                    <span class="badge bg-success px-2 py-1" style="font-size: 0.75rem;">Aktif</span>
                                <?php else : ?>
                                    <span class="badge bg-danger px-2 py-1" style="font-size: 0.75rem;">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-3 me-1" 
                                        data-bs-toggle="modal" data-bs-target="#editModal<?= $prod['id'] ?>">
                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                </button>
                                <?php if ($prod['is_active']) : ?>
                                    <a href="/data-barang/delete/<?= $prod['id'] ?>" class="btn btn-sm btn-outline-danger py-1 px-3" onclick="return confirm('Apakah Anda yakin ingin menonaktifkan barang ini?')">
                                        <i class="fa-solid fa-trash-can"></i> Nonaktifkan
                                    </a>
                                <?php else : ?>
                                    <a href="/data-barang/activate/<?= $prod['id'] ?>" class="btn btn-sm btn-outline-success py-1 px-3">
                                        <i class="fa-solid fa-rotate-left"></i> Aktifkan
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius: var(--border-radius-lg); overflow:hidden;">
            <div class="modal-header bg-dark text-white py-3 border-0">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus me-2 text-info"></i>Tambah Barang Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="/data-barang/store" method="POST">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Kode Barang</label>
                        <input type="text" class="form-control" name="code" placeholder="Contoh: JR-022" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Nama Barang</label>
                        <input type="text" class="form-control" name="name" placeholder="Masukkan nama barang" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Deskripsi (Opsional)</label>
                        <textarea class="form-control" name="description" placeholder="Masukkan deskripsi singkat jika ada" rows="2"></textarea>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Harga Jual (Rp)</label>
                            <input type="number" class="form-control" name="price" placeholder="Harga jual" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Stok Awal</label>
                            <input type="number" class="form-control" name="stock" placeholder="Jumlah stok" value="0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Kategori</label>
                        <select class="form-select" name="category_id" required>
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($categories as $cat) : ?>
                                <option value="<?= $cat['id'] ?>"><?= $cat['name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah Barang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modals -->
<?php if (!empty($products)) : ?>
    <?php foreach ($products as $prod) : ?>
        <div class="modal fade" id="editModal<?= $prod['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0" style="border-radius: var(--border-radius-lg); overflow:hidden;">
                    <div class="modal-header bg-dark text-white py-3 border-0">
                        <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2 text-info"></i>Edit Barang</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="/data-barang/update/<?= $prod['id'] ?>" method="POST">
                        <?= csrf_field() ?>
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label class="form-label fw-bold small">Kode Barang</label>
                                <input type="text" class="form-control" name="code" value="<?= esc($prod['code']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold small">Nama Barang</label>
                                <input type="text" class="form-control" name="name" value="<?= esc($prod['name']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold small">Deskripsi (Opsional)</label>
                                <textarea class="form-control" name="description" rows="2"><?= esc($prod['description']) ?></textarea>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Harga Jual (Rp)</label>
                                    <input type="number" class="form-control" name="price" value="<?= $prod['price'] ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Stok Saat Ini</label>
                                    <input type="number" class="form-control" name="stock" value="<?= $prod['stock'] ?>" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold small">Kategori</label>
                                <select class="form-select" name="category_id" required>
                                    <option value="">Pilih Kategori</option>
                                    <?php foreach ($categories as $cat) : ?>
                                        <option value="<?= $cat['id'] ?>" <?= ($cat['id'] == $prod['category_id']) ? 'selected' : '' ?>><?= $cat['name'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer border-0 p-4 pt-0">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?= $this->endSection() ?>
