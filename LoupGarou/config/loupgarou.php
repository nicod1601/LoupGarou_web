<?php

/*
 * Rôles disponibles dans une partie.
 * `team` : 'loups' ou 'village' (sert aux règles de victoire plus tard).
 */
return [
    'min_players' => 4,
    'max_players' => 30,

    'roles' => [
        'loup_garou' => [
            'label' => 'Loup-garou',
            'team' => 'loups',
            'icon' => '🐺',
            'description' => 'Dévore un villageois chaque nuit avec ses complices.',
            'default' => 1,
        ],
        'villageois' => [
            'label' => 'Villageois',
            'team' => 'village',
            'icon' => '🧑‍🌾',
            'description' => 'Aucun pouvoir, mais son vote compte.',
            'default' => 2,
        ],
        'voyante' => [
            'label' => 'Voyante',
            'team' => 'village',
            'icon' => '🔮',
            'description' => 'Découvre le rôle d\'un joueur chaque nuit.',
            'default' => 0,
        ],
        'sorciere' => [
            'label' => 'Sorcière',
            'team' => 'village',
            'icon' => '🧪',
            'description' => 'Possède une potion de vie et une potion de mort.',
            'default' => 0,
        ],
        'chasseur' => [
            'label' => 'Chasseur',
            'team' => 'village',
            'icon' => '🏹',
            'description' => 'À sa mort, il emporte un joueur avec lui.',
            'default' => 0,
        ],
        'cupidon' => [
            'label' => 'Cupidon',
            'team' => 'village',
            'icon' => '💘',
            'description' => 'Lie deux joueurs par l\'amour dès la première nuit.',
            'default' => 0,
        ],
        'petite_fille' => [
            'label' => 'Petite fille',
            'team' => 'village',
            'icon' => '👧',
            'description' => 'Peut espionner les loups-garous pendant la nuit.',
            'default' => 0,
        ],
    ],
];
