<?php

class EmailVerificationController
{
    private static function developmentMode(): bool
    {
        return strtolower((string) (getenv('APP_ENV') ?: 'development')) !== 'production';
    }

    public static function issueLink(int $userId, ?string $pendingEmail = null): ?string
    {
        $db = Flight::db();
        $stmt = $db->prepare('SELECT email FROM users WHERE idUser = :id AND COALESCE(actif, 1) = 1 AND deleted_at IS NULL');
        $stmt->execute(['id' => $userId]);
        $currentEmail = $stmt->fetchColumn();
        if (!$currentEmail) return null;

        $token = bin2hex(random_bytes(32));
        $db->prepare('DELETE FROM email_verification_tokens WHERE user_id = :id OR expires_at <= datetime("now")')->execute(['id' => $userId]);
        $db->prepare('INSERT INTO email_verification_tokens (user_id, token_hash, pending_email, expires_at) VALUES (:id, :token_hash, :pending_email, datetime("now", "+24 hours"))')
            ->execute([
                'id' => $userId,
                'token_hash' => hash('sha256', $token),
                'pending_email' => $pendingEmail,
            ]);

        $baseUrl = rtrim((string) (getenv('APP_BASE_URL') ?: 'http://localhost:8080'), '/');
        $verificationUrl = $baseUrl . '/verify-email?token=' . rawurlencode($token);
        if (self::developmentMode()) return $verificationUrl;

        $recipient = $pendingEmail ?? (string) $currentEmail;
        $from = (string) (getenv('MAIL_FROM') ?: 'no-reply@papeterie.local');
        $subject = 'Confirmez votre adresse e-mail';
        $body = "Bonjour,\n\nPour confirmer votre adresse e-mail, ouvrez ce lien dans les 24 heures :\n" . $verificationUrl . "\n\nSi vous n'avez pas demandé cette confirmation, ignorez ce message.\n";
        $headers = "From: Papier & Plume <" . $from . ">\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        @mail($recipient, $subject, $body, $headers);
        return null;
    }

    public static function showResendForm(): void
    {
        self::render('auth/verify-email-resend', ['email' => trim((string) ($_GET['email'] ?? ''))]);
    }

    public static function resend(): void
    {
        if (!self::validCsrf()) Flight::halt(400, 'Le formulaire a expiré. Rechargez la page et réessayez.');
        $email = trim((string) ($_POST['email'] ?? ''));
        $verificationUrl = null;
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $db = Flight::db();
            $emailHash = hash('sha256', mb_strtolower($email));
            $db->prepare('INSERT INTO email_verification_limits (email_hash, request_count, window_started_at)
                VALUES (:hash, 1, datetime("now"))
                ON CONFLICT(email_hash) DO UPDATE SET
                    request_count = CASE WHEN window_started_at <= datetime("now", "-1 hour") THEN 1 ELSE request_count + 1 END,
                    window_started_at = CASE WHEN window_started_at <= datetime("now", "-1 hour") THEN datetime("now") ELSE window_started_at END')
                ->execute(['hash' => $emailHash]);
            $limit = $db->prepare('SELECT request_count FROM email_verification_limits WHERE email_hash = :hash');
            $limit->execute(['hash' => $emailHash]);

            if ((int) $limit->fetchColumn() <= 3) {
                $stmt = $db->prepare('SELECT u.idUser, v.pending_email FROM users u
                    LEFT JOIN email_verification_tokens v ON v.user_id = u.idUser
                    WHERE COALESCE(u.actif, 1) = 1 AND u.deleted_at IS NULL
                      AND ((LOWER(u.email) = LOWER(:email) AND u.email_verified_at IS NULL)
                           OR LOWER(v.pending_email) = LOWER(:email))
                    LIMIT 1');
                $stmt->execute(['email' => $email]);
                $request = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($request) {
                    $verificationUrl = self::issueLink((int) $request['idUser'], $request['pending_email'] ?: null);
                }
            }
        }
        self::render('auth/verify-email-resend', [
            'submitted' => true,
            'email' => $email,
            'verificationUrl' => $verificationUrl,
        ]);
    }

    public static function verify(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            self::render('auth/email-verification', ['error' => 'Ce lien est invalide ou expiré.']);
            return;
        }
        $db = Flight::db();
        $stmt = $db->prepare('SELECT id, user_id, pending_email FROM email_verification_tokens WHERE token_hash = :hash AND expires_at > datetime("now") LIMIT 1');
        $stmt->execute(['hash' => hash('sha256', $token)]);
        $verification = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$verification) {
            self::render('auth/email-verification', ['error' => 'Ce lien est invalide ou expiré.']);
            return;
        }

        $db->beginTransaction();
        try {
            if (!empty($verification['pending_email'])) {
                $duplicate = $db->prepare('SELECT 1 FROM users WHERE LOWER(email) = LOWER(:email) AND idUser <> :id LIMIT 1');
                $duplicate->execute(['email' => $verification['pending_email'], 'id' => (int) $verification['user_id']]);
                if ($duplicate->fetchColumn()) {
                    $db->rollBack();
                    self::render('auth/email-verification', ['error' => 'Cette adresse est déjà associée à un autre compte.']);
                    return;
                }
                $db->prepare('UPDATE users SET email = :email, email_verified_at = datetime("now") WHERE idUser = :id AND deleted_at IS NULL')
                    ->execute(['email' => $verification['pending_email'], 'id' => (int) $verification['user_id']]);
            } else {
                $db->prepare('UPDATE users SET email_verified_at = datetime("now") WHERE idUser = :id AND deleted_at IS NULL')
                    ->execute(['id' => (int) $verification['user_id']]);
            }
            $db->prepare('DELETE FROM email_verification_tokens WHERE user_id = :id')->execute(['id' => (int) $verification['user_id']]);
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            throw $error;
        }

        self::render('auth/email-verification', [
            'success' => true,
            'accountChange' => !empty($verification['pending_email']),
        ]);
    }

    private static function render(string $view, array $data = []): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['email_verification_csrf'])) $_SESSION['email_verification_csrf'] = bin2hex(random_bytes(32));
        Flight::render($view, $data + ['csrf' => $_SESSION['email_verification_csrf']]);
    }

    private static function validCsrf(): bool
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $submitted = (string) ($_POST['csrf'] ?? '');
        return $submitted !== '' && hash_equals((string) ($_SESSION['email_verification_csrf'] ?? ''), $submitted);
    }
}
