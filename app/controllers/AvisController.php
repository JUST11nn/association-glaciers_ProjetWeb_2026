<?php

final class AvisController {

    public function __construct(private PDO $db) {}

    public function create(): void {

        $userId = (int)($_SESSION['user_id'] ?? 0);

        $query = $this->db->prepare(
            "SELECT role FROM users WHERE id = ?"
        );

        $query->execute([$userId]);

        if (!$userId || $query->fetchColumn() !== 'customer') {

            jsonResponse([
                'erreur' => 'Connecte-toi avec un compte client.'
            ], 403);

            return;
        }

        csrf();

        $shopId = positiveId(post('shop_id'));
        $rating = positiveId(post('rating'));
        $comment = trim(post('comment'));

        if (!$shopId
            || !(new Cremerie($this->db))->find($shopId)) {

            throw new DomainException('Crèmerie introuvable.');
        }

        if (!$rating || $rating < 1 || $rating > 5) {

            throw new DomainException('Choisis une note de 1 à 5.');
        }

        if ($comment === '' || length($comment) > 1000) {

            throw new DomainException(
                'Le commentaire doit contenir de 1 à 1000 caractères.'
            );
        }

        $model = new Avis($this->db);

        if ($model->exists($userId, $shopId)) {

            throw new DomainException(
                'Tu as déjà publié un avis sur cette crèmerie.'
            );
        }

        $avis = $model->create(
            $userId,
            $shopId,
            $rating,
            $comment
        );

        if (str_contains(
            $_SERVER['HTTP_ACCEPT'] ?? '',
            'application/json'
        )) {

            jsonResponse([
                'success' => true,
                'review' => $avis,
                'message' => 'Merci pour ton avis !'
            ]);

            return;
        }

        flash('Merci pour ton avis !');

        redirect('/shops/'.$shopId);
    }
}