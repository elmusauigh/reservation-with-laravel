# Roomly · Réservation de salles avec Laravel

Roomly permet aux clients de choisir une salle et un créneau, de déposer un justificatif et de suivre leur demande. Le propriétaire gère les salles, les disponibilités, les décisions et les revenus depuis un tableau de bord. L’interface est en français, les heures suivent le fuseau `Africa/Casablanca` et les prix sont en dirhams marocains (MAD).

## Démarrage rapide avec XAMPP et MySQL

Sous Windows, **`composer setup` démarre MySQL si nécessaire** sur une installation XAMPP standard, même lorsque le panneau est fermé. La commande crée la base **`roomly`** si elle manque, applique les migrations et ajoute quatre salles d’exemple si le catalogue est vide. Aucune création manuelle dans phpMyAdmin ni import SQL à prévoir.

1. Installer Git, XAMPP avec PHP 8.2 ou plus récent et Composer 2.
2. Vérifier avec `php -m` que PHP dispose de `pdo_mysql`, `curl`, `fileinfo`, `mbstring` et `zlib`. Les tests utilisent aussi `pdo_sqlite` et `sqlite3`.
3. Ouvrir un terminal dans le dossier qui accueillera le projet. Si MySQL utilise un autre port ou un mot de passe, suivre la section « Personnaliser la connexion » après le clonage.

```sh
git clone https://github.com/elmusauigh/reservation-with-laravel.git
cd reservation-with-laravel
composer setup
php artisan serve
```

Ouvrir [Roomly en local](http://127.0.0.1:8000/client). La racine du site redirige vers le catalogue. Pour voir la base dans [phpMyAdmin](http://localhost/phpmyadmin), démarrer également Apache dans XAMPP puis sélectionner **roomly**.

La commande `composer setup` installe les dépendances et les polices TCPDF, copie `.env.example` si `.env` est absent et génère une clé si nécessaire. Une relance conserve la clé, les comptes, les salles et les réservations existants. Chaque ordinateur utilise sa propre base locale.

Une connexion Internet est nécessaire au premier lancement, notamment pour les polices. Le CSS et le JavaScript sont servis directement depuis `public/`.

### Relancer le projet après l’installation

Sous Windows avec XAMPP, même après un redémarrage du PC, ouvrir le terminal dans le dossier du projet et lancer la commande suivante.

```sh
php artisan serve
```

Si MySQL est arrêté, Roomly le démarre avant le serveur Laravel. Si MySQL fonctionne déjà, Roomly le réutilise. Cette commande ne crée pas la base, ne lance aucune migration et n’ajoute aucune salle.

### Créer les comptes

1. S’inscrire sur [la page d’inscription](http://127.0.0.1:8000/inscription). Chaque nouveau compte est client.
2. Pour attribuer le rôle de propriétaire, ouvrir un autre terminal à la racine du projet et remplacer l’adresse ci-dessous par celle du compte choisi.

```sh
php artisan roomly:owner proprietaire@example.com
```

3. Se reconnecter puis ouvrir [l’administration](http://127.0.0.1:8000/owner). Pour tester les deux rôles, inscrire un deuxième compte client et utiliser deux profils de navigateur.

Aucun compte, mot de passe partagé, justificatif réel ou fichier de base de données n’est livré.

## Personnaliser la connexion

### MySQL ou MariaDB

Le modèle fourni correspond à XAMPP sur `127.0.0.1:3306`, avec le compte local `root` sans mot de passe. Si vos paramètres diffèrent, créer le fichier `.env` dans PowerShell avant la première installation.

```powershell
if (!(Test-Path .env)) { Copy-Item .env.example .env }
```

Adapter les valeurs suivantes dans `.env` uniquement. Ne jamais publier ce fichier. Le compte doit disposer du droit de créer la base si elle manque et de gérer les tables pour les migrations.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=roomly
DB_USERNAME=root
DB_PASSWORD=
```

Lancer `composer setup`, puis `php artisan serve`. Si une configuration est en cache, lancer d’abord `php artisan config:clear`.

### Démarrage automatique de XAMPP sous Windows

En environnement local sous Windows, `composer setup` et `php artisan serve` essaient d’abord la connexion configurée. Si le serveur local est injoignable, Roomly utilise PowerShell pour lancer uniquement MySQL en arrière-plan, sur l’adresse locale. Le port de la section `[mysqld]` de `mysql/bin/my.ini` doit correspondre à `DB_PORT`. Un refus d’accès ou une base manquante ne déclenche pas de deuxième serveur.

Pour une installation ailleurs que dans `C:\xampp`, définir par exemple `XAMPP_PATH="D:/Outils/xampp"` dans `.env`. Pour gérer MySQL manuellement ou via un service Windows, définir `XAMPP_AUTO_START=false`. Sur macOS ou Linux, démarrer MySQL avant l’installation.

Utiliser `Ctrl+C` pour arrêter le serveur Laravel. MySQL reste actif. Pour l’arrêter également, utiliser **Stop** dans le panneau XAMPP.

### Ancienne installation SQLite

Un `.env` existant est conservé. Pour passer à MySQL, remplacer le bloc de connexion SQLite par les six lignes ci-dessus puis relancer `composer setup`. Les données de l’ancien fichier SQLite ne sont pas transférées automatiquement.

Pour continuer à utiliser SQLite, garder `DB_CONNECTION=sqlite` et retirer la ligne `DB_DATABASE` du fichier `.env` afin d’utiliser `database/database.sqlite`.

**Installation Roomly existante** — conserver le fichier `.env` et sa clé, faire une sauvegarde puis utiliser `composer install` et `php artisan migrate`. La migration initiale reconnaît les sept tables historiques de Roomly. Ne jamais utiliser `migrate:fresh`, `migrate:refresh` ou `db:wipe` sur une base contenant des données à conserver.

### Structure des données

| Tables | Rôle |
| --- | --- |
| `users` | Identité, e-mail unique, mot de passe haché, rôle propriétaire |
| `salles` | Capacité, équipements, description, disponibilité, tarif par quart d’heure |
| `reservations` | Client, salle, horaires, participants, décision, motif et tarif de facturation |
| `justificatifs`, `justificatifs_blocs` | Pièces d’identité privées par réservation et blocs du fichier |
| `photos_salles`, `photos_salles_blocs` | Photos des salles et blocs complémentaires |
| `notifications` | Alertes personnelles et date de lecture |

Laravel conserve aussi son historique dans `migrations`. Les sessions et le cache utilisent des fichiers, la file d’attente est synchrone.

## Fonctionnalités

### Espace client

- Inscription, connexion, limitation des tentatives et déconnexion.
- Catalogue des salles actives, photos, filtre par date, capacité et équipement, calendrier et plages libres.
- Sélection du mois, du jour et des heures par tranches de 15 minutes. Le serveur revérifie la capacité, les équipements et les chevauchements à l’envoi.
- Estimation du prix avant envoi. Une réservation démarre en attente. Une modification autorisée la remet en attente, une annulation libère le créneau.
- Numéro de carte et justificatif PDF, JPG ou PNG de 5 Mo maximum. Une demande suivante peut réutiliser la pièce du même compte. Le remplacement conserve les copies des réservations précédentes.
- Historique paginé dans **Mon compte**, détail des statuts et motif de refus. Après confirmation, téléchargement d’une facture PDF si le tarif est défini, sinon d’une confirmation PDF.
- Notifications privées lors de la désactivation d’une salle. L’espace client vérifie les nouveautés toutes les 30 secondes lorsqu’il est visible. Une alerte non lue reste visible jusqu’au clic sur **Marquer comme lue**.

### Espace propriétaire

- Accès protégé par les middlewares `auth` et `owner`. Création, modification, tarification et activation des salles. Ajout et remplacement des photos.
- Recherche et filtrage des demandes par texte, date et statut. Consultation des justificatifs réservée au propriétaire.
- Confirmation ou refus avec motif. Le tarif d’une facture déjà émise est conservé. Les statistiques couvrent les demandes, les confirmations et les revenus calculés par salle.
- Avertissement avant désactivation depuis la liste ou le formulaire. Les demandes futures en attente et les réservations futures confirmées sont comptées. Si le planning change, il faut reconfirmer.
- Une seule notification par client regroupe les créneaux concernés. La désactivation conserve les réservations et bloque les nouvelles demandes. Les réservations passées, refusées ou annulées sont exclues.

Les alertes de désactivation sont internes à Roomly. Pour les décisions d’acceptation ou de refus, l’envoi d’e-mails est désactivé en mode local `MAIL_MAILER=log`. Configurer un transport SMTP dans le fichier local `.env` pour activer ces e-mails.

## Vérifications

```sh
composer check-platform-reqs
php artisan route:list
php artisan test
php artisan test --filter=NotificationSalleTest
php artisan test --filter=ParcoursTest
```

Les tests créent des bases SQLite en mémoire. Ils vérifient notamment l’installation, les droits, les formulaires, le calendrier, les conflits, les fichiers, les PDF et les alertes.

Pour un essai manuel, créer une demande future avec des données fictives, la confirmer côté propriétaire et télécharger le PDF côté client. Désactiver ensuite la salle et vérifier que le client voit la notification sans perdre sa réservation.

### Dépannage

- **PowerShell ne trouve pas PHP** — ajouter temporairement XAMPP au chemin avec `$env:Path = "C:\xampp\php;$env:Path"`, puis vérifier `php -v` et `php --ini`.
- **Pilote SQL manquant** — vérifier les extensions actives avec `php -m` et modifier le fichier indiqué par `php --ini`.
- **Connexion MySQL impossible** — vérifier `XAMPP_PATH` et `DB_PORT`. Si le démarrage automatique échoue, démarrer MySQL dans le panneau XAMPP. Si le serveur Laravel est déjà lancé, actualiser la page. Si la base manque, lancer `composer setup`.
- **Accès refusé** — vérifier les identifiants et les droits MySQL dans `.env`, puis relancer `composer setup`.
- **Police PDF introuvable** — lancer `composer fonts` depuis la racine avec un accès Internet.
- **Configuration obsolète** — lancer `php artisan config:clear` et `php artisan view:clear`.

## Organisation du code

Les routes sont dans `routes/web.php`, les commandes dans `routes/console.php`. Les contrôleurs, règles de validation et middlewares sont dans `app/Http`. Les modèles Eloquent sont dans `app/Models`. Les services de disponibilité, de traitement des fichiers et de statistiques sont dans `app/Services`. Les pages Blade sont dans `resources/views`, les styles et scripts dans `public/css` et `public/js`.

Pour un déploiement, servir uniquement le répertoire `public/`, désactiver `APP_DEBUG`, utiliser HTTPS et protéger la base et ses sauvegardes. Les justificatifs contiennent des informations sensibles. Utiliser exclusivement des documents fictifs pendant les essais.
