<?php

class OrderModel
{
    public const STATUSES = ['en attente', 'en cours', 'terminée', 'livrée', 'annulée'];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAllOrders(int $limit = 8, int $offset = 0): array
    {
        $sql = '
            SELECT
                o.idOrder AS id,
                o.date,
                o.statut AS status,
                COALESCE(c.nom, c.email, \'Client inconnu\') AS customer,
                COALESCE(SUM(ol.qte), 0) AS items,
                COALESCE(SUM(ol.qte * p.prix), 0) AS total
            FROM orders o
            LEFT JOIN customers c ON c.idCustomer = o.idCustomer
            LEFT JOIN order_lines ol ON ol.idOrder = o.idOrder
            LEFT JOIN products p ON p.idProduct = ol.idProduct
            GROUP BY o.idOrder
            ORDER BY o.idOrder DESC
            LIMIT :limit OFFSET :offset
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    public function countAllOrders(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    }

    public function getSalesYears(): array
    {
        $stmt = $this->db->query("SELECT DISTINCT CAST(strftime('%Y', date) AS INTEGER) AS year FROM orders WHERE date IS NOT NULL ORDER BY year DESC");

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function getAnnualProductSales(int $year): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.idProduct, p.produit, COALESCE(SUM(ol.qte), 0) AS units_sold,
                    COALESCE(SUM(ol.qte * p.prix), 0) AS revenue
             FROM orders o
             INNER JOIN order_lines ol ON ol.idOrder = o.idOrder
             INNER JOIN products p ON p.idProduct = ol.idProduct
             WHERE strftime('%Y', o.date) = :year
               AND LOWER(o.statut) NOT IN ('annulee', 'annulée', 'annule', 'annulé')
             GROUP BY p.idProduct, p.produit
             ORDER BY units_sold DESC, p.produit ASC"
        );
        $stmt->execute(['year' => (string) $year]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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

    public function getOrderLines(int $idOrder, int $limit = 8, int $offset = 0): array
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
            LIMIT :limit OFFSET :offset
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('idOrder', $idOrder, PDO::PARAM_INT);
        $stmt->bindValue('limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countOrderLines(int $idOrder): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM order_lines WHERE idOrder = :idOrder');
        $stmt->execute(['idOrder' => $idOrder]);
        return (int) $stmt->fetchColumn();
    }

    public function getOrderTotal(int $idOrder): float
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(MAX(0, ol.qte * COALESCE(p.prix, 0) - COALESCE(r.remise, 0))), 0)
             FROM order_lines ol
             LEFT JOIN products p ON p.idProduct = ol.idProduct
             LEFT JOIN order_line_remises olr ON olr.idOrder_lines = ol.idOrder_lines
             LEFT JOIN remises r ON r.idRemise = olr.idRemise
             WHERE ol.idOrder = :idOrder'
        );
        $stmt->execute(['idOrder' => $idOrder]);
        return (float) $stmt->fetchColumn();
    }

    public function createOrderSimple(string $email, string $nom, string $date, string $status = 'en attente'): int
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Statut de commande invalide.');
        }

        $stmt = $this->db->prepare('SELECT idCustomer FROM customers WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $idCustomer = $stmt->fetchColumn();

        if (!$idCustomer) {
            $insCustomer = $this->db->prepare('INSERT INTO customers (nom, email) VALUES (:nom, :email)');
            $insCustomer->execute(['nom' => $nom, 'email' => $email]);
            $idCustomer = (int) $this->db->lastInsertId();
        } else {
            $updCustomer = $this->db->prepare('UPDATE customers SET nom = :nom WHERE idCustomer = :id');
            $updCustomer->execute(['nom' => $nom, 'id' => (int) $idCustomer]);
            $idCustomer = (int) $idCustomer;
        }

        $dateSql = str_replace('T', ' ', $date);
        if (strlen($dateSql) === 16) {
            $dateSql .= ':00';
        }

        $insOrder = $this->db->prepare('INSERT INTO orders (date, idCustomer, statut) VALUES (:date, :idCustomer, :statut)');
        $insOrder->execute([
            'date' => $dateSql,
            'idCustomer' => $idCustomer,
            'statut' => $status,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateOrderStatus(int $idOrder, string $status): bool
    {
        if ($idOrder <= 0 || !in_array($status, self::STATUSES, true)) {
            return false;
        }
        $stmt = $this->db->prepare('UPDATE orders SET statut = :status WHERE idOrder = :id');
        $stmt->execute(['status' => $status, 'id' => $idOrder]);
        return $stmt->rowCount() > 0;
    }

    public function addOrderLine(int $idOrder, int $idProduct, int $qte): void
    {
        $stmt = $this->db->prepare('INSERT INTO order_lines (idOrder, idProduct, qte) VALUES (:idOrder, :idProduct, :qte)');
        $stmt->execute([
            'idOrder' => $idOrder,
            'idProduct' => $idProduct,
            'qte' => $qte,
        ]);
    }

    public function getProducts(): array
    {
        return $this->db->query('SELECT idProduct, produit FROM products ORDER BY produit ASC')->fetchAll(PDO::FETCH_ASSOC);
    }
}
