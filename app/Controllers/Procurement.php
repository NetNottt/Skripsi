<?php

namespace App\Controllers;

use App\Models\ProcurementModel;
use App\Models\ProductModel;

class Procurement extends BaseController
{
    protected $procurementModel;
    protected $productModel;
    protected $db;

    public function __construct()
    {
        $this->procurementModel = new ProcurementModel();
        $this->productModel     = new ProductModel();
        $this->db               = \Config\Database::connect();
    }

    private function checkLogin()
    {
        if (!session()->get('isLoggedIn')) {
            return false;
        }
        return true;
    }

    public function index()
    {
        if (!$this->checkLogin()) {
            return redirect()->to('/login');
        }

        $data['procurements'] = $this->procurementModel->getProcurementsWithProduct();
        $data['products']     = $this->productModel->where('is_active', 1)->findAll();
        $data['title']        = 'Data Pengadaan';

        return view('procurements/index', $data);
    }

    public function store()
    {
        if (!$this->checkLogin()) {
            return redirect()->to('/login');
        }

        $productId = $this->request->getPost('product_id');
        $qty       = (int) $this->request->getPost('quantity');
        $supplier  = $this->request->getPost('supplier');
        $pDate     = $this->request->getPost('procurement_date') ?: date('Y-m-d');

        if (empty($productId) || $qty <= 0 || empty($pDate)) {
            return redirect()->back()->with('error', 'Gagal memproses pengadaan. Mohon isi semua field dengan benar.');
        }

        $product = $this->productModel->find($productId);
        if (!$product) {
            return redirect()->back()->with('error', 'Produk tidak ditemukan.');
        }

        // Start database transaction
        $this->db->transStart();

        // 1. Insert procurement log
        $this->procurementModel->insert([
            'product_id'       => $productId,
            'quantity'         => $qty,
            'supplier'         => $supplier,
            'procurement_date' => $pDate
        ]);

        // 2. Increase product stock
        $this->productModel->update($productId, [
            'stock' => $product['stock'] + $qty
        ]);

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return redirect()->back()->with('error', 'Gagal menyimpan pengadaan barang.');
        }

        return redirect()->to('/data-pengadaan')->with('success', 'Pengadaan barang berhasil disimpan dan stok telah diperbarui.');
    }
}
