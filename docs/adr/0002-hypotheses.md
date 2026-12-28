# ADR 0002 : hypothèses à confirmer au cadrage

Les valeurs par défaut de la section 13 du cahier des charges sont appliquées. Les points suivants
n'y sont pas précisés et ont été choisis pour avancer.

| Sujet | Choix actuel |
| --- | --- |
| Devise | XOF, montant entier, réglable par ressource |
| Mode période | La date de fin est le jour du départ, non occupé. Prix par jour. |
| Mode période, demande en attente | Expire au plus tard 24 h après le début du premier jour |
| Saisie au backoffice | Confirmée immédiatement, sans le délai minimal de réservation |
| Report par le client | Confirmation automatique uniquement, et avant la limite d'annulation |
| PHP | 8.3 minimum (version installée en local), 8.4 en intégration continue |
