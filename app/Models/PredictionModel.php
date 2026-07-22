<?php

namespace App\Models;

use CodeIgniter\Model;

class PredictionModel extends Model
{
    protected $table            = 'predictions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'product_id',
        'prediction_period',
        'prediction_date',
        'kernel',
        'c_parameter',
        'epsilon',
        'gamma',
        'degree',
        'lag',
        'predicted_quantity',
        'actual_quantity',
        'mape',
        'created_at'
    ];

    protected $useTimestamps = false; // We use database default timestamp on created_at

    /**
     * Get predictions with product details
     */
    public function getPredictionsWithProduct($id = null)
    {
        $builder = $this->select('predictions.*, products.name as product_name, products.code as product_code')
                        ->join('products', 'products.id = predictions.product_id', 'left');

        if ($id !== null) {
            return $builder->where('predictions.id', $id)->first();
        }

        return $builder->orderBy('predictions.created_at', 'DESC')->findAll();
    }
}
