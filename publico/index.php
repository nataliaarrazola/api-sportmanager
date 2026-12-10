<?php

require_once __DIR__ . "/../config/cors.php";
require_once __DIR__ . "/../config/conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "GET") {

    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Método no permitido"
    ]);

    exit;
}

try {

    $totalEquipos = $pdo->query(
        "SELECT COUNT(*) FROM equipos"
    )->fetchColumn();

    $totalJugadores = $pdo->query(
        "SELECT COUNT(*) FROM jugadores"
    )->fetchColumn();

    $totalCampeonatos = $pdo->query(
        "SELECT COUNT(*) FROM campeonatos"
    )->fetchColumn();

    $sqlEquipos = "SELECT
                        id,
                        nombre,
                        ciudad,
                        descripcion,
                        escudo
                    FROM equipos
                    ORDER BY id DESC
                    LIMIT 6";

    $equipos = $pdo->query(
        $sqlEquipos
    )->fetchAll();

    $sqlCampeonatos = "SELECT
                            id,
                            nombre,
                            descripcion,
                            fecha_inicio,
                            fecha_fin,
                            estado,
                            lugar
                        FROM campeonatos
                        WHERE estado IN (
                            'Pendiente',
                            'En curso'
                        )
                        ORDER BY fecha_inicio ASC
                        LIMIT 6";

    $campeonatos = $pdo->query(
        $sqlCampeonatos
    )->fetchAll();

    http_response_code(200);

    echo json_encode([

        "success" => true,

        "estadisticas" => [

            "equipos" => (int) $totalEquipos,

            "jugadores" => (int) $totalJugadores,

            "campeonatos" => (int) $totalCampeonatos
        ],

        "equipos" => $equipos,

        "campeonatos" => $campeonatos

    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error interno del servidor"
    ]);
}