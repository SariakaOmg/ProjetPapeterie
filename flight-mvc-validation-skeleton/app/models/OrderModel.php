<?php

class OrderModel
{
    public const LATE_DAYS = 3;
    public const STATUSES = ['en attente', 'en cours', 'terminée', 'livrée', 'annulée'];
    public const EMPLOYEE_STATUSES = ['en attente', 'en cours', 'terminée', 'livrée'];
    private const NEXT_EMPLOYEE_STATUS = [
        'en attente' => 'en cours',
        'en cours' => 'terminée',
        'terminée' => 'livrée',
        'livrée' => null,
        'annulée' => null,
    ];

    public static function allowedNextStatuses(string $currentStatus, string $actorRole): array
    {
        $currentStatus = self::canonicalStatus($currentStatus);
        $actorRole = mb_strtolower(trim($actorRole));
        if ($actorRole === 'employe') {
            $next = self::NEXT_EMPLOYEE_STATUS[$currentStatus] ?? null;
            return $next === null ? [] : [$next];
        }
        if ($actorRole === 'gestionnaire' && in_array($currentStatus, ['en attente', 'en cours', 'terminée'], true)) {
            return ['annulée'];
        }
        return [];
    }

    public static function canTransition(string $currentStatus, string $nextStatus, string $actorRole): bool
    {
        return in_array(self::canonicalStatus($nextStatus), self::allowedNextStatuses($currentStatus, $actorRole), true);
    }

    private static function canonicalStatus(string $status): string
    {
        $status = mb_strtolower(trim($status));
        return [
            'validee' => 'en cours',
            'validée' => 'en cours',
            'terminee' => 'terminée',
            'livree' => 'livrée',
            'annulee' => 'annulée',
        ][$status] ?? $status;
    }

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAllOrders(int $limit = 8, int $offset = 0, ?int $userId = null, array $filters = []): array
    {
        [$where, $parameters] = $this->orderFilters($userId, $filters);
        $sortColumns = ['date' => 'o.date', 'id' => 'o.idOrder', 'total' => 'total', 'status' => 'o.statut', 'customer' => 'customer'];
        $sort = $sortColumns[$filters['sort'] ?? 'id'] ?? 'o.idOrder';
        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $sql = '
            SELECT
                o.idOrder AS id,
                o.date,
                o.statut AS status,
                COALESCE(c.nom, c.email, \'Client inconnu\') AS customer,
                COALESCE(SUM(ol.qte), 0) AS items,
                COALESCE(SUM(MAX(0, ol.qte * COALESCE(p.prix, 0) - COALESCE(r.remise, 0))), 0) AS total
            FROM orders o
            LEFT JOIN customers c ON c.idCustomer = o.idCustomer
            LEFT JOIN order_lines ol ON ol.idOrder = o.idOrder
            LEFT JOIN products p ON p.idProduct = ol.idProduct
            LEFT JOIN order_line_remises olr ON olr.idOrder_lines = ol.idOrder_lines
            LEFT JOIN remises r ON r.idRemise = olr.idRemise
            WHERE ' . implode(' AND ', $where) . '
            GROUP BY o.idOrder
            ORDER BY ' . $sort . ' ' . $direction . ', o.idOrder DESC
            LIMIT :limit OFFSET :offset
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($parameters + ['limit' => max(1, $limit), 'offset' => max(0, $offset)]);

        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    public function countAllOrders(?int $userId = null, array $filters = []): int
    {
        [$where, $parameters] = $this->orderFilters($userId, $filters);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM orders o LEFT JOIN customers c ON c.idCustomer = o.idCustomer WHERE ' . implode(' AND ', $where));
        $stmt->execute($parameters);
        return (int) $stmt->fetchColumn();
    }

    private function orderFilters(?int $userId, array $filters): array
    {
        $where = [];
        $parameters = [];
        if ($userId !== null) {
            $where[] = 'o.idUser = :userId';
            $parameters['userId'] = $userId;
        }
        if (!empty($filters['status'])) {
            $where[] = 'o.statut = :status';
            $parameters['status'] = $filters['status'];
        }
        if (!empty($filters['late'])) {
            $where[] = "LOWER(o.statut) IN ('en attente', 'en cours')";
            $where[] = "date(o.date) <= date('now', '-" . self::LATE_DAYS . " days')";
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'date(o.date) >= :dateFrom';
            $parameters['dateFrom'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'date(o.date) <= :dateTo';
            $parameters['dateTo'] = $filters['date_to'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(c.nom LIKE :queryName OR c.email LIKE :queryEmail)';
            $parameters['queryName'] = '%' . $filters['q'] . '%';
            $parameters['queryEmail'] = '%' . $filters['q'] . '%';
        }
        return [$where ?: ['1 = 1'], $parameters];
    }

    public function countLateOrders(): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM orders
             WHERE LOWER(statut) IN ('en attente', 'en cours')
               AND date(date) <= date('now', '-" . self::LATE_DAYS . " days')"
        );
        $stmt->execute();

        return (int) $stmt->fetchColumn();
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

    public function getOrderById(int $idOrder, ?int $userId = null): ?array
    {
        $sql = '
            SELECT
                o.idOrder,
                o.date,
                o.statut,
                o.idCustomer,
                o.idUser,
                COALESCE(c.nom, \'Client inconnu\') AS customer,
                c.email AS customer_email
            FROM orders o
            LEFT JOIN customers c ON c.idCustomer = o.idCustomer
            WHERE o.idOrder = :idOrder AND (:userId IS NULL OR o.idUser = :userId)
            LIMIT 1
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['idOrder' => $idOrder, 'userId' => $userId]);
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

    public function createOrderSimple(string $email, string $nom, string $date, int $userId, ?string $requestKey = null): int
    {
        if ($requestKey !== null && preg_match('/^[A-Za-z0-9_-]{8,80}$/', $requestKey)) {
            $existing = $this->db->prepare('SELECT idOrder FROM orders WHERE request_key = :request_key LIMIT 1');
            $existing->execute(['request_key' => $requestKey]);
            $found = $existing->fetchColumn();
            if ($found !== false) {
                return (int) $found;
            }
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

        $insOrder = $this->db->prepare('INSERT INTO orders (date, idCustomer, idUser, statut, request_key) VALUES (:date, :idCustomer, :idUser, :statut, :request_key)');
        $insOrder->execute([
            'date' => $dateSql,
            'idCustomer' => $idCustomer,
            'idUser' => $userId,
            'statut' => 'en attente',
            'request_key' => $requestKey !== null && preg_match('/^[A-Za-z0-9_-]{8,80}$/', $requestKey) ? $requestKey : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateOrderStatus(int $idOrder, string $status, int $actorId, string $actorRole): bool
    {
        if ($idOrder <= 0 || $actorId <= 0 || !in_array($status, self::STATUSES, true)) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            $current = $this->db->prepare('SELECT statut FROM orders WHERE idOrder = :id');
            $current->execute(['id' => $idOrder]);
            $oldStatus = $current->fetchColumn();
            if ($oldStatus === false || $oldStatus === $status) {
                $this->db->commit();
                return false;
            }
            if (!self::canTransition((string) $oldStatus, $status, $actorRole)) {
                $this->db->commit();
                return false;
            }

            $stmt = $this->db->prepare('UPDATE orders SET statut = :status WHERE idOrder = :id');
            $stmt->execute(['status' => $status, 'id' => $idOrder]);
            $history = $this->db->prepare('INSERT INTO order_status_history (order_id, from_status, to_status, changed_by, actor_role) VALUES (:order_id, :from_status, :to_status, :changed_by, :actor_role)');
            $history->execute([
                'order_id' => $idOrder,
                'from_status' => $oldStatus,
                'to_status' => $status,
                'changed_by' => $actorId,
                'actor_role' => $actorRole,
            ]);
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function getOrderStatusHistory(int $idOrder): array
    {
        $stmt = $this->db->prepare(
            "SELECT h.from_status, h.to_status, h.actor_role, h.changed_at,
                    COALESCE(NULLIF(TRIM(COALESCE(u.prenom, '') || ' ' || COALESCE(u.nom, '')), ''), 'Compte supprimé') AS actor_name
             FROM order_status_history h
             LEFT JOIN users u ON u.idUser = h.changed_by
             WHERE h.order_id = :order_id
             ORDER BY h.id ASC"
        );
        $stmt->execute(['order_id' => $idOrder]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addOrderLine(int $idOrder, int $idProduct, int $qte, ?string $requestKey = null): void
    {
        if ($idOrder <= 0 || $idProduct <= 0 || $qte <= 0) {
            throw new InvalidArgumentException('Produit, commande et quantité doivent être valides.');
        }
        $validKey = $requestKey !== null && preg_match('/^[A-Za-z0-9_-]{8,80}$/', $requestKey) ? $requestKey : null;
        if ($validKey !== null) {
            $existing = $this->db->prepare('SELECT idOrder_lines FROM order_lines WHERE line_key = :line_key LIMIT 1');
            $existing->execute(['line_key' => $validKey]);
            if ($existing->fetchColumn() !== false) {
                return;
            }
        }
        $stmt = $this->db->prepare('INSERT INTO order_lines (idOrder, idProduct, qte, line_key) VALUES (:idOrder, :idProduct, :qte, :line_key)');
        $stmt->execute([
            'idOrder' => $idOrder,
            'idProduct' => $idProduct,
            'qte' => $qte,
            'line_key' => $validKey,
        ]);
    }

    public function updateOrderLine(int $idLine, int $qte): bool
    {
        if ($idLine <= 0 || $qte <= 0) return false;
        $stmt = $this->db->prepare('UPDATE order_lines SET qte = :qte WHERE idOrder_lines = :id');
        $stmt->execute(['qte' => $qte, 'id' => $idLine]);
        return $stmt->rowCount() > 0;
    }

    public function deleteOrderLine(int $idLine): bool
    {
        $stmt = $this->db->prepare('DELETE FROM order_lines WHERE idOrder_lines = :id');
        $stmt->execute(['id' => $idLine]);
        return $stmt->rowCount() > 0;
    }

    public function getProducts(): array
    {
        return $this->db->query('SELECT idProduct, produit FROM products ORDER BY produit ASC')->fetchAll(PDO::FETCH_ASSOC);
    }
}
