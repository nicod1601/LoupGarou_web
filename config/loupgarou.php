<?php

/*
 * Rôles disponibles dans une partie (inspirés des « Loups-garous de Thiercelieux »).
 *
 * team : 'loups' | 'village' | 'solo'
 * max  : nombre maximum de cartes de ce rôle dans une partie (null = illimité)
 * step : le nombre de cartes doit être un multiple de cette valeur (ex. 3 frères)
 */
return [
    'min_players' => 4,
    'max_players' => 30,

    // Durées proposées au maître du jeu pour le minuteur du débat et du vote (en secondes).
    'timers' => [60, 120, 180, 300],

    /*
     * Maître du jeu automatique : durées en secondes.
     * fake_step : durée tirée au hasard pour une étape de nuit où personne ne peut agir (rôle mort,
     * pouvoir perdu…) ; une étape jouée ne se termine pas avant non plus. Ainsi la longueur de la
     * nuit ne trahit pas quels rôles sont encore en jeu.
     */
    'auto' => [
        'intro' => 20,          // lire sa carte avant la première nuit
        'step_timeout' => 45,   // temps maximum pour jouer son rôle la nuit
        'fake_step' => [8, 20],
        'debate' => 180,
        'election' => 45,       // se présenter à la mairie (jour 2)
        'mayor_vote' => 60,     // élire le maire parmi les candidats
        'vote' => 60,
        'vote_grace' => 5,      // délai après le dernier vote avant la clôture
        'hunter' => 30,
        'duel' => 20,           // une manche de pierre-feuille-ciseaux en cas d'égalité au vote
        'dusk' => 10,           // le temps de lire le résultat du vote avant la nuit
    ],

    'teams' => [
        'loups' => 'Camp des loups-garous',
        'village' => 'Camp du village',
        'solo' => 'Solitaires',
    ],

    // Tchat de la partie : un salon par groupe de joueurs qui se connaissent (voir App\Services\GameChat).
    'chat' => [
        'max_length' => 300,
        'channels' => [
            'village' => ['label' => 'Village', 'icon' => 'users'],
            'loups' => ['label' => 'Loups', 'icon' => 'paw'],
            'soeurs' => ['label' => 'Sœurs', 'icon' => 'users'],
            'freres' => ['label' => 'Frères', 'icon' => 'users'],
            'amoureux' => ['label' => 'Amoureux', 'icon' => 'heart'],
        ],
    ],

    'roles' => [
        'loup_garou' => [
            'label' => 'Loup-garou',
            'team' => 'loups',
            'image' => 'images/roles/loup_garou.svg',
            'description' => 'Dévore un villageois chaque nuit avec les autres loups.',
            'default' => 1,
            'max' => null,
            'step' => 1,
        ],
        'grand_mechant_loup' => [
            'label' => 'Grand méchant loup',
            'team' => 'loups',
            'image' => 'images/roles/grand_mechant_loup.svg',
            'description' => 'Tant qu\'aucun loup n\'est mort, dévore une 2e victime chaque nuit.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'infect_pere_des_loups' => [
            'label' => 'Infect père des loups',
            'team' => 'loups',
            'image' => 'images/roles/infect_pere_des_loups.svg',
            'description' => 'Une fois par partie, transforme la victime des loups en loup-garou.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'loup_blanc' => [
            'label' => 'Loup blanc',
            'team' => 'loups',
            'image' => 'images/roles/loup_blanc.svg',
            'description' => 'Loup qui, une nuit sur deux, peut dévorer un autre loup. Gagne seul.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'villageois' => [
            'label' => 'Villageois',
            'team' => 'village',
            'image' => 'images/roles/villageois.svg',
            'description' => 'Aucun pouvoir, mais son vote compte.',
            'default' => 2,
            'max' => null,
            'step' => 1,
        ],
        'voyante' => [
            'label' => 'Voyante',
            'team' => 'village',
            'image' => 'images/roles/voyante.svg',
            'description' => 'Découvre le rôle d\'un joueur chaque nuit.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'sorciere' => [
            'label' => 'Sorcière',
            'team' => 'village',
            'image' => 'images/roles/sorciere.svg',
            'description' => 'Possède une potion de vie et une potion de mort, à usage unique.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'chasseur' => [
            'label' => 'Chasseur',
            'team' => 'village',
            'image' => 'images/roles/chasseur.svg',
            'description' => 'À sa mort, il emporte immédiatement un joueur avec lui.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'cupidon' => [
            'label' => 'Cupidon',
            'team' => 'village',
            'image' => 'images/roles/cupidon.svg',
            'description' => 'Lie deux joueurs par l\'amour dès la première nuit.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'petite_fille' => [
            'label' => 'Petite fille',
            'team' => 'village',
            'image' => 'images/roles/petite_fille.svg',
            'description' => 'Peut espionner les loups-garous pendant la nuit.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'salvateur' => [
            'label' => 'Salvateur',
            'team' => 'village',
            'image' => 'images/roles/salvateur.svg',
            'description' => 'Protège un joueur chaque nuit, jamais le même deux nuits de suite.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'ancien' => [
            'label' => 'Ancien',
            'team' => 'village',
            'image' => 'images/roles/ancien.svg',
            'description' => 'Survit à la première attaque des loups. Sa mort fait perdre leurs pouvoirs aux villageois.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'bouc_emissaire' => [
            'label' => 'Bouc émissaire',
            'team' => 'village',
            'image' => 'images/roles/bouc_emissaire.svg',
            'description' => 'En cas d\'égalité au vote du village, c\'est lui qui est éliminé.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'idiot_du_village' => [
            'label' => 'Idiot du village',
            'team' => 'village',
            'image' => 'images/roles/idiot_du_village.svg',
            'description' => 'S\'il est désigné par le vote, il survit mais perd son droit de vote.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'corbeau' => [
            'label' => 'Corbeau',
            'team' => 'village',
            'image' => 'images/roles/corbeau.svg',
            'description' => 'Désigne un joueur suspect qui reçoit 2 voix supplémentaires.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'montreur_d_ours' => [
            'label' => 'Montreur d\'ours',
            'team' => 'village',
            'image' => 'images/roles/montreur_d_ours.svg',
            'description' => 'Son ours grogne chaque matin si un de ses voisins est un loup.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'renard' => [
            'label' => 'Renard',
            'team' => 'village',
            'image' => 'images/roles/renard.svg',
            'description' => 'Choisit 3 joueurs : y a-t-il au moins un loup parmi eux ? Sinon, il perd son pouvoir.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'servante_devouee' => [
            'label' => 'Servante dévouée',
            'team' => 'village',
            'image' => 'images/roles/servante_devouee.svg',
            'description' => 'Peut prendre le rôle d\'un joueur éliminé avant sa révélation.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'juge_begue' => [
            'label' => 'Juge bègue',
            'team' => 'village',
            'image' => 'images/roles/juge_begue.svg',
            'description' => 'Une fois par partie, peut déclencher un second vote immédiat.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'chevalier_epee_rouillee' => [
            'label' => 'Chevalier à l\'épée rouillée',
            'team' => 'village',
            'image' => 'images/roles/chevalier_epee_rouillee.svg',
            'description' => 'Tué par les loups, il blesse mortellement le loup à sa gauche.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'comedien' => [
            'label' => 'Comédien',
            'team' => 'village',
            'image' => 'images/roles/comedien.svg',
            'description' => 'Trois cartes de rôle sont posées. Chaque nuit, il peut en jouer une, qui est ensuite défaussée.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'enfant_sauvage' => [
            'label' => 'Enfant sauvage',
            'team' => 'village',
            'image' => 'images/roles/enfant_sauvage.svg',
            'description' => 'Choisit un modèle ; si celui-ci meurt, il devient loup-garou.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'chien_loup' => [
            'label' => 'Chien-loup',
            'team' => 'village',
            'image' => 'images/roles/chien_loup.svg',
            'description' => 'Choisit lui-même s\'il rejoint le village ou les loups.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'freres' => [
            'label' => 'Frères',
            'team' => 'village',
            'image' => 'images/roles/freres.svg',
            'description' => 'Trois frères qui se reconnaissent dès la première nuit.',
            'default' => 0,
            'max' => 3,
            'step' => 3,
        ],
        'soeurs' => [
            'label' => 'Sœurs',
            'team' => 'village',
            'image' => 'images/roles/soeurs.svg',
            'description' => 'Deux sœurs qui se reconnaissent dès la première nuit.',
            'default' => 0,
            'max' => 2,
            'step' => 2,
        ],
        'joueur_de_flute' => [
            'label' => 'Joueur de flûte',
            'team' => 'solo',
            'image' => 'images/roles/joueur_de_flute.svg',
            'description' => 'Envoûte deux joueurs par nuit. Gagne seul quand tous les vivants sont envoûtés.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'ange' => [
            'label' => 'Ange',
            'team' => 'solo',
            'image' => 'images/roles/ange.svg',
            'description' => 'Gagne seul s\'il est éliminé dès le premier vote ou la première nuit.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
        'bouffon' => [
            'label' => 'Bouffon',
            'team' => 'solo',
            'image' => 'images/roles/bouffon.svg',
            'description' => 'Gagne seul s\'il se fait éliminer par le vote du village.',
            'default' => 0,
            'max' => 1,
            'step' => 1,
        ],
    ],

    /*
     * Rôles sans action dans le site : le maître du jeu les gère à la voix
     * (et peut éliminer / ressusciter un joueur à la main si besoin).
     */
    /*
     * Mode Table : étapes de la nuit qui se font au toucher. Le maître du jeu touche les joueurs concernés
     * (rien ne s'affiche ni ne vibre sur leur téléphone).
     */
    'touch_steps' => ['amoureux'],

    // Rôles qui peuvent faire partie des trois cartes du comédien (pouvoirs de nuit du village).
    'comedian_cards' => ['voyante', 'salvateur', 'renard', 'sorciere', 'corbeau'],

    'manual_roles' => [
        'petite_fille', 'servante_devouee', 'juge_begue', 'chevalier_epee_rouillee',
    ],

    /*
     * Les étapes de la nuit, dans l'ordre où le maître du jeu réveille les rôles.
     *
     * actors : clé d'un rôle, ou 'wolves' (tous les loups vivants) / 'lovers' (les amoureux)
     * when   : 'first' (nuit 1 seulement), 'even' (nuits paires) ou 'any'
     * kind   : pick_one | pick_two | pick_three | wolves | camp | infect | witch | role_card | info
     * power  : pouvoir du village, perdu à la mort de l'ancien lynché
     * optional : le joueur peut choisir de ne rien faire (bouton « Ne rien faire »)
     */
    'night_steps' => [
        'enfant_sauvage' => [
            'actors' => 'enfant_sauvage', 'when' => 'first', 'kind' => 'pick_one',
            'name' => 'Enfant sauvage',
            'title' => 'Choisis ton modèle',
            'help' => 'Si ton modèle meurt, tu deviens loup-garou.',
            'wake' => "L'enfant sauvage se réveille et désigne son modèle.",
            'sleep' => "L'enfant sauvage se rendort.",
        ],
        'chien_loup' => [
            'actors' => 'chien_loup', 'when' => 'first', 'kind' => 'camp',
            'name' => 'Chien-loup',
            'title' => 'Choisis ton camp',
            'help' => 'Ce choix est définitif.',
            'wake' => 'Le chien-loup se réveille et choisit : village ou loups-garous.',
            'sleep' => 'Le chien-loup se rendort.',
        ],
        'cupidon' => [
            'actors' => 'cupidon', 'when' => 'first', 'kind' => 'pick_two',
            'name' => 'Cupidon',
            'title' => 'Choisis les deux amoureux',
            'help' => 'Si l\'un meurt, l\'autre meurt de chagrin. Tu peux te désigner.',
            'wake' => 'Cupidon se réveille et désigne deux joueurs qui tomberont amoureux.',
            'sleep' => 'Cupidon se rendort.',
        ],
        'amoureux' => [
            'actors' => 'lovers', 'when' => 'first', 'kind' => 'info', 'requires' => 'cupidon',
            'name' => 'Les amoureux',
            'title' => 'Tu es amoureux',
            'help' => 'Votre couple passe avant votre camp : restez les deux derniers en vie pour gagner. Vous ne pouvez rien faire l\'un contre l\'autre.',
            'wake' => 'Les deux amoureux se réveillent et se reconnaissent en silence.',
            'sleep' => 'Les amoureux se rendorment.',
        ],
        'freres' => [
            'actors' => 'freres', 'when' => 'first', 'kind' => 'info',
            'name' => 'Les frères',
            'title' => 'Tes frères',
            'help' => 'Vous vous reconnaissez entre vous.',
            'wake' => 'Les trois frères se réveillent et se reconnaissent.',
            'sleep' => 'Les frères se rendorment.',
        ],
        'soeurs' => [
            'actors' => 'soeurs', 'when' => 'first', 'kind' => 'info',
            'name' => 'Les sœurs',
            'title' => 'Tes sœurs',
            'help' => 'Vous vous reconnaissez entre vous.',
            'wake' => 'Les deux sœurs se réveillent et se reconnaissent.',
            'sleep' => 'Les sœurs se rendorment.',
        ],
        'comedien' => [
            'actors' => 'comedien', 'when' => 'any', 'kind' => 'role_card', 'power' => true, 'optional' => true,
            'name' => 'Comédien',
            'title' => 'Quel rôle joues-tu cette nuit ?',
            'help' => 'La carte choisie est utilisée cette nuit, à son tour, puis défaussée.',
            'wake' => 'Le comédien se réveille et désigne la carte qu\'il va jouer cette nuit.',
            'sleep' => 'Le comédien se rendort.',
        ],
        'salvateur' => [
            'actors' => 'salvateur', 'when' => 'any', 'kind' => 'pick_one', 'power' => true,
            'name' => 'Salvateur',
            'title' => 'Qui protèges-tu cette nuit ?',
            'help' => 'Pas la même personne que la nuit dernière. Tu peux te protéger.',
            'wake' => 'Le salvateur se réveille et désigne le joueur qu\'il protège.',
            'sleep' => 'Le salvateur se rendort.',
        ],
        'voyante' => [
            'actors' => 'voyante', 'when' => 'any', 'kind' => 'pick_one', 'power' => true,
            'name' => 'Voyante',
            'title' => 'Dont tu veux connaître le rôle',
            'help' => 'Tu découvres son rôle immédiatement.',
            'wake' => 'La voyante se réveille et désigne un joueur dont elle veut connaître le rôle.',
            'sleep' => 'La voyante se rendort.',
        ],
        'renard' => [
            'actors' => 'renard', 'when' => 'any', 'kind' => 'pick_three', 'power' => true,
            'name' => 'Renard',
            'title' => 'Flaire trois joueurs',
            'help' => 'Tu sauras s\'il y a un loup-garou parmi les trois joueurs choisis. S\'il n\'y en a aucun, tu perds ton pouvoir.',
            'wake' => 'Le renard se réveille et désigne trois joueurs : il apprend s\'il y a un loup parmi eux.',
            'sleep' => 'Le renard se rendort.',
        ],
        'loups' => [
            'actors' => 'wolves', 'when' => 'any', 'kind' => 'wolves',
            'name' => 'Loups-garous',
            'title' => 'Qui dévorez-vous ?',
            'help' => 'La victime est celle qui a le plus de voix parmi les loups.',
            'wake' => 'Les loups-garous se réveillent et désignent leur victime.',
            'sleep' => 'Les loups-garous se rendorment.',
        ],
        'grand_mechant_loup' => [
            'actors' => 'grand_mechant_loup', 'when' => 'any', 'kind' => 'pick_one', 'optional' => true,
            'name' => 'Grand méchant loup',
            'title' => 'Choisis une seconde victime',
            'help' => 'Possible tant qu\'aucun loup n\'est mort.',
            'wake' => 'Le grand méchant loup se réveille et désigne une seconde victime.',
            'sleep' => 'Le grand méchant loup se rendort.',
        ],
        'infect_pere_des_loups' => [
            'actors' => 'infect_pere_des_loups', 'when' => 'any', 'kind' => 'infect',
            'name' => 'Infect père des loups',
            'title' => 'Infecter la victime ?',
            'help' => 'Une seule fois par partie : la victime devient loup-garou et survit.',
            'wake' => 'L\'infect père des loups se réveille : infecte-t-il la victime ?',
            'sleep' => 'L\'infect père des loups se rendort.',
        ],
        'loup_blanc' => [
            'actors' => 'loup_blanc', 'when' => 'even', 'kind' => 'pick_one', 'optional' => true,
            'name' => 'Loup blanc',
            'title' => 'Dévorer un autre loup ?',
            'help' => 'Une nuit sur deux, tu peux éliminer un de tes complices.',
            'wake' => 'Le loup blanc se réveille et peut désigner un autre loup à dévorer.',
            'sleep' => 'Le loup blanc se rendort.',
        ],
        'sorciere' => [
            'actors' => 'sorciere', 'when' => 'any', 'kind' => 'witch', 'power' => true,
            'name' => 'Sorcière',
            'title' => 'Tes potions',
            'help' => 'Chaque potion ne sert qu\'une fois dans la partie.',
            'wake' => 'La sorcière se réveille : voici la victime des loups. Utilise-t-elle une potion ?',
            'sleep' => 'La sorcière se rendort.',
        ],
        'corbeau' => [
            'actors' => 'corbeau', 'when' => 'any', 'kind' => 'pick_one', 'power' => true, 'optional' => true,
            'name' => 'Corbeau',
            'title' => 'Qui désignes-tu au village ?',
            'help' => 'Il recevra 2 voix supplémentaires au prochain vote.',
            'wake' => 'Le corbeau se réveille et désigne un joueur suspect.',
            'sleep' => 'Le corbeau se rendort.',
        ],
        'joueur_de_flute' => [
            'actors' => 'joueur_de_flute', 'when' => 'any', 'kind' => 'pick_two',
            'name' => 'Joueur de flûte',
            'title' => 'Envoûte deux joueurs',
            'help' => 'Tu gagnes quand tous les autres joueurs vivants sont envoûtés.',
            'wake' => 'Le joueur de flûte se réveille et envoûte deux joueurs.',
            'sleep' => 'Le joueur de flûte se rendort.',
        ],
    ],

    'winners' => [
        'village' => 'Le village',
        'loups' => 'Les loups-garous',
        'amoureux' => 'Les amoureux',
        'joueur_de_flute' => 'Le joueur de flûte',
        'loup_blanc' => 'Le loup blanc',
        'ange' => 'L\'ange',
        'bouffon' => 'Le bouffon',
        'personne' => 'Personne (tous les joueurs sont morts)',
        'maitre' => 'Partie arrêtée par le maître du jeu',
    ],
];
