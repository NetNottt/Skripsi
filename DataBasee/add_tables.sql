-- Create procurements table
CREATE TABLE IF NOT EXISTS `procurements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `quantity` INT NOT NULL,
  `supplier` VARCHAR(100) NULL,
  `procurement_date` DATE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create predictions table
CREATE TABLE IF NOT EXISTS `predictions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `prediction_period` VARCHAR(20) NOT NULL,
  `prediction_date` DATE NOT NULL,
  `kernel` VARCHAR(20) NOT NULL,
  `c_parameter` DECIMAL(10,4) NOT NULL,
  `epsilon` DECIMAL(10,4) NOT NULL,
  `gamma` DECIMAL(10,4) NULL,
  `degree` INT NULL,
  `lag` INT NOT NULL DEFAULT 3,
  `predicted_quantity` DECIMAL(10,2) NOT NULL,
  `actual_quantity` DECIMAL(10,2) NULL,
  `mape` DECIMAL(10,4) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
