<?php

require_once __DIR__ . "/../config/jwt.php";

function errorAutenticacion($codigo, $mensaje)
{
    http_response_code($codigo);

    echo json_encode([
        "success" => false,
        "message" => $mensaje
    ]);

    exit;
}

function obtenerAuthorization()
{
    $authorization =
        $_SERVER["HTTP_AUTHORIZATION"] ??
        $_SERVER["REDIRECT_HTTP_AUTHORIZATION"] ??
        "";

    if (
        empty($authorization) &&
        function_exists("getallheaders")
    ) {

        $headers = array_change_key_case(
            getallheaders(),
            CASE_LOWER
        );

        $authorization =
            $headers["authorization"] ?? "";
    }

    return trim($authorization);
}

function autenticar()
{
    $authorization = obtenerAuthorization();

    if (
        !preg_match(
            "/^Bearer\s+(\S+)$/i",
            $authorization,
            $coincidencias
        )
    ) {

        errorAutenticacion(
            401,
            "Token no proporcionado"
        );
    }

    $token = $coincidencias[1];

    try {

        $usuario = verificarToken($token);

        if (
            ($usuario->iss ?? "") !== "sportmanager" ||
            !isset($usuario->sub, $usuario->exp) ||
            !in_array(
                $usuario->rol ?? "",
                ["admin", "invitado"],
                true
            )
        ) {

            errorAutenticacion(
                401,
                "Token inválido"
            );
        }

        return $usuario;

    } catch (Throwable $e) {

        errorAutenticacion(
            401,
            "Token inválido o expirado"
        );
    }
}

function soloAdmin()
{
    $usuario = autenticar();

    if ($usuario->rol !== "admin") {

        errorAutenticacion(
            403,
            "No tienes permisos de administrador"
        );
    }

    return $usuario;
}