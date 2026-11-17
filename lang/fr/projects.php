<?php

return [

    /*
    | SRFP projects (Phase 7). Owner: p7-srfp.
    */

    'criteria_help' => [
        'relevance' => 'Lien du projet avec un besoin réel du public ciblé et avec les objectifs de responsabilité sociale.',
        'feasibility' => 'Réalisme du budget, de la durée et des ressources, et capacité de l’équipe à mener le projet.',
        'impact' => 'Ampleur de l’impact attendu sur le public ciblé et possibilité de le mesurer.',
        'innovation' => 'Nouveauté de l’idée ou de la démarche par rapport aux solutions existantes.',
        'sustainability' => 'Capacité du projet à se poursuivre après la fin du soutien.',
    ],

    'errors' => [
        'invalid_scores' => 'Donnez à chaque critère une note de 1 à 5.',
        'recommendation_required' => 'Choisissez votre recommandation avant d’envoyer l’évaluation.',
        'review_submitted' => 'Cette évaluation a été envoyée et ne peut plus être modifiée.',
        'no_reviewer' => 'Choisissez au moins un évaluateur.',
        'invalid_reviewer' => 'L’évaluateur doit être un enseignant actif de l’établissement du projet.',
        'invalid_transition' => 'Le statut du projet ne peut pas être modifié ainsi pour le moment.',
        'note_required' => 'Indiquez le motif de la décision, il sera communiqué à l’équipe.',
        'review_required' => 'Au moins une évaluation envoyée est requise avant d’accepter ou de refuser.',
        'invalid_member' => 'Seuls les étudiants actifs de votre établissement peuvent être ajoutés.',
        'already_member' => 'Cet étudiant fait déjà partie de l’équipe.',
        'team_full' => 'L’équipe est complète : :max membres au maximum, chef d’équipe compris.',
        'lead_stays' => 'Le chef d’équipe ne peut pas être retiré du projet.',
        'not_member' => 'Cette personne ne fait pas partie de l’équipe.',
        'required_to_submit' => 'Complétez le champ « :field » avant l’envoi.',
        'cause_required' => 'Choisissez au moins une cause avant l’envoi.',
        'invalid_cause' => 'Une des causes choisies n’est pas disponible.',
        'not_editable' => 'Le projet ne peut pas être modifié dans son statut actuel.',
        'voting_window' => 'Le vote doit se terminer dans le futur et dans :days jours au plus.',
        'voting_not_open' => 'Le vote n’est pas ouvert pour ce projet.',
        'cannot_vote' => 'Vous ne pouvez pas voter pour ce projet.',
        'too_many_votes' => 'Trop de tentatives en peu de temps, réessayez dans une minute.',
    ],

    'empty' => [
        'heading' => 'Aucun projet pour l’instant',
        'description' => 'Proposez un projet social avec vos camarades : commencez par un brouillon, complétez-le puis envoyez-le au comité du programme.',
    ],

    'card' => [
        'team_size' => 'Membres de l’équipe : :count',
        'updated' => 'Mis à jour le :date',
    ],

    'sections' => [
        'details' => 'Fiche du projet',
    ],

    'fields' => [
        'causes_help' => 'Les causes et objectifs de développement durable servis par le projet.',
        'problem_help' => 'Décrivez le problème tel que le vivent les personnes concernées, chiffres à l’appui si possible.',
        'attachments_help' => 'Jusqu’à :count fichiers de :size Mo chacun. Visibles uniquement par l’équipe, les évaluateurs et le comité.',
        'student' => 'Étudiant',
        'student_help' => 'Recherchez par nom parmi les étudiants de votre établissement. Équipe de :max membres au maximum.',
        'decision_note_help' => 'Ce texte est communiqué à l’équipe du projet.',
        'reviewers' => 'Évaluateurs',
        'reviewers_help' => 'Enseignants de l’établissement participant au programme.',
    ],

    'consent' => [
        'heading' => 'Affichage sur le site public',
        'description' => 'S’il est accepté, le projet apparaît sur la page publique des projets avec uniquement son titre, son résumé, son domaine, ses causes et la taille de l’équipe, sans aucun nom. Vous pouvez retirer votre accord à tout moment.',
        'checkbox' => 'En tant que chef d’équipe, j’accepte que le projet soit affiché sur le site public.',
    ],

    'actions' => [
        'create' => 'Nouveau projet',
        'create_description' => 'Commencez par le titre, le résumé et le domaine, puis complétez les détails dans l’espace du projet.',
        'save' => 'Enregistrer',
        'submit' => 'Envoyer au comité',
        'resubmit' => 'Renvoyer',
        'submit_description' => 'Le projet ne pourra plus être modifié après l’envoi, sauf si le comité demande des modifications.',
        'withdraw' => 'Retirer l’envoi',
        'withdraw_description' => 'Le projet redevient un brouillon modifiable.',
        'start' => 'Démarrer la réalisation',
        'complete' => 'Marquer comme réalisé',
        'make_public' => 'Afficher sur le site public',
        'make_private' => 'Retirer du site public',
        'leave' => 'Quitter l’équipe',
        'leave_description' => 'Vous ne ferez plus partie de ce projet.',
        'delete' => 'Supprimer le projet',
        'delete_description' => 'Le projet et tout ce qui s’y rattache seront supprimés.',
        'add_member' => 'Ajouter un membre',
        'remove_member' => 'Retirer de l’équipe',
        'remove_member_description' => 'Ce membre sera retiré de l’équipe du projet.',
        'requestChanges' => 'Demander des modifications',
        'accept' => 'Accepter le projet',
        'reject' => 'Refuser le projet',
        'decision_description' => 'L’équipe est informée de la décision et de la note écrite.',
        'assign_reviewers' => 'Désigner des évaluateurs',
        'unassign' => 'Retirer la désignation',
        'open_voting' => 'Ouvrir le vote',
        'open_voting_description' => 'Le vote commence maintenant et se termine à la date choisie (:days jours au plus).',
        'close_voting' => 'Clore le vote',
    ],

    'toasts' => [
        'created' => 'Le brouillon du projet a été créé.',
        'saved' => 'Modifications enregistrées.',
        'submitted' => 'Le projet a été envoyé au comité.',
        'withdrawn' => 'Envoi retiré : le projet est de nouveau un brouillon.',
        'started' => 'La réalisation du projet a démarré.',
        'completed' => 'Le projet est marqué comme réalisé.',
        'made_public' => 'Le projet apparaîtra sur le site public une fois accepté.',
        'made_private' => 'Le projet n’est plus affiché sur le site public.',
        'left' => 'Vous avez quitté l’équipe du projet.',
        'deleted' => 'Le projet a été supprimé.',
        'member_added' => 'Le membre a été ajouté à l’équipe.',
        'member_removed' => 'Le membre a été retiré de l’équipe.',
        'voted' => 'Votre vote est enregistré.',
        'vote_withdrawn' => 'Votre vote a été retiré.',
        'review_saved' => 'Brouillon enregistré.',
        'review_submitted' => 'L’évaluation a été envoyée au comité.',
        'decided' => 'Décision enregistrée et communiquée à l’équipe.',
        'reviewers_assigned' => 'Le projet a été confié aux évaluateurs.',
        'reviewer_unassigned' => 'La désignation a été retirée.',
        'voting_opened' => 'Le vote est ouvert.',
        'voting_closed' => 'Le vote est clos.',
    ],

    'workspace' => [
        'progress' => 'Étapes du projet',
        'decision' => 'Décision du comité : :status',
        'reviews' => 'Avis des évaluateurs',
        'reviewer_n' => 'Évaluateur :n',
        'former_member' => 'Ancien membre',
        'status' => 'Suivi',
        'public_page' => 'Site public',
        'public_yes' => 'Affichage accepté',
        'public_no' => 'Non affiché',
        'no_attachments' => 'Aucune pièce jointe.',
    ],

    'voting' => [
        'tabs' => [
            'open' => 'Votes ouverts',
            'results' => 'Résultats',
        ],
        'vote' => 'Je soutiens',
        'withdraw' => 'Retirer mon vote',
        'own_project' => 'Projet de votre équipe',
        'days_left' => 'Jours restants : :count',
        'count' => 'Nombre de votes : :count',
        'hidden_until' => 'Le résultat s’affiche après la clôture du vote (:date).',
        'closed_on' => 'Clos le :date',
        'empty_open' => 'Aucun vote ouvert pour le moment.',
        'empty_results' => 'Aucun résultat au cours des trois derniers mois.',
    ],

    'reviews' => [
        'empty' => [
            'heading' => 'Aucune évaluation à faire',
            'description' => 'Les projets que le comité du programme vous confie apparaissent ici.',
        ],
        'assigned_on' => 'Confié le :date',
        'pending' => 'À évaluer',
        'submitted' => 'Envoyée',
    ],

    'review' => [
        'rubric' => 'Grille d’évaluation',
        'rubric_help' => 'Donnez à chaque critère une note de 1 (faible) à 5 (excellent). Le total tient compte des pondérations.',
        'opinion' => 'Votre avis',
        'public_comment_help' => 'Communiqué à l’équipe sans votre nom.',
        'private_comment_help' => 'Visible uniquement par le comité.',
        'save_draft' => 'Enregistrer le brouillon',
        'submit' => 'Envoyer l’évaluation',
        'submit_description' => 'Vous ne pourrez plus modifier l’évaluation après l’envoi, sauf si l’équipe renvoie le projet.',
        'already_submitted' => 'Vous avez envoyé cette évaluation le :date.',
        'closed' => 'Évaluation fermée : le projet n’est pas en cours d’évaluation.',
        'total' => 'Total : :total sur 100',
        'total_pending' => 'Le total s’affiche une fois tous les critères notés.',
    ],

    'admin' => [
        'columns' => [
            'reviews' => 'Évaluations',
            'reviews_state' => ':submitted sur :assigned',
            'average' => 'Moyenne',
        ],
        'sections' => [
            'decision' => 'Décision et vote',
            'history' => 'Historique des statuts',
        ],
        'history_line' => ':date : de « :from » à « :to » (:by)',
        'more_actions' => 'Autres actions',
        'reviews_empty' => 'Le projet n’a encore été confié à aucun évaluateur.',
    ],

    'notifications' => [
        'open' => 'Ouvrir',
        'member_added' => [
            'title' => 'Vous avez été ajouté à l’équipe d’un projet',
            'body' => ':name vous a ajouté à l’équipe du projet « :project ».',
        ],
        'submitted' => [
            'title' => 'Nouveau projet à évaluer',
            'body' => 'Le projet « :project » a été envoyé au comité.',
        ],
        'status_changed' => [
            'title' => 'Statut du projet : :status',
            'note' => 'Note du comité : :note',
            'body' => [
                'draft' => 'Le projet « :project » est de nouveau un brouillon.',
                'submitted' => 'Le projet « :project » a été envoyé au comité.',
                'under_review' => 'Le projet « :project » est en cours d’évaluation.',
                'needs_changes' => 'Le comité demande des modifications sur le projet « :project ».',
                'accepted' => 'Félicitations, le projet « :project » est accepté.',
                'in_progress' => 'La réalisation du projet « :project » a démarré.',
                'completed' => 'Le projet « :project » est réalisé.',
                'rejected' => 'Le projet « :project » n’a pas été retenu.',
            ],
        ],
        'review_assigned' => [
            'title' => 'Un projet attend votre évaluation',
            'body' => 'L’évaluation du projet « :project » vous a été confiée.',
        ],
        'review_submitted' => [
            'title' => 'Nouvelle évaluation',
            'body' => 'Évaluation envoyée pour le projet « :project » : :recommendation, total :total sur 100.',
        ],
    ],

];
