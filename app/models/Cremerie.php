<?php

final class Cremerie {

    public function __construct(private PDO $db) {}

    // Récupérer les crèmeries avec leurs évaluations
    public function all(
        array $filters = [],
        int $limit = 6,
        int $offset = 0
    ): array {

        $params = [];
        $distanceSql = "NULL AS distance_km";

        // Calcul de la distance en kilomètres
        if (
            ($filters['sort'] ?? '') === 'proximity'
            && isset($filters['latitude'], $filters['longitude'])
        ) {

            $distanceSql = "
                6371 * ACOS(
                    LEAST(1, GREATEST(-1,
                        COS(RADIANS(?))
                        * COS(RADIANS(shops.latitude))
                        * COS(
                            RADIANS(shops.longitude) - RADIANS(?)
                        )
                        + SIN(RADIANS(?))
                        * SIN(RADIANS(shops.latitude))
                    ))
                ) AS distance_km";

            $params = [
                $filters['latitude'],
                $filters['longitude'],
                $filters['latitude']
            ];
        }

        $sql = "SELECT shops.*,
                       cities.name AS city_name,
                       provinces.name AS province_name,
                       shop_images.image_url,

                       $distanceSql,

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

        // Recherche par nom
        if (!empty($filters['q'])) {

            $sql .= " AND shops.name LIKE ?";
            $params[] = '%' . $filters['q'] . '%';
        }

        // Filtre par province
        if (!empty($filters['province_id'])) {

            $sql .= " AND provinces.id = ?";
            $params[] = $filters['province_id'];
        }

        // Filtre par ville
        if (!empty($filters['city_id'])) {

            $sql .= " AND cities.id = ?";
            $params[] = $filters['city_id'];
        }

        // Options de tri
        switch ($filters['sort'] ?? 'name') {

            case 'proximity':
                $sql .= " ORDER BY distance_km IS NULL ASC,
                                   distance_km ASC,
                                   shops.name ASC,
                                   shops.id ASC";
                break;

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

        // Pagination
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $sql .= " LIMIT $limit OFFSET $offset";

        $query = $this->db->prepare($sql);

        $query->execute($params);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Compter les crèmeries correspondant aux filtres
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

    // Récupérer une crèmerie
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

    // Récupérer les images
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

    // Récupérer les avis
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

    // Récupérer les crèmeries de l'administrateur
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

    // Supprimer une crèmerie autorisée
    public function deleteOwned(int $id, int $ownerId): bool {

        $query = $this->db->prepare(
            "DELETE FROM shops
             WHERE id = ? AND owner_id = ?"
        );

        $query->execute([$id, $ownerId]);

        return $query->rowCount() > 0;
    }

    // Modifier une crèmerie, ses coordonnées et ses images
    public function updateOwned(
        int $id,
        int $ownerId,
        array $values
    ): void {

        $this->db->beginTransaction();

        try {

            // Vérification du propriétaire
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

            // Mise à jour des informations et coordonnées GPS
            $query = $this->db->prepare(
                "UPDATE shops SET
                    name = ?,
                    description = ?,
                    address = ?,
                    postal_code = ?,
                    city_id = ?,
                    latitude = ?,
                    longitude = ?

                 WHERE id = ? AND owner_id = ?"
            );

            $query->execute([
                $values['name'],
                $values['description'],
                $values['address'],
                $values['postal_code'],
                $values['city_id'],
                $values['latitude'],
                $values['longitude'],
                $id,
                $ownerId
            ]);

            // Supprimer les anciennes images
            $query = $this->db->prepare(
                "DELETE FROM shop_images
                 WHERE shop_id = ?"
            );

            $query->execute([$id]);

            // Enregistrer les nouvelles images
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

    // Ajouter une crèmerie, ses coordonnées et ses images
    public function create(int $ownerId, array $values): int {

        $this->db->beginTransaction();

        try {

            // Enregistrer les informations de la crèmerie
            $sql = "INSERT INTO shops

                    (owner_id, city_id, name, description,
                     address, postal_code, latitude, longitude)

                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $query = $this->db->prepare($sql);

            $query->execute([
                $ownerId,
                $values['city_id'],
                $values['name'],
                $values['description'],
                $values['address'],
                $values['postal_code'],
                $values['latitude'],
                $values['longitude']
            ]);

            $shopId = (int)$this->db->lastInsertId();

            // Enregistrer les images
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