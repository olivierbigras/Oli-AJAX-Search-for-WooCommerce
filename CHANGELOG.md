# Changelog

## 0.2.4

- Clavier : quand le focus est sur un résultat ou sur le lien « Voir tous les produits » du pied fixe, Échap ferme le panneau comme depuis le champ (`hidden`, pied masqué, `aria-expanded=false`, `aria-activedescendant` retiré), remet le focus sur le champ, fait `preventDefault` et garde le texte. Le retour du focus dans le champ ne rouvre pas le panneau.
- Sous `minChars` (3 par défaut) : dès l’événement `input`, la liste est fermée ou vidée et la requête en cours est annulée, pour que les anciens résultats ne restent pas affichés. Revenir dans le champ avec une valeur sous `minChars` ne rouvre pas les anciens résultats. Le cas `showRecent` avec champ vide reste inchangé.
- Indicateur de chargement : la petite roue disparaît quand la requête est annulée, quand on descend sous `minChars`, quand le panneau se ferme et en cas d’erreur.
- Paquet ZIP : aucun fichier `.md` n’est inclus (`CHANGELOG.md`, `README.md` et les autres). `readme.txt` reste dans le ZIP. Le CI échoue si un `.md` ou un `.txt` interne autre que `readme.txt` s’y trouve.

## 0.2.3

- M28 : l’URL jolie des suggestions pointe vers `/oli-as/suggest/` (barre oblique finale) pour éviter une redirection 301. Chaque saisie reçoit un numéro croissant; les anciennes suggestions sont remplacées tout de suite par « Recherche en cours… » / « Searching… » dans une région `aria-live`; la requête précédente est annulée; une réponse n’est peinte que si elle correspond à la dernière saisie; Entrée n’ouvre plus un ancien résultat. Le debounce réseau est conservé.
- M28 : hors cache, les produits et images des suggestions sont préchargés, et le dictionnaire est interrogé avec le préfixe de terme en premier. La requête de pertinence reste la même, pour ne pas changer les résultats. Objectif : moins d’une seconde.
- M27 : les titres et extraits des suggestions décodent les entités HTML (`&#8211;`, `&#8221;`, `&#8243;`) après `wp_strip_all_tags`. Le JS continue d’échapper le texte avant de l’insérer. Le cache des suggestions est invalidé à l’activation et au changement de version.
- M29 : le lien « Voir tous les produits » / « See all products » sort de la liste défilante et va dans un pied fixe sous `.oli-as-suggestions`.
- WPML : avant la limite SQL, un groupe de traductions (`trid`, `post_product`) ne garde que la traduction publiée dans la langue demandée, sinon le plus petit ID. Un filet PHP dédoublonne aussi les réponses en cache. Sans WPML, aucun changement. L’index n’est pas modifié.
- Sécurité : la clé de cache utilise la langue résolue par `from_request()` et hache `q` et `lang` séparément. `highlight()` surligne le texte brut, puis échappe chaque morceau. Les requêtes publiques sont plafonnées à 100 caractères et 8 mots. La détection de `icl_translations` et le regroupement WPML sont mémorisés (mémoire + transient 12 h), invalidés à l’activation et au changement de version.

## 0.2.2

- Exclude development files from the distributable ZIP via `.distignore` and `.gitattributes` `export-ignore`.

## 0.2.1

- Escape widget wrappers, admin class names, and shortcode HTML with `wp_kses_post` / `esc_attr`.
- Extract the Menus-screen inline script to `assets/js/admin-nav-menu.js` and enqueue it with `wp_localize_script`.
- Add `readme.txt` **External services** (no default remote calls; custom preloader URL is opt-in).
- Upgrade migrates remapped options onto the current `oli_as_` keys and deletes the old keys.

## 0.2.0

- Settings tabs now match the original premium order: Starting, Search bar, Autocomplete, Search config, Analytics, Indexer, Troubleshooting.
- Field labels, help text, and grouping follow that reference (Oli-branded style names: Oval, Oval compact, Rectangle).
- Four layouts: search bar, icon, icon on mobile, icon on desktop.
- Public search endpoints are rate-limited by hashed IP. Private, draft, catalog-only, and password-protected products stay out of suggestions.
- Frontend CSS/JS load only when a form is rendered or theme replacement is enabled.
- Query cache, CSV analytics export, scheduler interval + start time, sale/featured badges, Elementor widget, navigation block, qTranslate-XT.
- Complete Canadian French (`fr_CA`) translations: `.po`, `.mo`, and `.l10n.php`.
- CI: PHP 7.4–8.4, PHPCS, PHPUnit, Plugin Check (slug `oli-ajax-search`, 0 errors), ZIP artifact with MD5.

## 0.1.1

- TranslatePress language slugs, HTML descriptions, and results-page query protection.
- Fuzzy levels, GTIN search, brands group, include/exclude IDs, daily rebuild.
- Frontend highlight, darkened backdrop, preloader, mobile breakpoint, max width.

## 0.1.0

- First independent GPL release: custom index, shortcode, widget, block, menu, theme replace, local analytics.
