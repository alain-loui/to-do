<?php
include_once("config.php");
include_once("jwt.php");
include_once("http.php");
$cookieToken = $_COOKIE['refresh_token'] ?? null;
$jwt = new JWT($JWT_SECRET_KEY);
if(!$jwt->validateCookieToken($cookieToken)){
    echo HttpError::error("Unauthorized", "Invalid or expired refresh token", 401);
    header("Location: login.php");
}
?>