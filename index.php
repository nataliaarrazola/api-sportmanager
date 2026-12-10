<?php

require_once __DIR__ . "/config/cors.php";
require_once __DIR__ . "/config/conexion.php";

echo json_encode([

    "success" => true,

    "message" => "API SportManager funcionando correctamente",

    "database" => "Conexión exitosa",

    "version" => "1.0.0"

], JSON_UNESCAPED_UNICODE);