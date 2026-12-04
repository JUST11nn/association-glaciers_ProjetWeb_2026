# Les Glaciers — Sprint 1 (proposition à adapter et vérifier)

Objectif : inscription, connexion, déconnexion et profil client. PHP orienté objet, MVC, PDO, HTML/CSS/JS vanilla. Les vues Twig sont utilisées lorsque Composer a installé Twig ; sinon les vues PHP permettent de tester localement.

## Installation locale

1. Décompresser dans `C:\xampp\htdocs\sprint1_client` (les dossiers app, public, config doivent être directement dedans).
2. Démarrer Apache et MySQL dans XAMPP. La configuration locale suppose le port 3307, la base `association_glaciers`, root sans mot de passe. Si nécessaire copier config/database.example.php en config/database.local.php et adapter les valeurs. Ce fichier est exclu de Git.
3. Si les dix tables existent déjà, ne pas réexécuter schema.sql. Sinon l'importer sur une base vide. Exécuter seed.sql uniquement si les provinces/villes sont manquantes, dans la bonne base.
4. Ouvrir http://localhost/sprint1_client/public/ . Apache doit permettre mod_rewrite et les fichiers .htaccess.
5. Pour Twig, installer Composer si nécessaire, ouvrir un terminal dans le dossier racine et lancer `composer install`. Les fichiers Twig se trouvent dans app/templates. Ne pas utiliser de framework PHP.

## Routes

GET /register : formulaire; POST /register : création atomique du compte et du profil. GET/POST /login : authentification. GET /account : profil privé. GET/POST /account/edit : modification. POST /logout : déconnexion. POST /api/cities (province_id) : tableau JSON id/name. POST /api/account/password/validate (password, jeton) : critères et valid. Toutes les URL sont relatives au dossier public.

## Déploiement

Configurer l'hébergement WebDev pour exposer seulement public (ou maintenir les protections .htaccess et vérifier leur efficacité). Configurer la base distante, importer le schéma dans une base vide autorisée en retirant CREATE DATABASE et USE si nécessaire, puis seed.sql. Installer les dépendances Twig sur l'hôte ou transférer vendor généré localement si compatible. Ne jamais publier config/database.local.php ni données réelles. Vérifier HTTPS, routes et interdiction d'accès à config/app/database. Le déploiement et les tests réels restent à effectuer.

## Vérifications

Voir tests/manuel.md. Le schéma initial à dix tables est conservé. Aucun module fournisseur, produit, commande, recherche ou favoris n'est ajouté ici.

## Fonctionnalités du Sprint 1

- Inscription d'un client.
- Sélection dynamique des provinces et des villes.
- Connexion et déconnexion.
- Consultation et modification du profil client.
- Enregistrement des informations dans MySQL.
- Gestion des sessions PHP.
- Architecture MVC avec Twig et PDO.

## Environnement local

- Apache : port 8080.
- MySQL : port 3307.
- Base de données : association_glaciers.
