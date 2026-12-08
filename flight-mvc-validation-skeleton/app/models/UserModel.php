<?php 
class UserModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    function getUserByEmail(PDO $db, string $email): ?array
    {
        $stmt = $db->prepare('SELECT idUser, nom, email, password, role FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
        return $user ?: null;
    }
    
    function checkLogin(PDO $db, string $email, string $password): ?array
    {
        $user = getUserByEmail($db, $email);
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
?>