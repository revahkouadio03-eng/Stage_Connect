# ADR-002 : Choix de la base de données

**Statut :** Accepté
**Date :** ____/____/______

## Contexte
Les données de StageConnect sont fortement reliées : un utilisateur a un rôle, une
entreprise publie des offres, un étudiant dépose des candidatures sur des offres. Nous
avons besoin d'intégrité (pas de candidature sans offre) et de recherches filtrées.

## Décision
**MySQL** (moteur InnoDB), modèle relationnel normalisé avec clés étrangères :
`utilisateur`, `profil_etudiant`, `entreprise`, `offre`, `candidature`.

- Contrainte `UNIQUE (id_offre, id_etudiant)` : un étudiant ne postule qu'une fois par offre
- `ON DELETE CASCADE` : la suppression d'une offre supprime ses candidatures
- Mots de passe stockés hachés (`password_hash`)
- Les CV sont stockés sur le disque (`uploads/cv/`), la base ne garde que le nom du fichier

## Alternatives écartées
| Option | Raison du rejet |
|---|---|
| MongoDB | Données très relationnelles, jointures et contraintes d'intégrité nécessaires |
| PostgreSQL | Très bon choix mais moins utilisé en cours, MySQL est plus simple à installer (XAMPP/WAMP) |
| SQLite | Pratique en local mais moins représentatif d'un déploiement réel multi-utilisateurs |

## Conséquences
**Positives :** intégrité garantie par le schéma, requêtes de filtrage simples en SQL,
cohérence avec les cours de base de données et de modélisation (MCD/MLD).
**Négatives :** les évolutions de schéma demandent des migrations manuelles, la recherche
textuelle (`LIKE`) est limitée sur de gros volumes.
