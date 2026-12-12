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

# Association des glaciers et des glacières du Canada — Sprint 2

## Présentation du projet

Application Web permettant de découvrir les crèmeries du Canada, de rechercher des établissements, de consulter leurs évaluations et de gérer un compte client.

Projet réalisé dans le cadre du cours Projet Web 1 (582-32W-MA), au Collège de Maisonneuve.

## Liens du projet

- GitHub : https://github.com/JUST11nn/association-glaciers_ProjetWeb_2026
- Produit en ligne : https://association-glaciers.kesug.com/sprint1_deploiement/public/

## Technologies utilisées

- HTML5
- CSS3
- JavaScript vanilla
- PHP orienté objet
- Architecture MVC
- MySQL
- PDO
- Twig
- Composer
- API REST et JSON
- Git et GitHub
- XAMPP
- InfinityFree

## Fonctionnalités du Sprint 1

- Inscription des clients.
- Connexion et déconnexion.
- Consultation et modification du profil.
- Sélection dynamique des provinces et des villes.
- Validation des formulaires.
- Gestion des sessions PHP.
- Enregistrement des données dans MySQL.
- Protection des pages privées.

## Fonctionnalités du Sprint 2

- Page d'accueil présentant les crèmeries.
- Ajout, modification et suppression des crèmeries par un administrateur autorisé.
- Gestion dynamique de trois images maximum par établissement.
- Prévisualisation des images.
- Recherche dynamique sans rechargement de page.
- Filtrage par province et par ville.
- Tri alphabétique.
- Tri par évaluation, popularité et date d'ajout.
- Pagination dynamique.
- Consultation des fiches détaillées.
- Ajout et retrait des favoris.
- Consultation des commandes et des articles commandés.
- Publication d'avis et affichage des évaluations.
- Calcul de la moyenne des évaluations.
- Mode clair et sombre avec mémorisation de la préférence.

Certaines fonctionnalités initialement prévues pour le Sprint 3 ont été développées durant le Sprint 2.

## Architecture du projet

```text
sprint1_client/
├── app/
│   ├── controllers/
│   ├── core/
│   ├── models/
│   └── templates/
├── config/
├── database/
├── public/
│   ├── index.php
│   ├── account.js
│   ├── favorites.js
│   ├── reviews.js
│   ├── search.js
│   ├── shops.js
│   ├── theme.js
│   └── style.css
├── tests/
├── vendor/
├── composer.json
└── README.md
```

Le projet utilise une architecture MVC afin de séparer les données, la logique applicative et la présentation.

## Installation locale

1. Placer le projet dans le dossier htdocs de XAMPP.
2. Démarrer Apache et MySQL.
3. Créer la base association_glaciers si elle n'existe pas.
4. Importer le script SQL actualisé dans une base vide.
5. Configurer les paramètres de connexion à MySQL.
6. Installer les dépendances avec composer install.
7. Vérifier que mod_rewrite est activé.
8. Accéder au dossier public depuis le navigateur.

Si la base existe déjà, sauvegarder les données et appliquer uniquement les modifications nécessaires.

Le fichier config/database.local.php contient les paramètres propres à l'environnement et ne doit pas être publié sur GitHub.

## Environnement local

- Serveur : XAMPP
- Apache : port 8080
- MySQL : port 3307
- Base de données : association_glaciers

## Base de données

La base de données repose sur dix tables :

- users
- customer_profiles
- provinces
- cities
- shops
- shop_images
- favorites
- reviews
- orders
- order_items

Les relations entre les tables permettent de gérer les utilisateurs, les établissements, les images, les favoris, les évaluations et les commandes.

Les données de démonstration comprennent des établissements fictifs répartis dans plusieurs provinces canadiennes.

## Routes principales

| Méthode  | Route                          | Description                |
| -------- | ------------------------------ | -------------------------- |
| GET      | /                              | Page d'accueil             |
| GET/POST | /register                      | Inscription                |
| GET/POST | /login                         | Connexion                  |
| POST     | /logout                        | Déconnexion                |
| GET      | /account                       | Profil client              |
| GET/POST | /account/edit                  | Modification du profil     |
| GET      | /account/orders                | Liste des commandes        |
| GET      | /account/orders/{id}           | Détail d'une commande      |
| GET      | /shops/{id}                    | Fiche d'une crèmerie       |
| GET/POST | /shops/create                  | Ajout d'une crèmerie       |
| GET/POST | /shops/{id}/edit               | Modification               |
| POST     | /shops/{id}/delete             | Suppression                |
| GET      | /shops/owned                   | Gestion des crèmeries      |
| GET      | /shops/favorites               | Favoris                    |
| GET      | /api/stores                    | Recherche des crèmeries    |
| POST     | /api/cities                    | Sélection des villes       |
| POST     | /api/favorites                 | Gestion des favoris        |
| POST     | /api/reviews                   | Publication d'un avis      |
| POST     | /api/account/password/validate | Validation du mot de passe |

## Gestionnaire de versions

Le projet utilise Git et GitHub.

### Branches

- main : branche principale.
- develop : branche destinée à l'intégration des fonctionnalités.
- feature/gestion-client : développement du Sprint 1.
- feature/sprint2-cremeries : développement du Sprint 2.

### Commits et pull requests

Les modifications sont enregistrées à l'aide de commits descriptifs.

Les pull requests permettent de suivre et d'intégrer les modifications entre les branches.

Principaux commits du Sprint 2 :

- 7283151 : gestion des crèmeries, recherche dynamique et favoris.
- 7d9c685 : commandes, avis, thème, tri et pagination.
- a857154 : fusion de la pull request no 3 dans main.

Le Sprint 2 a été intégré directement dans main par la pull request no 3. La synchronisation de develop reste à effectuer avant la poursuite du développement.

## Sécurité

- Requêtes SQL préparées avec PDO.
- Hachage des mots de passe.
- Gestion des sessions PHP.
- Contrôle des autorisations.
- Protection des formulaires par jetons CSRF.
- Validation des données côté serveur.
- Exclusion des configurations confidentielles du dépôt GitHub.

## Déploiement

L'application utilise InfinityFree comme hébergeur.

Les paramètres de connexion à la base distante doivent être adaptés à l'environnement de production.

Le déploiement actualisé du Sprint 2 et sa validation en ligne restent à effectuer.

## Tests fonctionnels

Les tests portent notamment sur :

- L'inscription et l'authentification.
- La gestion du profil.
- La gestion des crèmeries.
- La recherche et les filtres.
- Les favoris.
- Les commandes.
- Les évaluations.
- La pagination.
- Le changement de thème.
- Les permissions des utilisateurs.
- L'affichage sur ordinateur et mobile.

Les résultats définitifs des tests seront documentés après validation.

## Objectifs du Sprint 3

- Finaliser l'intégration graphique selon les maquettes Figma.
- Améliorer l'expérience utilisateur.
- Ajouter éventuellement la géolocalisation et le tri par proximité.
- Compléter les tests fonctionnels et de sécurité.
- Finaliser la documentation technique.
- Valider le déploiement final.

## État du projet

Sprint 1 : développé.

Sprint 2 : fonctionnalités développées et intégrées dans la branche main.

Sprint 3 : à compléter.
