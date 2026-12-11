<?php

class PasswordResetController
{
    private static function render(string $view, array $data = []): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['password_reset_csrf'])) {
            $_SESSION['password_reset_csrf'] = bin2hex(random_bytes(32));
        }
        Flight::render($view, $data + ['csrf' => $_SESSION['password_reset_csrf']]);
    }

    private static function validCsrf(): bool
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $submitted = (string) ($_POST['csrf'] ?? '');
        return $submitted !== '' && hash_equals((string) ($_SESSION['password_reset_csrf'] ?? ''), $submitted);
    }

    public static function showRequestForm(): void
    {
        self::render('auth/forgot-password');
    }

    public static function sendResetLink(): void
    {
        if (!self::validCsrf()) Flight::halt(400, 'Le formulaire a expiré. Rechargez la page et réessayez.');

        $email = trim((string) ($_POST['email'] ?? ''));
        $resetUrl = null;
        $developmentMode = strtolower((string) (getenv('APP_ENV') ?: 'development')) !== 'production';
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $db = Flight::db();
            $emailHash = hash('sha256', mb_strtolower($email));
            $db->prepare('INSERT INTO password_reset_limits (email_hash, request_count, window_started_at)
                VALUES (:email_hash, 1, datetime("now"))
                ON CONFLICT(email_hash) DO UPDATE SET
                    request_count = CASE WHEN window_started_at <= datetime("now", "-1 hour") THEN 1 ELSE request_count + 1 END,
                    window_started_at = CASE WHEN window_started_at <= datetime("now", "-1 hour") THEN datetime("now") ELSE window_started_at END')
                ->execute(['email_hash' => $emailHash]);
            $limitStmt = $db->prepare('SELECT request_count FROM password_reset_limits WHERE email_hash = :email_hash');
            $limitStmt->execute(['email_hash' => $emailHash]);
            $underLimit = (int) $limitStmt->fetchColumn() <= 3;

            if ($underLimit) {
                $stmt = $db->prepare('SELECT idUser, email FROM users WHERE LOWER(email) = LOWER(:email) AND COALESCE(actif, 1) = 1 AND deleted_at IS NULL LIMIT 1');
                $stmt->execute(['email' => $email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $user = false;
            }

            if ($user) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                $db->prepare('DELETE FROM password_resets WHERE user_id = :user_id OR expires_at <= datetime("now")')
                    ->execute(['user_id' => (int) $user['idUser']]);
                $db->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, datetime("now", "+1 hour"))')
                    ->execute(['user_id' => (int) $user['idUser'], 'token_hash' => $tokenHash]);

                $baseUrl = rtrim((string) (getenv('APP_BASE_URL') ?: 'http://localhost:8080'), '/');
                $resetUrl = $baseUrl . '/reset-password?token=' . rawurlencode($token);
                if (!$developmentMode) {
                    $from = (string) (getenv('MAIL_FROM') ?: 'no-reply@papeterie.local');
                    $subject = 'Réinitialisation de votre mot de passe';
                    $body = "Bonjour,\n\nPour choisir un nouveau mot de passe, ouvrez ce lien dans l'heure :\n" . $resetUrl . "\n\nSi vous n'avez pas demandé cette réinitialisation, ignorez ce message.\n";
                    $headers = "From: Papier & Plume <" . $from . ">\r\n" . "Content-Type: text/plain; charset=UTF-8\r\n";
                    @mail((string) $user['email'], $subject, $body, $headers);
                    $resetUrl = null;
                }
            }
        }

        self::render('auth/forgot-password', [
            'success' => $developmentMode
                ? 'Mode développement : si cette adresse correspond à un compte actif, utilisez le lien ci-dessous.'
                : 'Si cette adresse correspond à un compte actif, un lien de réinitialisation lui a été envoyé.',
            'resetUrl' => $resetUrl,
            'email' => $email,
        ]);
    }

    public static function showResetForm(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        if (!preg_match('/^[a-f0-9]{64}$/', $token) || !self::tokenIsValid($token)) {
            self::render('auth/reset-password', ['error' => 'Ce lien est invalide ou expiré. Demandez-en un nouveau.', 'token' => '']);
            return;
        }
        self::render('auth/reset-password', ['token' => $token]);
    }

    public static function resetPassword(): void
    {
        if (!self::validCsrf()) Flight::halt(400, 'Le formulaire a expiré. Rechargez la page et réessayez.');

        $token = trim((string) ($_POST['token'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['confirm_password'] ?? '');
        $error = null;
        if (!preg_match('/^[a-f0-9]{64}$/', $token) || !self::tokenIsValid($token)) {
            $error = 'Ce lien est invalide ou expiré. Demandez-en un nouveau.';
        } elseif (strlen($password) < 8) {
            $error = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($password !== $confirmation) {
            $error = 'Les mots de passe ne correspondent pas.';
        }

        if ($error !== null) {
            self::render('auth/reset-password', ['error' => $error, 'token' => $token]);
            return;
        }

        $db = Flight::db();
        $stmt = $db->prepare('SELECT user_id FROM password_resets WHERE token_hash = :token_hash AND expires_at > datetime("now") LIMIT 1');
        $stmt->execute(['token_hash' => hash('sha256', $token)]);
        $reset = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$reset) {
            self::render('auth/reset-password', ['error' => 'Ce lien est invalide ou expiré. Demandez-en un nouveau.', 'token' => '']);
            return;
        }

        $db->beginTransaction();
        try {
            $db->prepare('UPDATE users SET password = :password WHERE idUser = :id AND COALESCE(actif, 1) = 1 AND deleted_at IS NULL')
                ->execute(['password' => password_hash($password, PASSWORD_DEFAULT), 'id' => (int) $reset['user_id']]);
            $db->prepare('DELETE FROM password_resets WHERE user_id = :id')->execute(['id' => (int) $reset['user_id']]);
            $db->commit();
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }

        if (session_status() === PHP_SESSION_NONE) session_start();
        unset($_SESSION['password_reset_csrf']);
        Flight::redirect('/login?password_reset=1');
    }

    private static function tokenIsValid(string $token): bool
    {
        $stmt = Flight::db()->prepare('SELECT 1 FROM password_resets WHERE token_hash = :token_hash AND expires_at > datetime("now") LIMIT 1');
        $stmt->execute(['token_hash' => hash('sha256', $token)]);
        return (bool) $stmt->fetchColumn();
    }
}
