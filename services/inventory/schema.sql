CREATE DATABASE IF NOT EXISTS db_inventory;
USE db_inventory;
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS inventory (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    product_id      INT NOT NULL,
    cantidad        INT NOT NULL DEFAULT 0,
    stock_minimo    INT NOT NULL DEFAULT 5,
    tipo_movimiento ENUM('entrada','salida','ajuste') NOT NULL DEFAULT 'entrada',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO inventory (product_id, cantidad, stock_minimo, tipo_movimiento) VALUES
(1,80,10,'entrada'),(2,45,8,'entrada'),(3,30,5,'entrada'),(4,60,10,'entrada'),
(5,25,5,'entrada'),(6,40,8,'entrada'),(7,20,3,'entrada'),(8,15,3,'entrada'),
(9,50,10,'entrada'),(10,35,5,'entrada'),(11,4,8,'entrada'),(12,3,5,'entrada'),
(13,35,8,'entrada'),(14,28,5,'entrada'),(15,55,10,'entrada'),(16,42,8,'entrada'),
(17,18,5,'entrada'),(18,22,5,'entrada'),(19,40,8,'entrada'),(20,30,5,'entrada'),
(21,25,5,'entrada'),(22,60,10,'entrada'),(23,45,8,'entrada'),(24,2,5,'entrada'),
(25,38,8,'entrada'),(26,20,5,'entrada'),(27,4,8,'entrada'),(28,16,5,'entrada');