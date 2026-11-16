<?php

/*
| French translation of Filament's messages shown when the current address blocks an e-mail change
| (the package ships them in English).
*/

return [

    'notifications' => [

        'blocked' => [
            'title' => 'Changement d’adresse e-mail bloqué',
            'body' => 'Vous avez bloqué la demande de changement d’adresse e-mail vers :email. Si vous n’êtes pas à l’origine de cette demande, contactez-nous immédiatement.',
        ],

        'failed' => [
            'title' => 'Impossible de bloquer le changement d’adresse e-mail',
            'body' => 'L’adresse e-mail a déjà été remplacée par :email : elle avait été confirmée avant votre demande de blocage. Si vous n’êtes pas à l’origine de cette demande, contactez-nous immédiatement.',
        ],

    ],

];
