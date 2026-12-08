<?php
require_once __DIR__ . "/../../../shared/jwt.php";
require_once __DIR__ . "/../../../shared/config.php";
require_once __DIR__ . "/../../../shared/logger.php";

header("Content-Type: application/json; charset=utf-8");

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'POST') {
    echo HttpError::error("Method Not Allowed", "Only POST requests are accepted", 405);
    exit;
}

$refreshToken = $_COOKIE['refresh_token'] ?? null;

if (empty($refreshToken)) {
    echo HttpError::error("Unauthorized", "Missing refresh token cookie", 401);
    exit;
}

$jwt = new JWT($JWT_SECRET_KEY);
$payLoad = $jwt->decode($refreshToken);

if(!isset($payLoad['type']) || $payLoad['type'] !== 'refresh'){
    $jwt->clearRefreshCookie();
    echo HttpError::error("Unauthorized", "Invalid or expired refresh token", 401);
    exit;
}

//unset($payLoad['type'], $payLoad['expirationTime']);

$newAccessToken = $jwt->encode($payLoad);
$cookieIssued = $jwt->issueRefreshCookie($payLoad, "refresh");
if($cookieIssued){
    HttpResponse::send(['message' => 'Token refreshed successfully', 'token' => $newAccessToken, 'status' => 200], 200);
}else{
    echo HttpError::error("Internal Server Error", "Failed to issue new refresh token", 500);
}