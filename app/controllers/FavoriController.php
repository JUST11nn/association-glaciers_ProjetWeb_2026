<?php

final class FavoriController {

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

        $model = new Favori($this->db);

        render('favorites', [
            'cremeries' => $model->all($userId)
        ]);
    }

    public function update(): void {

        $userId = $this->clientId();

        csrf();

        $shopId = positiveId(post('shop_id'));

        if (!$shopId
            || !(new Cremerie($this->db))->find($shopId)) {

            throw new DomainException('Crèmerie introuvable.');
        }

        $model = new Favori($this->db);

        $action = post('action');

        if ($action === 'add') {

            $model->add($userId, $shopId);

            $message = 'Crèmerie ajoutée aux favoris.';

        } elseif ($action === 'remove') {

            $model->remove($userId, $shopId);

            $message = 'Crèmerie retirée des favoris.';

        } else {

            throw new DomainException('Action invalide.');
        }

        if (str_contains(
            $_SERVER['HTTP_ACCEPT'] ?? '',
            'application/json'
        )) {

            jsonResponse([
                'success' => true,
                'favorite' => $action === 'add',
                'message' => $message
            ]);
        }

        flash($message);

        redirect(
            post('return_to') === 'favorites'
                ? '/shops/favorites'
                : '/'
        );
    }
}