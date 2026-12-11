<?php

final class AccountController {

    public function __construct(private PDO $db) {}

    private function form(string $name, array $values = [], string $error = ''): void {
        render($name, [
            'values' => $values,
            'error' => $error,
            'provinces' => (new Province($this->db))->all(),
            'cities' => !empty($values['province_id'])
                ? (new Ville($this->db))->byProvince((int)$values['province_id'])
                : []
        ]);
    }

    private function values(): array {
        $v = [];

        foreach (['first_name', 'last_name', 'email', 'province_id',
                  'city_id', 'phone', 'address', 'birth_date',
                  'postal_code'] as $key) {
            $v[$key] = trim(post($key));
        }

        return $v;
    }

    private function validate(array $v): void {

        foreach (['first_name', 'last_name'] as $key) {
            if ($v[$key] === '' || length($v[$key]) > 100) {
                throw new DomainException('Prénom et nom obligatoires.');
            }
        }

        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)
            || strlen($v['email']) > 255) {
            throw new DomainException('Courriel invalide.');
        }

        if (!positiveId($v['city_id'])
            || !positiveId($v['province_id'])
            || !(new Ville($this->db))->belongsTo(
                (int)$v['city_id'],
                (int)$v['province_id']
            )) {
            throw new DomainException('Choisis une ville de la province sélectionnée.');
        }
    }

    public static function passwordRules(string $password): array {
        return [
            'length' => length($password) >= 8,
            'maximum' => strlen($password) <= 72
                && !str_contains($password, chr(0))
        ];
    }

    public function register(): void {

        if (isset($_SESSION['user_id'])) {
            redirect(($_SESSION['role'] ?? '') === 'admin' ? '/' : '/account');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->form('register');
            return;
        }

        $v = $this->values();

        try {
            csrf();

            if (isset($_POST['refresh_cities'])) {
                $this->form('register', $v);
                return;
            }

            $this->validate($v);

            $password = post('password');

            if (in_array(false, self::passwordRules($password), true)) {
                throw new DomainException('Mot de passe : au moins 8 caractères, maximum 72 octets.');
            }

            if ($password !== post('confirmation')) {
                throw new DomainException('Les mots de passe ne correspondent pas.');
            }

            (new CompteClient($this->db))->inscrire($v, $password);

            flash('Compte créé. Tu peux maintenant te connecter.');
            redirect('/login');

        } catch (DomainException $e) {
            $this->form('register', $v, $e->getMessage());
        }
    }

    public function login(): void {

        if (isset($_SESSION['user_id'])) {
            redirect(($_SESSION['role'] ?? '') === 'admin' ? '/' : '/account');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            render('login');
            return;
        }

        $email = trim(post('email'));

        try {
            csrf();

            $u = filter_var($email, FILTER_VALIDATE_EMAIL)
                && strlen($email) <= 255
                ? (new Utilisateur($this->db))->findByEmail($email)
                : null;

            if (!$u
                || !password_verify(post('password'), $u['password_hash'])
                || !in_array($u['role'], ['customer', 'admin'], true)) {
                throw new DomainException('Courriel ou mot de passe invalide.');
            }

            if ($u['role'] === 'customer'
                && !(new CompteClient($this->db))->profile((int)$u['id'])) {
                throw new DomainException('Le profil client est incomplet.');
            }

            session_regenerate_id(true);

            $_SESSION['user_id'] = (int)$u['id'];
            $_SESSION['role'] = $u['role'];
            $_SESSION['jeton'] = bin2hex(random_bytes(32));

            redirect($u['role'] === 'admin' ? '/' : '/account');

        } catch (DomainException $e) {
            render('login', [
                'error' => $e->getMessage(),
                'values' => ['email' => $email]
            ]);
        }
    }

    public function profile(): void {

        $v = (new CompteClient($this->db))->profile(requireClient());

        if (!$v) {
            unset($_SESSION['user_id'], $_SESSION['role']);
            redirect('/login');
        }

        render('profile', ['values' => $v]);
    }

    public function edit(): void {

        $id = requireClient();
        $model = new CompteClient($this->db);
        $old = $model->profile($id);

        if (!$old) {
            unset($_SESSION['user_id'], $_SESSION['role']);
            redirect('/login');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->form('edit', $old);
            return;
        }

        $v = $this->values();

        try {
            csrf();

            if (isset($_POST['refresh_cities'])) {
                $this->form('edit', $v);
                return;
            }

            $this->validate($v);

            if (length($v['phone']) > 25
                || length($v['address']) > 255) {
                throw new DomainException('Téléphone ou adresse trop longs.');
            }

            if ($v['postal_code'] !== ''
                && !preg_match('/^[A-Z]\d[A-Z] ?\d[A-Z]\d$/i', $v['postal_code'])) {
                throw new DomainException('Code postal canadien invalide.');
            }

            if ($v['birth_date'] !== '') {

                $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v['birth_date']);

                if (!$d
                    || $d->format('Y-m-d') !== $v['birth_date']
                    || $d > new DateTimeImmutable('today')) {
                    throw new DomainException('Date de naissance invalide.');
                }
            }

            $model->update($id, $v);

            flash('Profil mis à jour.');
            redirect('/account');

        } catch (DomainException $e) {
            $this->form('edit', $v, $e->getMessage());
        }
    }

    public function logout(): void {

        csrf();

        $_SESSION = [];

        session_regenerate_id(true);

        $_SESSION['jeton'] = bin2hex(random_bytes(32));

        flash('Tu es déconnecté.');
        redirect('/login');
    }
}