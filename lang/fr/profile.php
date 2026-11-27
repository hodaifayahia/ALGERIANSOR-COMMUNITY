<?php

return [

    'subheading' => 'Mettez à jour vos informations et vos préférences. Votre profil n’est visible que selon les réglages de visibilité que vous choisissez.',

    'sections' => [
        'identity' => [
            'heading' => 'Identité',
            'description' => 'Votre photo, votre nom et vos coordonnées.',
        ],
        'academic' => [
            'heading' => 'Informations académiques',
            'description' => 'Votre rattachement à l’université. Le type de membre est fixé à l’inscription.',
        ],
        'interests' => [
            'heading' => 'Centres d’intérêt et compétences',
            'description' => 'Ce qui vous tient à cœur et ce que vous savez faire, pour des suggestions adaptées.',
        ],
        'preferences' => [
            'heading' => 'Préférences',
            'description' => 'La langue de l’interface et les personnes qui peuvent voir votre profil.',
            'description_language_only' => 'La langue de l’interface et des messages.',
        ],
        'password' => [
            'heading' => 'Mot de passe',
            'description' => 'Laissez ces champs vides si vous ne souhaitez pas changer de mot de passe.',
        ],
    ],

    'fields' => [
        'avatar' => [
            'label' => 'Photo de profil',
            'helper' => 'JPG, PNG ou WebP, :size Mo maximum. Vous pourrez la recadrer après l’avoir choisie.',
        ],
        'avatar_preset' => [
            'label' => 'Avatar illustré',
            'helper' => 'Choisissez l’avatar qui vous représente : il s’affiche partout tant que vous n’avez pas de photo de profil. Si vous ajoutez une photo, c’est elle qui s’affiche.',
            'option' => 'Avatar n° :number',
        ],
        'causes' => [
            'label' => 'Les causes qui me tiennent à cœur',
            'helper' => 'Choisissez jusqu’à :max causes.',
            'counter' => ':count sur :max choisies',
            'max_reached' => 'Limite atteinte : désélectionnez une cause pour en choisir une autre.',
        ],
        'email' => [
            'helper' => 'Si vous changez d’adresse e-mail, nous enverrons un lien de confirmation à la nouvelle adresse. Votre adresse actuelle reste en vigueur tant que vous n’avez pas ouvert ce lien.',
        ],
        'phone' => [
            'placeholder' => '0550 12 34 56',
            'helper' => 'Facultatif. Numéro de mobile algérien commençant par 05, 06 ou 07.',
        ],
        'institution' => [
            'helper' => 'L’université par laquelle vous avez rejoint la plateforme. Pour la modifier, contactez l’équipe du programme.',
        ],
        'member_type' => [
            'helper' => 'Le type de membre est fixé à l’inscription. Pour le modifier, contactez l’équipe du programme.',
        ],
        'alumni_history' => [
            'text' => 'Vous êtes diplômé(e) de la promotion :year. Votre niveau d’études, votre numéro d’inscription, votre faculté et votre département sont conservés tels qu’ils étaient à l’obtention de votre diplôme et ne se modifient pas ici.',
        ],
        'department' => [
            'choose_faculty_first' => 'Choisissez d’abord une faculté',
        ],
        'employee_id' => [
            'helper' => 'Facultatif.',
        ],
        'bio' => [
            'helper' => 'Quelques lignes sur vous et ce qui vous motive (:max caractères maximum).',
        ],
        'skills' => [
            'placeholder' => 'Ajoutez une compétence puis appuyez sur Entrée',
            'helper' => 'Jusqu’à :max compétences, par exemple : graphisme ou organisation d’événements.',
        ],
        'locale' => [
            'helper' => 'La plateforme s’affiche dans cette langue, et vos e-mails et notifications vous parviennent dans cette langue.',
        ],
        'visibility' => [
            'helper' => 'Détermine qui voit votre profil dans l’annuaire des talents et dans les espaces.',
        ],
        'password' => [
            'label' => 'Nouveau mot de passe',
            'helper' => 'Au moins 10 caractères, avec des majuscules, des minuscules et des chiffres.',
        ],
        'password_confirmation' => [
            'label' => 'Confirmer le nouveau mot de passe',
        ],
        'current_password' => [
            'label' => 'Mot de passe actuel',
            'helper' => 'Nécessaire pour changer de mot de passe ou d’adresse e-mail.',
        ],
    ],

    'causes' => [
        'groups' => [
            'local' => [
                'heading' => 'Causes locales de votre université',
                'description' => 'Des causes ancrées dans la réalité de votre université et de sa région.',
            ],
            'sdg' => [
                'heading' => 'Objectifs de développement durable',
                'description' => 'Les 17 objectifs adoptés par les Nations unies.',
            ],
        ],
        'sdg_badge' => 'ODD :number',
    ],

    'validation' => [
        'causes_max' => 'Vous pouvez choisir :max causes au maximum.',
        'name_ar_script' => 'Écrivez votre nom complet en caractères arabes.',
        'name_latin_script' => 'Écrivez votre nom complet en caractères latins.',
        'phone' => 'Saisissez un numéro de mobile algérien valide, par exemple 0550123456.',
        'department_faculty' => 'Le département choisi n’appartient pas à la faculté choisie.',
        'identifier' => 'Ce champ n’accepte que des lettres latines, des chiffres, des tirets et des barres obliques, entre 2 et 32 caractères.',
        'skills_max' => 'Vous pouvez ajouter :max compétences au maximum.',
        'email_domain' => 'L’adresse e-mail doit appartenir à l’un des domaines autorisés de :institution.',
    ],

    'notifications' => [
        'saved' => 'Votre profil a été enregistré',
    ],

    /*
    | Suggestions offered while typing skills (members may type any other skill).
    */
    'skill_suggestions' => [
        'Communication',
        'Travail en équipe',
        'Leadership',
        'Gestion de projet',
        'Organisation d’événements',
        'Graphisme',
        'Photographie',
        'Rédaction de contenu',
        'Traduction',
        'Programmation',
        'Analyse de données',
        'Prise de parole en public',
        'Soutien scolaire',
        'Premiers secours',
    ],

];
