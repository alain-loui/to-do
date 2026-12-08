<?php
require_once __DIR__ . '/../repositories/userRepo.php';
require_once __DIR__ . '/../../shared/jwt.php';
require_once __DIR__ . '/../../shared/http.php';

class AuthService
{
    private UserRepository $users;
    private JWT $jwt;

    public function __construct(UserRepository $users, JWT $jwt)
    {
        $this->users = $users;
        $this->jwt = $jwt;
    }

    public function signUp(array $data): array
    {
        $name = trim((string)($data['name'] ?? ''));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $password = $data['password'] ?? '';

        HttpValidation::assert([
            'name' => HttpValidation::name($name),
            'email' => HttpValidation::email($email),
            'password' => HttpValidation::password($password),
        ]);

        if ($this->users->emailTaken($email)) {
            throw new ApiException('Conflict', 'An account with this email already exists', 409);
        }

        $id = $this->users->create($name, $email, password_hash($password, PASSWORD_DEFAULT));
        return ['id' => $id, 'name' => $name, 'email' => $email];
    }

    /** @return array{token: string, user: array} */
    public function login(array $data): array
    {
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $password = $data['password'] ?? '';

        HttpValidation::assert([
            'email' => HttpValidation::email($email),
            'password' => HttpValidation::password($password),
        ]);

        $user = $this->users->findByEmail($email);
        if (!$user || !password_verify($password, $user['passwordHash'])) {
            throw new ApiException('Invalid Credentials', 'The email or password you entered is incorrect', 401);
        }

        $token = $this->jwt->encode(['id' => (int)$user['id'], 'name' => $user['name']], JWT_TTL);
        return [
            'token' => $token,
            'user' => ['id' => (int)$user['id'], 'name' => $user['name'], 'email' => $user['email']],
        ];
    }
}
