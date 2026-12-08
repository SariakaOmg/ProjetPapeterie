<?php

class AdminModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getEmployees(): array
    {
        $stmt = $this->db->query(
            "SELECT idUser AS id, nom, prenom, email, role, salaire AS salary, photo
             FROM users
             WHERE LOWER(role) IN ('utilisateur', 'employe', 'employé', 'employee', 'gestionnaire')
             ORDER BY role ASC, nom ASC, prenom ASC"
        );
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

    public function getEmployee(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT idUser AS id, nom, prenom, email, role, salaire AS salary, telephone, photo
             FROM users
             WHERE idUser = :id AND LOWER(role) IN ('utilisateur', 'employe', 'employé', 'employee', 'gestionnaire')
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
            "SELECT COUNT(*) FROM users WHERE LOWER(role) IN ('utilisateur', 'employe', 'employé', 'employee', 'gestionnaire')"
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
}
