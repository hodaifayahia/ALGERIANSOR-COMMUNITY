<?php

/*
| Certificates and their public verification (Phase 8 contract §8, ADR P8-K). Owner: p8-talents.
*/

return [

    'placeholder' => [
        'heading' => 'Certificats en préparation',
        'description' => 'Cette page sera bientôt disponible.',
    ],

    'titles' => [
        'event_attendance' => 'Attestation de présence : :subject',
        'volunteer_hours' => 'Certificat de bénévolat : :subject',
        'project_accepted' => 'Certificat de projet : :subject',
        'manual' => 'Certificat de reconnaissance',
    ],

    'mine' => [
        'empty' => 'Vous n’avez pas encore de certificat',
        'empty_help' => 'Les certificats sont délivrés après la présence aux événements, la validation des heures de bénévolat et l’acceptation des projets.',
        'issued_on' => 'Délivré le :date',
        'print' => 'Imprimer',
        'copy_link' => 'Copier le lien de vérification',
        'copied' => 'Lien copié',
    ],

    'print' => [
        'language' => 'Langue du certificat',
        'print' => 'Imprimer',
        'heading' => 'Certificat',
        'awarded_to' => 'Ce certificat est décerné à',
        'sentences' => [
            'event_attendance' => 'en reconnaissance de sa présence et de sa participation active.',
            'volunteer_hours' => 'en reconnaissance de son engagement bénévole au service de la communauté.',
            'project_accepted' => 'en reconnaissance de sa contribution à un projet à impact social.',
            'manual' => 'en reconnaissance de ses efforts et de sa contribution à la responsabilité sociale.',
        ],
        'hours' => 'Heures de bénévolat : :hours',
        'issued_on' => 'Délivré le :date',
        'verify_hint' => 'Pour vérifier ce certificat, scannez le code ou visitez le lien :',
        'qr_label' => 'Code QR de vérification du certificat',
        'revoked' => 'Certificat révoqué',
    ],

    'verify' => [
        'title' => 'Vérifier un certificat',
        'intro' => 'Saisissez le code imprimé sur le certificat pour vérifier son authenticité.',
        'code_label' => 'Code du certificat',
        'submit' => 'Vérifier',
        'holder' => 'Titulaire',
        'certificate_title' => 'Intitulé du certificat',
        'statuses' => [
            'valid' => 'Ce certificat est valide.',
            'revoked' => 'Ce certificat a été révoqué.',
            'not_found' => 'Aucun certificat ne correspond à ce code.',
        ],
    ],

    'admin' => [
        'sections' => [
            'details' => 'Détails du certificat',
            'verification' => 'Vérification',
        ],
        'columns' => [
            'holder' => 'Titulaire',
            'issued_at' => 'Date de délivrance',
            'issued_by' => 'Délivré par',
            'hours' => 'Heures de bénévolat',
            'revoked_at' => 'Date de révocation',
            'verify_url' => 'Lien de vérification',
        ],
        'fields' => [
            'event_id' => 'Événement',
            'initiative_id' => 'Initiative',
            'project_id' => 'Projet',
            'holder' => 'Membre',
            'title' => 'Intitulé du certificat',
            'reason' => 'Motif de la révocation',
        ],
        'actions' => [
            'issueForEvent' => 'Certificats d’un événement',
            'issueForEvent_help' => 'Délivre une attestation de présence à chaque participant pointé, sans doublon pour ceux qui l’ont déjà.',
            'issueForInitiative' => 'Certificats d’une initiative',
            'issueForInitiative_help' => 'Délivre un certificat de bénévolat à chaque bénévole ayant des heures validées, avec leur total.',
            'issueForProject' => 'Certificats d’un projet',
            'issueForProject_help' => 'Délivre un certificat à chaque membre de l’équipe d’un projet accepté.',
            'issueManual' => 'Certificat pour un membre',
            'revoke' => 'Révoquer',
            'revoke_heading' => 'Révoquer le certificat',
            'revoke_description' => 'Le certificat reste vérifiable et apparaît comme « révoqué » ; le motif n’est jamais affiché publiquement.',
            'print' => 'Imprimer',
            'verify' => 'Page de vérification',
        ],
        'notifications' => [
            'issued' => '{0} Aucun nouveau certificat délivré.|{1} Un certificat a été délivré.|[2,*] :count certificats ont été délivrés.',
            'issued_one' => 'Le certificat a été délivré.',
            'revoked' => 'Le certificat a été révoqué.',
        ],
    ],

    'notifications' => [
        'issued' => [
            'title' => 'Un nouveau certificat vous a été délivré',
            'action' => 'Voir mes certificats',
        ],
    ],

    'errors' => [
        'not_eligible' => 'Ce membre ne remplit pas les conditions pour recevoir le certificat.',
        'already_revoked' => 'Ce certificat est déjà révoqué.',
        'reason_required' => 'Le motif de la révocation est obligatoire.',
        'title_required' => 'L’intitulé du certificat en arabe est obligatoire.',
        'other_institution' => 'Vous ne pouvez pas délivrer de certificats pour l’activité d’un autre établissement.',
        'project_not_showcased' => 'Les certificats ne sont délivrés que pour un projet accepté.',
    ],

];
