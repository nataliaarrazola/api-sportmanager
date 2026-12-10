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

function validarEquipo($datos)
{
    $campos = [
        "nombre",
        "ciudad",
        "entrenador",
        "fecha_fundacion"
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

    foreach (["nombre", "ciudad", "entrenador"] as $campo) {

        $longitud = mb_strlen(trim($datos[$campo]));

        if ($longitud < 3 || $longitud > 100) {

            responder(400, [
                "success" => false,
                "message" => "$campo debe tener entre 3 y 100 caracteres"
            ]);
        }
    }

    $fecha = DateTime::createFromFormat(
        "!Y-m-d",
        $datos["fecha_fundacion"]
    );

    if (
        !$fecha ||
        $fecha->format("Y-m-d") !== $datos["fecha_fundacion"] ||
        $fecha > new DateTime("today")
    ) {

        responder(400, [
            "success" => false,
            "message" => "Fecha de fundación inválida"
        ]);
    }

    foreach (["descripcion", "escudo"] as $campo) {

        if (
            isset($datos[$campo]) &&
            !is_string($datos[$campo])
        ) {

            responder(400, [
                "success" => false,
                "message" => "El campo $campo debe ser texto"
            ]);
        }
    }

    if (mb_strlen($datos["escudo"] ?? "") > 255) {

        responder(400, [
            "success" => false,
            "message" => "El escudo supera la longitud permitida"
        ]);
    }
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

$metodo = $_SERVER["REQUEST_METHOD"];

try {

    switch ($metodo) {

        case "GET":

            autenticar();

            $sql = "SELECT * FROM equipos
                    ORDER BY id DESC";

            $stmt = $pdo->query($sql);

            $equipos = $stmt->fetchAll();

            responder(200, [
                "success" => true,
                "equipos" => $equipos
            ]);

            break;

        case "POST":

            soloAdmin();

            $datos = obtenerDatos();

            validarEquipo($datos);

            $sql = "INSERT INTO equipos (
                        nombre,
                        ciudad,
                        entrenador,
                        fecha_fundacion,
                        descripcion,
                        escudo
                    )
                    VALUES (
                        :nombre,
                        :ciudad,
                        :entrenador,
                        :fecha_fundacion,
                        :descripcion,
                        :escudo
                    )";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([

                "nombre" => trim($datos["nombre"]),

                "ciudad" => trim($datos["ciudad"]),

                "entrenador" => trim($datos["entrenador"]),

                "fecha_fundacion" => $datos["fecha_fundacion"],

                "descripcion" => $datos["descripcion"] ?? "",

                "escudo" => $datos["escudo"] ?? null
            ]);

            responder(201, [
                "success" => true,
                "message" => "Equipo registrado correctamente",
                "id" => (int) $pdo->lastInsertId()
            ]);

            break;

        case "PUT":

            soloAdmin();

            $id = obtenerId();

            $datos = obtenerDatos();

            validarEquipo($datos);

            $consulta = $pdo->prepare(
                "SELECT id FROM equipos WHERE id = :id"
            );

            $consulta->execute([
                "id" => $id
            ]);

            if (!$consulta->fetch()) {

                responder(404, [
                    "success" => false,
                    "message" => "Equipo no encontrado"
                ]);
            }

            $sql = "UPDATE equipos SET
                        nombre = :nombre,
                        ciudad = :ciudad,
                        entrenador = :entrenador,
                        fecha_fundacion = :fecha_fundacion,
                        descripcion = :descripcion,
                        escudo = :escudo
                    WHERE id = :id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([

                "id" => $id,

                "nombre" => trim($datos["nombre"]),

                "ciudad" => trim($datos["ciudad"]),

                "entrenador" => trim($datos["entrenador"]),

                "fecha_fundacion" => $datos["fecha_fundacion"],

                "descripcion" => $datos["descripcion"] ?? "",

                "escudo" => $datos["escudo"] ?? null
            ]);

            responder(200, [
                "success" => true,
                "message" => "Equipo actualizado correctamente"
            ]);

            break;

        case "DELETE":

            soloAdmin();

            $id = obtenerId();

            $sql = "DELETE FROM equipos
                    WHERE id = :id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                "id" => $id
            ]);

            if ($stmt->rowCount() === 0) {

                responder(404, [
                    "success" => false,
                    "message" => "Equipo no encontrado"
                ]);
            }

            responder(200, [
                "success" => true,
                "message" => "Equipo eliminado correctamente"
            ]);

            break;

        default:

            responder(405, [
                "success" => false,
                "message" => "Método no permitido"
            ]);
    }

} catch (PDOException $e) {

    $codigo = $e->errorInfo[1] ?? 0;

    if ($codigo == 1062) {

        responder(409, [
            "success" => false,
            "message" => "Ya existe un equipo con ese nombre"
        ]);
    }

    if ($codigo == 1451) {

        responder(409, [
            "success" => false,
            "message" => "El equipo tiene jugadores o campeonatos asociados"
        ]);
    }

    error_log($e->getMessage());

    responder(500, [
        "success" => false,
        "message" => "Error interno del servidor"
    ]);

} catch (Throwable $e) {

    error_log($e->getMessage());

    responder(500, [
        "success" => false,
        "message" => "Error interno del servidor"
    ]);
}