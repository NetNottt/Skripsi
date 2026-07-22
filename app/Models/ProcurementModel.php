<?php

namespace App\Models;

use CodeIgniter\Model;

class ProcurementModel extends Model
{
    protected $table            = 'procurements';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'product_id',
        'quantity',
        'supplier',
        'procurement_date'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get procurements with product details
     */
    public function getProcurementsWithProduct($id = null)
    {
        $builder = $this->select('procurements.*, products.name as product_name, products.code as product_code')
                        ->join('products', 'products.id = procurements.product_id', 'left');

        if ($id !== null) {
            return $builder->where('procurements.id', $id)->first();
        }

        return $builder->orderBy('procurements.procurement_date', 'DESC')->findAll();
    }
}
