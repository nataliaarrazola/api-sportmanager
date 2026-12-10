<?php

require_once __DIR__ . "/../config/cors.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../middleware/auth.php";

function responder($codigo, $datos)
{
    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

function obtenerDatos()
{
    $datos = json_decode(
        file_get_contents("php://input"),
        true
    );

    if (!is_array($datos)) {

        responder(400, [
            "success" => false,
            "message" => "Datos JSON inválidos"
        ]);
    }

    return $datos;
}

function obtenerId()
{
    $id = filter_var(
        $_GET["id"] ?? null,
        FILTER_VALIDATE_INT,
        [
            "options" => [
                "min_range" => 1
            ]
        ]
    );

    if (!$id) {

        responder(400, [
            "success" => false,
            "message" => "ID inválido o no proporcionado"
        ]);
    }

    return $id;
}

function validarCampeonato($datos)
{
    $campos = [
        "nombre",
        "fecha_inicio",
        "fecha_fin",
        "lugar"
    ];

    foreach ($campos as $campo) {

        if (
            !isset($datos[$campo]) ||
            !is_string($datos[$campo]) ||
            trim($datos[$campo]) === ""
        ) {

            responder(400, [
                "success" => false,
                "message" => "El campo $campo es obligatorio"
            ]);
        }
    }

    foreach (["nombre", "lugar"] as $campo) {

        $longitud = mb_strlen(trim($datos[$campo]));

        if ($longitud < 3 || $longitud > 150) {

            responder(400, [
                "success" => false,
                "message" => "$campo debe tener entre 3 y 150 caracteres"
            ]);
        }
    }

    if (
        isset($datos["descripcion"]) &&
        !is_string($datos["descripcion"])
    ) {

        responder(400, [
            "success" => false,
            "message" => "La descripción debe ser texto"
        ]);
    }

    $inicio = DateTime::createFromFormat(
        "!Y-m-d",
        $datos["fecha_inicio"]
    );

    $fin = DateTime::createFromFormat(
        "!Y-m-d",
        $datos["fecha_fin"]
    );

    if (
        !$inicio ||
        !$fin ||
        $inicio->format("Y-m-d") !== $datos["fecha_inicio"] ||
        $fin->format("Y-m-d") !== $datos["fecha_fin"]
    ) {

        responder(400, [
            "success" => false,
            "message" => "Formato de fecha inválido"
        ]);
    }

    if ($fin < $inicio) {

        responder(400, [
            "success" => false,
            "message" => "La fecha final no puede ser anterior a la fecha inicial"
        ]);
    }

    $estados = [
        "Pendiente",
        "En curso",
        "Finalizado"
    ];

    $estado = $datos["estado"] ?? "Pendiente";

    if (!in_array($estado, $estados, true)) {

        responder(400, [
            "success" => false,
            "message" => "Estado inválido"
        ]);
    }
}

function prepararCampeonato($datos)
{
    return [

        "nombre" => trim($datos["nombre"]),

        "descripcion" => $datos["descripcion"] ?? "",

        "fecha_inicio" => $datos["fecha_inicio"],

        "fecha_fin" => $datos["fecha_fin"],

        "estado" => $datos["estado"] ?? "Pendiente",

        "lugar" => trim($datos["lugar"])
    ];
}

$metodo = $_SERVER["REQUEST_METHOD"];

try {

    switch ($metodo) {

        case "GET":

            autenticar();

            $sql = "SELECT
                        c.*,
                        (
                            SELECT COUNT(*)
                            FROM campeonato_equipo ce
                            WHERE ce.campeonato_id = c.id
                        ) AS total_equipos
                    FROM campeonatos c
                    ORDER BY c.id DESC";

            $stmt = $pdo->query($sql);

            $campeonatos = $stmt->fetchAll();

            responder(200, [
                "success" => true,
                "campeonatos" => $campeonatos
            ]);

            break;

        case "POST":

            soloAdmin();

            $datos = obtenerDatos();

            validarCampeonato($datos);

            $sql = "INSERT INTO campeonatos (
                        nombre,
                        descripcion,
                        fecha_inicio,
                        fecha_fin,
                        estado,
                        lugar
                    )
                    VALUES (
                        :nombre,
                        :descripcion,
                        :fecha_inicio,
                        :fecha_fin,
                        :estado,
                        :lugar
                    )";

            $stmt = $pdo->prepare($sql);

            $stmt->execute(
                prepararCampeonato($datos)
            );

            responder(201, [
                "success" => true,
                "message" => "Campeonato registrado correctamente",
                "id" => (int) $pdo->lastInsertId()
            ]);

            break;

        case "PUT":

            soloAdmin();

            $id = obtenerId();

            $datos = obtenerDatos();

            validarCampeonato($datos);

            $consulta = $pdo->prepare(
                "SELECT id FROM campeonatos WHERE id = :id"
            );

            $consulta->execute([
                "id" => $id
            ]);

            if (!$consulta->fetch()) {

                responder(404, [
                    "success" => false,
                    "message" => "Campeonato no encontrado"
                ]);
            }

            $sql = "UPDATE campeonatos SET
                        nombre = :nombre,
                        descripcion = :descripcion,
                        fecha_inicio = :fecha_inicio,
                        fecha_fin = :fecha_fin,
                        estado = :estado,
                        lugar = :lugar
                    WHERE id = :id";

            $parametros = prepararCampeonato($datos);

            $parametros["id"] = $id;

            $stmt = $pdo->prepare($sql);

            $stmt->execute($parametros);

            responder(200, [
                "success" => true,
                "message" => "Campeonato actualizado correctamente"
            ]);

            break;

        case "DELETE":

            soloAdmin();

            $id = obtenerId();

            $sql = "DELETE FROM campeonatos
                    WHERE id = :id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                "id" => $id
            ]);

            if ($stmt->rowCount() === 0) {

                responder(404, [
                    "success" => false,
                    "message" => "Campeonato no encontrado"
                ]);
            }

            responder(200, [
                "success" => true,
                "message" => "Campeonato eliminado correctamente"
            ]);

            break;

        default:

            responder(405, [
                "success" => false,
                "message" => "Método no permitido"
            ]);
    }

} catch (Throwable $e) {

    error_log($e->getMessage());

    responder(500, [
        "success" => false,
        "message" => "Error interno del servidor"
    ]);
}