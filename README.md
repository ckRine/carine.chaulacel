# carine.chaulacel

## Deuxième page CV

La page `/cv2/` présente une seconde version du CV dans un template distinct (`templates/cv2.twig`), sans lien depuis la page principale. Elle est initialisée avec les mêmes données que la page principale, puis chaque CV est configurable indépendamment. Par défaut, la section « Expériences dans la grande distribution » précède le parcours et figure aussi dans le PDF. L'ancienne URL `/cv-copy/` redirige vers `/cv2/`.

## Génération du CV PDF

Le bouton de téléchargement génère le CV via `pdf.php` et le modèle `templates/cv_pdf.twig`. La mise en page PDF reprend les colonnes, les couleurs, les titres, l'ordre et les réglages de visibilité configurés pour chaque CV. Une version ATS est également incluse dans le PDF.

## Backoffice de gestion des CV

Le backoffice n'est pas lié depuis les pages publiques. Son URL est `/backoffice/` et son accès est protégé par le mot de passe défini côté serveur dans la variable d'environnement `CV_ADMIN_PASSWORD`. Cette variable doit contenir au moins 16 caractères ; ne stocke pas le mot de passe dans le dépôt.

Les CV et leurs réglages sont enregistrés dans `common/storage/cvs.json`, créé lors de la première modification. Le serveur web doit pouvoir écrire dans `common/storage/`. Pour utiliser un emplacement privé hors du dossier public, définis `CV_STORAGE_PATH` avec le chemin absolu du fichier JSON. L'accès HTTP direct au dossier de stockage est bloqué par `.htaccess`.

La page d'accueil du backoffice compare les contenus de tous les CV : les champs identiques sont regroupés et les variantes indiquent les CV concernés. Chaque champ peut être modifié pour tous les CV ou une sélection, sans écraser les autres champs. Les contenus structurés (coordonnées, expériences, compétences, formations et listes) se modifient au format JSON. Dans l'éditeur d'un CV, il est aussi possible d'ajouter une expérience professionnelle ou complémentaire, un groupe de compétences, une formation, une langue, un centre d'intérêt, un badge, un élément de navigation ou un paragraphe de motivation. Ces ajouts concernent uniquement le CV ouvert. Le backoffice permet également de créer des CV à partir d'un modèle, de modifier les couleurs, les titres, l'ordre, la colonne et la visibilité web/PDF des sections. Pour chaque expérience et chaque CV, il est possible de choisir si elle est affichée et d'utiliser soit un résumé court personnalisé, soit la liste complète des tâches ; ces réglages s'appliquent à la page web et au PDF. Les CV créés sont disponibles sur `/cv/{identifiant}/` et leur PDF sur le lien de téléchargement de la page.
