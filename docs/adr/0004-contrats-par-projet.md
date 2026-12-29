# 0004 - Des contrats et une infrastructure par projet

## Décision

À la demande du maître d'ouvrage, il n'y a plus de dossier `contracts/` commun (cahier des charges,
section 7.1). Chaque projet a le sien et s'installe, se teste et évolue sans les autres.

| Projet | Fichiers |
| --- | --- |
| `backend/contracts/` | `openapi.yaml` |
| `web/contracts/`, `backoffice/contracts/`, `mobile/contracts/` | `openapi.yaml`, `design-tokens.json` |

Le dossier `infra/` commun est supprimé. Seul le backend en garde un, `backend/infra/` (sauvegarde
et test de charge).

Restent communs : `docs/` et `.github/workflows/` (GitHub ne lit les pipelines qu'à la racine).

## Conséquences

Un changement de l'API ne fait plus échouer les interfaces tant que leur copie n'est pas mise à jour.
La référence est `backend/contracts/openapi.yaml`, vérifié par les tests de l'API.

Quand l'API change :

1. modifier `backend/contracts/openapi.yaml`, puis le code, et lancer `composer check` ;
2. copier le fichier dans chaque interface concernée ;
3. pour le site et le backoffice, lancer `npm run api:generate`, puis `npm run check` ;
   pour le mobile, adapter les dépôts à la main, puis lancer les tests.

Une application mobile déjà installée garde l'ancien contrat : un changement incompatible demande
une nouvelle version de l'API (`/api/v2`).
