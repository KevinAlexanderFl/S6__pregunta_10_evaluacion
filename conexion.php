<?php
$db = new PDO('sqlite:' . __DIR__ . '/viajes.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$db->exec("PRAGMA foreign_keys = ON");

$db->exec("CREATE TABLE IF NOT EXISTS Destinos (
    destino_id INTEGER PRIMARY KEY,
    nombre TEXT NOT NULL,
    pais TEXT NOT NULL,
    descripcion TEXT NOT NULL,
    costo NUMERIC NOT NULL CHECK(costo >= 0)
)");

$db->exec("CREATE TABLE IF NOT EXISTS Turistas (
    turista_id INTEGER PRIMARY KEY,
    nombre TEXT NOT NULL,
    apellido TEXT NOT NULL,
    email TEXT NOT NULL COLLATE NOCASE UNIQUE,
    telefono TEXT NOT NULL
)");

$db->exec("CREATE TABLE IF NOT EXISTS Reservas (
    reserva_id INTEGER PRIMARY KEY,
    destino_id INTEGER NOT NULL REFERENCES Destinos(destino_id),
    turista_id INTEGER NOT NULL REFERENCES Turistas(turista_id),
    fecha_viaje TEXT NOT NULL,
    UNIQUE(destino_id, turista_id, fecha_viaje)
)");
