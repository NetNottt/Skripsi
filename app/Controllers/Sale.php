<?php

namespace App\Controllers;

use App\Models\SaleModel;
use App\Models\SaleDetailModel;
use App\Models\ProductModel;

class Sale extends BaseController
{
    protected $saleModel;
    protected $saleDetailModel;
    protected $productModel;
    protected $db;

    public function __construct()
    {
        $this->saleModel = new SaleModel();
        $this->saleDetailModel = new SaleDetailModel();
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

        $data['sales'] = $this->saleModel->getSalesWithDetails();
        $data['products'] = $this->productModel->where('is_active', 1)->findAll();
        $data['paymentMethods'] = $this->db->table('payment_methods')->where('is_active', 1)->get()->getResultArray();
        $data['title'] = 'Data Penjualan';

        return view('sales/index', $data);
    }

    public function store()
    {
        if (!$this->checkLogin()) {
            return redirect()->to('/login');
        }

        $productId = $this->request->getPost('product_id');
        $qty       = (int) $this->request->getPost('quantity');
        $payMethod = $this->request->getPost('payment_method_id');
        $saleDate  = $this->request->getPost('sale_date') ?: date('Y-m-d H:i:s');

        if (empty($productId) || $qty <= 0 || empty($payMethod)) {
            return redirect()->back()->with('error', 'Gagal memproses transaksi. Mohon isi semua field dengan benar.');
        }

        $product = $this->productModel->find($productId);
        if (!$product) {
            return redirect()->back()->with('error', 'Produk tidak ditemukan.');
        }

        if ($product['stock'] < $qty) {
            return redirect()->back()->with('error', 'Stok tidak mencukupi. Stok saat ini: ' . $product['stock']);
        }

        // Start transaction
        $this->db->transStart();

        // 1. Create sale header
        $totalAmount = $product['price'] * $qty;
        $invoiceCode = 'INV-' . date('YmdHis') . '-' . sprintf("%04d", rand(1, 9999));
        
        $this->saleModel->insert([
            'sale_code'         => $invoiceCode,
            'user_id'           => session()->get('userId'),
            'total_amount'      => $totalAmount,
            'payment_method_id' => $payMethod,
            'status'            => 'completed',
            'sale_date'         => $saleDate
        ]);
        
        $saleId = $this->saleModel->getInsertID();

        // 2. Create sale details
        $this->saleDetailModel->insert([
            'sale_id'    => $saleId,
            'product_id' => $productId,
            'quantity'   => $qty,
            'unit_price' => $product['price'],
            'subtotal'   => $totalAmount
        ]);

        // 3. Deduct product stock
        $this->productModel->update($productId, [
            'stock' => $product['stock'] - $qty
        ]);

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return redirect()->back()->with('error', 'Gagal memproses transaksi.');
        }

        return redirect()->to('/data-penjualan')->with('success', 'Transaksi berhasil disimpan.');
    }

    public function details($id)
    {
        if (!$this->checkLogin()) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Unauthorized']);
        }

        $sale = $this->saleModel->getSalesWithDetails($id);
        if (!$sale) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Not Found']);
        }

        $details = $this->saleDetailModel->getDetailsBySale($id);

        return $this->response->setJSON([
            'status'  => 'success',
            'sale'    => $sale,
            'details' => $details
        ]);
    }

    /**
     * Generate Mock Sales Data for 12 months
     * Generates a random realistic demand pattern (with seasonality) for chosen products.
     */
    public function generateMockData()
    {
        if (!$this->checkLogin()) {
            return redirect()->to('/login');
        }

        // We will generate data for all active products in the DB
        $products = $this->productModel->where('is_active', 1)->findAll();

        if (empty($products)) {
            return redirect()->back()->with('error', 'Produk aktif tidak ditemukan.');
        }

        // Clean up previous mock sales if any (to avoid duplicating huge logs)
        // For security in real POS we wouldn't delete sales, but this is a thesis demo helper!
        // We will only delete sales created by this mock generator (e.g. sale_code starts with 'MOCK-')
        $this->db->query("DELETE FROM sales WHERE sale_code LIKE 'MOCK-%'");

        $invoiceCounter = 1;
        $userId = session()->get('userId') ?? 1;

        // Iterate over the last 12 months
        // E.g., July 2025 to June 2026 (relative to current date)
        $months = [];
        for ($m = 12; $m >= 1; $m--) {
            $months[] = date('Y-m', strtotime("-$m months"));
        }

        $this->db->transStart();

        foreach ($products as $prod) {
            // Establish a base demand for the product (e.g., between 15 and 30 units per month)
            $baseDemand = rand(15, 30);
            $currentStock = (int)$prod['stock'];

            foreach ($months as $idx => $yearMonth) {
                // Add seasonality: sales peak in fishing season (dry season months e.g. index 5, 6, 7)
                // index 5, 6, 7 corresponds to 5, 6, 7 months ago
                $seasonMultiplier = 1.0;
                $monthNum = (int) explode('-', $yearMonth)[1];
                
                // Indon fishing season is usually dry season (May - September, i.e., months 5-9)
                if ($monthNum >= 5 && $monthNum <= 9) {
                    $seasonMultiplier = 1.5;
                } else if ($monthNum === 12 || $monthNum === 1) {
                    $seasonMultiplier = 0.8; // Monsoon season, low sales
                }

                $monthlyQty = (int) round($baseDemand * $seasonMultiplier + rand(-3, 3));
                if ($monthlyQty < 5) $monthlyQty = 5;

                // Split the monthly quantity into 3 to 5 separate transactions across the month
                $remainingQty = $monthlyQty;
                $numTransactions = rand(3, 5);

                for ($t = 0; $t < $numTransactions; $t++) {
                    if ($remainingQty <= 0) break;
                    
                    // Transaction quantity
                    if ($t === $numTransactions - 1) {
                        $txQty = $remainingQty;
                    } else {
                        $txQty = rand(1, max(2, (int)($remainingQty / 2)));
                        $remainingQty -= $txQty;
                    }

                    // Deduct from current stock tracker
                    $currentStock -= $txQty;

                    // Choose a random day in month
                    $day = rand(1, 28);
                    $dateTime = $yearMonth . '-' . sprintf("%02d", $day) . ' ' . sprintf("%02d:%02d:%02d", rand(8, 17), rand(0, 59), rand(0, 59));

                    // Insert Sale
                    $total = $prod['price'] * $txQty;
                    $saleCode = 'MOCK-INV-' . date('Ymd', strtotime($dateTime)) . '-' . sprintf("%05d", $invoiceCounter++);

                    $this->db->table('sales')->insert([
                        'sale_code'         => $saleCode,
                        'user_id'           => $userId,
                        'total_amount'      => $total,
                        'payment_method_id' => rand(1, 3), // Tunai, Transfer, E-wallet
                        'status'            => 'completed',
                        'sale_date'         => $dateTime,
                        'created_at'        => $dateTime,
                        'updated_at'        => $dateTime
                    ]);

                    $saleId = $this->db->insertID();

                    // Insert Details
                    $this->db->table('sale_details')->insert([
                        'sale_id'    => $saleId,
                        'product_id' => $prod['id'],
                        'quantity'   => $txQty,
                        'unit_price' => $prod['price'],
                        'subtotal'   => $total,
                        'created_at' => $dateTime,
                        'updated_at' => $dateTime
                    ]);
                }
            }

            // Update final stock for this product in DB
            $this->productModel->update($prod['id'], [
                'stock' => max(0, $currentStock)
            ]);
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return redirect()->back()->with('error', 'Gagal membuat data penjualan simulasi.');
        }

        return redirect()->to('/data-penjualan')->with('success', 'Berhasil menjalan simulasi! Data histori penjualan selama 12 bulan terakhir untuk 5 produk utama telah ditambahkan.');
    }
}
