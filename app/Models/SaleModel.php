<?php

namespace App\Models;

use CodeIgniter\Model;

class SaleModel extends Model
{
    protected $table            = 'sales';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'sale_code',
        'user_id',
        'total_amount',
        'payment_method_id',
        'status',
        'sale_date'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get sales with cashier/user and payment details
     */
    public function getSalesWithDetails($id = null)
    {
        $builder = $this->select('sales.*, users.name as cashier_name, payment_methods.name as payment_name')
                        ->join('users', 'users.id = sales.user_id', 'left')
                        ->join('payment_methods', 'payment_methods.id = sales.payment_method_id', 'left');

        if ($id !== null) {
            return $builder->where('sales.id', $id)->first();
        }

        return $builder->orderBy('sales.sale_date', 'DESC')->findAll();
    }
}
