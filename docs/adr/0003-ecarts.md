# 0003 - Écarts avec le cahier des charges

| Sujet | Prévu | Réalisé | Raison |
| --- | --- | --- | --- |
| Base de données | PostgreSQL | MySQL 8.4 | demande du maître d'ouvrage (voir 0001) |
| PHP | 8.4 | 8.3 en local, 8.4 en CI | version installée sur le poste |
| Flutter | 3.50 | 3.41.7 | version installée sur le poste |
| File et cache | Redis et Horizon | base de données | Horizon ne fonctionne pas sous Windows |
| Client API mobile | généré depuis OpenAPI | dépôts écrits à la main | à remplacer par un générateur si le contrat grossit |
| Police | Fira Sans | police du système sur mobile | fichier de police non embarqué |

Les modules peuvent utiliser `Identity\Contracts` dans leur présentation (rôle et utilisateur
courant) : c'est la seule dépendance transverse, déclarée dans `deptrac.modules.yaml`.
