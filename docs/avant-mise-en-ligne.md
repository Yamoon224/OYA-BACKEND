# Avant la mise en ligne

Ces points demandent vos comptes ou vos contenus :

- hébergement, noms de domaine et certificats ;
- fournisseur d'envoi d'e-mails ;
- projet Firebase pour les notifications push (voir le README de l'application mobile) ;
- projet Sentry pour le suivi des erreurs, (réglage prêt, inactif) ;
- comptes Google Play et Apple Developer, identifiant et icône de l'application ;
- mentions légales et politique de confidentialité.

Ces points restent à réaliser ou à vérifier :

- déploiement automatique en préproduction et en production, supervision et alertes ;
- essai de l'application sur un téléphone réel, compilation iOS ;
- test de charge sur une préproduction (`infra/k6/booking.js`) : les objectifs de temps de réponse
  ne sont pas mesurés ;
- test de sécurité (OWASP ZAP) et audit d'accessibilité manuel (lecteur d'écran, clavier, texte à
  200 %) : seul le contrôle automatique est fait.
