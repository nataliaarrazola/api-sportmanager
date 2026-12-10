<?php

require_once __DIR__ . "/../vendor/autoload.php";

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// OBTENER CLAVE SECRETA

function obtenerClaveJWT()
{
    $clave = getenv("JWT_SECRET");

    // CONFIGURACIÓN LOCAL

    if (
        ($clave === false || $clave === "") &&
        getenv("APP_ENV") !== "production"
    ) {

        $archivo = __DIR__ . "/secreto.php";

        if (is_file($archivo)) {

            $clave = require $archivo;

        }

    }

    // VALIDAR CLAVE

    if (!is_string($clave) || strlen($clave) < 32) {

        error_log("SportManager: configuración JWT inválida");

        http_response_code(500);

        echo json_encode([

            "success" => false,

            "message" => "Error de configuración de autenticación"

        ]);

        exit;

    }

    return $clave;
}

// GENERAR TOKEN

function generarToken($usuario)
{
    $tiempoActual = time();

    $payload = [

        "iss" => "sportmanager",

        "iat" => $tiempoActual,

        "exp" => $tiempoActual + 3600,

        "sub" => (string) $usuario["id"],

        "nombre" => $usuario["nombre"],

        "correo" => $usuario["correo"],

        "rol" => $usuario["rol"]

    ];

    return JWT::encode(

        $payload,

        obtenerClaveJWT(),

        "HS256"

    );
}

// VERIFICAR TOKEN

function verificarToken($token)
{
    $payload = JWT::decode(

        $token,

        new Key(
            obtenerClaveJWT(),
            "HS256"
        )

    );

    if (($payload->iss ?? "") !== "sportmanager") {

        throw new UnexpectedValueException(
            "Emisor del token inválido"
        );

    }

    return $payload;
}