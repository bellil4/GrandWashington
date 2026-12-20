# 🏛️ Grand Washington Hotel & Spa — Réservation hôtelière (Symfony 7.4)

Projet du module **Développement d'applications sécurisées** — thème **Hôtel** (équipe de 3).

**Université :** TEKUP — **Classe :** ING-4-SSIR-B — **Année universitaire :** 2026-2027

**Réalisé par :** Erij Yacoubi, Zeineb Mamia Chaibi et Mohamed Amine Bellil

📄 Rapport de projet : [PDF](docs/Rapport-Grand-Washington-Hotel.pdf) · [Word](docs/Rapport-Grand-Washington-Hotel.docx)

Application Symfony permettant aux clients de **rechercher, réserver et gérer des séjours** dans un hôtel 5★ à Hammamet, et aux administrateurs de **gérer tout le site** depuis un back-office avec statistiques.

---

## ✅ Couverture du cahier des charges

| Exigence | Implémentation |
|---|---|
| **Équipe de 3 → 4 entités min. + CRUD** (hors User) | **10 entités métier** (+ `User`) ; CRUD des chambres, catégories, équipements, services, activités, catégories d’activités et séances |
| Admin — gérer les produits/services **(upload obligatoire)** | Chambres (photo obligatoire), Services/Spa et Activités (images) — upload sécurisé |
| Admin — gérer les réservations | Chambres : liste filtrable, création/édition, statuts et export CSV ; activités : recherche, capacité par séance et statuts |
| Admin — gérer les clients | Recherche, fiche client, création/édition, suspension de compte, suppression |
| Admin — statistiques | KPI (CA, occupation, panier moyen…) + 5 graphiques Chart.js |
| Client — inscription / connexion / compte | Inscription, connexion (+ « se souvenir de moi »), profil, changement de mot de passe |
| Client — liste de ses réservations | Historique filtrable par statut, détail et annulation pour les séjours et activités |
| Client — recherche multicritère | Chambres : dates (**disponibilité réelle**), voyageurs, catégorie, budget, équipements, mot-clé, tri ; activités : nom, catégorie, prix, lieu et disponibilité |
| Client — panier | Panier de séjours en session → validation en réservations |
| Git obligatoire | Dépôt Git initialisé (voir « Travail en équipe ») |
| Recommandations : XSS / SQLi / CSRF, prod, responsive | Voir section Sécurité ; mode `prod` ; Bootstrap 5 responsive |

## 🗂️ Modèle de données

```
User 1──* Reservation *──1 Room *──1 Category
  │            │             │
  │            *             *──* Amenity
  │       HotelService       │
  └──1──* Review *──1────────┘

User 1──* ActiviteReservation *──1 ActiviteSession *──1 Activite *──1 ActiviteCategorie
```

- **Room** : nom, slug, description, prix/nuit, capacité, surface, literie, photo, en ligne, mise en avant
- **Reservation** : référence unique `GW-XXXXXXXX`, dates, voyageurs, services, total recalculé, statut (en attente / confirmée / terminée / annulée)
- **Review** : note 1–5 + commentaire, modéré par l'admin, réservé aux clients ayant séjourné
- **ActiviteCategorie** et **Activite** : catégories et activités administrables, descriptions, prix, durée, lieu, capacité et image
- **ActiviteSession** et **ActiviteReservation** : créneaux datés, capacité suivie atomiquement, client, participants, prix figé et statut

## 🔐 Sécurité (point clé du module)

| Menace | Protection |
|---|---|
| **XSS** | Échappement automatique Twig (aucun `|raw` sur des données utilisateur) ; **Content-Security-Policy** stricte en prod (aucun script inline : tout le JS est dans `public/js`) ; JSON des graphiques encodé avec `JSON_HEX_TAG` |
| **Injection SQL** | Doctrine ORM + QueryBuilder avec **paramètres liés** partout ; `LIKE` échappé (`%`, `_`) ; tri limité à une liste blanche (`SortParameterSubscriber`) |
| **CSRF** | Jeton sur tous les formulaires Symfony, le login, le logout, et chaque action POST (suppression, statut, panier, annulation…) |
| **IDOR** | `ReservationVoter` et `ActiviteReservationVoter` : un client ne voit / n'annule que **ses** réservations (403 sinon) |
| Contrôle d'accès | `access_control` sur `/admin` et `/mon-compte` + `#[IsGranted]` sur les contrôleurs |
| Brute-force | `login_throttling` : 5 tentatives / minute |
| Mots de passe | Hachage `auto` (bcrypt/argon2id), politique (8 car., maj., min., chiffre), jamais stockés en session |
| Upload | Contrainte `Image` (MIME réel, 3 Mo), extension déduite du contenu, nom aléatoire + slug (anti path-traversal) |
| Manipulation des prix et capacité | Prix recalculés côté serveur ; les places d’activités sont réservées dans une mise à jour atomique pour empêcher le dépassement de capacité |
| Comptes | Suspension par l'admin (`UserChecker`), rôle jamais choisi par l'utilisateur |
| En-têtes HTTP | `X-Frame-Options: DENY`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy` |
| Export CSV | Neutralisation de l'injection de formules Excel |

## 🚀 Installation

Prérequis : **PHP 8.2+** (extensions `pdo_sqlite`, `intl`, `gd`, `fileinfo`) et **Composer**.

```bash
composer install
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n      # données de démo + images
php -S 127.0.0.1:8000 -t public                # ou : symfony serve
```

Ouvrir http://127.0.0.1:8000

Pour mettre à jour une base existante, appliquer les migrations sans réinitialiser la base ni recharger les fixtures :

```bash
php bin/console doctrine:migrations:status
php bin/console doctrine:migrations:migrate
```

### Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@grandwashington.tn` | `Admin123!` |
| Client | `client@grandwashington.tn` | `Client123!` |

### Mode production (pour la démo)

Dans `.env.local` :

```
APP_ENV=prod
APP_DEBUG=0
```

puis `php bin/console cache:clear`. (Après chaque modification du code en prod, refaire `cache:clear`.)

> Les fixtures sont un outil de développement : en mode prod, les recharger avec
> `php bin/console doctrine:fixtures:load -n --env=dev`.

### MySQL (XAMPP / WAMP) au lieu de SQLite

Dans `.env.local` :

```
DATABASE_URL="mysql://root:@127.0.0.1:3306/grand_washington?serverVersion=8.0.32&charset=utf8mb4"
```

puis `php bin/console doctrine:database:create`, `doctrine:migrations:migrate` et `doctrine:fixtures:load`.

## 🧭 Parcours de démonstration conseillé

1. **Accueil** → recherche avec dates → liste filtrée par disponibilité
2. **Fiche chambre** → choisir des services → estimation du prix en direct → *Ajouter au panier*
3. **Panier** → se connecter (client) → *Confirmer la réservation*
4. **Mon compte** → réservation « En attente » → détail → annulation possible
5. **Admin** (`/admin`) → tableau de bord → passer la réservation en « Confirmée »
6. **Admin → Chambres** → créer une chambre avec photo (upload)
7. **Activités** (`/activites`) → consulter les séances, réserver puis voir la réservation dans Mon compte
8. **Admin → Activités** → gérer les catégories, activités et séances ; confirmer ou annuler une réservation d’activité
9. **Sécurité** : tenter `/mon-compte/reservations/<référence d'un autre client>` → **403** ; saisir `<script>alert(1)</script>` dans un avis → affiché comme texte

## 👥 Travail en équipe (Git)

Chaque membre committe avec **son propre compte Git** :

```bash
git config user.name "Prénom Nom"
git config user.email "email@exemple.com"
```

Répartition proposée pour la soutenance :

| Membre | Partie présentée |
|---|---|
| Erij Yacoubi | **Site client** : recherche, fiche chambre, panier, compte client, inscription/connexion, sécurité (CSRF, Voter, CSP) |
| Zeineb Mamia Chaibi | **Back-office hôtelier** : CRUD chambres, catégories, équipements et services, upload, réservations de chambres, clients, avis et statistiques |
| Mohamed Amine Bellil | **Module Activités** : CRUD catégories, activités et séances, upload d’images, réservations client, capacité et gestion des statuts |

## 📁 Structure

```
src/
  Controller/          Site client (Home, Room, Cart, Account, Security)
  Controller/Admin/    Back-office (Dashboard + CRUD)
  Entity/              11 entités Doctrine (dont User)
  Form/                Formulaires (+ Form/Admin)
  Repository/          Requêtes (QueryBuilder paramétré)
  Security/            UserChecker + ReservationVoter + ActiviteReservationVoter
  Service/             Cart (panier), FileUploader, StatsProvider, ActiviteBookingManager
  EventSubscriber/     En-têtes de sécurité, liste blanche de tri
templates/             Twig (site, admin, erreurs)
public/css, public/js  Styles et scripts (sans script inline)
```
