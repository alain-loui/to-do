<?php
require_once __DIR__ . '/../repositories/userRepo.php';
require_once __DIR__ . '/../../shared/http.php';

class UserService
{
    private UserRepository $users;

    public function __construct(UserRepository $users)
    {
        $this->users = $users;
    }

    public function get(int $id): array
    {
        $user = $this->users->findById($id);
        if (!$user) {
            throw new ApiException('Not Found', 'User not found', 404);
        }
        return $user;
    }

    public function update(int $id, array $data): array
    {
        $name = trim((string)($data['name'] ?? ''));
        $email = strtolower(trim((string)($data['email'] ?? '')));

        HttpValidation::assert([
            'name' => HttpValidation::name($name),
            'email' => HttpValidation::email($email),
        ]);

        if ($this->users->emailTaken($email, $id)) {
            throw new ApiException('Conflict', 'Another account already uses this email', 409);
        }

        $this->users->update($id, $name, $email);
        return $this->get($id);
    }

    public function delete(int $id): void
    {
        if (!$this->users->delete($id)) {
            throw new ApiException('Not Found', 'User not found', 404);
        }
    }
}
