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
            SELECT o.*
            FROM orders o
            ORDER BY o.id DESC
        ';
        $stmt = $this->db->query($sql);

        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }
}