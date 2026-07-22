<?php

namespace App\Controllers;

use App\Models\ProductModel;
use App\Models\SaleDetailModel;
use App\Models\PredictionModel;
use App\Libraries\SVR;

class Prediction extends BaseController
{
    protected $productModel;
    protected $saleDetailModel;
    protected $predictionModel;

    public function __construct()
    {
        $this->productModel    = new ProductModel();
        $this->saleDetailModel = new SaleDetailModel();
        $this->predictionModel = new PredictionModel();
    }

    private function checkLogin()
    {
        if (!session()->get('isLoggedIn')) {
            return false;
        }
        return true;
    }

    /**
     * Render the Prediction configuration page
     */
    public function index()
    {
        if (!$this->checkLogin()) {
            return redirect()->to('/login');
        }

        $data['products'] = $this->productModel->where('is_active', 1)->findAll();
        $data['title']    = 'Proses Prediksi SVR';

        return view('predictions/process', $data);
    }

    /**
     * Fetch monthly sales statistics for a product to display dynamically in the setup form
     */
    public function getSalesHistory($productId)
    {
        if (!$this->checkLogin()) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Unauthorized']);
        }

        $history = $this->saleDetailModel->getMonthlySalesData((int)$productId);
        
        return $this->response->setJSON([
            'status' => 'success',
            'data'   => $history
        ]);
    }

    /**
     * Run SVR prediction process and calculate metrics
     */
    public function process()
    {
        if (!$this->checkLogin()) {
            return redirect()->to('/login');
        }

        $productIdRaw = $this->request->getPost('product_id');
        $productId = ($productIdRaw === 'all') ? 'all' : (int) $productIdRaw;
        
        $kernel    = $this->request->getPost('kernel') ?: 'rbf';
        $C         = (float) ($this->request->getPost('C') ?: 1.0);
        $epsilon   = (float) ($this->request->getPost('epsilon') ?: 0.1);
        $gamma     = $this->request->getPost('gamma') !== '' ? (float) $this->request->getPost('gamma') : null;
        $degree    = (int) ($this->request->getPost('degree') ?: 3);
        $coef0     = (float) ($this->request->getPost('coef0') ?: 1.0);
        $lag       = (int) ($this->request->getPost('lag') ?: 3);

        $epochs    = 1000;
        $lr        = 0.01;

        // BATCH PREDICTION MODE FOR ALL PRODUCTS
        if ($productId === 'all') {
            $products = $this->productModel->where('is_active', 1)->findAll();
            $batchResults = [];
            
            foreach ($products as $prod) {
                $salesHistory = $this->saleDetailModel->getMonthlySalesData($prod['id']);
                $totalMonths = count($salesHistory);
                
                $effectiveLag = $lag;
                $warningMessage = null;
                if ($totalMonths <= $lag) {
                    if ($totalMonths < 3) {
                        $batchResults[] = [
                            'product' => $prod,
                            'status'  => 'error',
                            'message' => "Data penjualan tidak cukup (hanya $totalMonths minggu)"
                        ];
                        continue;
                    }
                    $effectiveLag = max(1, $totalMonths - 2);
                    $warningMessage = "Lag disesuaikan dari $lag menjadi $effectiveLag minggu";
                }
                
                // Prepare SVR dataset
                $X = [];
                $y = [];
                for ($i = $effectiveLag; $i < $totalMonths; $i++) {
                    $row = [];
                    for ($j = $effectiveLag; $j > 0; $j--) {
                        $row[] = (float) $salesHistory[$i - $j]['total_qty'];
                    }
                    $X[] = $row;
                    $y[] = (float) $salesHistory[$i]['total_qty'];
                }
                
                // Train SVR model
                $svr = new SVR([
                    'kernel'  => $kernel,
                    'C'       => $C,
                    'epsilon' => $epsilon,
                    'gamma'   => $gamma,
                    'degree'  => $degree,
                    'coef0'   => $coef0
                ]);
                $svr->train($X, $y, $epochs, $lr);
                
                // Calculate training predictions & MAPE
                $y_pred = [];
                $len = count($y);
                for ($i = 0; $i < $len; $i++) {
                    $y_pred[] = $svr->predict($X[$i]);
                }
                $mape = SVR::calculateMAPE($y, $y_pred);
                
                // Forecast next period
                $nextPeriodInput = [];
                for ($i = $totalMonths - $effectiveLag; $i < $totalMonths; $i++) {
                    $nextPeriodInput[] = (float) $salesHistory[$i]['total_qty'];
                }
                $forecastValue = $svr->predict($nextPeriodInput);
                
                // Date math (weekly)
                $lastPeriod = $salesHistory[$totalMonths - 1]['year_month'];
                $lastTime = strtotime($lastPeriod);
                $nextPeriod = date('Y-\WW', strtotime("+1 week", $lastTime));
                
                // Save prediction to DB
                $this->predictionModel->insert([
                    'product_id'         => $prod['id'],
                    'prediction_period'  => $nextPeriod,
                    'prediction_date'    => date('Y-m-d'),
                    'kernel'             => $kernel,
                    'c_parameter'        => $C,
                    'epsilon'            => $epsilon,
                    'gamma'              => $gamma,
                    'degree'             => $degree,
                    'lag'                => $effectiveLag,
                    'predicted_quantity' => $forecastValue,
                    'actual_quantity'    => null, 
                    'mape'               => $mape
                ]);
                
                $batchResults[] = [
                    'product'         => $prod,
                    'status'          => 'success',
                    'mape'            => round($mape, 2),
                    'forecast_period' => $nextPeriod,
                    'forecast_value'  => round($forecastValue, 2),
                    'effective_lag'   => $effectiveLag,
                    'warning'         => $warningMessage
                ];
            }
            
            session()->setFlashdata('batch_results', [
                'kernel'            => $kernel,
                'C'                 => $C,
                'epsilon'           => $epsilon,
                'lag'               => $lag,
                'results'           => $batchResults
            ]);
            
            return redirect()->to('/data-prediksi/hasil-batch');
        }

        $product = $this->productModel->find($productId);
        if (!$product) {
            return redirect()->back()->withInput()->with('error', 'Produk tidak ditemukan.');
        }

        // 1. Fetch monthly sales history
        $salesHistory = $this->saleDetailModel->getMonthlySalesData($productId);
        $totalMonths = count($salesHistory);

        $effectiveLag = $lag;
        if ($totalMonths <= $lag) {
            if ($totalMonths < 3) {
                return redirect()->back()->withInput()->with(
                    'error', 
                    "Data penjualan tidak cukup. Produk ini hanya memiliki $totalMonths minggu data penjualan, minimal dibutuhkan 3 minggu data penjualan untuk melatih model SVR."
                );
            }
            $effectiveLag = max(1, $totalMonths - 2);
            session()->setFlashdata('warning', "Lag disesuaikan otomatis dari $lag menjadi $effectiveLag minggu karena keterbatasan data penjualan produk.");
        }

        // 2. Prepare SVR dataset using Lags
        // X = [ [s1, s2, s3], [s2, s3, s4], ... ]
        // y = [ s4, s5, ... ]
        $X = [];
        $y = [];
        $periods = []; // To track which period matches which y

        for ($i = $effectiveLag; $i < $totalMonths; $i++) {
            $row = [];
            for ($j = $effectiveLag; $j > 0; $j--) {
                $row[] = (float) $salesHistory[$i - $j]['total_qty'];
            }
            $X[] = $row;
            $y[] = (float) $salesHistory[$i]['total_qty'];
            $periods[] = $salesHistory[$i]['year_month'];
        }

        // 3. Train SVR Model
        $svr = new SVR([
            'kernel'  => $kernel,
            'C'       => $C,
            'epsilon' => $epsilon,
            'gamma'   => $gamma,
            'degree'  => $degree,
            'coef0'   => $coef0
        ]);

        $svr->train($X, $y, $epochs, $lr);

        // 4. Generate predictions for training points
        $y_pred = [];
        $individual_mape = [];
        $total_errors = 0.0;
        
        $len = count($y);
        for ($i = 0; $i < $len; $i++) {
            $pred = $svr->predict($X[$i]);
            $y_pred[] = $pred;

            // Individual absolute error percentage
            $actual = $y[$i];
            $err = 0.0;
            if ($actual != 0) {
                $err = abs(($actual - $pred) / $actual) * 100.0;
            } else {
                $err = $pred == 0 ? 0 : 100.0;
            }
            $individual_mape[] = $err;
        }

        // Overall MAPE score
        $mape = SVR::calculateMAPE($y, $y_pred);

        // 5. Predict the next period (Forecast)
        // Next period input: last $lag values of salesHistory
        $nextPeriodInput = [];
        for ($i = $totalMonths - $effectiveLag; $i < $totalMonths; $i++) {
            $nextPeriodInput[] = (float) $salesHistory[$i]['total_qty'];
        }
        $forecastValue = $svr->predict($nextPeriodInput);

        // Calculate next period string (week)
        $lastPeriod = $salesHistory[$totalMonths - 1]['year_month'];
        $lastTime = strtotime($lastPeriod);
        $nextPeriod = date('Y-\WW', strtotime("+1 week", $lastTime));

        // 6. Save prediction to DB
        $this->predictionModel->insert([
            'product_id'         => $productId,
            'prediction_period'  => $nextPeriod,
            'prediction_date'    => date('Y-m-d'),
            'kernel'             => $kernel,
            'c_parameter'        => $C,
            'epsilon'            => $epsilon,
            'gamma'              => $gamma,
            'degree'             => $degree,
            'lag'                => $effectiveLag,
            'predicted_quantity' => $forecastValue,
            'actual_quantity'    => null, 
            'mape'               => $mape
        ]);

        // 7. Structure detailed calculation logs for Skripsi page
        // Generates detailed, educational calculation logs
        $logs = [];
        $logs[] = "=== KELUARAN PROSES PREDIKSI SVR ===";
        $logs[] = "Metode: Support Vector Regression (SVR)";
        $logs[] = "Produk: " . $product['name'] . " (" . $product['code'] . ")";
        $logs[] = "Kernel: " . strtoupper($kernel);
        $logs[] = "Parameter: C = $C, Epsilon = $epsilon";
        if ($kernel === 'rbf') {
            $logs[] = "Gamma: " . ($gamma ?? "1/num_features (" . (1.0/$lag) . ")");
        } elseif ($kernel === 'polynomial') {
            $logs[] = "Degree: $degree, Coef0: $coef0";
        }
        $logs[] = "\n--- DETAIL TRANSFORMASI DATA (MIN-MAX SCALING) ---";
        
        $flatX = array_merge(...$X);
        $minX = min($flatX);
        $maxX = max($flatX);
        $minY = min($y);
        $maxY = max($y);

        $logs[] = "Nilai Minimum Fitur (X_min): $minX";
        $logs[] = "Nilai Maksimum Fitur (X_max): $maxX";
        $logs[] = "Nilai Minimum Target (y_min): $minY";
        $logs[] = "Nilai Maksimum Target (y_max): $maxY";
        $logs[] = "Formula Normalisasi: X_scaled = (X - X_min) / (X_max - X_min)";
        
        $logs[] = "\n--- DATA PELATIHAN (TERNORMALISASI) ---";
        for ($i = 0; $i < min(5, $len); $i++) {
            $scaledRowX = [];
            foreach ($X[$i] as $val) {
                $scaledRowX[] = number_format(($val - $minX) / (($maxX - $minX) ?: 1.0), 4);
            }
            $scaledY = number_format(($y[$i] - $minY) / (($maxY - $minY) ?: 1.0), 4);
            $logs[] = "Baris " . ($i + 1) . ": Input Scaled = [" . implode(', ', $scaledRowX) . "] | Target Scaled = $scaledY";
        }
        if ($len > 5) {
            $logs[] = "... (" . ($len - 5) . " baris data lainnya)";
        }

        $logs[] = "\n--- HASIL OPTIMASI MODEL SVR ---";
        $logs[] = "Bias Akhir Terpilih (b): " . number_format($svr->predict($X[0]) - $y[0], 6);
        $logs[] = "Proses optimasi model SVR selesai.";

        // Construct structured steps for beautiful rendering
        $training_data_log = [];
        for ($i = 0; $i < $len; $i++) {
            $scaledRowX = [];
            foreach ($X[$i] as $val) {
                $scaledRowX[] = ($val - $minX) / (($maxX - $minX) ?: 1.0);
            }
            $scaledY = ($y[$i] - $minY) / (($maxY - $minY) ?: 1.0);
            
            $training_data_log[] = [
                'index' => $i + 1,
                'period' => $periods[$i],
                'input_raw' => $X[$i],
                'input_scaled' => $scaledRowX,
                'target_raw' => $y[$i],
                'target_scaled' => $scaledY
            ];
        }
        
        $biasVal = $svr->predict($X[0]) - $y[0];

        $calculation_steps = [
            'product' => [
                'name' => $product['name'],
                'code' => $product['code']
            ],
            'parameters' => [
                'kernel' => strtoupper($kernel),
                'C' => $C,
                'epsilon' => $epsilon,
                'lag' => $lag,
                'gamma' => $gamma ?? (1.0 / $lag),
                'degree' => $degree,
                'coef0' => $coef0
            ],
            'scaling' => [
                'min_x' => $minX,
                'max_x' => $maxX,
                'min_y' => $minY,
                'max_y' => $maxY
            ],
            'training_data' => $training_data_log,
            'optimization' => [
                'bias' => $biasVal
            ]
        ];

        // Build data arrays for rendering the results (only including post-lag periods where predictions exist)
        $resultsTable = [];
        for ($i = 0; $i < $len; $i++) {
            $resultsTable[] = [
                'period'          => $periods[$i],
                'actual'          => $y[$i],
                'predicted'       => round($y_pred[$i], 2),
                'error_percentage'=> round($individual_mape[$i], 2)
            ];
        }

        // Store result in session so result page can fetch it without passing large arrays in URL
        session()->setFlashdata('prediction_results', [
            'product'           => $product,
            'kernel'            => $kernel,
            'C'                 => $C,
            'epsilon'           => $epsilon,
            'mape'              => round($mape, 2),
            'forecast_period'   => $nextPeriod,
            'forecast_value'    => round($forecastValue, 2),
            'results_table'     => $resultsTable,
            'calculation_logs'  => implode("\n", $logs),
            'calculation_steps' => $calculation_steps
        ]);

        return redirect()->to('/data-prediksi/hasil');
    }

    /**
     * Render the Prediction output results and Chart
     */
    public function result()
    {
        if (!$this->checkLogin()) {
            return redirect()->to('/login');
        }

        $results = session()->getFlashdata('prediction_results');

        if (!$results) {
            return redirect()->to('/data-prediksi')->with('error', 'Silakan jalankan proses prediksi terlebih dahulu.');
        }

        $data = $results;
        $data['title'] = 'Hasil Prediksi & Grafik';

        return view('predictions/result', $data);
    }

    /**
     * Render the Batch Prediction output results
     */
    public function resultBatch()
    {
        if (!$this->checkLogin()) {
            return redirect()->to('/login');
        }

        $results = session()->getFlashdata('batch_results');

        if (!$results) {
            return redirect()->to('/data-prediksi')->with('error', 'Silakan jalankan proses prediksi batch terlebih dahulu.');
        }

        $data = $results;
        $data['title'] = 'Hasil Prediksi Batch';

        // Keep flash data for one redirect refresh if needed
        session()->setFlashdata('batch_results', $results);

        return view('predictions/result_batch', $data);
    }

    /**
     * Show details of a previous prediction from database by re-running SVR with its parameters
     */
    public function detail($id)
    {
        if (!$this->checkLogin()) {
            return redirect()->to('/login');
        }

        $prediction = $this->predictionModel->getPredictionsWithProduct((int) $id);
        if (!$prediction) {
            return redirect()->to('/data-prediksi/mape')->with('error', 'Data prediksi tidak ditemukan.');
        }

        $productId       = (int) $prediction['product_id'];
        $kernel          = $prediction['kernel'];
        $C               = (float) $prediction['c_parameter'];
        $epsilon         = (float) $prediction['epsilon'];
        $gamma           = $prediction['gamma'] !== null ? (float) $prediction['gamma'] : null;
        $degree          = (int) $prediction['degree'];
        $lag             = (int) ($prediction['lag'] ?: 3);
        $epochs          = 1000;
        $lr              = 0.01;
        $coef0           = 1.0;
        $prediction_period = $prediction['prediction_period'];

        $product = $this->productModel->find($productId);
        if (!$product) {
            return redirect()->to('/data-prediksi/mape')->with('error', 'Produk tidak ditemukan.');
        }

        // 1. Fetch monthly sales history
        $salesHistory = $this->saleDetailModel->getMonthlySalesData($productId);
        
        // Filter history up to the prediction period to match the historical state
        $filteredSalesHistory = [];
        foreach ($salesHistory as $row) {
            if ($row['year_month'] < $prediction_period) {
                $filteredSalesHistory[] = $row;
            }
        }
        $totalMonths = count($filteredSalesHistory);

        // We need at least (lag + 1) months of data to train the model
        if ($totalMonths <= $lag) {
            return redirect()->to('/data-prediksi/mape')->with(
                'error', 
                "Data penjualan historis tidak mencukupi untuk parameter Lag = $lag pada periode $prediction_period."
            );
        }

        // 2. Prepare SVR dataset using Lags
        $X = [];
        $y = [];
        $periods = [];

        for ($i = $lag; $i < $totalMonths; $i++) {
            $row = [];
            for ($j = $lag; $j > 0; $j--) {
                $row[] = (float) $filteredSalesHistory[$i - $j]['total_qty'];
            }
            $X[] = $row;
            $y[] = (float) $filteredSalesHistory[$i]['total_qty'];
            $periods[] = $filteredSalesHistory[$i]['year_month'];
        }

        // 3. Train SVR Model
        $svr = new SVR([
            'kernel'  => $kernel,
            'C'       => $C,
            'epsilon' => $epsilon,
            'gamma'   => $gamma,
            'degree'  => $degree,
            'coef0'   => $coef0
        ]);

        $svr->train($X, $y, $epochs, $lr);

        // 4. Generate predictions for training points
        $y_pred = [];
        $individual_mape = [];
        $len = count($y);
        for ($i = 0; $i < $len; $i++) {
            $pred = $svr->predict($X[$i]);
            $y_pred[] = $pred;

            $actual = $y[$i];
            $err = 0.0;
            if ($actual != 0) {
                $err = abs(($actual - $pred) / $actual) * 100.0;
            } else {
                $err = $pred == 0 ? 0 : 100.0;
            }
            $individual_mape[] = $err;
        }

        $mape = SVR::calculateMAPE($y, $y_pred);

        // 5. Predict the next period (Forecast)
        $nextPeriodInput = [];
        for ($i = $totalMonths - $lag; $i < $totalMonths; $i++) {
            $nextPeriodInput[] = (float) $filteredSalesHistory[$i]['total_qty'];
        }
        $forecastValue = $svr->predict($nextPeriodInput);

        // 6. Structure detailed calculation logs
        $logs = [];
        $logs[] = "=== KELUARAN PROSES DETAIL PREDIKSI SVR (RIWAYAT) ===";
        $logs[] = "Metode: Support Vector Regression (SVR)";
        $logs[] = "Produk: " . $product['name'] . " (" . $product['code'] . ")";
        $logs[] = "Kernel: " . strtoupper($kernel);
        $logs[] = "Parameter: C = $C, Epsilon = $epsilon";
        if ($kernel === 'rbf') {
            $logs[] = "Gamma: " . ($gamma ?? "1/num_features (" . (1.0/$lag) . ")");
        } elseif ($kernel === 'polynomial') {
            $logs[] = "Degree: $degree, Coef0: $coef0";
        }
        $logs[] = "\n--- DETAIL TRANSFORMASI DATA (MIN-MAX SCALING) ---";
        
        $flatX = array_merge(...$X);
        $minX = min($flatX);
        $maxX = max($flatX);
        $minY = min($y);
        $maxY = max($y);

        $logs[] = "Nilai Minimum Fitur (X_min): $minX";
        $logs[] = "Nilai Maksimum Fitur (X_max): $maxX";
        $logs[] = "Nilai Minimum Target (y_min): $minY";
        $logs[] = "Nilai Maksimum Target (y_max): $maxY";
        $logs[] = "Formula Normalisasi: X_scaled = (X - X_min) / (X_max - X_min)";
        
        $logs[] = "\n--- DATA PELATIHAN (TERNORMALISASI) ---";
        for ($i = 0; $i < min(5, $len); $i++) {
            $scaledRowX = [];
            foreach ($X[$i] as $val) {
                $scaledRowX[] = number_format(($val - $minX) / (($maxX - $minX) ?: 1.0), 4);
            }
            $scaledY = number_format(($y[$i] - $minY) / (($maxY - $minY) ?: 1.0), 4);
            $logs[] = "Baris " . ($i + 1) . ": Input Scaled = [" . implode(', ', $scaledRowX) . "] | Target Scaled = $scaledY";
        }
        if ($len > 5) {
            $logs[] = "... (" . ($len - 5) . " baris data lainnya)";
        }

        $logs[] = "\n--- HASIL OPTIMASI MODEL SVR ---";
        $logs[] = "Bias Akhir Terpilih (b): " . number_format($svr->predict($X[0]) - $y[0], 6);
        $logs[] = "Proses optimasi model SVR selesai.";

        // Construct structured steps for beautiful rendering
        $training_data_log = [];
        for ($i = 0; $i < $len; $i++) {
            $scaledRowX = [];
            foreach ($X[$i] as $val) {
                $scaledRowX[] = ($val - $minX) / (($maxX - $minX) ?: 1.0);
            }
            $scaledY = ($y[$i] - $minY) / (($maxY - $minY) ?: 1.0);
            
            $training_data_log[] = [
                'index' => $i + 1,
                'period' => $periods[$i],
                'input_raw' => $X[$i],
                'input_scaled' => $scaledRowX,
                'target_raw' => $y[$i],
                'target_scaled' => $scaledY
            ];
        }
        
        $biasVal = $svr->predict($X[0]) - $y[0];

        $calculation_steps = [
            'product' => [
                'name' => $product['name'],
                'code' => $product['code']
            ],
            'parameters' => [
                'kernel' => strtoupper($kernel),
                'C' => $C,
                'epsilon' => $epsilon,
                'lag' => $lag,
                'gamma' => $gamma ?? (1.0 / $lag),
                'degree' => $degree,
                'coef0' => $coef0
            ],
            'scaling' => [
                'min_x' => $minX,
                'max_x' => $maxX,
                'min_y' => $minY,
                'max_y' => $maxY
            ],
            'training_data' => $training_data_log,
            'optimization' => [
                'bias' => $biasVal
            ]
        ];

        // Build data arrays for rendering the results (only including post-lag periods where predictions exist)
        $resultsTable = [];
        for ($i = 0; $i < $len; $i++) {
            $resultsTable[] = [
                'period'          => $periods[$i],
                'actual'          => $y[$i],
                'predicted'       => round($y_pred[$i], 2),
                'error_percentage'=> round($individual_mape[$i], 2)
            ];
        }

        // Store result in session
        session()->setFlashdata('prediction_results', [
            'product'         => $product,
            'kernel'          => $kernel,
            'C'               => $C,
            'epsilon'         => $epsilon,
            'mape'            => round($mape, 2),
            'forecast_period' => $prediction_period,
            'forecast_value'  => round($forecastValue, 2),
            'results_table'   => $resultsTable,
            'calculation_logs'=> implode("\n", $logs),
            'calculation_steps' => $calculation_steps
        ]);

        return redirect()->to('/data-prediksi/hasil');
    }

    /**
     * Render the MAPE accuracy evaluation comparison page
     */
    public function mape()
    {
        if (!$this->checkLogin()) {
            return redirect()->to('/login');
        }

        $data['predictions'] = $this->predictionModel->getPredictionsWithProduct();
        $data['title']       = 'Evaluasi Akurasi (MAPE)';

        return view('predictions/mape', $data);
    }
}
