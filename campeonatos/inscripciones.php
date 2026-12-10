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

function validarId($valor)
{
    $id = filter_var(
        $valor,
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
            "message" => "Identificador inválido"
        ]);
    }

    return $id;
}

$metodo = $_SERVER["REQUEST_METHOD"];

try {

    switch ($metodo) {

        case "GET":

            autenticar();

            $campeonatoId = validarId(
                $_GET["campeonato_id"] ?? null
            );

            $consulta = $pdo->prepare(
                "SELECT id FROM campeonatos
                 WHERE id = :id"
            );

            $consulta->execute([
                "id" => $campeonatoId
            ]);

            if (!$consulta->fetch()) {

                responder(404, [
                    "success" => false,
                    "message" => "Campeonato no encontrado"
                ]);
            }

            $sql = "SELECT
                        ce.id,
                        ce.campeonato_id,
                        ce.equipo_id,
                        ce.fecha_inscripcion,
                        e.nombre AS equipo_nombre,
                        e.ciudad,
                        e.entrenador
                    FROM campeonato_equipo ce
                    INNER JOIN equipos e
                        ON ce.equipo_id = e.id
                    WHERE ce.campeonato_id = :campeonato_id
                    ORDER BY e.nombre ASC";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                "campeonato_id" => $campeonatoId
            ]);

            responder(200, [
                "success" => true,
                "inscripciones" => $stmt->fetchAll()
            ]);

            break;

        case "POST":

            soloAdmin();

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

            $campeonatoId = validarId(
                $datos["campeonato_id"] ?? null
            );

            $equipoId = validarId(
                $datos["equipo_id"] ?? null
            );

            $stmt = $pdo->prepare(
                "SELECT * FROM campeonatos
                 WHERE id = :id"
            );

            $stmt->execute([
                "id" => $campeonatoId
            ]);

            $campeonato = $stmt->fetch();

            if (!$campeonato) {

                responder(404, [
                    "success" => false,
                    "message" => "Campeonato no encontrado"
                ]);
            }

            if ($campeonato["estado"] !== "Pendiente") {

                responder(409, [
                    "success" => false,
                    "message" => "Solo se permiten inscripciones en campeonatos pendientes"
                ]);
            }

            $stmt = $pdo->prepare(
                "SELECT id FROM equipos
                 WHERE id = :id"
            );

            $stmt->execute([
                "id" => $equipoId
            ]);

            if (!$stmt->fetch()) {

                responder(404, [
                    "success" => false,
                    "message" => "Equipo no encontrado"
                ]);
            }

            $sql = "INSERT INTO campeonato_equipo (
                        campeonato_id,
                        equipo_id
                    )
                    VALUES (
                        :campeonato_id,
                        :equipo_id
                    )";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([

                "campeonato_id" => $campeonatoId,

                "equipo_id" => $equipoId
            ]);

            responder(201, [
                "success" => true,
                "message" => "Equipo inscrito correctamente",
                "id" => (int) $pdo->lastInsertId()
            ]);

            break;

        case "DELETE":

            soloAdmin();

            $id = validarId(
                $_GET["id"] ?? null
            );

            $sql = "DELETE FROM campeonato_equipo
                    WHERE id = :id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                "id" => $id
            ]);

            if ($stmt->rowCount() === 0) {

                responder(404, [
                    "success" => false,
                    "message" => "Inscripción no encontrada"
                ]);
            }

            responder(200, [
                "success" => true,
                "message" => "Equipo retirado del campeonato"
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
            "message" => "El equipo ya está inscrito en este campeonato"
        ]);
    }

    if ($codigo == 1452) {

        responder(409, [
            "success" => false,
            "message" => "El equipo o campeonato no existe"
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