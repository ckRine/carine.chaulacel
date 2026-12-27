<?php

/**
 * Données du CV — toutes les informations sont centralisées ici.
 * Pour modifier le contenu du CV, éditer ce fichier uniquement.
 */

$cv_data = [

    // ─── Identité ────────────────────────────────────────────────────────────
    'nom'     => 'Carine Chaulacel',
    'metier'  => 'Développeuse Front-End experte XML & XSLT',
    'tagline' => "Conceptrice / Développeuse Front-End experte XML & XSLT, au service des exigences strictes de la Défense et de l'Aéronautique. Forte d'une double compétence en intégration de flux de données complexes et en développement d'interfaces utilisateur, je conçois des solutions sur-mesure pour des projets à haute valeur ajoutée.",

    // ─── Navigation hero ─────────────────────────────────────────────────────
    'nav' => ['Profil', 'Parcours', 'Skills', 'Contact'],

    // ─── Badges hero ─────────────────────────────────────────────────────────
    'badges' => [
        'HTML5 / CSS3 / SCSS',
        'JavaScript / React',
        'XML',
        'XSLT',
        'Agile · Scrum · Kanban',
    ],

    // ─── Contact ─────────────────────────────────────────────────────────────
    'contact' => [
        'email'       => 'c.chaulacel@gmail.com',
        'tel'         => '+33688394328',
        'tel_display' => '06 88 39 43 28',
        'linkedin'    => [
            'url'   => 'https://www.linkedin.com/in/carine-chaulacel-97403712/',
            'label' => 'carine-chaulacel-97403712',
        ],
        'mobilite'    => 'Île-de-France',
        'teletravail' => 'Télétravail ou présentiel',
    ],

    'experiences_complementaires' => [
        [
            'poste' => 'Employée libre-service — fruits et légumes / charcuterie à la coupe',
            'meta'  => 'De septembre 2005 à janvier 2026 · Intermarché, Boissise-la-Bertrand',
            'taches' => [
                ['texte' => 'Mise en rayon des fruits et légumes.'],
                ['texte' => 'Service à la charcuterie à la coupe.'],
            ],
        ],
        [
            'poste' => 'Employée polyvalente — rayons confiserie, gâteaux et boucherie',
            'meta'  => 'De septembre 1993 à mars 1994 · Intermarché, Nancy',
            'taches' => [
                ['texte' => 'Mise en rayon des confiseries et des gâteaux.'],
                ['texte' => 'Emballage et mise en rayon de la viande au rayon boucherie.'],
            ],
        ],
        [
            'poste' => 'Employée polyvalente — rayon fruits et légumes',
            'meta'  => 'De septembre à décembre 1992 · Supermarché Match, Nancy',
            'taches' => [
                ['texte' => 'Approvisionnement du rayon fruits et légumes et service aux clients.'],
            ],
        ],
    ],

    // ─── Expériences professionnelles ────────────────────────────────────────
    'experiences' => [
        [
            'poste' => "Ingénieure d'étude",
            'meta'  => "De septembre 2025 à juillet 2026 · TerX, Paris",
            'taches' => [
                ['texte' => 'Mission chez MOSS :'],
                ['texte' => "Transformer des fichiers textes en XML via XSLT pour le traitement de données au sein d'une application web dans le domaine de l'aéronautique militaire."],
                ['texte' => 'Optimiser les performances de traitement sur des fichiers volumineux (plusieurs milliers de lignes).'],
                ['texte' => 'Garantir le respect de grammaires complexes et de règles de création de fichiers.'],
            ],
        ],
        [
            'poste' => 'Développeuse Front-End',
            'meta'  => 'De décembre 2019 à janvier 2025 · YellowKorner, Paris',
            'taches' => [
                ['texte' => 'Développement et maintenance des fonctionnalités pour les sites <a href="https://www.YellowKorner.com" target="_blank">YellowKorner</a>, <a href="https://www.zeinberg.com" target="_blank">Zeinberg</a> et CRM interne avec HTML5, CSS3, SCSS, JavaScript, React, PHP, MySQL, Twig, Git.', 'raw' => true],
                ['texte' => 'Optimisation des performances web et du SEO.'],
                ['texte' => 'Gestion de tickets via Monday et collaboration CI/CD.'],
                ['texte' => 'Mise en page de mails et newsletters.'],
                ['texte' => "Création de landing pages pour des événements."],
                ['texte' => 'Création de sites responsives accessibles par QR code sur un téléphone mais aussi utilisables sur des téléviseurs en galerie.'],
            ],
        ],
        [
            'poste' => 'Intégratrice Front End - Scrum Master',
            'meta'  => 'De décembre 2009 à octobre 2019 · Groupe La Centrale, Paris',
            'taches' => [
                ['texte' => 'Maintenance et création de fonctionnalités sur les sites <a href="https://www.caradisiac.com/" target="_blank">Caradisiac</a>, <a href="https://forum-auto.caradisiac.com/" target="_blank">Forum Auto</a> et <a href="https://www.lacentrale.fr/" target="_blank">La Centrale</a> avec XML/XSLT, HTML5, CSS3, SCSS, JavaScript, PHP, MySQL, Twig.', 'raw' => true],
                ['texte' => "Implémentation, conception responsive et intégrations d'API REST."],
                ['texte' => 'Contribution au Back End.'],
                ['texte' => "Scrum Master pour deux équipes, promouvant les méthodologies agiles au sein de toute l'entreprise (Scrum, Kanban) via JIRA."],
                ['texte' => "Habillage complet temporaire du site Caradisiac en fonction des grands événements (Salons de l'automobile)."],
                ['texte' => "Mise en place de phases d'AB testing."],
                ['texte' => 'Création de mini sites pour des partenaires publicitaires.'],
            ],
        ],
        [
            'poste' => "Ingénieure d'étude",
            'meta'  => 'De juillet 2008 à septembre 2009 · STUDEC, Paris',
            'taches' => [
                ["texte" => "Création et modification de feuilles de style XSLT et de DTD pour une documentation web/print dans les domaines de la défense et de l'aéronautique."],
                ['texte' => 'Gestion de la compatibilité des navigateurs avec HTML et CSS.'],
            ],
        ],
        [
            'poste' => "Ingénieure d'étude",
            'meta'  => "D'août 2007 à juillet 2008 · COFRAMI, Toulouse",
            'taches' => [
                ['texte' => 'Gestion de la documentation SGML/XML (transformation via XSLT) des manuels Airbus.'],
                ['texte' => 'Rédaction et validation de plans de test.'],
            ],
        ],
        [
            'poste' => "Ingénieure d'étude",
            'meta'  => 'De février 2006 à février 2007 · Legitech, Luxembourg',
            'taches' => [
                ['texte' => 'Traitement XML et XSLT de textes législatifs.'],
            ],
        ],
        [
            'poste' => "Ingénieure d'étude",
            'meta'  => 'De juin 2004 à décembre 2005 · Imprimerie Centrale du Luxembourg, Luxembourg',
            'taches' => [
                ['texte' => 'Structuration XML (Formex) et mise en page XSLT des journaux officiels de la Commission Européenne.'],
            ],
        ],
        [
            'poste' => "Ingénieure d'étude",
            'meta'  => 'De janvier 2003 à décembre 2003 · INRS (Institut National de Recherche et de Sécurité), Nancy',
            'taches' => [
                ["texte" => "Mise en place du corpus et de la structure d'une base documentaire en ergonomie et sécurité."],
                ['texte' => 'Numérisation et indexation de documents.'],
                ["texte" => "Création d'un thésaurus."],
            ],
        ],
    ],

    // ─── Compétences groupées ─────────────────────────────────────────────────
    'competences_groupes' => [
        [
            'label'  => 'Front-End',
            'skills' => ['HTML5', 'CSS3', 'SCSS', 'JavaScript', 'React', 'jQuery', 'Bootstrap', 'Responsive Design'],
        ],
        [
            'label'  => 'Back-End & CMS',
            'skills' => ['PHP', 'MySQL', 'Twig', 'WordPress', 'SFCC', 'XML', 'XSLT'],
        ],
        [
            'label'  => 'Outils & Méthodologies',
            'skills' => ['Git', 'JIRA', 'Agile (Scrum, Kanban)', 'CI/CD', 'Monday'],
        ],
    ],

    // ─── Langues ─────────────────────────────────────────────────────────────
    'langues' => [
        ['langue' => 'Français', 'niveau' => 'Langue maternelle'],
        ['langue' => 'Anglais',  'niveau' => 'Niveau intermédiaire'],
    ],

    // ─── Centres d'intérêt ───────────────────────────────────────────────────
    'interets' => [
        ['texte' => 'Le metal (concerts, festivals ...)'],
        ['texte' => 'Les chats (en vrai et en vidéos)'],
        ['texte' => 'Les vidéos de chats qui écoutent du metal'],
        ['texte' => 'Parler de tout ça avec mes amis'],
    ],

    // ─── Formations ──────────────────────────────────────────────────────────
    'formations' => [
        [
            'diplome'       => 'Master Linguistique et informatique',
            'etablissement' => 'Université Nancy 2',
            'date'          => '2002',
            'lieu'          => 'Nancy',
            'detail'        => 'Traitement automatique des langues, création de corpus électroniques, création de scripts de traitement de corpus, traitement du signal.',
        ],
        [
            'diplome'       => 'Master Lexicographie et terminographie',
            'etablissement' => 'Université Lille 3',
            'date'          => '2001',
            'lieu'          => 'Lille',
            'detail'        => 'Étude et mise en place de dictionnaires, lexiques, terminologies et thésaurus. Recherche et classification de termes.',
        ],
    ],

    // ─── Lettre de motivation ────────────────────────────────────────────────
    'motivation' => [
        'Madame, Monsieur,',
        "En poste depuis quelques années chez YellowKorner, je suis actuellement à la recherche de nouveaux défis. C'est ainsi que je vous fais part de ma volonté de rejoindre vos équipes.",
        "À la suite de mon cursus en traitement automatique du langage, je me suis dirigée vers la structuration et la transformation de documents avec les langages XSLT et XML. J'ai découvert l'univers du web et ses langages avec la société Groupe La Centrale. J'y ai appris le métier de l'intégration, au sein d'équipes agiles (dont j'ai été scrum master), dans les domaines de l'éditorial et des petites annonces. J'ai renforcé cette expérience chez YellowKorner (pour les sites YellowKorner et Zeinberg, ainsi que pour le CMS maison), découvrant en même temps l'univers du retail.",
        "Lors de mes différentes missions, j'ai acquis des compétences en HTML, CSS/SCSS, JavaScript, React mais aussi en PHP, et MySQL.",
        "Ayant évolué dans des milieux variés, j'ai autant dû travailler avec des designers et des maquettes Photoshop au pixel près, qu'avec des demandes parfois proches de « on veut un truc comme sur ce site ». Cela confère une assez bonne capacité d'adaptation. Mon expérience en agilité a consisté à être scrum master de différentes équipes et à accompagner le déploiement de l'agilité dans l'entreprise (Mise en place d'outils, de guildes, organisation de foires agiles).",
        "J'aimerais maintenant, tout en continuant à m'appuyer sur mon expérience et mes compétences en intégration, avoir la possibilité de continuer à évoluer dans le développement et/ou mettre à disposition mon expérience de scrum master et du milieu de l'agilité.",
        "Persuadée qu'une lettre ne peut révéler totalement mes compétences ainsi que ma personnalité, je me tiens à votre disposition lors d'un entretien.",
        "Dans cette attente, je vous prie de recevoir, Madame, Monsieur, l'expression de mes salutations distinguées.",
    ],
];
