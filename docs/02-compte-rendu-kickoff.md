# Compte-rendu de Kick-Off : StageConnect

**Date :** ____/____/______  **Lieu :** ______________________
**Présents :** [Prénom 1], [Prénom 2], [Prénom 3], [Prénom 4]

## Objectifs de la réunion
Valider l'idée, répartir les rôles et fixer le planning.

## Rôles
| Membre | Rôle principal | Responsabilités |
|---|---|---|
| [Prénom 1] | Cheffe/chef de projet + documentation | Planning, suivi, livrables `docs/`, soutenance |
| [Prénom 2] | UX/UI | Onboarding, wireframes, maquettes Figma, CSS |
| [Prénom 3] | Back-end + base de données | Schéma SQL, authentification, offres, candidatures |
| [Prénom 4] | Front-end + tests | Pages, filtres, formulaires, scénarios de test |

Tout le monde participe aux tests et au README. En équipe de 3, fusionner UX/UI avec Front-end.

## Planning prévisionnel
| Semaine | Objectif | Responsable |
|---|---|---|
| 1 | Idée, note de cadrage, kick-off, dépôt Git | Chef de projet |
| 2 | Onboarding, wireframes basse fidélité, 2 ADR | UX/UI + Chef de projet |
| 3 | Maquettes haute fidélité, starter kit, base de données | UX/UI + Back-end |
| 4 | Auth + offres + recherche | Back-end + Front-end |
| 5 | Candidatures + CV + suivi de statut + admin | Back-end + Front-end |
| 6 | Tests, corrections, README, préparation de la soutenance | Tous |

## Organisation du travail
- Dépôt GitHub avec branches `feat/auth`, `feat/offres`, `feat/candidatures`, `feat/admin`
- Commits réguliers, messages clairs (`feat:`, `fix:`, `docs:`)
- Point de groupe 2 fois par semaine (WhatsApp / présentiel)
- Tâches suivies dans un tableau Trello ou GitHub Projects

## Risques identifiés
| Risque | Parade |
|---|---|
| Dépôt de fichiers (CV) complexe | Le traiter dès la semaine 4 |
| Gestion des rôles | Fonctions `require_login(role)` centralisées |
| Retards d'un membre | Point de suivi bi-hebdomadaire |

## Décisions prises
- Sujet : StageConnect
- Stack : PHP natif + MySQL + Bootstrap 5
- Outils : GitHub, Figma, Trello
