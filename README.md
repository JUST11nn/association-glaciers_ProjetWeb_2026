# Association des glaciers et des glacières du Canada

Projet Web 1 — 582-32W-MA
Collège de Maisonneuve
Étudiant : Justin Bourdon
Enseignant : Marcos Sanches
Sprint 3

## Présentation

Application Web permettant de découvrir les crèmeries du Canada, de rechercher des établissements, de consulter leurs évaluations et de gérer un compte client.

## Liens du projet

- GitHub : https://github.com/JUST11nn/association-glaciers_ProjetWeb_2026
- Produit en ligne : https://association-glaciers.kesug.com/siteweb_glaciers_production/public/

## Technologies

- HTML5, CSS3 et JavaScript
- PHP orienté objet
- Architecture MVC
- MySQL et PDO
- Twig et Composer
- API HTTP et JSON
- Git et GitHub
- XAMPP et InfinityFree

## Sprint 1 — Gestion des clients

- Inscription, connexion et déconnexion.
- Consultation et modification du profil.
- Sélection dynamique des provinces et des villes.
- Validation des formulaires.
- Gestion des sessions et des autorisations.

## Sprint 2 — Gestion des crèmeries

- Affichage dynamique des crèmeries.
- Ajout, modification et suppression des établissements.
- Consultation des fiches détaillées.
- Recherche dynamique sans rechargement.
- Filtrage par province et par ville.
- Tri alphabétique, par popularité, par évaluation et par date.
- Pagination des résultats.
- Gestion des favoris.
- Consultation des commandes et des articles commandés.
- Publication des avis et calcul des évaluations.
- Mode clair et sombre.

## Sprint 3 — Finalisation

- Téléversement des images depuis l'ordinateur.
- Enregistrement des fichiers images sur le serveur.
- Enregistrement des chemins dans MySQL.
- Prévisualisation, remplacement et suppression des images.
- Validation des formats JPG, PNG et WEBP.
- Maximum de trois images de 2 Mo chacune.
- Intégration graphique et ajout du logo.
- Amélioration de l'affichage responsive.
- Géolocalisation avec autorisation de l'utilisateur.
- Tri des crèmeries par proximité.
- Affichage des distances en kilomètres.
- Gestion des coordonnées GPS des crèmeries.
- Accès aux itinéraires avec Google Maps.
- Actualisation des données de démonstration.
- Vérification des fonctionnalités et des permissions.

## Architecture

```text
siteweb_glaciers_production/
├── app/
│   ├── controllers/
│   ├── core/
│   ├── models/
│   ├── templates/
│   ├── uploads/
│   └── views/
├── config/
├── database/
│   ├── schema.sql
│   └── seed.sql
├── public/
│   ├── assets/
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
├── composer.lock
└── README.md
```

L'architecture MVC sépare les données, la logique applicative et la présentation.

## Installation locale

1. Placer le projet dans le dossier htdocs de XAMPP.
2. Démarrer Apache et MySQL.
3. Pour une nouvelle installation, importer database/schema.sql dans une base vide.
4. Importer database/seed.sql pour ajouter les données de démonstration.
5. Copier config/database.example.php vers config/database.local.php.
6. Adapter les paramètres de connexion.
7. Exécuter composer install dans le dossier du projet.
8. Vérifier que mod_rewrite et l'extension PHP fileinfo sont activés.
9. Vérifier que le dossier app/uploads est accessible en écriture.
10. Accéder au dossier public dans le navigateur.

Ne pas réimporter schema.sql ou seed.sql dans une base déjà utilisée sans sauvegarde préalable.

## Configuration locale

- PHP : 8.2
- Apache : port 8080
- MySQL : port 3307
- Base de données : association_glaciers

Exemple de configuration :

```php
<?php

return [
    'host' => '127.0.0.1',
    'port' => 3307,
    'name' => 'association_glaciers',
    'user' => 'root',
    'password' => ''
];
```

URL locale si le projet est directement dans htdocs :

http://localhost:8080/siteweb_glaciers_production/public/

Adapter l'URL selon l'emplacement du dossier.

## Comptes de démonstration locaux

| Rôle           | Courriel                | Mot de passe        |
| -------------- | ----------------------- | ------------------- |
| Administrateur | admin.demo@example.com  | GlaciersAdmin!2026  |
| Client         | client.demo@example.com | GlaciersClient!2026 |
| Autre client   | autre.demo@example.com  | GlaciersAutre!2026  |

Ces comptes correspondent aux données fictives de seed.sql et sont destinés aux tests locaux.

## Base de données

Le modèle physique contient dix tables :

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

Les coordonnées GPS sont enregistrées dans shops.

Les chemins des images sont enregistrés dans shop_images.

Un utilisateur ne peut publier qu'un seul avis par crèmerie.

## Routes principales

| Méthode  | Route                | Description            |
| -------- | -------------------- | ---------------------- |
| GET      | /                    | Accueil                |
| GET/POST | /register            | Inscription            |
| GET/POST | /login               | Connexion              |
| POST     | /logout              | Déconnexion            |
| GET      | /account             | Profil                 |
| GET/POST | /account/edit        | Modification du profil |
| GET      | /account/orders      | Commandes              |
| GET      | /account/orders/{id} | Détail d'une commande  |
| GET      | /shops/{id}          | Fiche d'une crèmerie   |
| GET/POST | /shops/create        | Ajout                  |
| GET/POST | /shops/{id}/edit     | Modification           |
| POST     | /shops/{id}/delete   | Suppression            |
| GET      | /shops/owned         | Mes crèmeries          |
| GET      | /shops/favorites     | Favoris                |
| GET      | /uploads/{filename}  | Image téléversée       |

## API

| Méthode | Route                          | Fonction                              |
| ------- | ------------------------------ | ------------------------------------- |
| GET     | /api/stores                    | Recherche, filtres, tri et pagination |
| POST    | /api/cities                    | Sélection dynamique des villes        |
| POST    | /api/favorites                 | Ajout ou retrait d'un favori          |
| POST    | /api/reviews                   | Publication d'un avis                 |
| POST    | /api/account/password/validate | Validation du mot de passe            |

Les requêtes JavaScript utilisent les API pour actualiser les données sans rechargement complet de la page.

## Gestionnaire de versions

### Branches

- main : version stable du projet.
- develop : intégration des fonctionnalités.
- feature/gestion-client : Sprint 1.
- feature/sprint2-cremeries : Sprint 2.
- feature/sprint3-finalisation : Sprint 3.

### Commits et pull requests

Les modifications sont enregistrées à l'aide de commits descriptifs.

Les pull requests permettent de vérifier et d'intégrer les fonctionnalités dans les branches principales.

### Bonnes pratiques

- Séparation des fonctionnalités par branche.
- Messages de commit descriptifs.
- Vérification du code avant intégration.
- Conservation de l'historique.
- Exclusion des configurations confidentielles.

## Sécurité

- Requêtes préparées avec PDO.
- Hachage des mots de passe.
- Protection CSRF.
- Validation des données côté serveur.
- Contrôle des rôles et des autorisations.
- Validation des fichiers téléversés.
- Protection des dossiers privés.
- Exclusion des identifiants MySQL de GitHub.

## Géolocalisation

La position est demandée avec l'autorisation de l'utilisateur.

Elle permet de calculer la distance entre l'utilisateur et les crèmeries.

Les coordonnées de l'utilisateur ne sont pas enregistrées dans la base de données, mais sont transmises dans les paramètres de recherche.

Les établissements et leurs coordonnées de démonstration sont fictifs et approximatifs.

## Tests fonctionnels

- Inscription et connexion.
- Gestion du profil.
- Gestion des crèmeries.
- Téléversement des images.
- Recherche, filtres et pagination.
- Favoris et évaluations.
- Consultation des commandes.
- Contrôle des permissions.
- Mode clair et sombre.
- Affichage responsive.
- Géolocalisation et tri par proximité.
- Installation sur une base de test.

Les vérifications locales ne remplacent pas la validation finale sur InfinityFree.

## Déploiement

Le projet est hébergé sur InfinityFree.

La configuration MySQL doit être adaptée au serveur distant.

Les fichiers confidentiels ne doivent pas être publiés sur GitHub.

Le déploiement et la validation en ligne du Sprint 3 constituent les dernières étapes de livraison.

## Ressources

- Maquettes graphiques : Figma.
- Images de démonstration : Pexels.
- Itinéraires : Google Maps.

Le Sprint 3 a été déployé sur InfinityFree. La géolocalisation, le téléversement des images et les fonctionnalités du compte client ont été testés en ligne.
