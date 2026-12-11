<?php

class RoleGuard
{
    public static function requireAny(array $allowedRoles): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $user = $_SESSION['user'] ?? null;
        if (!is_array($user) || empty($user['role'])) {
            Flight::redirect('/login');
            exit;
        }

        $userId = (int) ($user['idUser'] ?? $user['id'] ?? 0);
        if ($userId > 0) {
            $account = Flight::db()->prepare('SELECT COALESCE(actif, 1), email_verified_at FROM users WHERE idUser = :id AND deleted_at IS NULL');
            $account->execute(['id' => $userId]);
            $accountState = $account->fetch(PDO::FETCH_NUM);
            if (!$accountState || (int) $accountState[0] !== 1 || empty($accountState[1])) {
                unset($_SESSION['user']);
                Flight::redirect('/login?disabled=1');
                exit;
            }
        }

        $role = self::normalizeRole((string) $user['role']);
        if (!in_array($role, $allowedRoles, true)) {
            Flight::halt(403, 'Accès interdit : votre rôle ne permet pas de consulter cette page.');
        }
    }

    public static function normalizeRole(string $role): string
    {
        $role = strtolower(trim($role));

        if (in_array($role, ['admin', 'administrateur'], true)) {
            return 'admin';
        }

        if (in_array($role, ['gestionnaire', 'manager'], true)) {
            return 'gestionnaire';
        }

        // Le schéma initial utilise « utilisateur » pour les comptes employés.
        if (in_array($role, ['employe', 'employé', 'employee', 'utilisateur'], true)) {
            return 'employe';
        }

        return $role;
    }
}
