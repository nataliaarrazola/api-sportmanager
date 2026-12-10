<?php

// CONFIGURACIÓN DEL ENTORNO

$produccion = getenv("APP_ENV") === "production";

// CONFIGURACIÓN DE MYSQL

$host = getenv("DB_HOST") ?: "127.0.0.1";

$port = getenv("DB_PORT") ?: "3306";

$database = getenv("DB_NAME") ?: "SportManager";

$username = getenv("DB_USER") ?: "root";

$password = getenv("DB_PASSWORD");

if ($password === false) {

    $password = "";

}

// VALIDAR CONFIGURACIÓN DE PRODUCCIÓN

if ($produccion) {

    $variablesRequeridas = [
        "DB_HOST",
        "DB_PORT",
        "DB_NAME",
        "DB_USER",
        "DB_PASSWORD"
    ];

    foreach ($variablesRequeridas as $variable) {

        if (
            getenv($variable) === false ||
            getenv($variable) === ""
        ) {

            http_response_code(500);

            echo json_encode([
                "success" => false,
                "message" => "Configuración del servidor incompleta"
            ]);

            exit;

        }

    }

}

// CONEXIÓN PDO

try {

    $pdo = new PDO(

        "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",

        $username,

        $password

    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

    $pdo->setAttribute(
        PDO::ATTR_EMULATE_PREPARES,
        false
    );

} catch (PDOException $e) {

    error_log("SportManager: error de conexión MySQL");

    http_response_code(500);

    echo json_encode([

        "success" => false,

        "message" => "Error de conexión a la base de datos"

    ], JSON_UNESCAPED_UNICODE);

    exit;

}