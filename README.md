# OCR CIN Reader to Diploma Writer 🎓

Application web (Laravel) qui automatise la génération de diplômes universitaires :
lecture automatique des **Cartes d'Identité Nationales (CIN)** par **OCR (Tesseract)**,
validation humaine des données extraites, puis génération du diplôme en **PDF**.

## Fonctionnalités

- **Authentification & rôles** : `admin` (gestion des utilisateurs et des modèles) et
  `secretaire` (téléversement des CIN, validation, génération).
- **Module OCR** : zone de glisser-déposer, prétraitement d'image (niveaux de gris /
  contraste via GD) et extraction de texte avec Tesseract
  (`thiagoalessio/tesseract_ocr`).
- **Validation / Mapping** : vue scindée en deux — la photo de la CIN à gauche, le
  formulaire pré-rempli par l'OCR à droite, modifiable avant enregistrement.
- **Génération de diplômes** : modèles HTML, conversion en PDF avec Dompdf
  (`barryvdh/laravel-dompdf`), aperçu, téléchargement et impression.
- **UI** : Tailwind CSS (Laravel Breeze).

## Stack technique

| Élément | Technologie |
|---|---|
| Backend | Laravel 10 (PHP ≥ 8.1) |
| Base de données | MySQL |
| OCR | Tesseract OCR (`thiagoalessio/tesseract_ocr`) |
| PDF | Dompdf (`barryvdh/laravel-dompdf`) |
| UI | Tailwind CSS + Laravel Breeze |

## Schéma de la base de données

- `users` — personnel administratif (`role` = `admin` | `secretaire`).
- `diploma_templates` — modèles de diplômes (niveau, filière, vue PDF, actif).
- `students` — informations extraites/validées des CIN + chemin de l'image + texte OCR brut.
- `diplomas` — historique des diplômes générés (lauréat, modèle, référence, mention,
  année, chemin du PDF).

## Prérequis

- PHP ≥ 8.1 avec les extensions `gd`, `mbstring`, `pdo_mysql`, `xml`, `zip`, `intl`, `bcmath`
- Composer
- MySQL
- Node.js + npm (build des assets Tailwind)
- **Tesseract OCR** installé sur la machine/serveur, ex. sous Debian/Ubuntu :
  ```bash
  sudo apt-get install -y tesseract-ocr tesseract-ocr-fra
  ```

## Installation

```bash
# 1. Cloner
git clone https://github.com/lahfamostafa/Stage.git
cd Stage

# 2. Dépendances
composer install
npm install

# 3. Configuration
cp .env.example .env
php artisan key:generate
# Renseigner DB_* et TESSERACT_LANG dans .env

# 4. Base de données (+ comptes et modèles de démo)
php artisan migrate --seed

# 5. Lien de stockage public (images CIN + PDF générés)
php artisan storage:link

# 6. Build des assets
npm run build      # ou: npm run dev

# 7. Lancer
php artisan serve
```

### Comptes de démonstration (via le seeder)

| Rôle | Email | Mot de passe |
|---|---|---|
| Administrateur | `admin@diploma.test` | `password` |
| Secrétaire | `secretaire@diploma.test` | `password` |

> Lors d'une inscription manuelle, le **premier** compte créé devient automatiquement
> administrateur ; les suivants sont des secrétaires.

## Parcours utilisateur

1. **Connexion** sur la plateforme.
2. **Nouveau diplôme** → téléverser la photo de la CIN (glisser-déposer).
3. **Analyse OCR** automatique (Tesseract) avec indicateur de chargement.
4. **Validation** : vérifier/corriger les champs extraits dans la vue scindée.
5. **Sélection** d'un modèle de diplôme (ex. Licence en Informatique).
6. **Génération & aperçu** du PDF.
7. **Téléchargement / impression** ; le fichier est sauvegardé dans le stockage Laravel.

## Qualité du code

```bash
./vendor/bin/pint        # formatage (Laravel Pint)
php artisan test         # tests
```
