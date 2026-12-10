<?php

require_once __DIR__ . "/../config/cors.php";
require_once __DIR__ . "/../middleware/auth.php";

if ($_SERVER["REQUEST_METHOD"] !== "GET") {

    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Método no permitido"
    ]);

    exit;
}

$usuario = autenticar();

echo json_encode([

    "success" => true,

    "message" => "Sesión válida",

    "user" => [

        "id" => (int) $usuario->sub,

        "nombre" => $usuario->nombre,

        "correo" => $usuario->correo,

        "rol" => $usuario->rol
    ]

], JSON_UNESCAPED_UNICODE);