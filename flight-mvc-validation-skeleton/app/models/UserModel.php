<?php

class UserModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getUserByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT idUser, nom, prenom, email, telephone, password, role, email_verified_at FROM users WHERE email = :email AND COALESCE(actif, 1) = 1 AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    public function checkLogin(string $email, string $password): ?array
    {
        $user = $this->getUserByEmail($email);
        if (!$user) {
            return null;
        }

        if (!password_verify($password, $user['password'])) {
            return null;
        }

        unset($user['password']);

        return $user;
    }

    public function getAccount(int $idUser): ?array
    {
        $stmt = $this->db->prepare('SELECT idUser, nom, email, password FROM users WHERE idUser = :id AND COALESCE(actif, 1) = 1 AND deleted_at IS NULL LIMIT 1');
        $stmt->execute(['id' => $idUser]);
        $account = $stmt->fetch(PDO::FETCH_ASSOC);
        return $account ?: null;
    }

    public function emailUsedByAnotherUser(string $email, int $idUser): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM users WHERE LOWER(email) = LOWER(:email) AND idUser <> :id LIMIT 1');
        $stmt->execute(['email' => $email, 'id' => $idUser]);
        return (bool) $stmt->fetchColumn();
    }

    public function updateAccount(int $idUser, string $nom, string $email, ?string $passwordHash = null): bool
    {
        if ($passwordHash === null) {
            $stmt = $this->db->prepare('UPDATE users SET nom = :nom, email = :email WHERE idUser = :id AND COALESCE(actif, 1) = 1 AND deleted_at IS NULL');
            $stmt->execute(['nom' => $nom, 'email' => $email, 'id' => $idUser]);
        } else {
            $stmt = $this->db->prepare('UPDATE users SET nom = :nom, email = :email, password = :password WHERE idUser = :id AND COALESCE(actif, 1) = 1 AND deleted_at IS NULL');
            $stmt->execute(['nom' => $nom, 'email' => $email, 'password' => $passwordHash, 'id' => $idUser]);
        }
        return $stmt->rowCount() > 0;
    }
}
