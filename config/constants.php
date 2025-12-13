<?php
// Chemin: config/constants.php
// Constantes et configurations globales

// Configuration de l'application
define('APP_NAME', 'Gestion des Besoins');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/gestion-besoins');

// Statuts des demandes
define('STATUTS', [
    'en_attente' => [
        'label' => 'En attente',
        'class' => 'warning',
        'icon' => 'clock'
    ],
    'en_validation' => [
        'label' => 'En validation',
        'class' => 'info',
        'icon' => 'hourglass-split'
    ],
    'validee' => [
        'label' => 'Validée',
        'class' => 'success',
        'icon' => 'check-circle'
    ],
    'rejetee' => [
        'label' => 'Rejetée',
        'class' => 'danger',
        'icon' => 'x-circle'
    ],
    'en_traitement' => [
        'label' => 'En traitement',
        'class' => 'primary',
        'icon' => 'gear'
    ],
    'traitee' => [
        'label' => 'Traitée',
        'class' => 'dark',
        'icon' => 'check-all'
    ]
]);

// Niveaux d'urgence
define('URGENCES', [
    'faible' => [
        'label' => 'Faible',
        'class' => 'success',
        'priority' => 3
    ],
    'moyenne' => [
        'label' => 'Moyenne',
        'class' => 'warning',
        'priority' => 2
    ],
    'urgente' => [
        'label' => 'Urgente',
        'class' => 'danger',
        'priority' => 1
    ]
]);

// Rôles utilisateurs
define('ROLES', [
    'demandeur' => 'Demandeur',
    'validateur' => 'Validateur',
    'admin' => 'Administrateur'
]);

// Types MIME autorisés pour upload
define('ALLOWED_MIME_TYPES', [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'image/gif',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
]);

// Taille maximale de fichier (5MB)
define('MAX_FILE_SIZE', 5 * 1024 * 1024);

// Pagination
define('ITEMS_PER_PAGE', 15);

// Messages système
define('MESSAGES', [
    'success' => [
        'demande_created' => 'Demande créée avec succès !',
        'demande_updated' => 'Demande modifiée avec succès !',
        'demande_validated' => 'Demande validée avec succès !',
        'demande_rejected' => 'Demande rejetée avec succès !',
        'user_created' => 'Utilisateur créé avec succès !',
        'user_updated' => 'Utilisateur modifié avec succès !',
        'profile_updated' => 'Profil mis à jour avec succès !',
        'password_updated' => 'Mot de passe modifié avec succès !'
    ],
    'error' => [
        'generic' => 'Une erreur est survenue. Veuillez réessayer.',
        'file_too_large' => 'Le fichier est trop volumineux (max 5MB).',
        'file_type_invalid' => 'Type de fichier non autorisé.',
        'access_denied' => 'Accès refusé.',
        'invalid_data' => 'Données invalides.',
        'not_found' => 'Élément introuvable.',
        'already_processed' => 'Cette demande a déjà été traitée.'
    ]
]);

// Fonction helper pour obtenir les infos de statut
function getStatutInfo($statut) {
    return STATUTS[$statut] ?? [
        'label' => ucfirst(str_replace('_', ' ', $statut)),
        'class' => 'secondary',
        'icon' => 'question'
    ];
}

// Fonction helper pour obtenir les infos d'urgence
function getUrgenceInfo($urgence) {
    return URGENCES[$urgence] ?? [
        'label' => ucfirst($urgence),
        'class' => 'secondary',
        'priority' => 99
    ];
}

// Configuration locale française
setlocale(LC_TIME, 'fr_FR.UTF-8', 'fra');
date_default_timezone_set('Africa/Casablanca');
?>