# ROADMAP — Développement de l'application

## Application de gestion de planning multi-laboratoires

Version : 1.0

---

# Phase 1 — Fondations techniques

- Laravel
- Docker / Laravel Sail
- MySQL
- Livewire
- Volt
- Tailwind CSS
- Alpine.js
- Laravel Breeze
- authentification
- gestion des rôles
- tests

Objectif :

Obtenir une application Laravel fonctionnelle avec authentification et structure de base.

---

# Phase 2 — Utilisateurs et droits

Développer :

- utilisateurs ;
- rôles ;
- permissions ;
- administrateurs ;
- responsables de laboratoire ;
- employés.

Objectif :

Chaque utilisateur ne voit et ne modifie que ce qu'il est autorisé à gérer.

---

# Phase 3 — Laboratoires

Développer :

- création d'un laboratoire ;
- modification ;
- activation/désactivation ;
- coordonnées ;
- horaires d'ouverture ;
- jours d'ouverture ;
- fermetures exceptionnelles ;
- jours fériés.

Objectif :

Pouvoir configurer complètement un laboratoire.

---

# Phase 4 — Profils, équipes et employés

Développer :

- profils métier ;
- équipes ;
- employés ;
- compétences ;
- habilitations ;
- temps de travail ;
- disponibilités ;
- règles de rotation.

Objectif :

Disposer de toutes les informations nécessaires à la génération d'un planning.

---

# Phase 5 — Postes et horaires

Développer :

- postes ;
- profils compatibles ;
- compétences nécessaires ;
- horaires ;
- effectif minimum ;
- effectif maximum ;
- besoins par jour.

Objectif :

Définir précisément les besoins du laboratoire.

---

# Phase 6 — Modèle de rotation

Développer :

- rotation 1 semaine ;
- rotation 2 semaines ;
- rotation 3 semaines ;
- date de début du cycle ;
- date de fin ;
- semaines du cycle ;
- répétition automatique.

Objectif :

Créer un planning de référence répétitif.

---

# Phase 7 — Règles du samedi

Développer :

- samedi sur deux ;
- samedi sur trois ;
- règles personnalisées ;
- historique des samedis travaillés ;
- repos compensateur ;
- choix du jour de repos.

Objectif :

Intégrer automatiquement les règles liées aux samedis.

---

# Phase 8 — Moteur de génération

Développer le moteur de planning.

Il doit prendre en compte :

- laboratoire ;
- horaires ;
- postes ;
- profils ;
- compétences ;
- effectifs ;
- rotation ;
- samedis ;
- repos ;
- temps de travail ;
- disponibilités ;
- fermetures.

Objectif :

Générer automatiquement un planning prévisionnel.

---

# Phase 9 — Congés et absences

Développer :

- congés ;
- absences ;
- formations ;
- indisponibilités ;
- validation ;
- modification après génération.

Objectif :

Permettre l'ajout d'absences avant ou après la génération du planning.

---

# Phase 10 — Recalcul du planning

Développer le recalcul automatique.

Lorsqu'une absence est ajoutée :

1. identifier les affectations impactées ;
2. rechercher les solutions ;
3. calculer les remplaçants possibles ;
4. proposer les modifications ;
5. appliquer les modifications après validation si nécessaire ;
6. conserver le cycle de référence.

Objectif :

Adapter automatiquement les occurrences du planning sans détruire le modèle de rotation.

---

# Phase 11 — Remplacements

Développer :

- recherche de remplaçants ;
- compatibilité profil ;
- compétences ;
- disponibilité ;
- temps de travail ;
- repos ;
- score de remplacement ;
- validation.

Objectif :

Éviter autant que possible les cases non couvertes.

---

# Phase 12 — Gestion des cases non couvertes

Lorsqu'aucune solution n'est possible :

Afficher :

?

Avec le motif :

- personnel absent ;
- aucun personnel disponible ;
- compétence manquante ;
- dépassement horaire ;
- aucun remplaçant compatible.

Le responsable doit pouvoir intervenir manuellement.

---

# Phase 13 — Validation et versionnement

Développer :

- brouillon ;
- prévisionnel ;
- modifié ;
- validé ;
- verrouillé ;
- versions ;
- historique ;
- restauration.

Objectif :

Garantir qu'aucune modification importante ne soit perdue.

---

# Phase 14 — Interface planning

Développer :

- vue quotidienne ;
- vue hebdomadaire ;
- vue mensuelle ;
- vue par laboratoire ;
- vue par équipe ;
- vue par employé ;
- filtres ;
- recherche ;
- indicateurs ;
- alertes.

---

# Phase 15 — Export

Développer :

- export Excel ;
- export par laboratoire ;
- export par équipe ;
- export par période ;
- export du planning complet.

---

# Phase 16 — Tests

Tester :

- génération ;
- rotations ;
- samedis ;
- repos compensateurs ;
- congés ;
- absences ;
- fermetures ;
- jours fériés ;
- remplacements ;
- conflits ;
- versionnement.

Les règles métier critiques doivent posséder des tests automatisés.

---

# Phase 17 — Sécurisation

Vérifier :

- autorisations ;
- validation des données ;
- accès aux laboratoires ;
- protection des actions ;
- journalisation ;
- sécurité des exports.

---

# Phase 18 — Optimisation

Après validation fonctionnelle :

- performances ;
- requêtes SQL ;
- cache ;
- files d'attente ;
- génération de gros plannings ;
- optimisation Livewire.

---

# Règle de développement

Les phases doivent être réalisées dans l'ordre.

Claude Code ne doit pas développer une phase dépendante avant que les fondations nécessaires soient disponibles.

Chaque phase doit être :

1. développée ;
2. testée ;
3. vérifiée ;
4. validée ;

avant de passer à la suivante.