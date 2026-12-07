<?php
include("../repositories/userRepo.php");
include("../services/authService.php");
include("../config/connection.php");
include_once("../models/userModels.php");
include_once("../../shared/http.php");
include_once("../../shared/jwt.php");
include_once("../../shared/config.php");



header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'POST') {
    echo HttpError::error("Method Not Allowed", "Only POST requests are accepted", 405);
    exit;
}

$loginData = json_decode(file_get_contents('php://input'), true) ?? [];

//form validation
$loginInfo = new UserLoginModel();
if(empty($loginData)){
    echo HttpError::error("Invalid Data", "Please prvide valid data", 400);
}else{
    $loginInfo->email = $loginData["email"];
    $loginInfo->password = $loginData["password"];

    $userRepository = new UserRepository($conn);
    $authService = new AuthService($userRepository, new JWT($JWT_SECRET_KEY));

    $result = $authService->login($loginInfo);

    if ($result === false) {
        HttpError::error('Invalid Credentials', 'The email or password you entered is incorrect', 401);
    }
    else{
        HttpResponse::send(['message' => 'Login successful', 'token' => $result, 'status' => 200], 200);
    }
}
