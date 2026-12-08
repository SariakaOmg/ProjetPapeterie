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
            'SELECT idUser, nom, prenom, email, telephone, password, role FROM users WHERE email = :email AND COALESCE(actif, 1) = 1 LIMIT 1'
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
}
