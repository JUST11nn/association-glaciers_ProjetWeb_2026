<?php

final class CremerieController {

    public function __construct(private PDO $db) {}

    // Recherche, filtres et tri
    private function filters(): array {

        $filters = [
    'q' => '',
    'province_id' => null,
    'city_id' => null,
    'sort' => 'name',
    'page' => 1
];

        foreach ($filters as $key => $default) {

            if (!isset($_GET[$key])) {
                continue;
            }

            if (!is_string($_GET[$key])) {
                throw new DomainException('Paramètre invalide.');
            }

            $value = trim($_GET[$key]);

            if ($key === 'q') {

                if (strlen($value) > 255) {
                    throw new DomainException('Recherche trop longue.');
                }

                $filters[$key] = $value;

            } elseif ($key === 'sort') {

                if (!in_array($value, [
    'name',
    'name_desc',
    'rating_desc',
    'rating_asc',
    'popular',
    'recent'
], true)) {
                    throw new DomainException('Tri invalide.');
                }

                $filters[$key] = $value;

            } elseif ($value !== '') {

                $id = filter_var($value, FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1]
                ]);

                if ($id === false) {
                    throw new DomainException('Identifiant invalide.');
                }

                $filters[$key] = $id;
            }
        }

        return $filters;
    }

    // Recuperer les favoris du client connecte
    private function favoriteIds(): array {

        if (empty($_SESSION['user_id'])
            || ($_SESSION['role'] ?? '') !== 'customer') {

            return [];
        }

        return array_map(
            'intval',
            (new Favori($this->db))->ids(
                (int)$_SESSION['user_id']
            )
        );
    }
    private function pagination(array $filters): array {

    $model = new Cremerie($this->db);

    $limit = 6;

    $total = $model->countMatching($filters);

    $pages = max(1, (int)ceil($total / $limit));

    $page = min($pages, max(1, (int)$filters['page']));

    return [
        'page' => $page,
        'pages' => $pages,
        'total' => $total,
        'limit' => $limit,
        'offset' => ($page - 1) * $limit
    ];
}

    // Page d'accueil
    public function index(): void {

    $model = new Cremerie($this->db);
    $filters = $this->filters();
    $pagination = $this->pagination($filters);

    $provinces = (new Province($this->db))->all();
    $cities = [];

    foreach ($provinces as $province) {

        $villes = (new Ville($this->db))
            ->byProvince((int)$province['id']);

        foreach ($villes as $ville) {

            $ville['province_id'] = $province['id'];
            $cities[] = $ville;
        }
    }

    render('home', [
        'cremeries' => $model->all(
            $filters,
            $pagination['limit'],
            $pagination['offset']
        ),
        'filters' => $filters,
        'provinces' => $provinces,
        'cities' => $cities,
        'favorite_ids' => $this->favoriteIds(),
        'pagination' => $pagination
    ]);
}

public function stores(): void {

    $model = new Cremerie($this->db);
    $favorites = $this->favoriteIds();

    $filters = $this->filters();
    $pagination = $this->pagination($filters);

    $stores = $model->all(
        $filters,
        $pagination['limit'],
        $pagination['offset']
    );

    foreach ($stores as &$store) {

        $store = array_intersect_key(
            $store,
            array_flip([
                'id',
                'name',
                'description',
                'address',
                'city_name',
                'province_name',
                'image_url',
                'average_rating',
                'review_count'
            ])
        );

        $store['is_favorite'] = in_array(
            (int)$store['id'],
            $favorites,
            true
        );
    }

    unset($store);

    header('Cache-Control: private, no-store');

    jsonResponse([
        'stores' => $stores,
        'pagination' => $pagination
    ]);
}

    // Fiche detaillee d'une cremerie
    public function show(int $id): void {

    $model = new Cremerie($this->db);

    $cremerie = $model->find($id);

    if (!$cremerie) {

        http_response_code(404);

        exit('Crèmerie introuvable.');
    }

    $userId = (int)($_SESSION['user_id'] ?? 0);

    $canReview = $userId > 0
        && ($_SESSION['role'] ?? '') === 'customer';

    $hasReview = $canReview
        && (new Avis($this->db))->exists($userId, $id);

    $reviews = $model->reviews($id);

    $average = count($reviews) > 0
        ? array_sum(array_column($reviews, 'rating')) / count($reviews)
        : 0;

    render('shop', [
        'cremerie' => $cremerie,
        'images' => $model->images($id),
        'reviews' => $reviews,
        'average' => $average,
        'can_review' => $canReview,
        'has_review' => $hasReview
    ]);
}

    // Verification des permissions administrateur
    private function adminId(): int {

        if (empty($_SESSION['user_id'])) {
            redirect('/login');
        }

        $id = (int)$_SESSION['user_id'];

        $query = $this->db->prepare(
            "SELECT role FROM users WHERE id = ?"
        );

        $query->execute([$id]);

        if ($query->fetchColumn() !== 'admin') {

            http_response_code(403);
            exit('Accès réservé aux administrateurs.');
        }

        return $id;
    }

    // Page Mes cremeries
    public function owned(): void {

        $id = $this->adminId();

        render('shops-owned', [
            'cremeries' => (new Cremerie($this->db))->ownedBy($id)
        ]);
    }

    // Supprimer une cremerie
    public function delete(int $id): void {

        $ownerId = $this->adminId();

        csrf();

        if (!(new Cremerie($this->db))->deleteOwned($id, $ownerId)) {

            http_response_code(404);
            exit('Crèmerie introuvable ou non autorisée.');
        }

        flash('Crèmerie supprimée avec succès.');

        redirect('/shops/owned');
    }

    // Ajouter une cremerie
    public function create(): void {

        $this->shopForm(null);
    }

    // Modifier une cremerie
    public function edit(int $id): void {

        $this->shopForm($id);
    }

    // Formulaire commun pour l'ajout et la modification
    private function shopForm(?int $id): void {

        $ownerId = $this->adminId();
        $model = new Cremerie($this->db);

        $values = [];
        $error = '';

        if ($id !== null) {

            $values = $model->find($id);

            if (!$values || (int)$values['owner_id'] !== $ownerId) {

                http_response_code(404);
                exit('Crèmerie introuvable ou non autorisée.');
            }

            $query = $this->db->prepare(
                "SELECT province_id FROM cities WHERE id = ?"
            );

            $query->execute([$values['city_id']]);

            $values['province_id'] = $query->fetchColumn();

            $values['images'] = array_column(
                $model->images($id),
                'image_url'
            );
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            foreach ([
                'name',
                'description',
                'address',
                'postal_code',
                'province_id',
                'city_id'
            ] as $key) {

                $values[$key] = trim(post($key));
            }

            $rawImages = $_POST['images'] ?? [];

            $values['images'] = is_array($rawImages)
                ? array_map(
                    fn($url) => is_string($url) ? trim($url) : '',
                    array_slice($rawImages, 0, 3)
                )
                : [''];

            try {

                csrf();

                if (!isset($_POST['refresh_cities'])) {

                    // Validation des champs obligatoires
                    if ($values['name'] === ''
                        || $values['description'] === ''
                        || $values['address'] === '') {

                        throw new DomainException(
                            'Remplis tous les champs obligatoires.'
                        );
                    }

                    // Validation des longueurs
                    if (length($values['name']) > 150
                        || length($values['address']) > 255
                        || length($values['description']) > 5000) {

                        throw new DomainException('Texte trop long.');
                    }

                    // Validation du code postal
                    if (!preg_match(
                        '/^[A-Z]\d[A-Z] ?\d[A-Z]\d$/i',
                        $values['postal_code']
                    )) {

                        throw new DomainException('Code postal invalide.');
                    }

                    // Validation de la province et de la ville
                    $province = positiveId($values['province_id']);
                    $city = positiveId($values['city_id']);

                    if (!$province || !$city
                        || !(new Ville($this->db))->belongsTo(
                            $city,
                            $province
                        )) {

                        throw new DomainException(
                            'Choisis une ville valide.'
                        );
                    }

                    // Maximum de trois images
                    if (!is_array($rawImages)
                        || count($rawImages) > 3) {

                        throw new DomainException(
                            'Maximum trois images.'
                        );
                    }

                    $images = [];

                    foreach ($rawImages as $image) {

                        if (!is_string($image)) {

                            throw new DomainException('Image invalide.');
                        }

                        $image = trim($image);

                        if ($image === '') {
                            continue;
                        }

                        // Validation des URL d'images
                        if (strlen($image) > 2048
                            || !filter_var($image, FILTER_VALIDATE_URL)
                            || !in_array(
                                strtolower(
                                    parse_url($image, PHP_URL_SCHEME) ?? ''
                                ),
                                ['http', 'https'],
                                true
                            )
                            || parse_url($image, PHP_URL_USER) !== null) {

                            throw new DomainException(
                                'URL d’image invalide.'
                            );
                        }

                        $images[] = $image;
                    }

                    if (count($images) === 0) {

                        throw new DomainException(
                            'Ajoute au moins une image.'
                        );
                    }

                    $values['images'] = $images;

                    // Ajouter ou modifier
                    if ($id === null) {

                        $model->create($ownerId, $values);

                        flash('Crèmerie ajoutée avec succès.');

                        redirect('/');

                    } else {

                        $model->updateOwned(
                            $id,
                            $ownerId,
                            $values
                        );

                        flash('Crèmerie modifiée avec succès.');

                        redirect('/shops/owned');
                    }
                }

            } catch (DomainException $e) {

                $error = $e->getMessage();
            }
        }

        render('shop-create', [
            'values' => $values,
            'error' => $error,
            'editing' => $id !== null,
            'shop_id' => $id,
            'provinces' => (new Province($this->db))->all(),
            'cities' => !empty($values['province_id'])
                ? (new Ville($this->db))->byProvince(
                    (int)$values['province_id']
                )
                : []
        ]);
    }
}