<?php

$origenesPermitidos = [
    "http://localhost:5173",
    "http://localhost:4173"
];

// DOMINIO DEL FRONTEND EN PRODUCCIÓN

$frontendUrl = getenv("FRONTEND_URL");

if ($frontendUrl !== false && $frontendUrl !== "") {

    $origenesPermitidos[] = rtrim($frontendUrl, "/");

}

// VERIFICAR ORIGEN

$origen = $_SERVER["HTTP_ORIGIN"] ?? "";

if ($origen !== "") {

    header("Vary: Origin");

    if (in_array($origen, $origenesPermitidos, true)) {

        header("Access-Control-Allow-Origin: $origen");

    }

}

// CONFIGURACIÓN DE RESPUESTAS

header("Content-Type: application/json; charset=UTF-8");

header(
    "Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS"
);

header(
    "Access-Control-Allow-Headers: Content-Type, Authorization"
);

// PETICIONES PREFLIGHT

if (($_SERVER["REQUEST_METHOD"] ?? "") === "OPTIONS") {

    if (!in_array($origen, $origenesPermitidos, true)) {

        http_response_code(403);

        exit;

    }

    http_response_code(204);

    exit;

}