<?php

namespace App\Models;

use CodeIgniter\Model;

class SaleDetailModel extends Model
{
    protected $table            = 'sale_details';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'sale_id',
        'product_id',
        'quantity',
        'unit_price',
        'subtotal'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get sale details by sale ID
     */
    public function getDetailsBySale($saleId)
    {
        return $this->select('sale_details.*, products.name as product_name, products.code as product_code')
                    ->join('products', 'products.id = sale_details.product_id', 'left')
                    ->where('sale_details.sale_id', $saleId)
                    ->findAll();
    }

    /**
     * Get aggregated monthly sales data for SVR training
     * Returns array of [year_month => total_qty] for a specific product
     */
    public function getMonthlySalesData(int $productId): array
    {
        $db = \Config\Database::connect();
        $query = $db->query("
            SELECT 
                DATE_FORMAT(s.sale_date, '%Y-W%u') as `year_month`, 
                SUM(sd.quantity) as total_qty
            FROM sale_details sd
            JOIN sales s ON s.id = sd.sale_id
            WHERE sd.product_id = ? AND s.status = 'completed'
            GROUP BY DATE_FORMAT(s.sale_date, '%Y-W%u')
            ORDER BY MIN(s.sale_date) ASC
        ", [$productId]);

        return $query->getResultArray();
    }
}
