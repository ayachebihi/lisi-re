# Lisière

Lisière est une plateforme de blogs francophone développée avec Symfony. Elle propose une revue publique illustrée et un espace d’administration pour gérer les publications et la communauté. Le projet sert de démonstration académique d’une application MVC avec base relationnelle, authentification et interfaces de gestion.

## Fonctionnalités

- Accueil, catalogue avec recherche textuelle, filtres par catégorie et tag, pagination et articles associés.
- Comptes lecteurs, inscription, connexion et gestion de ses propres commentaires.
- Administration des articles, catégories, tags, commentaires et utilisateurs avec des statistiques issues de la base.
- Illustration des articles avec import JPEG, PNG ou WebP (4 Mo, 6 000 pixels maximum par côté), remplacement, retrait et image de repli.
- Classement facultatif de l’accueil par nombre de commentaires. Le tableau de bord identifie les comptes récents par identifiant décroissant, car les comptes existants n’ont pas de date d’inscription.

## Technologies et architecture

PHP 8.2 ou supérieur, Symfony 7.4, Doctrine ORM, Twig et MariaDB ou MySQL. Le design utilise CSS et JavaScript natifs. Les tests fonctionnels utilisent PHPUnit, Symfony BrowserKit et SQLite en mémoire.

| Dossier | Rôle |
| --- | --- |
| `src/Controller/` | Routes et traitements HTTP |
| `src/Entity/`, `src/Repository/` | Modèle et accès aux données |
| `src/Form/`, `src/Service/` | Formulaires et gestion des images |
| `templates/` | Pages publiques, administration et composants Twig |
| `public/` | Point d’entrée HTTP, CSS, JavaScript et médias |
| `config/`, `tests/` | Configuration Symfony et tests fonctionnels |

## Installer et lancer

1. Installez PHP et Composer. Activez `pdo_mysql`, `mbstring`, `fileinfo`, `intl` si disponible, et `pdo_sqlite` pour les tests.
2. Exécutez `composer install` à la racine du dépôt.
3. Démarrez MariaDB ou MySQL. La configuration locale actuelle utilise la base `app`, accessible sur `127.0.0.1:3306`, avec MariaDB 10.4.32 sous XAMPP. Pour une autre machine, placez vos paramètres dans `.env.local`, en adaptant la version du serveur, le compte et le mot de passe.

```dotenv
DATABASE_URL="mysql://blog:mot-de-passe-local@127.0.0.1:3306/app?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
```

Pour une nouvelle installation, créez une base vide dédiée, puis restaurez une sauvegarde approuvée du projet ou utilisez `php bin/console doctrine:schema:create` sur cette base vide. La restauration d’une sauvegarde est nécessaire pour retrouver les comptes et les cinq articles de démonstration de la base existante. Pour la base `app` déjà en service, vérifiez le schéma sans écriture avec la commande ci-dessous.

```powershell
php bin/console doctrine:schema:validate
php -S 127.0.0.1:8766 -t public
```

Ouvrez `http://127.0.0.1:8766/`. Sur un serveur, configurez `public/` comme racine web, autorisez l’écriture dans `public/uploads/articles/` pour PHP et servez les fichiers de ce dossier comme fichiers statiques. Alignez les limites PHP `upload_max_filesize` et `post_max_size` avec la taille de fichier attendue.

Les rôles `ROLE_ADMIN` et `ROLE_USER` utilisent les comptes existants. L’inscription publique attribue le rôle lecteur. L’administration est accessible sur `/admin/dashboard`.

## Vérifier

```powershell
php bin/console debug:router
php bin/console lint:twig templates
php bin/console lint:yaml config
php bin/console lint:container
php bin/console doctrine:schema:validate
php bin/phpunit
```

Les tests créent leurs jeux de données en mémoire et utilisent des identifiants de test. Le dossier des images éditoriales `public/uploads/articles/` contient six visuels générés pour le projet. Les photos de football illustrent le thème de chaque article.

## Partager sur GitHub

Créez un dépôt GitHub et vérifiez avec `git status --short` puis `git diff --cached` que la sélection comprend le code, les tests, le README et les six visuels éditoriaux. Gardez les paramètres `.env.local`, les données de la base et les téléversements privés hors du dépôt. Lorsque les fichiers souhaités sont indexés, utilisez les commandes suivantes en adaptant l’URL et la branche.

```powershell
git commit -m "Moderniser la plateforme Lisière"
git remote -v
git remote add origin https://github.com/VOTRE-COMPTE/VOTRE-DEPOT.git
git push -u origin HEAD
```

Si `origin` est déjà configuré, reprenez directement la commande `git push` après avoir vérifié sa destination.
