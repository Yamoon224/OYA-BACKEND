<?php

return [
    'pending' => [
        'subject' => 'Demande de réservation {number} reçue',
        'body' => "Bonjour {name},\n\nNous avons bien reçu votre demande {number} pour {resource}, le {date} à {time}. Vous serez prévenu dès qu'elle sera traitée.",
    ],
    'confirmed' => [
        'subject' => 'Réservation {number} confirmée',
        'body' => "Bonjour {name},\n\nVotre réservation {number} pour {resource}, le {date} à {time}, est confirmée.",
    ],
    'rejected' => [
        'subject' => 'Demande {number} refusée',
        'body' => "Bonjour {name},\n\nVotre demande {number} pour {resource}, le {date} à {time}, n'a pas été acceptée.\nMotif : {reason}",
    ],
    'cancelled' => [
        'subject' => 'Réservation {number} annulée',
        'body' => "Bonjour {name},\n\nVotre réservation {number} pour {resource}, le {date} à {time}, est annulée.",
    ],
    'expired' => [
        'subject' => 'Demande {number} expirée',
        'body' => "Bonjour {name},\n\nVotre demande {number} pour {resource} n'a pas pu être traitée à temps. Le créneau a été libéré.",
    ],
    'rescheduled' => [
        'subject' => 'Réservation {number} reportée',
        'body' => "Bonjour {name},\n\nVotre réservation {number} pour {resource} est désormais prévue le {date} à {time}.",
    ],
    'reminder' => [
        'subject' => 'Rappel : {resource} le {date}',
        'body' => "Bonjour {name},\n\nPour rappel, vous avez réservé {resource} le {date} à {time} (réservation {number}).",
    ],
];
