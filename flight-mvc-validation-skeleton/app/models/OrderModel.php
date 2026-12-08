<?php

class OrderModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAllOrders(): array
    {
        $sql = '
            SELECT
                o.idOrder,
                o.date,
                o.statut,
                COALESCE(c.nom, c.email, \'Client inconnu\') AS customer
            FROM orders o
            LEFT JOIN customers c ON c.idCustomer = o.idCustomer
            ORDER BY o.idOrder DESC
        ';

        $stmt = $this->db->query($sql);

        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }
}