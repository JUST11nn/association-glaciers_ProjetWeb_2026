<?php

final class Commande {

    public function __construct(private PDO $db) {}

    public function all(int $userId): array {

        $sql = "SELECT orders.*,
                       COALESCE((
                           SELECT SUM(order_items.subtotal)
                           FROM order_items
                           WHERE order_items.order_id = orders.id
                       ), 0) AS total
                FROM orders
                WHERE orders.user_id = ?
                ORDER BY orders.created_at DESC, orders.id DESC";

        $query = $this->db->prepare($sql);

        $query->execute([$userId]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id, int $userId): ?array {

        $sql = "SELECT orders.*,
                       COALESCE((
                           SELECT SUM(order_items.subtotal)
                           FROM order_items
                           WHERE order_items.order_id = orders.id
                       ), 0) AS total
                FROM orders
                WHERE orders.id = ?
                AND orders.user_id = ?";

        $query = $this->db->prepare($sql);

        $query->execute([$id, $userId]);

        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function items(int $id, int $userId): array {

        $sql = "SELECT order_items.*
                FROM order_items
                INNER JOIN orders
                    ON orders.id = order_items.order_id
                WHERE orders.id = ?
                AND orders.user_id = ?
                ORDER BY order_items.id ASC";

        $query = $this->db->prepare($sql);

        $query->execute([$id, $userId]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}