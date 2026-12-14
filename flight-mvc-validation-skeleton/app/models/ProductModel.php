<?php

class ProductModel
{
    public const LOW_STOCK_THRESHOLD = 5;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getCatalog(string $search = '', string $sort = 'date', ?int $categoryId = null, ?int $limit = null, int $offset = 0): array
    {
        $orderBy = [
            'date' => 'p.idProduct DESC',
            'price_asc' => 'p.prix ASC, p.produit ASC, p.idProduct ASC',
            'price_desc' => 'p.prix DESC, p.produit ASC, p.idProduct ASC',
            'name' => 'p.produit ASC, p.idProduct ASC',
        ][$sort] ?? 'p.idProduct DESC';

        $where = [];
        $params = [];
        if ($search !== '') {
            $where[] = '(p.produit LIKE :search_name OR p.description LIKE :search_description)';
            $params['search_name'] = '%' . $search . '%';
            $params['search_description'] = '%' . $search . '%';
        }
        if ($categoryId !== null && $categoryId > 0) {
            $where[] = 'p.idCategory = :category';
            $params['category'] = $categoryId;
        }

        $sql = $this->productSelect() .
            ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
            ' ORDER BY ' . $orderBy;
        if ($limit !== null) {
            $sql .= ' LIMIT :limit OFFSET :offset';
        }
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        if ($limit !== null) {
            $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
            $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        }
        $stmt->execute();

        return $this->applyDiscounts($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function countCatalog(string $search = '', ?int $categoryId = null): int
    {
        $where = [];
        $params = [];
        if ($search !== '') {
            $where[] = '(produit LIKE :search_name OR description LIKE :search_description)';
            $params['search_name'] = '%' . $search . '%';
            $params['search_description'] = '%' . $search . '%';
        }
        if ($categoryId !== null && $categoryId > 0) {
            $where[] = 'idCategory = :category';
            $params['category'] = $categoryId;
        }
        $sql = 'SELECT COUNT(*) FROM products' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getPromotionProducts(int $limit = 8, int $offset = 0): array
    {
        $sql = $this->productSelect() .
            ' WHERE EXISTS (SELECT 1 FROM product_promotions pp
                INNER JOIN promotions pr ON pr.idPromotion = pp.idPromotion
                WHERE pp.idProduct = p.idProduct AND ' . $this->activePromotionCondition('pr') . ')' .
            ' ORDER BY p.idProduct DESC LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $this->applyDiscounts($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function countPromotionProducts(): int
    {
        $stmt = $this->db->query(
            'SELECT COUNT(DISTINCT p.idProduct) FROM products p
             INNER JOIN product_promotions pp ON pp.idProduct = p.idProduct
             INNER JOIN promotions pr ON pr.idPromotion = pp.idPromotion
             WHERE ' . $this->activePromotionCondition('pr')
        );
        return (int) $stmt->fetchColumn();
    }

    public function getBestSellingProducts(int $limit = 8, int $offset = 0): array
    {
        $sql = $this->productSelect() . '
            INNER JOIN order_lines ol ON ol.idProduct = p.idProduct
            INNER JOIN orders o ON o.idOrder = ol.idOrder
            WHERE LOWER(o.statut) NOT IN (\'annulee\', \'annulée\', \'annule\', \'annulé\')
            GROUP BY p.idProduct
            ORDER BY SUM(ol.qte) DESC, p.produit ASC, p.idProduct ASC
            LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $this->applyDiscounts($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function countBestSellingProducts(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(DISTINCT p.idProduct) FROM products p
             INNER JOIN order_lines ol ON ol.idProduct = p.idProduct
             INNER JOIN orders o ON o.idOrder = ol.idOrder
             WHERE LOWER(o.statut) NOT IN ('annulee', 'annulée', 'annule', 'annulé')"
        )->fetchColumn();
    }

    public function getNewestProducts(int $limit = 8, int $offset = 0): array
    {
        $stmt = $this->db->prepare($this->productSelect() . ' ORDER BY p.idProduct DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $this->applyDiscounts($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function getProduct(int $id): ?array
    {
        $stmt = $this->db->prepare($this->productSelect() . ' WHERE p.idProduct = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $rows = $this->applyDiscounts($stmt->fetchAll(PDO::FETCH_ASSOC));

        return $rows[0] ?? null;
    }

    public function getProductByReference(string $reference): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT idProduct FROM products
             WHERE reference = :reference
                OR (reference IS NULL AND 'PAP-' || printf('%04d', idProduct) = :legacy_reference)
             LIMIT 1"
        );
        $stmt->execute([
            'reference' => $reference,
            'legacy_reference' => $reference,
        ]);
        $id = $stmt->fetchColumn();

        return $id ? $this->getProduct((int) $id) : null;
    }

    public function createProduct(array $data): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO products (reference, produit, idCategory, description, image, prix, stock)
                 VALUES (:reference, :name, :category, :description, :image, :price, :stock)'
            );
            $stmt->execute([
                'reference' => $data['reference'],
                'name' => $data['name'],
                'category' => $data['category_id'] ?: null,
                'description' => $data['description'],
                'image' => $data['image'] ?: null,
                'price' => $data['price'],
                'stock' => $data['stock'],
            ]);
            $productId = (int) $this->db->lastInsertId();

            if (!empty($data['collection_id'])) {
                $link = $this->db->prepare(
                    'INSERT INTO product_collections (idProduct, idCollection) VALUES (:product, :collection)'
                );
                $link->execute([
                    'product' => $productId,
                    'collection' => (int) $data['collection_id'],
                ]);
            }

            $this->db->commit();
            return $productId;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function referenceExists(string $reference): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM products
             WHERE reference = :reference
                OR (reference IS NULL AND 'PAP-' || printf('%04d', idProduct) = :legacy_reference)
             LIMIT 1"
        );
        $stmt->execute(['reference' => $reference, 'legacy_reference' => $reference]);

        return (bool) $stmt->fetchColumn();
    }

    public function createCollection(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO collections (nom, description, date_debut, date_fin)
             VALUES (:name, :description, :start, :end)'
        );
        $stmt->execute([
            'name' => $data['name'],
            'description' => $data['description'] ?: null,
            'start' => $data['start_date'] ?: null,
            'end' => $data['end_date'] ?: null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function createPromotion(array $data): int
    {
        $this->db->beginTransaction();
        try {
            $promotion = $this->db->prepare(
                'INSERT INTO promotions (titre, description, type_remise, valeur, date_debut, date_fin, actif)
                 VALUES (:title, :description, :type, :value, :start, :end, 1)'
            );
            $promotion->execute([
                'title' => $data['name'],
                'description' => $data['description'] ?: null,
                'type' => $data['type'],
                'value' => $data['value'],
                'start' => $data['start_date'],
                'end' => $data['end_date'],
            ]);
            $promotionId = (int) $this->db->lastInsertId();

            $link = $this->db->prepare(
                'INSERT INTO product_promotions (idProduct, idPromotion) VALUES (:product, :promotion)'
            );
            $link->execute([
                'product' => (int) $data['product_id'],
                'promotion' => $promotionId,
            ]);

            $this->db->commit();
            return $promotionId;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function getPromotions(): array
    {
        return $this->db->query(
            'SELECT idPromotion AS id, titre, type_remise, valeur, date_debut, date_fin
             FROM promotions WHERE actif = 1 ORDER BY date_debut DESC, titre ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function assignPromotion(int $productId, int $promotionId): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO product_promotions (idProduct, idPromotion)
             SELECT :product, :promotion
             WHERE EXISTS (SELECT 1 FROM products WHERE idProduct = :product_check)
               AND EXISTS (SELECT 1 FROM promotions WHERE idPromotion = :promotion_check AND actif = 1)
               AND NOT EXISTS (SELECT 1 FROM product_promotions WHERE idProduct = :product_exists AND idPromotion = :promotion_exists)'
        );
        $stmt->execute([
            'product' => $productId,
            'promotion' => $promotionId,
            'product_check' => $productId,
            'promotion_check' => $promotionId,
            'product_exists' => $productId,
            'promotion_exists' => $promotionId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function getProductCollectionId(int $productId): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT idCollection FROM product_collections WHERE idProduct = :product ORDER BY idProduct_collections DESC LIMIT 1'
        );
        $stmt->execute(['product' => $productId]);
        $collectionId = $stmt->fetchColumn();

        return $collectionId === false ? null : (int) $collectionId;
    }

    public function setProductCollection(int $productId, ?int $collectionId): bool
    {
        $this->db->beginTransaction();
        try {
            $productCheck = $this->db->prepare('SELECT 1 FROM products WHERE idProduct = :id');
            $productCheck->execute(['id' => $productId]);
            if (!$productCheck->fetchColumn()) {
                $this->db->rollBack();
                return false;
            }

            if ($collectionId !== null) {
                $collectionCheck = $this->db->prepare('SELECT 1 FROM collections WHERE idCollection = :id');
                $collectionCheck->execute(['id' => $collectionId]);
                if (!$collectionCheck->fetchColumn()) {
                    $this->db->rollBack();
                    return false;
                }
            }

            $delete = $this->db->prepare('DELETE FROM product_collections WHERE idProduct = :product');
            $delete->execute(['product' => $productId]);
            if ($collectionId !== null) {
                $insert = $this->db->prepare(
                    'INSERT INTO product_collections (idProduct, idCollection) VALUES (:product, :collection)'
                );
                $insert->execute(['product' => $productId, 'collection' => $collectionId]);
            }

            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function addToStock(int $id, int $quantity): bool
    {
        if ($id <= 0 || $quantity <= 0) {
            return false;
        }

        $stmt = $this->db->prepare(
            'UPDATE products SET stock = COALESCE(stock, 0) + :quantity WHERE idProduct = :id'
        );
        $stmt->execute([
            'quantity' => $quantity,
            'id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function countLowStockProducts(int $threshold = self::LOW_STOCK_THRESHOLD): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE COALESCE(stock, 0) <= :threshold');
        $stmt->bindValue(':threshold', max(0, $threshold), PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function getLowStockProducts(int $limit = 8, int $offset = 0, int $threshold = self::LOW_STOCK_THRESHOLD): array
    {
        $stmt = $this->db->prepare(
            'SELECT idProduct AS id, produit AS name, reference, COALESCE(stock, 0) AS stock
             FROM products
             WHERE COALESCE(stock, 0) <= :threshold
             ORDER BY stock ASC, produit ASC, idProduct ASC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':threshold', max(0, $threshold), PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($products as &$product) {
            $product['reference'] = $product['reference'] ?: 'PAP-' . str_pad((string) $product['id'], 4, '0', STR_PAD_LEFT);
            $product['state'] = (int) $product['stock'] <= 0 ? 'Terminé' : 'Presque terminé';
            $product['tag'] = 'Alerte stock';
            $product['price'] = 0;
            $product['image'] = null;
        }
        unset($product);

        return $products;
    }

    public function getStockProducts(int $limit = 8, int $offset = 0, bool $lowOnly = false): array
    {
        $products = $lowOnly
            ? $this->getLowStockProducts($limit, $offset)
            : $this->getCatalog('', 'name', null, $limit, $offset);
        foreach ($products as &$product) {
            $product['reference'] = $product['reference'] ?: 'PAP-' . str_pad((string) $product['id'], 4, '0', STR_PAD_LEFT);
            $product['state'] = (int) $product['stock'] <= 0
                ? 'Terminé'
                : ((int) $product['stock'] <= 5 ? 'Presque terminé' : 'Encore disponible');
            $product['tag'] = $product['promo_label'] ?? '—';
        }
        unset($product);

        return $products;
    }

    public function getCategories(): array
    {
        return $this->db->query('SELECT idCategory AS id, cat AS name FROM categories ORDER BY cat ASC')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCollections(?int $limit = null, int $offset = 0): array
    {
        $sql = 'SELECT idCollection AS id, nom AS name, description, date_debut, date_fin FROM collections ORDER BY nom ASC, idCollection ASC';
        if ($limit === null) {
            return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        }
        $stmt = $this->db->prepare($sql . ' LIMIT :limit OFFSET :offset');
        $stmt->bindValue('limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countCollections(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM collections')->fetchColumn();
    }

    private function productSelect(): string
    {
        return 'SELECT p.idProduct AS id,
                       COALESCE(NULLIF(p.reference, \'\'), \'PAP-\' || printf(\'%04d\', p.idProduct)) AS reference,
                       p.produit AS name, p.description, p.image,
                       p.prix AS price, p.stock, c.cat AS category,
                       (SELECT pr.valeur FROM product_promotions pp
                        INNER JOIN promotions pr ON pr.idPromotion = pp.idPromotion
                        WHERE pp.idProduct = p.idProduct AND ' . $this->activePromotionCondition('pr') . '
                        ORDER BY pr.valeur DESC LIMIT 1) AS promo_value,
                       (SELECT pr.type_remise FROM product_promotions pp
                        INNER JOIN promotions pr ON pr.idPromotion = pp.idPromotion
                        WHERE pp.idProduct = p.idProduct AND ' . $this->activePromotionCondition('pr') . '
                        ORDER BY pr.valeur DESC LIMIT 1) AS promo_type
                FROM products p
                LEFT JOIN categories c ON c.idCategory = p.idCategory';
    }

    private function activePromotionCondition(string $alias): string
    {
        return $alias . ".actif = 1
            AND (" . $alias . ".date_debut IS NULL OR date(" . $alias . ".date_debut) <= date('now'))
            AND (" . $alias . ".date_fin IS NULL OR date(" . $alias . ".date_fin) >= date('now'))";
    }

    private function applyDiscounts(array $products): array
    {
        $assetByName = [
            'stylo bille bleu' => 'stylo_bille_bleu.jpeg',
            'stylo bille noir' => 'stylo_bille_noir.jpeg',
            'cahier' => 'cahier.jpeg',
            'ramette' => 'rametteA4.jpeg',
            'classeur' => 'classeur.jpeg',
            'colle baton' => 'colleBaton.jpeg',
            'compas' => 'compas.jpeg',
            'surligneur' => 'surligneur.jpeg',
        ];
        foreach ($products as &$product) {
            $product['price'] = (float) $product['price'];
            $product['stock'] = (int) $product['stock'];
            if (empty($product['image']) || !is_file(__DIR__ . '/../../public/' . ltrim($product['image'], '/'))) {
                $product['image'] = null;
                $name = strtolower((string) ($product['name'] ?? ''));
                foreach ($assetByName as $fragment => $filename) {
                    if (str_contains($name, $fragment)) {
                        $assetPath = 'assets/products/' . $filename;
                        if (is_file(__DIR__ . '/../../public/' . $assetPath)) {
                            $product['image'] = $assetPath;
                        }
                        break;
                    }
                }
            }
            $value = isset($product['promo_value']) ? (float) $product['promo_value'] : 0;
            if ($value <= 0) {
                continue;
            }

            $product['old_price'] = $product['price'];
            $discount = $product['promo_type'] === 'montant'
                ? $value
                : $product['price'] * min($value, 100) / 100;
            $product['price'] = max(0, $product['price'] - $discount);
            $product['promo_label'] = $product['promo_type'] === 'montant'
                ? '-' . number_format($value, 0, ',', ' ') . ' Ar'
                : '-' . rtrim(rtrim(number_format($value, 2, ',', ' '), '0'), ',') . '%';
            $product['badge'] = $product['promo_label'];
        }
        unset($product);

        return $products;
    }
}
