<?php
$servidor = getenv('DB_HOST') ?: '127.0.0.1';
$puerto = getenv('DB_PORT') ?: '3306';
$usuario = getenv('DB_USER') ?: 'root';
$claveBD = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '';

try {
    $db = new PDO("mysql:host=$servidor;port=$puerto;charset=utf8mb4", $usuario, $claveBD);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

    $db->exec("CREATE DATABASE IF NOT EXISTS gestion_viajes
               CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $db->exec("USE gestion_viajes");

    $db->exec("CREATE TABLE IF NOT EXISTS Destinos (
        destino_id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(120) NOT NULL,
        pais VARCHAR(100) NOT NULL,
        descripcion TEXT NOT NULL,
        costo DECIMAL(11,2) NOT NULL CHECK (costo >= 0)
    ) ENGINE=InnoDB");

    $db->exec("CREATE TABLE IF NOT EXISTS Turistas (
        turista_id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        apellido VARCHAR(100) NOT NULL,
        email VARCHAR(254) NOT NULL UNIQUE,
        telefono VARCHAR(30) NOT NULL
    ) ENGINE=InnoDB");

    $db->exec("CREATE TABLE IF NOT EXISTS Reservas (
        reserva_id INT AUTO_INCREMENT PRIMARY KEY,
        destino_id INT NOT NULL,
        turista_id INT NOT NULL,
        fecha_viaje DATE NOT NULL,
        FOREIGN KEY (destino_id) REFERENCES Destinos(destino_id),
        FOREIGN KEY (turista_id) REFERENCES Turistas(turista_id),
        UNIQUE (destino_id, turista_id, fecha_viaje)
    ) ENGINE=InnoDB");
} catch (PDOException $e) {
    http_response_code(500);
    exit('No se pudo abrir la base de datos de viajes en MySQL.');
}
