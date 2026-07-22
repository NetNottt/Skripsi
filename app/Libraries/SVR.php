<?php

namespace App\Libraries;

/**
 * Support Vector Regression (SVR) Pure PHP Implementation
 * Supported Kernels: Linear, RBF, Polynomial
 * Handles internal scaling (Min-Max Scaling) for features and targets.
 */
class SVR
{
    private string $kernel;
    private float $C;
    private float $epsilon;
    private ?float $gamma;
    private int $degree;
    private float $coef0;

    // Scaling parameters
    private array $xMin = [];
    private array $xMax = [];
    private float $yMin = 0.0;
    private float $yMax = 0.0;

    // Model parameters
    private array $X_scaled = [];
    private array $y_scaled = [];
    private array $alpha = [];
    private float $b = 0.0;

    // original unscaled training data
    private array $X_orig = [];
    private array $y_orig = [];

    public function __construct(array $params = [])
    {
        $this->kernel  = $params['kernel'] ?? 'rbf';
        $this->C       = (float) ($params['C'] ?? 1.0);
        $this->epsilon = (float) ($params['epsilon'] ?? 0.1);
        $this->gamma   = isset($params['gamma']) ? (float) $params['gamma'] : null;
        $this->degree  = (int) ($params['degree'] ?? 3);
        $this->coef0   = (float) ($params['coef0'] ?? 1.0);
    }

    /**
     * Compute Kernel Value between two vectors
     */
    private function kernelFunction(array $x1, array $x2): float
    {
        switch ($this->kernel) {
            case 'linear':
                $dot = 0.0;
                $len = count($x1);
                for ($i = 0; $i < $len; $i++) {
                    $dot += $x1[$i] * $x2[$i];
                }
                return $dot;

            case 'rbf':
                $distSq = 0.0;
                $len = count($x1);
                for ($i = 0; $i < $len; $i++) {
                    $distSq += pow($x1[$i] - $x2[$i], 2);
                }
                $gamma = $this->gamma ?? (1.0 / ($len > 0 ? $len : 1));
                return exp(-$gamma * $distSq);

            case 'polynomial':
                $dot = 0.0;
                $len = count($x1);
                for ($i = 0; $i < $len; $i++) {
                    $dot += $x1[$i] * $x2[$i];
                }
                return pow($dot + $this->coef0, $this->degree);

            default:
                throw new \InvalidArgumentException("Unknown kernel: " . $this->kernel);
        }
    }

    /**
     * Train SVR using subgradient descent on regularized loss function
     * with Min-Max scaling.
     */
    public function train(array $X, array $y, int $epochs = 1500, float $lr = 0.01): void
    {
        $this->X_orig = $X;
        $this->y_orig = $y;
        $N = count($X);
        if ($N === 0) {
            return;
        }

        $numFeatures = count($X[0]);

        // 1. Calculate Scaling Parameters
        // Features Scaling Bounds
        $this->xMin = array_fill(0, $numFeatures, INF);
        $this->xMax = array_fill(0, $numFeatures, -INF);
        for ($i = 0; $i < $N; $i++) {
            for ($f = 0; $f < $numFeatures; $f++) {
                if ($X[$i][$f] < $this->xMin[$f]) $this->xMin[$f] = $X[$i][$f];
                if ($X[$i][$f] > $this->xMax[$f]) $this->xMax[$f] = $X[$i][$f];
            }
        }
        // If min == max, set to avoid division by zero
        for ($f = 0; $f < $numFeatures; $f++) {
            if ($this->xMin[$f] === $this->xMax[$f]) {
                $this->xMin[$f] -= 0.5;
                $this->xMax[$f] += 0.5;
            }
        }

        // Targets Scaling Bounds
        $this->yMin = (float) min($y);
        $this->yMax = (float) max($y);
        if ($this->yMin === $this->yMax) {
            $this->yMin -= 0.5;
            $this->yMax += 0.5;
        }

        // 2. Scale Training Data to [0, 1]
        $this->X_scaled = [];
        $this->y_scaled = [];
        for ($i = 0; $i < $N; $i++) {
            $row = [];
            for ($f = 0; $f < $numFeatures; $f++) {
                $row[$f] = ($X[$i][$f] - $this->xMin[$f]) / ($this->xMax[$f] - $this->xMin[$f]);
            }
            $this->X_scaled[] = $row;
            $this->y_scaled[] = ($y[$i] - $this->yMin) / ($this->yMax - $this->yMin);
        }

        // Initialize variables
        $this->alpha = array_fill(0, $N, 0.0);
        $this->b = 0.0;

        // 3. Compute Kernel Matrix
        $K = [];
        for ($i = 0; $i < $N; $i++) {
            $K[$i] = [];
            for ($j = 0; $j < $N; $j++) {
                $K[$i][$j] = $this->kernelFunction($this->X_scaled[$i], $this->X_scaled[$j]);
            }
        }

        // 4. Subgradient Descent Loop
        for ($epoch = 0; $epoch < $epochs; $epoch++) {
            // Adaptive learning rate decay
            $current_lr = $lr / (1.0 + 0.005 * $epoch);

            // Compute current predictions: f_scaled = K * alpha + b
            $f_scaled = [];
            for ($i = 0; $i < $N; $i++) {
                $sum = 0.0;
                for ($j = 0; $j < $N; $j++) {
                    $sum += $this->alpha[$j] * $K[$j][$i];
                }
                $f_scaled[$i] = $sum + $this->b;
            }

            // Calculate gradients
            $grad_alpha = array_fill(0, $N, 0.0);
            $grad_b = 0.0;

            // Regularization gradient: K * alpha (representing w^T w in dual kernel space)
            for ($i = 0; $i < $N; $i++) {
                for ($j = 0; $j < $N; $j++) {
                    $grad_alpha[$i] += $K[$i][$j] * $this->alpha[$j];
                }
            }

            // Loss gradient
            for ($i = 0; $i < $N; $i++) {
                $error = $f_scaled[$i] - $this->y_scaled[$i];
                $d = 0.0;
                if ($error > $this->epsilon) {
                    $d = 1.0;
                } elseif ($error < -$this->epsilon) {
                    $d = -1.0;
                }

                if ($d !== 0.0) {
                    for ($j = 0; $j < $N; $j++) {
                        $grad_alpha[$j] += $this->C * $d * $K[$j][$i];
                    }
                    $grad_b += $this->C * $d;
                }
            }

            // Apply updates (divide by N to average the gradient and prevent exploding gradients with larger datasets)
            for ($i = 0; $i < $N; $i++) {
                $this->alpha[$i] -= $current_lr * ($grad_alpha[$i] / $N);
            }
            $this->b -= $current_lr * ($grad_b / $N);
        }
    }

    /**
     * Scale a test input vector
     */
    private function scaleInput(array $x): array
    {
        $scaled = [];
        $numFeatures = count($x);
        for ($f = 0; $f < $numFeatures; $f++) {
            $min = $this->xMin[$f] ?? 0.0;
            $max = $this->xMax[$f] ?? 1.0;
            $scaled[$f] = ($x[$f] - $min) / ($max - $min);
        }
        return $scaled;
    }

    /**
     * Unscale a scaled prediction target back to original range
     */
    private function unscaleTarget(float $y_scaled_val): float
    {
        return $y_scaled_val * ($this->yMax - $this->yMin) + $this->yMin;
    }

    /**
     * Predict target value for a single input vector
     */
    public function predict(array $x): float
    {
        if (empty($this->X_scaled)) {
            throw new \RuntimeException("Model is not trained yet.");
        }

        $x_scaled = $this->scaleInput($x);

        // Compute kernel regression sum: f_scaled(x) = sum(alpha_i * K(X_i, x)) + b
        $sum = 0.0;
        $N = count($this->X_scaled);
        for ($i = 0; $i < $N; $i++) {
            $sum += $this->alpha[$i] * $this->kernelFunction($this->X_scaled[$i], $x_scaled);
        }
        $y_pred_scaled = $sum + $this->b;

        // Unscale back to original range
        return max(0.0, $this->unscaleTarget($y_pred_scaled)); // stock cannot be negative
    }

    /**
     * Calculate MAPE (Mean Absolute Percentage Error)
     */
    public static function calculateMAPE(array $actuals, array $predicteds): float
    {
        $sum = 0.0;
        $count = 0;
        $len = count($actuals);

        for ($i = 0; $i < $len; $i++) {
            $actual = (float) $actuals[$i];
            $pred = (float) $predicteds[$i];

            if ($actual == 0.0) {
                // If actual is 0, we avoid division by zero.
                // If prediction is also 0, error is 0. Else, count it based on absolute diff.
                if ($pred == 0.0) {
                    $sum += 0.0;
                } else {
                    $sum += 1.0; // 100% error
                }
            } else {
                $sum += abs(($actual - $pred) / $actual);
            }
            $count++;
        }

        return $count > 0 ? ($sum / $count) * 100.0 : 0.0;
    }
}
