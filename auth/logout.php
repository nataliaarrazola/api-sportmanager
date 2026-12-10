<?php

require_once __DIR__ . "/../config/cors.php";
require_once __DIR__ . "/../middleware/auth.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Método no permitido"
    ]);

    exit;
}

autenticar();

echo json_encode([

    "success" => true,

    "message" => "Solicitud de cierre de sesión exitosa"

], JSON_UNESCAPED_UNICODE);