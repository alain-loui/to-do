<?php
include_once("../../shared/jwt.php");
include_once("../../shared/http.php");
include_once("../../shared/config.php");

$jwt = new JWT($JWT_SECRET_KEY);
$loggedOut = $jwt->clearRefreshCookie();

if($loggedOut){
    HttpResponse::send(['message' => 'Logged out successfully', 'status' => 200], 200);
} else {
    echo HttpError::error("Internal Server Error", "Failed to clear refresh token cookie", 500);
}