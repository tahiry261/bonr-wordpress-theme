# B ON R : thème WordPress

Thème du site B ON R, reconstruction du design V9 validé par le client.
Dépôt public, aucune donnée confidentielle : pas de clé API, pas de mot de passe,
pas d'URL de préproduction en dur.

## Comment fonctionnent les mises à jour

Le thème contient `bonr/inc/updater.php`. Toutes les 6 heures, WordPress lit
`update.json` à la racine de ce dépôt, compare le numéro de version à celui de
`bonr/style.css`, et affiche « Mise à jour disponible » dans **Apparence → Thèmes**.
Un clic suffit, plus aucun ZIP à téléverser à la main.

Le fichier `bonr.zip` du dépôt est le paquet d'installation. Il contient un dossier
racine `bonr/`, comme attendu par WordPress.

### Installation initiale

Téléverser `bonr.zip` une dernière fois depuis Apparence → Thèmes → Ajouter un thème.
La version 1.4.0 embarque l'updater. Toutes les versions suivantes arrivent par WordPress.

### Publier une nouvelle version

1. Modifier les fichiers dans `bonr/`.
2. Incrémenter `Version:` dans `bonr/style.css` et `BONR_VERSION` dans `bonr/functions.php`.
3. Lancer `python tools/publish.py` : reconstruit `bonr.zip` et met `update.json` à jour.
4. `git add .` puis `git commit -m "v1.5.0"` puis `git push`.

WordPress proposera la mise à jour dans les 6 heures, ou immédiatement depuis
Tableau de bord → Mises à jour → « Vérifier les mises à jour ».

## Contenu

| Dossier | Rôle |
|---|---|
| `bonr/` | Sources du thème (PHP, CSS, JS, images) |
| `bonr.zip` | Paquet d'installation WordPress |
| `update.json` | Manifeste de version lu par le thème |
| `tools/publish.py` | Reconstruction du paquet et du manifeste |
| `.github/workflows/check.yml` | Vérification automatique à chaque push |

## Fonctions du thème

- Colonne latérale éditable en widgets (Apparence → Widgets) et motifs Gutenberg.
- Catalogue WooCommerce lié aux pages magazine : grilles dynamiques, bouton
  « Acheter le numéro numérique » vers le dernier numéro, archives filtrées par magazine.
- Déchargement conditionnel des ressources WooCommerce sur les pages éditoriales.
- Images WebP sans perte, lazy-loading et priorité sur l'image LCP.
- Numéro de version visible dans la barre d'administration.

## Compatibilité

WordPress 6.0 ou plus, PHP 8.0 ou plus, WooCommerce pour le catalogue.
