<?php

namespace App\Controllers;

use App\Models\ProductModel;

class Product extends BaseController
{
    protected $productModel;
    protected $db;

    public function __construct()
    {
        $this->productModel = new ProductModel();
        $this->db = \Config\Database::connect();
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

        $data['products'] = $this->productModel->getProductsWithCategory();
        $data['categories'] = $this->db->table('categories')->where('is_active', 1)->get()->getResultArray();
        $data['title'] = 'Data Barang';
        
        return view('products/index', $data);
    }

    public function store()
    {
        if (!$this->checkLogin()) {
            return redirect()->to('/login');
        }

        $validation = $this->validate([
            'code'        => 'required|is_unique[products.code]',
            'name'        => 'required|min_length[3]',
            'price'       => 'required|numeric',
            'stock'       => 'required|integer',
            'category_id' => 'required'
        ]);

        if (!$validation) {
            return redirect()->back()->withInput()->with('error', 'Gagal menambahkan barang. Silakan periksa kembali input Anda.');
        }

        $this->productModel->save([
            'code'        => $this->request->getPost('code'),
            'name'        => $this->request->getPost('name'),
            'description'=> $this->request->getPost('description'),
            'price'       => $this->request->getPost('price'),
            'stock'       => $this->request->getPost('stock'),
            'category_id' => $this->request->getPost('category_id'),
            'is_active'   => 1
        ]);

        return redirect()->to('/data-barang')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function update($id)
    {
        if (!$this->checkLogin()) {
            return redirect()->to('/login');
        }

        $validation = $this->validate([
            'code'        => "required|is_unique[products.code,id,{$id}]",
            'name'        => 'required|min_length[3]',
            'price'       => 'required|numeric',
            'stock'       => 'required|integer',
            'category_id' => 'required'
        ]);

        if (!$validation) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui barang. Silakan periksa kembali input Anda.');
        }

        $this->productModel->update($id, [
            'code'        => $this->request->getPost('code'),
            'name'        => $this->request->getPost('name'),
            'description'=> $this->request->getPost('description'),
            'price'       => $this->request->getPost('price'),
            'stock'       => $this->request->getPost('stock'),
            'category_id' => $this->request->getPost('category_id')
        ]);

        return redirect()->to('/data-barang')->with('success', 'Barang berhasil diperbarui.');
    }

    public function delete($id)
    {
        if (!$this->checkLogin()) {
            return redirect()->to('/login');
        }

        // Soft deactivation or hard delete. In skripsi, it's safer to just set is_active = 0 or delete.
        // Let's do a delete. Since we have ON DELETE CASCADE for foreign keys in add_tables, it's safe.
        // Wait, does products table have constraints? sale_details references products(id).
        // The original schema had:
        // ALTER TABLE `sale_details` ADD CONSTRAINT `sale_details_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        // without ON DELETE CASCADE. If we try to delete a product that has sales, it will trigger an database error!
        // To be safe, we will perform "Soft delete" by setting is_active = 0, or we can catch the exception.
        // Let's set `is_active = 0` (nonaktifkan) instead of hard delete! This is much safer and standard for POS systems.
        
        $this->productModel->update($id, ['is_active' => 0]);
        return redirect()->to('/data-barang')->with('success', 'Barang berhasil dinonaktifkan.');
    }

    public function activate($id)
    {
        if (!$this->checkLogin()) {
            return redirect()->to('/login');
        }

        $this->productModel->update($id, ['is_active' => 1]);
        return redirect()->to('/data-barang')->with('success', 'Barang berhasil diaktifkan kembali.');
    }
}
