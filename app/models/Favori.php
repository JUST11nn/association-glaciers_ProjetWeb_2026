<?php

final class Favori {

    public function __construct(private PDO $db) {}

    public function ids(int $userId): array {

        $query = $this->db->prepare(
            "SELECT shop_id FROM favorites
             WHERE user_id = ?"
        );

        $query->execute([$userId]);

        return $query->fetchAll(PDO::FETCH_COLUMN);
    }

    public function add(int $userId, int $shopId): void {

        $query = $this->db->prepare(
            "INSERT INTO favorites (user_id, shop_id)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE shop_id = VALUES(shop_id)"
        );

        $query->execute([$userId, $shopId]);
    }

    public function remove(int $userId, int $shopId): void {

        $query = $this->db->prepare(
            "DELETE FROM favorites
             WHERE user_id = ? AND shop_id = ?"
        );

        $query->execute([$userId, $shopId]);
    }

    public function all(int $userId): array {

        $sql = "SELECT shops.*,
                       cities.name AS city_name,
                       provinces.name AS province_name,
                       shop_images.image_url
                FROM favorites
                INNER JOIN shops ON favorites.shop_id = shops.id
                INNER JOIN cities ON shops.city_id = cities.id
                INNER JOIN provinces ON cities.province_id = provinces.id
                LEFT JOIN shop_images
                    ON shops.id = shop_images.shop_id
                    AND shop_images.position = 1
                WHERE favorites.user_id = ?
                ORDER BY shops.name ASC";

        $query = $this->db->prepare($sql);
        $query->execute([$userId]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}