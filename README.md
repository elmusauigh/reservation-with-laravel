# Roomly · Réservation de salles avec Laravel

Roomly permet aux clients de choisir une salle et un créneau, de déposer un justificatif et de suivre leur demande. Le propriétaire gère les salles, les disponibilités, les décisions et les revenus depuis un tableau de bord. L’interface est en français, les heures suivent le fuseau `Africa/Casablanca` et les prix sont en dirhams marocains (MAD).

## Démarrage rapide

Une invitation au dépôt privé est nécessaire pour le cloner. Installer Git, PHP 8.2 ou plus récent et Composer 2. Activer les extensions PHP habituelles de Laravel ainsi que `curl`, `fileinfo`, `mbstring`, `pdo_sqlite`, `sqlite3` et `zlib`. Pour MySQL, activer aussi `pdo_mysql`. Les tests utilisent SQLite même si l’application utilise MySQL.

```sh
git clone https://github.com/elmusauigh/reservation-with-laravel.git
cd reservation-with-laravel
composer setup
php artisan serve
```

Ouvrir [Roomly en local](http://127.0.0.1:8000/client). La racine du site redirige vers le catalogue.

La commande `composer setup` installe les dépendances de `composer.lock` et les polices de TCPDF, copie `.env.example` si nécessaire, crée la clé si elle est absente et prépare la base. Par défaut, les données sont dans `database/database.sqlite`. Quatre salles d’exemple sont ajoutées si le catalogue est vide. Une connexion Internet est nécessaire au premier lancement, notamment pour les polices. Le CSS et le JavaScript sont servis directement depuis `public/`.

### Créer les comptes

1. S’inscrire sur [la page d’inscription](http://127.0.0.1:8000/inscription). Chaque nouveau compte est client.
2. Pour attribuer le rôle de propriétaire, ouvrir un autre terminal à la racine du projet et remplacer l’adresse ci-dessous par celle du compte choisi.

```sh
php artisan roomly:owner proprietaire@example.com
```

3. Se reconnecter puis ouvrir [l’administration](http://127.0.0.1:8000/owner). Pour tester les deux rôles, inscrire un deuxième compte client et utiliser deux profils de navigateur.

Aucun compte, mot de passe partagé, justificatif réel ou fichier de base de données n’est livré.

## Variante MySQL ou MariaDB avec XAMPP

Démarrer MySQL dans XAMPP. Dans phpMyAdmin, préparer une base vide dédiée. Par exemple, pour un nouveau projet local

```sql
CREATE DATABASE roomly_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Avant le premier `composer setup`, copier `.env.example` dans `.env` si le fichier n’existe pas. Dans PowerShell

```powershell
if (!(Test-Path .env)) { Copy-Item .env.example .env }
```

Remplacer la configuration SQLite par les valeurs de votre serveur local. Adapter le nom d’utilisateur et le mot de passe.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=roomly_demo
DB_USERNAME=root
DB_PASSWORD=
```

Lancer `composer setup` puis `php artisan serve`. Si le fichier de configuration est déjà en cache, lancer `php artisan config:clear` avant la préparation de la base.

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
- **Police PDF introuvable** — lancer `composer fonts` depuis la racine avec un accès Internet.
- **Configuration obsolète** — lancer `php artisan config:clear` et `php artisan view:clear`.

## Organisation du code

Les routes sont dans `routes/web.php`, les commandes dans `routes/console.php`. Les contrôleurs, règles de validation et middlewares sont dans `app/Http`. Les modèles Eloquent sont dans `app/Models`. Les services de disponibilité, de traitement des fichiers et de statistiques sont dans `app/Services`. Les pages Blade sont dans `resources/views`, les styles et scripts dans `public/css` et `public/js`.

Pour un déploiement, servir uniquement le répertoire `public/`, désactiver `APP_DEBUG`, utiliser HTTPS et protéger la base et ses sauvegardes. Les justificatifs contiennent des informations sensibles. Utiliser exclusivement des documents fictifs pendant les essais.
