<?php
declare(strict_types=1);

namespace App\Service;

use App\Repository\UserRepository;

class AuthService
{
    private const SESSION_KEY = 'auth_user';

    public function __construct(private UserRepository $users)
    {
    }

    public function attempt(string $username, string $password): bool
    {
        $user = $this->users->findByUsername(trim($username));
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            usleep(500000); 
            return false;
        }
        session_regenerate_id(true);
        $_SESSION[self::SESSION_KEY] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
        ];
        return true;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public function isAdmin(): bool
    {
        return ($_SESSION[self::SESSION_KEY]['role'] ?? null) === 'admin';
    }

    public function username(): ?string
    {
        return $_SESSION[self::SESSION_KEY]['username'] ?? null;
    }
}