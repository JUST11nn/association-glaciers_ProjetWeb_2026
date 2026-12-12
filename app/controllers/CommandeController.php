<?php

final class CommandeController {

    public function __construct(private PDO $db) {}

    private function clientId(): int {

        if (empty($_SESSION['user_id'])) {

            redirect('/login');
        }

        $id = (int)$_SESSION['user_id'];

        $query = $this->db->prepare(
            "SELECT role FROM users WHERE id = ?"
        );

        $query->execute([$id]);

        if ($query->fetchColumn() !== 'customer') {

            http_response_code(403);

            exit('Accès réservé aux clients.');
        }

        return $id;
    }

    public function index(): void {

        $userId = $this->clientId();

        $model = new Commande($this->db);

        render('orders', [
            'commandes' => $model->all($userId)
        ]);
    }

    public function show(int $id): void {

        $userId = $this->clientId();

        $model = new Commande($this->db);

        $commande = $model->find($id, $userId);

        if (!$commande) {

            http_response_code(404);

            exit('Commande introuvable.');
        }

        render('order', [
            'commande' => $commande,
            'articles' => $model->items($id, $userId)
        ]);
    }
}