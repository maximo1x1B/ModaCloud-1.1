CREATE DATABASE IF NOT EXISTS db_suppliers;
USE db_suppliers;
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS suppliers (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(150) NOT NULL,
    rfc        VARCHAR(20),
    telefono   VARCHAR(20),
    email      VARCHAR(150),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS supplier_products (
    supplier_id INT NOT NULL,
    product_id  INT NOT NULL,
    PRIMARY KEY (supplier_id, product_id)
);
INSERT INTO suppliers (nombre, rfc, telefono, email) VALUES
('Textiles Jalisco SA',     'TEJA800101XX1', '3312345678', 'contacto@textilesjalisco.com'),
('Confecciones MX',         'COMX900215YY2', '3398765432', 'ventas@confeccionesmx.com'),
('Piel y Moda Guadalajara', 'PMGA950312ZZ3', '3356781234', 'pedidos@pielmoda.com'),
('Calzado del Bajio SA',    'CBSA880720WW4', '3387654321', 'ventas@calzadobajio.com');
INSERT INTO supplier_products (supplier_id, product_id) VALUES
(1,1),(1,2),(1,4),(1,5),(1,6),(2,3),(2,4),(2,6),(3,7),(3,8),(3,9),(3,10),(4,11),(4,12);