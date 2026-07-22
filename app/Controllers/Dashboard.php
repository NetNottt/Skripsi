<?php

namespace App\Controllers;

use App\Models\ProductModel;
use App\Models\SaleModel;
use App\Models\ProcurementModel;

class Dashboard extends BaseController
{
    protected $productModel;
    protected $saleModel;
    protected $procurementModel;

    public function __construct()
    {
        $this->productModel = new ProductModel();
        $this->saleModel = new SaleModel();
        $this->procurementModel = new ProcurementModel();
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

        // Aggregate statistics
        $data['totalProducts']     = $this->productModel->countAllResults();
        $data['totalSales']        = $this->saleModel->where('status', 'completed')->countAllResults();
        $data['totalProcurements'] = $this->procurementModel->countAllResults();
        
        // Sum of weekly sales revenue (based on the latest transaction week in database to ensure it shows data)
        $latestSale = $this->saleModel->where('status', 'completed')->orderBy('sale_date', 'DESC')->first();
        if ($latestSale) {
            $latestDate = $latestSale['sale_date'];
            $startOfWeek = date('Y-m-d 00:00:00', strtotime('monday this week', strtotime($latestDate)));
            $endOfWeek = date('Y-m-d 23:59:59', strtotime('sunday this week', strtotime($latestDate)));
            
            $weeklyRevenue = $this->saleModel->selectSum('total_amount')
                                             ->where('status', 'completed')
                                             ->where('sale_date >=', $startOfWeek)
                                             ->where('sale_date <=', $endOfWeek)
                                             ->first();
            $data['totalRevenue'] = $weeklyRevenue['total_amount'] ?? 0;
            $data['revenuePeriod'] = 'Minggu ini (' . date('d M', strtotime($startOfWeek)) . ' - ' . date('d M', strtotime($endOfWeek)) . ')';
        } else {
            $data['totalRevenue'] = 0;
            $data['revenuePeriod'] = 'Minggu ini';
        }

        // Fetch low stock items (less than 10)
        $data['lowStockProducts'] = $this->productModel->where('stock <', 15)
                                                       ->where('is_active', 1)
                                                       ->limit(5)
                                                       ->findAll();

        $data['title'] = 'Dashboard';
        return view('dashboard', $data);
    }
}
