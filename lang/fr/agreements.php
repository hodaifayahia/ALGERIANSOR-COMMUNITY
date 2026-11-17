<?php

/*
| Agreements registry (Phase 8): admin resource, partner page, company-profile link.
*/

return [

    'sections' => [
        'details' => 'Informations sur l’accord',
        'texts' => 'Titre et objectifs',
        'parties' => 'Parties, engagements et signataires',
        'document' => 'Exemplaire signé',
        'internal' => 'Usage interne',
    ],

    'fields' => [
        'title' => 'Titre de l’accord',
        'organization' => 'Organisation partenaire',
        'institution' => 'Établissement concerné',
        'type' => 'Type d’accord',
        'status' => 'Statut',
        'reference' => 'Référence',
        'signed_at' => 'Date de signature',
        'start_date' => 'Date d’entrée en vigueur',
        'end_date' => 'Date d’échéance',
        'objectives' => 'Objectifs',
        'parties' => 'Parties',
        'party_name' => 'Nom de la partie',
        'represented_by' => 'Représentée par',
        'commitments' => 'Engagements',
        'party' => 'Partie',
        'commitment_text' => 'Texte de l’engagement',
        'progress' => 'Avancement',
        'signatories' => 'Signataires',
        'signatory_name' => 'Nom du signataire',
        'signatory_title' => 'Qualité du signataire',
        'responsible_persons' => 'Personnes chargées du suivi',
        'document' => 'Accord signé (PDF)',
        'is_primary' => 'Accord ASR',
    ],

    'helpers' => [
        'institution' => 'Facultatif : permet aux responsables de cet établissement de consulter l’accord.',
        'signing' => 'La date de signature, la date d’entrée en vigueur et au moins un signataire sont obligatoires dès que l’accord est signé ou en vigueur.',
        'responsible_persons' => 'Réservé aux administrateurs, jamais montré aux partenaires ni au public.',
        'document' => 'Un seul fichier PDF, :size Mo au maximum. Conservé dans un espace privé, jamais publié.',
    ],

    'parties' => [
        'university' => 'Université de Ghardaïa',
        'algeriansor' => 'ALGERIANSOR COMMUNITY',
    ],

    'filters' => [
        'expired' => 'Échus',
    ],

    'actions' => [
        'mark_primary' => 'Définir comme accord ASR',
        'mark_primary_confirm' => 'Cet accord sera présenté sur les pages publiques comme l’accord du programme de la Responsabilité Sociale Algérienne, à la place de l’accord actuel.',
        'mark_primary_done' => 'L’accord est désormais l’accord ASR.',
        'download' => 'Télécharger l’exemplaire signé',
        'view' => 'Détails',
    ],

    'no_document' => 'L’exemplaire signé n’a pas encore été déposé.',

    'empty' => [
        'heading' => 'Aucun accord',
        'description' => 'Ajoutez le premier accord de partenariat au registre.',
    ],

    'partner' => [
        'subheading' => 'Les accords conclus avec votre organisation, avec leur exemplaire signé lorsqu’il est disponible.',
        'empty' => [
            'heading' => 'Aucun accord pour le moment',
            'description' => 'Les accords conclus avec votre organisation apparaîtront ici dès leur enregistrement.',
        ],
    ],

    'company_profile' => [
        'heading' => 'L’accord ASR est dans le registre des accords',
        'text' => 'L’accord de coopération affiché sur le site public se modifie dans le registre des accords : c’est l’accord défini comme « accord ASR ».',
        'action' => 'Ouvrir le registre des accords',
    ],

    'section_note' => 'Le résumé de l’accord provient de l’accord ASR du registre (Partenariats → Accords). Un lien facultatif peut être ajouté en dessous.',

    'errors' => [
        'not_allowed' => 'Vous ne pouvez pas effectuer cette action.',
        'trashed' => 'Un accord supprimé ne peut pas devenir l’accord ASR.',
    ],

];
