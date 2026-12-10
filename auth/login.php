<?php

require_once __DIR__ . "/../config/cors.php";
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../config/jwt.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Método no permitido"
    ]);

    exit;
}

$datos = json_decode(
    file_get_contents("php://input"),
    true
);

if (
    !is_array($datos) ||
    !isset($datos["correo"], $datos["contrasena"]) ||
    !is_string($datos["correo"]) ||
    !is_string($datos["contrasena"]) ||
    empty(trim($datos["correo"])) ||
    empty($datos["contrasena"])
) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Complete todos los campos"
    ]);

    exit;
}

$correo = trim($datos["correo"]);
$contrasena = $datos["contrasena"];

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Correo electrónico inválido"
    ]);

    exit;
}

try {

    $sql = "SELECT * FROM usuarios
            WHERE correo = :correo";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        "correo" => $correo
    ]);

    $usuario = $stmt->fetch();

    if (
        !$usuario ||
        !password_verify(
            $contrasena,
            $usuario["contrasena"]
        )
    ) {

        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Credenciales incorrectas"
        ]);

        exit;
    }

    $token = generarToken($usuario);

    http_response_code(200);

    echo json_encode([

        "success" => true,

        "message" => "Inicio de sesión exitoso",

        "token" => $token,

        "user" => [

            "id" => $usuario["id"],

            "nombre" => $usuario["nombre"],

            "correo" => $usuario["correo"],

            "rol" => $usuario["rol"]
        ]

    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error interno del servidor"
    ]);
}