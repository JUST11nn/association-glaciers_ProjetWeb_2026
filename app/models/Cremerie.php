<?php

final class Cremerie {

    public function __construct(private PDO $db) {}

    // Recuperer toutes les cremeries avec leurs evaluations
    public function all(
    array $filters = [],
    int $limit = 6,
    int $offset = 0
): array {

        $sql = "SELECT shops.*,
                       cities.name AS city_name,
                       provinces.name AS province_name,
                       shop_images.image_url,

                       (SELECT AVG(rating)
                        FROM reviews
                        WHERE reviews.shop_id = shops.id)
                        AS average_rating,

                       (SELECT COUNT(*)
                        FROM reviews
                        WHERE reviews.shop_id = shops.id)
                        AS review_count

                FROM shops

                INNER JOIN cities
                    ON shops.city_id = cities.id

                INNER JOIN provinces
                    ON cities.province_id = provinces.id

                LEFT JOIN shop_images
                    ON shops.id = shop_images.shop_id
                    AND shop_images.position = 1

                WHERE 1 = 1";

        $params = [];

        if (!empty($filters['q'])) {

            $sql .= " AND shops.name LIKE ?";
            $params[] = '%' . $filters['q'] . '%';
        }

        if (!empty($filters['province_id'])) {

            $sql .= " AND provinces.id = ?";
            $params[] = $filters['province_id'];
        }

        if (!empty($filters['city_id'])) {

            $sql .= " AND cities.id = ?";
            $params[] = $filters['city_id'];
        }

        switch ($filters['sort'] ?? 'name') {

    case 'name_desc':
        $sql .= " ORDER BY shops.name DESC";
        break;

    case 'rating_desc':
        $sql .= " ORDER BY average_rating DESC,
                           review_count DESC,
                           shops.name ASC";
        break;

    case 'rating_asc':
        $sql .= " ORDER BY (average_rating IS NULL) ASC,
                           average_rating ASC,
                           shops.name ASC";
        break;

    case 'popular':
        $sql .= " ORDER BY review_count DESC,
                           average_rating DESC,
                           shops.name ASC";
        break;

    case 'recent':
        $sql .= " ORDER BY shops.created_at DESC,
                           shops.id DESC";
        break;

    default:
        $sql .= " ORDER BY shops.name ASC";
        break;
}

        $limit = max(1, min(100, $limit));
$offset = max(0, $offset);

$sql .= " LIMIT $limit OFFSET $offset";

$query = $this->db->prepare($sql);
$query->execute($params);

return $query->fetchAll(PDO::FETCH_ASSOC);
}

public function countMatching(array $filters = []): int {

    $sql = "SELECT COUNT(*)
            FROM shops
            INNER JOIN cities
                ON shops.city_id = cities.id
            INNER JOIN provinces
                ON cities.province_id = provinces.id
            WHERE 1 = 1";

    $params = [];

    if (!empty($filters['q'])) {
        $sql .= " AND shops.name LIKE ?";
        $params[] = '%' . $filters['q'] . '%';
    }

    if (!empty($filters['province_id'])) {
        $sql .= " AND provinces.id = ?";
        $params[] = $filters['province_id'];
    }

    if (!empty($filters['city_id'])) {
        $sql .= " AND cities.id = ?";
        $params[] = $filters['city_id'];
    }

    $query = $this->db->prepare($sql);
    $query->execute($params);

    return (int)$query->fetchColumn();
}

    // Recuperer une cremerie
    public function find(int $id): ?array {

        $sql = "SELECT shops.*,
                       cities.name AS city_name,
                       provinces.name AS province_name
                FROM shops
                INNER JOIN cities
                    ON shops.city_id = cities.id
                INNER JOIN provinces
                    ON cities.province_id = provinces.id
                WHERE shops.id = ?";

        $query = $this->db->prepare($sql);

        $query->execute([$id]);

        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // Recuperer les images
    public function images(int $id): array {

        $query = $this->db->prepare(
            "SELECT image_url, position
             FROM shop_images
             WHERE shop_id = ?
             ORDER BY position ASC"
        );

        $query->execute([$id]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Recuperer les avis
    public function reviews(int $id): array {

        $query = $this->db->prepare(
            "SELECT reviews.rating,
                    reviews.comment,
                    reviews.created_at,
                    users.first_name
             FROM reviews
             INNER JOIN users
                ON reviews.user_id = users.id
             WHERE reviews.shop_id = ?
             ORDER BY reviews.created_at DESC"
        );

        $query->execute([$id]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Recuperer les cremeries de l'administrateur
    public function ownedBy(int $ownerId): array {

        $sql = "SELECT shops.*,
                       cities.name AS city_name
                FROM shops
                INNER JOIN cities
                    ON shops.city_id = cities.id
                WHERE shops.owner_id = ?
                ORDER BY shops.name ASC";

        $query = $this->db->prepare($sql);

        $query->execute([$ownerId]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Supprimer une cremerie autorisee
    public function deleteOwned(int $id, int $ownerId): bool {

        $query = $this->db->prepare(
            "DELETE FROM shops
             WHERE id = ? AND owner_id = ?"
        );

        $query->execute([$id, $ownerId]);

        return $query->rowCount() > 0;
    }

    // Modifier une cremerie et ses images
    public function updateOwned(
        int $id,
        int $ownerId,
        array $values
    ): void {

        $this->db->beginTransaction();

        try {

            $check = $this->db->prepare(
                "SELECT id FROM shops
                 WHERE id = ? AND owner_id = ?
                 FOR UPDATE"
            );

            $check->execute([$id, $ownerId]);

            if (!$check->fetchColumn()) {

                throw new DomainException(
                    'Crèmerie non autorisée.'
                );
            }

            $query = $this->db->prepare(
                "UPDATE shops SET
                    name = ?,
                    description = ?,
                    address = ?,
                    postal_code = ?,
                    city_id = ?
                 WHERE id = ? AND owner_id = ?"
            );

            $query->execute([
                $values['name'],
                $values['description'],
                $values['address'],
                $values['postal_code'],
                $values['city_id'],
                $id,
                $ownerId
            ]);

            // Supprimer les anciennes images
            $query = $this->db->prepare(
                "DELETE FROM shop_images
                 WHERE shop_id = ?"
            );

            $query->execute([$id]);

            // Ajouter les nouvelles images
            $query = $this->db->prepare(
                "INSERT INTO shop_images
                 (shop_id, image_url, position)
                 VALUES (?, ?, ?)"
            );

            foreach ($values['images'] as $index => $image) {

                $query->execute([
                    $id,
                    $image,
                    $index + 1
                ]);
            }

            $this->db->commit();

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {

                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // Ajouter une cremerie et ses images
    public function create(int $ownerId, array $values): int {

        $this->db->beginTransaction();

        try {

            $sql = "INSERT INTO shops
                    (owner_id, city_id, name, description,
                     address, postal_code)
                    VALUES (?, ?, ?, ?, ?, ?)";

            $query = $this->db->prepare($sql);

            $query->execute([
                $ownerId,
                $values['city_id'],
                $values['name'],
                $values['description'],
                $values['address'],
                $values['postal_code']
            ]);

            $shopId = (int)$this->db->lastInsertId();

            $imageQuery = $this->db->prepare(
                "INSERT INTO shop_images
                 (shop_id, image_url, position)
                 VALUES (?, ?, ?)"
            );

            foreach ($values['images'] as $index => $image) {

                $imageQuery->execute([
                    $shopId,
                    $image,
                    $index + 1
                ]);
            }

            $this->db->commit();

            return $shopId;

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {

                $this->db->rollBack();
            }

            throw $e;
        }
    }
}