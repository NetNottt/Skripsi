<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Sistem Informasi Prediksi' ?> - Toko Pancing Rio</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- Custom Style CSS -->
    <link href="/css/style.css" rel="stylesheet">
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="brand">
            <i class="fa-solid fa-fish-fins"></i>
            <span>Toko Pancing Rio</span>
        </div>
        <ul class="sidebar-menu">
            <li class="menu-item <?= (current_url(true)->getPath() === 'dashboard') ? 'active' : '' ?>">
                <a href="/dashboard">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="menu-item <?= (current_url(true)->getPath() === 'data-barang') ? 'active' : '' ?>">
                <a href="/data-barang">
                    <i class="fa-solid fa-boxes-stacked"></i>
                    <span>Data Barang</span>
                </a>
            </li>
            <li class="menu-item <?= (current_url(true)->getPath() === 'data-penjualan') ? 'active' : '' ?>">
                <a href="/data-penjualan">
                    <i class="fa-solid fa-cash-register"></i>
                    <span>Data Penjualan</span>
                </a>
            </li>
            <li class="menu-item <?= (current_url(true)->getPath() === 'data-pengadaan') ? 'active' : '' ?>">
                <a href="/data-pengadaan">
                    <i class="fa-solid fa-truck-loading"></i>
                    <span>Data Pengadaan</span>
                </a>
            </li>
            <li class="menu-item <?= (current_url(true)->getPath() === 'data-prediksi' || current_url(true)->getPath() === 'data-prediksi/hasil') ? 'active' : '' ?>">
                <a href="/data-prediksi">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    <span>Prediksi SVR</span>
                </a>
            </li>
            <li class="menu-item <?= (current_url(true)->getPath() === 'data-prediksi/mape') ? 'active' : '' ?>">
                <a href="/data-prediksi/mape">
                    <i class="fa-solid fa-percent"></i>
                    <span>Evaluasi MAPE</span>
                </a>
            </li>
            <li class="menu-item mt-5">
                <a href="/logout" class="text-danger-soft">
                    <i class="fa-solid fa-right-from-bracket text-danger"></i>
                    <span class="text-danger">Logout</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="main-header">
            <div>
                <h4 class="m-0 font-weight-bold text-primary"><?= $title ?? 'Sistem Informasi' ?></h4>
                <small class="text-muted">Prediksi Stok SVR Toko Pancing Rio</small>
            </div>
            <div class="user-profile">
                <div class="text-end">
                    <div class="fw-bold"><?= session()->get('name') ?></div>
                    <small class="text-muted text-uppercase text-xs" style="font-size:0.75rem;"><?= session()->get('role') ?></small>
                </div>
                <div class="user-avatar">
                    <?= strtoupper(substr(session()->get('name'), 0, 1)) ?>
                </div>
            </div>
        </header>

        <!-- Flash Messages -->
        <?php if (session()->getFlashdata('success')) : ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: var(--border-radius-md)">
                <i class="fa-solid fa-circle-check me-2"></i> <?= session()->getFlashdata('success') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')) : ?>
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: var(--border-radius-md)">
                <i class="fa-solid fa-circle-exclamation me-2"></i> <?= session()->getFlashdata('error') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Content Body -->
        <?= $this->renderSection('content') ?>
    </div>

    <!-- Bootstrap 5 Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
