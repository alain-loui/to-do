<?php
require_once __DIR__ . '/../../../shared/http.php';
Http::init(['POST']);

// Tokens are stateless: logging out means the client discards its token.
Http::send(['message' => 'Logged out successfully', 'status' => 200], 200);
