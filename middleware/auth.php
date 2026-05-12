<?php
define('SECRET_KEY', 'mon_secret_gestion_chantiers_2026');

function creerToken($userId, $roleId) {
    $header    = base64_encode(json_encode(["alg" => "HS256", "typ" => "JWT"]));
    $payload   = base64_encode(json_encode([
        "user_id" => $userId,
        "role_id" => $roleId,
        "exp"     => time() + (60 * 60 * 8)
    ]));
    $signature = base64_encode(hash_hmac('sha256', "$header.$payload", SECRET_KEY, true));
    return "$header.$payload.$signature";
}

function verifierToken() {
    if (isset($_GET['token'])) {
        $token = $_GET['token'];
    } else {
        $headers = getallheaders();
        if (!isset($headers['Authorization'])) {
            http_response_code(401);
            echo json_encode(["erreur" => "Token manquant"]);
            exit();
        }
        $token = str_replace("Bearer ", "", $headers['Authorization']);
    }

    $parties = explode(".", $token);
    if (count($parties) !== 3) {
        http_response_code(401);
        echo json_encode(["erreur" => "Token invalide"]);
        exit();
    }

    [$header, $payload, $signature] = $parties;
    $signatureAttendue = base64_encode(
        hash_hmac('sha256', "$header.$payload", SECRET_KEY, true)
    );

    if ($signature !== $signatureAttendue) {
        http_response_code(401);
        echo json_encode(["erreur" => "Token falsifie"]);
        exit();
    }

    $data = json_decode(base64_decode($payload), true);
    if ($data['exp'] < time()) {
        http_response_code(401);
        echo json_encode(["erreur" => "Token expire"]);
        exit();
    }

    return $data;
}

// ✅ Admin (1) ET Responsable RH (5) ont les mêmes droits
function isAdmin($user) {
    return in_array($user['role_id'], [1, 5]);
}

// ✅ Peut gérer les chantiers : Admin, Directeur, RH
function peutGererChantiers($user) {
    return in_array($user['role_id'], [1, 2, 5]);
}

function setCorsHeaders() {
    header("Access-Control-Allow-Origin: http://localhost:3000");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Content-Type: application/json");

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
}
?>