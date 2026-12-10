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

function validarJugador($datos, $pdo)
{
    $campos = [
        "nombres",
        "apellidos",
        "fecha_nacimiento",
        "posicion",
        "nacionalidad"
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

    $limites = [
        "nombres" => 100,
        "apellidos" => 100,
        "nacionalidad" => 80
    ];

    foreach ($limites as $campo => $maximo) {

        $longitud = mb_strlen(trim($datos[$campo]));

        if ($longitud < 2 || $longitud > $maximo) {

            responder(400, [
                "success" => false,
                "message" => "Longitud inválida en $campo"
            ]);
        }
    }

    $posiciones = [
        "Portero",
        "Defensa",
        "Centrocampista",
        "Delantero"
    ];

    if (!in_array($datos["posicion"], $posiciones, true)) {

        responder(400, [
            "success" => false,
            "message" => "Posición inválida"
        ]);
    }

    $fecha = DateTime::createFromFormat(
        "!Y-m-d",
        $datos["fecha_nacimiento"]
    );

    if (
        !$fecha ||
        $fecha->format("Y-m-d") !== $datos["fecha_nacimiento"] ||
        $fecha > new DateTime("today")
    ) {

        responder(400, [
            "success" => false,
            "message" => "Fecha de nacimiento inválida"
        ]);
    }

    $dorsal = filter_var(
        $datos["dorsal"] ?? null,
        FILTER_VALIDATE_INT
    );

    if ($dorsal === false || $dorsal < 1 || $dorsal > 99) {

        responder(400, [
            "success" => false,
            "message" => "El dorsal debe estar entre 1 y 99"
        ]);
    }

    $estado = $datos["estado"] ?? "Activo";

    if (!in_array($estado, ["Activo", "Inactivo"], true)) {

        responder(400, [
            "success" => false,
            "message" => "Estado inválido"
        ]);
    }

    $equipoId = filter_var(
        $datos["equipo_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$equipoId || $equipoId < 1) {

        responder(400, [
            "success" => false,
            "message" => "Debe seleccionar un equipo"
        ]);
    }

    $stmt = $pdo->prepare(
        "SELECT id FROM equipos WHERE id = :id"
    );

    $stmt->execute([
        "id" => $equipoId
    ]);

    if (!$stmt->fetch()) {

        responder(404, [
            "success" => false,
            "message" => "El equipo seleccionado no existe"
        ]);
    }
}

function prepararJugador($datos)
{
    return [

        "equipo_id" => (int) $datos["equipo_id"],

        "nombres" => trim($datos["nombres"]),

        "apellidos" => trim($datos["apellidos"]),

        "fecha_nacimiento" => $datos["fecha_nacimiento"],

        "posicion" => $datos["posicion"],

        "dorsal" => (int) $datos["dorsal"],

        "nacionalidad" => trim($datos["nacionalidad"]),

        "estado" => $datos["estado"] ?? "Activo"
    ];
}

$metodo = $_SERVER["REQUEST_METHOD"];

try {

    switch ($metodo) {

        case "GET":

            autenticar();

            $sql = "SELECT
                        j.*,
                        e.nombre AS equipo_nombre
                    FROM jugadores j
                    INNER JOIN equipos e
                        ON j.equipo_id = e.id
                    ORDER BY j.id DESC";

            $stmt = $pdo->query($sql);

            $jugadores = $stmt->fetchAll();

            responder(200, [
                "success" => true,
                "jugadores" => $jugadores
            ]);

            break;

        case "POST":

            soloAdmin();

            $datos = obtenerDatos();

            validarJugador($datos, $pdo);

            $sql = "INSERT INTO jugadores (
                        equipo_id,
                        nombres,
                        apellidos,
                        fecha_nacimiento,
                        posicion,
                        dorsal,
                        nacionalidad,
                        estado
                    )
                    VALUES (
                        :equipo_id,
                        :nombres,
                        :apellidos,
                        :fecha_nacimiento,
                        :posicion,
                        :dorsal,
                        :nacionalidad,
                        :estado
                    )";

            $stmt = $pdo->prepare($sql);

            $stmt->execute(
                prepararJugador($datos)
            );

            responder(201, [
                "success" => true,
                "message" => "Jugador registrado correctamente",
                "id" => (int) $pdo->lastInsertId()
            ]);

            break;

        case "PUT":

            soloAdmin();

            $id = obtenerId();

            $datos = obtenerDatos();

            validarJugador($datos, $pdo);

            $consulta = $pdo->prepare(
                "SELECT id FROM jugadores WHERE id = :id"
            );

            $consulta->execute([
                "id" => $id
            ]);

            if (!$consulta->fetch()) {

                responder(404, [
                    "success" => false,
                    "message" => "Jugador no encontrado"
                ]);
            }

            $sql = "UPDATE jugadores SET
                        equipo_id = :equipo_id,
                        nombres = :nombres,
                        apellidos = :apellidos,
                        fecha_nacimiento = :fecha_nacimiento,
                        posicion = :posicion,
                        dorsal = :dorsal,
                        nacionalidad = :nacionalidad,
                        estado = :estado
                    WHERE id = :id";

            $parametros = prepararJugador($datos);

            $parametros["id"] = $id;

            $stmt = $pdo->prepare($sql);

            $stmt->execute($parametros);

            responder(200, [
                "success" => true,
                "message" => "Jugador actualizado correctamente"
            ]);

            break;

        case "DELETE":

            soloAdmin();

            $id = obtenerId();

            $sql = "DELETE FROM jugadores
                    WHERE id = :id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                "id" => $id
            ]);

            if ($stmt->rowCount() === 0) {

                responder(404, [
                    "success" => false,
                    "message" => "Jugador no encontrado"
                ]);
            }

            responder(200, [
                "success" => true,
                "message" => "Jugador eliminado correctamente"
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
            "message" => "El dorsal ya está ocupado en este equipo"
        ]);
    }

    if ($codigo == 1452) {

        responder(409, [
            "success" => false,
            "message" => "El equipo seleccionado no existe"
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