<?php
require_once __DIR__ . '/../../../shared/http.php';
require_once __DIR__ . '/../../../shared/auth.php';
Http::init(['POST']);

clearAuthCookie();
Http::send(['message' => 'Logged out successfully', 'status' => 200], 200);
