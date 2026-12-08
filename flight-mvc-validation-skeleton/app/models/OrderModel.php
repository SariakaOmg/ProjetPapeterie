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

    public function getOrderById(int $idOrder): ?array
    {
        $sql = '
            SELECT
                o.idOrder,
                o.date,
                o.statut,
                o.idCustomer,
                COALESCE(c.nom, \'Client inconnu\') AS customer,
                c.email AS customer_email
            FROM orders o
            LEFT JOIN customers c ON c.idCustomer = o.idCustomer
            WHERE o.idOrder = :idOrder
            LIMIT 1
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['idOrder' => $idOrder]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        return $order ?: null;
    }

    public function getOrderLines(int $idOrder): array
    {
        $sql = '
            SELECT
                ol.idOrder_lines,
                ol.idOrder,
                ol.idProduct,
                ol.qte,
                COALESCE(p.produit, \'Produit inconnu\') AS produit,
                COALESCE(p.prix, 0) AS prix,
                COALESCE(r.remise, 0) AS remise
            FROM order_lines ol
            LEFT JOIN products p ON p.idProduct = ol.idProduct
            LEFT JOIN order_line_remises olr ON olr.idOrder_lines = ol.idOrder_lines
            LEFT JOIN remises r ON r.idRemise = olr.idRemise
            WHERE ol.idOrder = :idOrder
            ORDER BY ol.idOrder_lines ASC
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['idOrder' => $idOrder]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}