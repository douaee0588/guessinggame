<?php
declare(strict_types=1);

/** Constantes et fonctions propres à ces pages. */

const ROOM_TYPES = ['coworking' => 'Coworking', 'meeting' => 'Salle de réunion', 'desk' => 'Poste de travail', 'office' => 'Bureau privé'];


const ROOM_ERRORS = [
    'client_role_required' => 'Un compte client vérifié est nécessaire pour réserver.',
    'resource_unavailable' => 'Cet espace n’est pas réservable pour le moment.',
    'owner_cannot_reserve' => 'Vous ne pouvez pas réserver un espace de votre propre entreprise.',
    'date_required' => 'Choisissez une date valide.',
    'duration_invalid' => 'Choisissez une durée valide.',
    'guest_count_invalid' => 'Le nombre de personnes dépasse la capacité de l’espace.',
    'note_invalid' => 'La remarque doit faire moins de 500 caractères.',
    'business_closed' => 'L’espace est fermé ce jour-là. Choisissez une autre date.',
    'hours_unavailable' => 'Les horaires de ce jour ne sont pas encore disponibles.',
    'time_required' => 'Choisissez une heure de début (à l’heure ou à la demi-heure).',
    'outside_opening_hours' => 'Choisissez un créneau pendant les heures d’ouverture.',
    'start_too_soon' => 'Choisissez un début au moins 30 minutes après maintenant (demain pour une réservation à la journée).',
    'start_too_far' => 'Les réservations ouvrent jusqu’à 180 jours à l’avance.',
    'slot_unavailable' => 'Ce créneau est déjà pris. Choisissez une autre heure.',
];


const ROOM_AMENITY_ICONS = ['wifi' => 'bolt', 'wifi_fast' => 'bolt', 'parking' => 'car', 'air_conditioning' => 'leaf', 'wheelchair' => 'users',
    'projector' => 'eye', 'screen' => 'eye', 'coffee' => 'drop', 'tea' => 'leaf', 'kitchen' => 'utensils', 'printer' => 'download',
    'quiet_zone' => 'sparkle', 'access_24_7' => 'clock', 'lockers' => 'key', 'phone_booth' => 'message', 'whiteboard' => 'sliders',
    'terrace' => 'home', 'domiciliation' => 'building'];
