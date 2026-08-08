# SPECIFICATION FONCTIONNELLE

## Application de gestion de planning multi-laboratoires

Version : 1.0

---

# 1. Objectif du projet

L'application a pour objectif de gérer automatiquement les plannings des équipes travaillant dans plusieurs laboratoires.

Elle doit permettre :

- la gestion de plusieurs laboratoires indépendants ;
- la gestion des équipes ;
- la gestion des profils employés ;
- la définition des postes de travail ;
- la génération automatique des plannings ;
- la gestion des congés et absences ;
- la gestion des remplacements ;
- l'export des plannings au format Excel.

L'application doit être évolutive et permettre l'ajout de nouvelles règles métier.

---

# 2. Utilisateurs de l'application

L'application possède plusieurs niveaux d'accès.

## Administrateur

Responsabilités :

- gestion globale de l'application ;
- création et modification des laboratoires ;
- gestion des utilisateurs ;
- paramétrage des règles générales ;
- accès à tous les plannings.

---

## Responsable de laboratoire

Responsabilités :

- gestion de son laboratoire ;
- gestion de son équipe ;
- création des plannings ;
- validation des modifications ;
- gestion des remplacements ;
- consultation des absences.

---

## Employé

Responsabilités :

- consultation de son planning ;
- consultation de ses horaires ;
- consultation de ses congés.

---

# 3. Gestion des laboratoires

Un laboratoire possède :

- nom ;
- adresse ;
- téléphone ;
- email ;
- horaires d'ouverture ;
- jours d'ouverture ;
- liste des employés ;
- liste des postes disponibles.

Chaque laboratoire fonctionne indépendamment.

---

# 4. Gestion des employés

Un employé possède :

- nom ;
- prénom ;
- email ;
- téléphone ;
- laboratoire de rattachement ;
- profil métier ;
- temps de travail ;
- date d'entrée ;
- statut actif/inactif.

Chaque employé peut avoir :

- des disponibilités ;
- des congés ;
- des compétences ;
- des contraintes horaires.

---

# 5. Profils employés

Les profils sont paramétrables.

Profils initiaux :

## Technicien

Exemples de postes :

- plateau technique ;
- prélèvement ;
- analyse ;
- urgence.

## Secrétaire

Exemples de postes :

- accueil ;
- standard ;
- administratif.

Le système doit permettre d'ajouter de nouveaux profils.

---

# 6. Gestion des postes

Chaque poste possède :

- un nom ;
- un profil nécessaire ;
- une heure de début ;
- une heure de fin ;
- une durée ;
- un nombre minimum d'employés nécessaires.

Exemple :

Poste :
Accueil matin

Horaire :
07:30 - 12:30

Profil :
Secrétaire

---

# 7. Gestion des horaires

Le système doit gérer :

- horaires fixes ;
- horaires variables ;
- postes matin ;
- postes après-midi ;
- postes journée ;
- horaires spécifiques laboratoire.

---

# 8. Gestion des samedis

Chaque employé peut avoir une règle de rotation.

Exemples :

- un samedi sur deux ;
- un samedi sur trois ;
- aucune obligation ;
- règle personnalisée.

La rotation doit être automatique.

---

# 9. Génération automatique du planning

Le moteur de planning doit prendre en compte :

- horaires du laboratoire ;
- postes disponibles ;
- profils employés ;
- compétences ;
- congés ;
- absences ;
- rotations samedi ;
- temps de travail ;
- contraintes horaires.

Le système doit éviter :

- double affectation ;
- dépassement horaire ;
- affectation d'un employé absent ;
- affectation sur un poste non autorisé.

---

# 10. Gestion des congés et absences

Les absences doivent être intégrées au calcul.

Types :

- congé payé ;
- maladie ;
- absence exceptionnelle ;
- formation.

Un employé absent ne peut pas être affecté.

Si un poste reste vide :

La cellule du planning affiche :

?

Le responsable doit pouvoir rechercher un remplaçant.

Le planning peut étre généré à avant la définition des congé et pouvoir définir les congés par la suite ce qui implique le changement auto du planing
---

# 10.1 Contraintes de génération du planning

Le moteur de génération doit respecter un ensemble de règles métier afin de produire un planning réalisable.

---

# 10.2 Jours fériés et fermetures

Les jours fériés et les fermetures exceptionnelles doivent être pris en compte par le moteur de planning.

## Jours fériés

Par défaut, un jour férié entraîne la fermeture du laboratoire.

Aucune affectation ne doit être générée pour un laboratoire fermé un jour férié.

Le moteur doit donc empêcher :

- la création automatique d'une affectation ;
- l'affectation manuelle d'un employé ;
- la création d'un poste ;
- la proposition d'un remplacement.

Le planning doit afficher clairement que le laboratoire est fermé.

---

## Exception : laboratoire ouvert un jour férié

L'ouverture d'un laboratoire un jour férié doit être une configuration explicite.

Un laboratoire peut être déclaré exceptionnellement ouvert pour une date donnée.

Dans ce cas uniquement, le moteur peut générer des affectations.

---

## Fermetures exceptionnelles

Le responsable doit pouvoir définir une fermeture exceptionnelle d'un laboratoire.

Exemples :

- fermeture annuelle ;
- fermeture exceptionnelle ;
- travaux ;
- incident technique ;
- fermeture administrative.

Une fermeture exceptionnelle doit empêcher toute affectation pendant la période concernée.

---

## Priorité des fermetures

Les règles de fermeture sont prioritaires sur les règles de planning.

Ordre de priorité :

1. Fermeture du laboratoire
2. Jour férié avec laboratoire fermé
3. Absence de l'employé
4. Contraintes légales de temps de travail
5. Compétences nécessaires
6. Couverture des postes
7. Rotation
8. Équilibrage des heures

## Compatibilité employé / poste

Un employé ne peut être affecté qu'à un poste compatible avec :

- son profil ;
- ses compétences ;
- ses habilitations ;
- son laboratoire de rattachement.

Un employé peut avoir plusieurs profils, technicien, secretaire, superviseur
Exemple :

Un secrétaire ne peut pas être affecté sur un poste nécessitant un profil technicien.

---

## Disponibilité de l'employé

Le moteur doit vérifier :

- les congés ;
- les absences ;
- les indisponibilités ;
- les jours non travaillés ;
- les contraintes personnelles.

Un employé indisponible ne peut pas être planifié.

---

## Gestion des horaires

Le moteur doit contrôler :

- l'heure de début du poste ;
- l'heure de fin du poste ;
- la durée totale travaillée ;
- les chevauchements d'horaires.

Un employé ne peut pas avoir deux postes simultanés.

---

## Temps de repos

Le système doit pouvoir gérer une règle de repos minimum entre deux journées de travail.

Exemple :

Un employé terminant à 21h00 ne peut pas reprendre à 7h00 le lendemain si le temps de repos minimum n'est pas respecté.

Cette règle doit être paramétrable.

---

## Temps de travail

Le moteur doit respecter :

- temps de travail contractuel ;
- nombre d'heures hebdomadaires ;
- temps partiel ;
- heures supplémentaires autorisées.

---

## Effectif minimum par poste

Chaque poste peut définir un nombre minimum de personnes nécessaires.

Exemple :

Poste prélèvement matin :

- minimum : 2 techniciens

Si le minimum n'est pas atteint :

- afficher une alerte ;
- proposer un remplacement ;
- afficher un indicateur dans le planning.

---

## Équilibre des rotations

Le moteur doit respecter les règles de rotation :

- samedi sur deux ;
- samedi sur trois ;
- règles personnalisées.
- Une journée de repos en semaine si l'employé travail le samedi de la semaine

Le système doit éviter qu'un même employé soit systématiquement sollicité.

---

## Niveau de priorité des règles

En cas de conflit, le moteur applique les priorités suivantes :

1. Sécurité et légalité du temps de travail
2. Présence des compétences nécessaires
3. Couverture obligatoire des postes
4. Respect des rotations
5. Équilibre entre employés
6. Préférences secondaires

# 11. Gestion des remplacements

Le système propose des remplaçants selon :

- profil compatible ;
- compétences ;
- disponibilité ;
- laboratoire ;
- temps de travail.

Le remplacement doit être historisé.

---

# 12. Affichage du planning

Le planning doit proposer :

- vue journalière ;
- vue hebdomadaire ;
- vue mensuelle.

Informations affichées :

- employé ;
- poste ;
- horaire ;
- laboratoire ;
- statut ;
- absence ;
- remplacement.

---

# 13. Export Excel

Le planning doit être exportable.

Informations exportées :

- laboratoire ;
- période ;
- employés ;
- postes ;
- horaires ;
- remplacements.

L'export doit conserver une présentation lisible.

---

# 14. Historique

Le système doit conserver :

- création du planning ;
- modifications ;
- validations ;
- remplacements ;
- utilisateur ayant effectué l'action.

---

# 15. Contraintes techniques

Technologies :

- Laravel dernière version stable ;
- Livewire ;
- Tailwind CSS ;
- MySQL ;
- Docker.

L'application doit être :

- sécurisée ;
- maintenable ;
- évolutive.