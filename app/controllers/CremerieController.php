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
                'recent',
                'proximity'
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

    // Validation des coordonnées GPS
    if ($filters['sort'] === 'proximity') {

        $latitude = $_GET['latitude'] ?? '';
        $longitude = $_GET['longitude'] ?? '';

        if ($latitude === '' && $longitude === '') {
            $filters['sort'] = 'name';
            return $filters;
        }

        if (!is_string($latitude) || !is_string($longitude)) {
            throw new DomainException('Coordonnées invalides.');
        }

        $latitude = filter_var(
            $latitude,
            FILTER_VALIDATE_FLOAT
        );

        $longitude = filter_var(
            $longitude,
            FILTER_VALIDATE_FLOAT
        );

        if (
            $latitude === false
            || $longitude === false
            || !is_finite($latitude)
            || !is_finite($longitude)
            || $latitude < -90
            || $latitude > 90
            || $longitude < -180
            || $longitude > 180
        ) {
            throw new DomainException('Coordonnées GPS invalides.');
        }

        $filters['latitude'] = $latitude;
        $filters['longitude'] = $longitude;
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
                'review_count',
                'distance_km'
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

    $model = new Cremerie($this->db);

    $images = array_column(
        $model->images($id),
        'image_url'
    );

    if (!$model->deleteOwned($id, $ownerId)) {

        http_response_code(404);
        exit('Crèmerie introuvable ou non autorisée.');
    }

    $this->cleanupUnusedImages($images);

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
    private function cleanupUnusedImages(array $images): void {

    try {
        $query = $this->db->prepare(
            "SELECT 1 FROM shop_images
             WHERE image_url = ?
             LIMIT 1"
        );

        foreach ($images as $image) {

            if (!preg_match(
                '~^uploads/[a-f0-9]{32}\.(jpg|png|webp)$~',
                $image
            )) {
                continue;
            }

            $query->execute([$image]);

            if (!$query->fetchColumn()) {

                $file = dirname(__DIR__) . '/' . $image;

                if (is_file($file) && !@unlink($file)) {
                    error_log('Impossible de supprimer une image.');
                }
            }
        }

    } catch (Throwable $e) {
        error_log($e->getMessage());
    }
}

    // Formulaire commun pour l'ajout et la modification
        private function shopForm(?int $id): void {

    $ownerId = $this->adminId();
    $model = new Cremerie($this->db);

    $values = [];
    $error = '';
    $existingImages = [];
    $uploaded = [];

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

        $existingImages = array_column(
            $model->images($id),
            'image_url'
        );
    }

    $values['images'] = $existingImages;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        foreach ([
            'name',
            'description',
            'address',
            'postal_code',
            'province_id',
            'city_id',
            'latitude',
            'longitude'
        ] as $key) {

            $values[$key] = trim(post($key));
        }

        try {

            csrf();

            if (!isset($_POST['refresh_cities'])) {

                // Validation des coordonnées GPS
                if (
                    !is_string($_POST['latitude'] ?? '')
                    || !is_string($_POST['longitude'] ?? '')
                ) {
                    throw new DomainException(
                        'Coordonnées GPS invalides.'
                    );
                }

                if (
                    $values['latitude'] === ''
                    && $values['longitude'] === ''
                ) {

                    $values['latitude'] = null;
                    $values['longitude'] = null;

                } else {

                    $latitude = filter_var(
                        $values['latitude'],
                        FILTER_VALIDATE_FLOAT
                    );

                    $longitude = filter_var(
                        $values['longitude'],
                        FILTER_VALIDATE_FLOAT
                    );

                    if (
                        $latitude === false
                        || $longitude === false
                        || !is_finite($latitude)
                        || !is_finite($longitude)
                        || $latitude < -90
                        || $latitude > 90
                        || $longitude < -180
                        || $longitude > 180
                    ) {

                        throw new DomainException(
                            'Renseigne une latitude et une longitude valides.'
                        );
                    }

                    $values['latitude'] = round($latitude, 6);
                    $values['longitude'] = round($longitude, 6);
                }

                // Vérification des champs obligatoires
                if (
                    $values['name'] === ''
                    || $values['description'] === ''
                    || $values['address'] === ''
                ) {

                    throw new DomainException(
                        'Remplis tous les champs obligatoires.'
                    );
                }

                if (
                    length($values['name']) > 150
                    || length($values['address']) > 255
                    || length($values['description']) > 5000
                ) {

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

                if (
                    !$province || !$city
                    || !(new Ville($this->db))->belongsTo(
                        $city,
                        $province
                    )
                ) {

                    throw new DomainException(
                        'Choisis une ville valide.'
                    );
                }

                // Gestion des images
                $files = $_FILES['images'] ?? [];
                $errors = $files['error'] ?? [];
                $temporary = $files['tmp_name'] ?? [];

                $keep = $_POST['existing_images'] ?? [];

                if (
                    !is_array($errors)
                    || !is_array($temporary)
                    || !is_array($keep)
                    || !array_is_list($errors)
                    || !array_is_list($temporary)
                    || !array_is_list($keep)
                    || count($errors) > 3
                    || count($errors) !== count($keep)
                    || count($errors) !== count($temporary)
                ) {

                    throw new DomainException(
                        'Sélection d’images invalide.'
                    );
                }

                $images = [];

                foreach ($errors as $index => $uploadError) {

                    if ($uploadError === UPLOAD_ERR_NO_FILE) {

                        $old = $keep[$index];

                        if ($old === '') {
                            continue;
                        }

                        if (
                            !is_string($old)
                            || !in_array($old, $existingImages, true)
                            || in_array($old, $images, true)
                        ) {

                            throw new DomainException(
                                'Image existante invalide.'
                            );
                        }

                        $images[] = $old;

                    } else {

                        $path = ImageUpload::save([
                            'error' => $uploadError,
                            'tmp_name' => $temporary[$index]
                        ]);

                        $uploaded[] = $path;
                        $images[] = $path;
                    }
                }

                if (count($images) === 0) {

                    throw new DomainException(
                        'Ajoute au moins une image.'
                    );
                }

                $values['images'] = $images;

                // Ajouter ou modifier la crèmerie
                if ($id === null) {

                    $model->create($ownerId, $values);

                    $uploaded = [];

                    flash('Crèmerie ajoutée avec succès.');

                    redirect('/');

                } else {

                    $model->updateOwned(
                        $id,
                        $ownerId,
                        $values
                    );

                    $uploaded = [];

                    $this->cleanupUnusedImages($existingImages);

                    flash('Crèmerie modifiée avec succès.');

                    redirect('/shops/owned');
                }
            }

        } catch (Throwable $e) {

            // Nettoyer les fichiers en cas d'échec
            foreach ($uploaded as $image) {

                $file = dirname(__DIR__) . '/' . $image;

                if (is_file($file)) {
                    @unlink($file);
                }
            }

            $values['images'] = $existingImages;

            if (!$e instanceof DomainException) {
                throw $e;
            }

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