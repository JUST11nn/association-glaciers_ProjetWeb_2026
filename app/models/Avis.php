<?php

final class Avis {

    public function __construct(private PDO $db) {}

    public function exists(int $userId, int $shopId): bool {

        $query = $this->db->prepare(
            "SELECT id FROM reviews
             WHERE user_id = ? AND shop_id = ?"
        );

        $query->execute([$userId, $shopId]);

        return $query->fetchColumn() !== false;
    }

    public function create(
        int $userId,
        int $shopId,
        int $rating,
        string $comment
    ): array {

        $query = $this->db->prepare(
            "INSERT INTO reviews
             (user_id, shop_id, rating, comment)
             VALUES (?, ?, ?, ?)"
        );

        try {

            $query->execute([
                $userId,
                $shopId,
                $rating,
                $comment
            ]);

        } catch (PDOException $e) {

            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException(
                    'Tu as déjà publié un avis sur cette crèmerie.'
                );
            }

            throw $e;
        }

        $id = (int)$this->db->lastInsertId();

        $query = $this->db->prepare(
            "SELECT reviews.rating,
                    reviews.comment,
                    reviews.created_at,
                    users.first_name
             FROM reviews
             INNER JOIN users
                ON reviews.user_id = users.id
             WHERE reviews.id = ?"
        );

        $query->execute([$id]);

        return $query->fetch(PDO::FETCH_ASSOC);
    }
}