# ADR-001 : Choix de la stack technique

**Statut :** Accepté
**Date :** ____/____/______

## Contexte
Nous devons livrer en quelques semaines une application web complète (front, back, base
de données) en équipe de 3 à 4 étudiants. Le groupe connaît HTML/CSS, Bootstrap, PHP et SQL
grâce aux cours de la filière.

## Décision
- **Back-end :** PHP 8 natif avec PDO (requêtes préparées)
- **Front-end :** pages rendues côté serveur avec Bootstrap 5 et un peu de JavaScript
- **Serveur de développement :** serveur intégré PHP (`php -S`)
- **Qualité :** PHP_CodeSniffer (norme PSR-12) comme linter
- **Structure :** dossier `public/` comme racine web, `src/` pour la logique

## Alternatives écartées
| Option | Raison du rejet |
|---|---|
| React + Node.js/Express | Deux projets à maintenir, courbe d'apprentissage trop forte pour le délai |
| Laravel | Framework puissant mais temps de prise en main important pour le groupe |
| Python/Django | Stack non étudiée en cours de web |

## Conséquences
**Positives :** démarrage rapide, déploiement simple (hébergement PHP/MySQL courant),
compétences déjà acquises, code facile à expliquer en soutenance.
**Négatives :** moins de structure qu'un framework (nous l'imposons via `src/`), pas
d'API REST réutilisable par une application mobile, tests automatisés plus manuels.
