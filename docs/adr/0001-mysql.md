# ADR 0001 : MySQL au lieu de PostgreSQL

Date : 2026-12-28. Statut : accepté (demande du projet).

## Contexte

Le cahier des charges (sections 6.3 et 8.2) prévoit PostgreSQL, dont la contrainte d'exclusion
refuse elle-même deux périodes qui se chevauchent. MySQL n'a pas d'équivalent.

## Décision

MySQL 8.4. La protection contre les doubles réservations repose sur la transaction :

1. Verrou exclusif sur la ligne `resource_locks` de la ressource (tenu jusqu'au commit).
2. Lecture des occupations actives, puis insertion si le créneau ou la capacité le permet.
3. Isolation `READ COMMITTED`, pour que les lectures après le verrou voient les derniers commits.

Toute écriture dans `allocations` passe par `App\Modules\Availability\Application\AllocateSlot`.
Les verrous sont toujours pris dans le même ordre (ressource, puis réservation).

## Conséquences

- La garantie vient du code et non plus d'une contrainte de la base : un script qui écrirait
  directement dans `allocations` pourrait créer un chevauchement.
- `ConcurrencyTest` (50 processus simultanés) protège cette règle. Il échoue si le verrou est retiré.
- Les réservations d'une même ressource sont traitées une par une. Cela reste sans effet entre
  ressources différentes.
