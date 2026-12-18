# Bungalows de Nosy Be : projet de départ

Projet de départ du TP Flight PHP. Les modifications à faire sont décrites dans `tp-etudiant.md`.

## Démarrage

```bash
composer install
php -S localhost:8000 -t public    # puis ouvrir http://localhost:8000
```

La base SQLite `data/bungalows.sqlite` est créée au premier appel, à partir de `schema.sql` et `seed.sql`.
Pour repartir de zéro : supprimer ce fichier.

## Contenu

| Fichier | Rôle |
|---|---|
| `public/index.php` | Point d'entrée HTTP minimal |
| `app/bootstrap.php` | Charge Composer, configure Flight et démarre l'application |
| `app/routes.php` | Déclaration des routes Flight |
| `src/Controllers/AccueilController.php` | Contrôleur de la page d'accueil, coordonne modèles et vue |
| `src/Controllers/CalculDevisController.php` | Contrôle les dates, la disponibilité et prépare le calcul du devis |
| `src/Models/BungalowModel.php` | Lecture des bungalows depuis SQLite |
| `src/Models/ReservationModel.php` | Lecture des réservations et vérification de disponibilité |
| `src/Models/TarificationModel.php` | Calcul de la remise de longue durée (R8) |
| `app/views/accueil.php` | Vue unique |
| `src/Base.php` | Connexion SQLite |
| `src/Dates.php` | Petits outils de dates |
| `schema.sql`, `seed.sql` | Tables et données de démonstration |
| `NOTES.md` | Notes du binôme, à compléter |
| `journal/modele-journal.md` | Modèle du journal de bord individuel : à copier en `journal/journal-ETU<numéro>.md` |
| `journal/modele-journal-ia.md` | Modèle du journal d'usage de l'IA individuel : à copier en `journal/journal-ia-ETU<numéro>.md` |

Le parcours d'une requête est : `public/index.php` → `app/bootstrap.php` → `app/routes.php` → contrôleur → modèles → vue. Les modèles portent l'accès aux données, le contrôleur prépare les données de page, et la vue les affiche. Les routes `GET /` et `POST /devis` sont en place ; `POST /reserver` et `POST /annuler/@id` restent à ajouter selon les consignes du TP.

## Dépôt public

Le projet est hébergé sur un dépôt public (GitHub ou GitLab.com), un par binôme. Le dossier `journal/` y est envoyé avec le code, un journal par personne : poussez après chaque commit (`git push`), étiquettes comprises (`git push --tags`). La marche à suivre est dans `tp-etudiant.md`, section 1.3.
