<?php

class AdminModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getEmployees(int $limit = 10, int $offset = 0): array
    {
        $stmt = $this->db->prepare(
            "SELECT idUser AS id, nom, prenom, email, role, salaire AS salary, photo
             FROM users
             WHERE LOWER(role) IN ('utilisateur', 'employe', 'employé', 'employee', 'gestionnaire', 'manager')
               AND COALESCE(actif, 1) = 1 AND deleted_at IS NULL
             ORDER BY role ASC, nom ASC, prenom ASC, idUser ASC
             LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue('limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($employees as &$employee) {
            $employee['name'] = trim(($employee['prenom'] ?? '') . ' ' . ($employee['nom'] ?? ''));
            $employee['role_label'] = in_array(strtolower((string) $employee['role']), ['gestionnaire', 'manager'], true)
                ? 'Gestionnaire'
                : 'Employé';
            $employee['salary_label'] = $employee['salary'] === null
                ? 'Non renseigné'
                : number_format((float) $employee['salary'], 0, ',', ' ') . ' Ar';
        }
        unset($employee);

        return $employees;
    }

    public function countEmployees(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM users
             WHERE LOWER(role) IN ('utilisateur', 'employe', 'employé', 'employee', 'gestionnaire', 'manager')
               AND COALESCE(actif, 1) = 1 AND deleted_at IS NULL"
        )->fetchColumn();
    }

    public function getEmployee(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT idUser AS id, nom, prenom, email, role, salaire AS salary, telephone, photo
             FROM users
             WHERE idUser = :id AND LOWER(role) IN ('utilisateur', 'employe', 'employé', 'employee', 'gestionnaire', 'manager')
               AND COALESCE(actif, 1) = 1 AND deleted_at IS NULL
             LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$employee) {
            return null;
        }

        $employee['name'] = trim(($employee['prenom'] ?? '') . ' ' . ($employee['nom'] ?? ''));
        $employee['role_label'] = in_array(strtolower((string) $employee['role']), ['gestionnaire', 'manager'], true)
            ? 'Gestionnaire'
            : 'Employé';
        $employee['salary_label'] = $employee['salary'] === null
            ? 'Non renseigné'
            : number_format((float) $employee['salary'], 0, ',', ' ') . ' Ar';

        return $employee;
    }

    public function getDashboardStats(): array
    {
        $sales = $this->db->query(
            "SELECT COALESCE(SUM(ol.qte * p.prix), 0)
             FROM order_lines ol
             INNER JOIN orders o ON o.idOrder = ol.idOrder
             INNER JOIN products p ON p.idProduct = ol.idProduct
             WHERE strftime('%Y-%m', o.date) = strftime('%Y-%m', 'now')
               AND LOWER(o.statut) NOT IN ('annulee', 'annulée', 'annule', 'annulé')"
        )->fetchColumn();
        $orders = $this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
        $employees = $this->db->query(
            "SELECT COUNT(*) FROM users WHERE LOWER(role) IN ('utilisateur', 'employe', 'employé', 'employee', 'gestionnaire', 'manager') AND COALESCE(actif, 1) = 1 AND deleted_at IS NULL"
        )->fetchColumn();
        $products = $this->db->query('SELECT COUNT(*) FROM products')->fetchColumn();

        return [
            'monthly_sales' => (float) $sales,
            'orders' => (int) $orders,
            'employees' => (int) $employees,
            'products' => (int) $products,
        ];
    }

    public function getRecentOrders(int $limit = 8): array
    {
        $stmt = $this->db->prepare(
            'SELECT o.idOrder AS id, o.date, o.statut AS status,
                    COALESCE(c.nom, c.email, \'Client inconnu\') AS customer
             FROM orders o
             LEFT JOIN customers c ON c.idCustomer = o.idCustomer
             ORDER BY o.idOrder DESC LIMIT :limit'
        );
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function employeeEmailExists(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $stmt->execute(['email' => $email]);
        return (bool) $stmt->fetchColumn();
    }

    public function createEmployee(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (nom, prenom, email, telephone, password, role, salaire, actif, email_verified_at)
             VALUES (:nom, :prenom, :email, :telephone, :password, :role, :salaire, 1, datetime("now"))'
        );
        $stmt->execute([
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'email' => $data['email'],
            'telephone' => $data['telephone'] !== '' ? $data['telephone'] : null,
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role' => $data['role'],
            'salaire' => $data['salaire'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function changeEmployeeRole(int $id, string $newRole): string
    {
        if (!in_array($newRole, ['employe', 'gestionnaire'], true)) return 'invalid_role';
        $stmt = $this->db->prepare("SELECT role FROM users WHERE idUser = :id AND COALESCE(actif, 1) = 1 AND deleted_at IS NULL
            AND LOWER(role) IN ('utilisateur', 'employe', 'employé', 'employee', 'gestionnaire', 'manager')");
        $stmt->execute(['id' => $id]);
        $oldRole = $stmt->fetchColumn();
        if (!$oldRole) return 'not_found';

        $oldIsManager = in_array(strtolower((string) $oldRole), ['gestionnaire', 'manager'], true);
        $newIsManager = $newRole === 'gestionnaire';
        if ($oldIsManager === $newIsManager) return 'unchanged';

        $rolesToCount = $oldIsManager ? ['gestionnaire', 'manager'] : ['utilisateur', 'employe', 'employé', 'employee'];
        $placeholders = implode(',', array_fill(0, count($rolesToCount), '?'));
        $count = $this->db->prepare("SELECT COUNT(*) FROM users WHERE COALESCE(actif, 1) = 1 AND deleted_at IS NULL AND LOWER(role) IN ($placeholders)");
        $count->execute($rolesToCount);
        if ((int) $count->fetchColumn() <= 1) return 'last_in_role';

        $update = $this->db->prepare('UPDATE users SET role = :role WHERE idUser = :id AND deleted_at IS NULL');
        $update->execute(['role' => $newRole, 'id' => $id]);
        return $update->rowCount() > 0 ? 'updated' : 'not_found';
    }

    public function deleteEmployee(int $id): string
    {
        $employee = $this->db->prepare(
            "SELECT idUser, role FROM users
             WHERE idUser = :id AND COALESCE(actif, 1) = 1 AND deleted_at IS NULL
               AND LOWER(role) IN ('utilisateur', 'employe', 'employé', 'employee', 'gestionnaire', 'manager')"
        );
        $employee->execute(['id' => $id]);
        $target = $employee->fetch(PDO::FETCH_ASSOC);
        if (!$target) {
            return 'not_found';
        }

        $isManager = in_array(strtolower((string) $target['role']), ['gestionnaire', 'manager'], true);
        $roles = $isManager ? ['gestionnaire', 'manager'] : ['utilisateur', 'employe', 'employé', 'employee'];
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $count = $this->db->prepare(
            "SELECT COUNT(*) FROM users WHERE COALESCE(actif, 1) = 1 AND deleted_at IS NULL AND LOWER(role) IN ($placeholders)"
        );
        $count->execute($roles);
        if ((int) $count->fetchColumn() <= 1) {
            return 'last_in_role';
        }

        $delete = $this->db->prepare("UPDATE users SET deleted_at = datetime('now') WHERE idUser = :id AND COALESCE(actif, 1) = 1 AND deleted_at IS NULL");
        $delete->execute(['id' => $id]);

        return $delete->rowCount() > 0 ? 'deleted' : 'not_found';
    }

    public function getTrashEmployees(): array
    {
        return $this->db->query(
            "SELECT idUser AS id, nom, prenom, email, role, deleted_at,
                    datetime(deleted_at, '+30 days') AS expires_at
             FROM users WHERE deleted_at IS NOT NULL
             ORDER BY deleted_at DESC, idUser DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function restoreEmployee(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET deleted_at = NULL WHERE idUser = :id AND deleted_at IS NOT NULL AND COALESCE(actif, 1) = 1');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function permanentlyDeleteEmployee(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT idUser FROM users WHERE idUser = :id AND deleted_at IS NOT NULL');
            $stmt->execute(['id' => $id]);
            if (!$stmt->fetchColumn()) {
                $this->db->commit();
                return false;
            }
            $this->db->prepare('UPDATE orders SET idUser = NULL WHERE idUser = :id')->execute(['id' => $id]);
            $this->db->prepare('DELETE FROM users WHERE idUser = :id AND deleted_at IS NOT NULL')->execute(['id' => $id]);
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
