# RULES — Règles métier du moteur de planning

## Application de gestion de planning multi-laboratoires

Version : 1.0

---

# 1. Principe général

Le moteur de planning doit générer des affectations en respectant l'ensemble des contraintes métier.

Une affectation est valide uniquement si toutes les règles obligatoires sont respectées.

Le moteur doit distinguer :

- contraintes bloquantes ;
- contraintes importantes ;
- critères d'optimisation.

Une contrainte bloquante ne peut jamais être ignorée.

---

# 2. Priorité des règles

Les règles sont évaluées dans l'ordre suivant :

1. Fermeture du laboratoire
2. Jour férié lorsque le laboratoire est fermé
3. Absence ou congé de l'employé
4. Disponibilité de l'employé
5. Chevauchement d'horaires
6. Temps de repos minimum
7. Temps de travail maximum
8. Profil compatible avec le poste
9. Compétences nécessaires
10. Effectif minimum du poste
11. Règles de rotation
12. Équilibre des heures
13. Préférences secondaires

Les règles 1 à 10 sont bloquantes.

Les règles 11 à 13 servent à optimiser la répartition.

---

# 3. Laboratoire fermé

Si un laboratoire est fermé :

Aucune affectation ne peut être créée.

Cela concerne :

- génération automatique ;
- modification manuelle ;
- remplacement ;
- déplacement d'une affectation.

Le système doit empêcher toute création d'affectation pendant une période de fermeture.

---

# 4. Jours fériés

Par défaut, un jour férié est considéré comme fermé.

Aucune affectation ne doit être générée.

Une exception peut être définie si le laboratoire est explicitement déclaré ouvert pour cette date.

---

# 5. Fermeture exceptionnelle

Une fermeture exceptionnelle est prioritaire sur toutes les règles de planning.

Exemples :

- travaux ;
- fermeture administrative ;
- fermeture annuelle ;
- incident technique.

Pendant une fermeture :

- aucun poste ne doit être planifié ;
- aucun employé ne doit être affecté ;
- aucun remplacement ne doit être proposé.

---

# 6. Profil employé / poste

Un employé peut être affecté uniquement à un poste compatible avec son profil.

Exemple :

Profil :

Technicien

Poste :

Prélèvement

=> autorisé si le profil est compatible.

Profil :

Secrétaire

Poste :

Prélèvement

=> interdit.

La compatibilité doit être paramétrable.

---

# 7. Compétences

Certains postes nécessitent des compétences spécifiques.

Un employé ne peut être affecté au poste que s'il possède les compétences nécessaires.

Le niveau de compétence peut être contrôlé.

Exemple :

Poste :

Analyse spécialisée

Compétence :

Analyse X

Niveau minimum :

2

Un employé ayant le niveau 1 ne peut pas être affecté.

---

# 8. Absences et congés

Un employé absent ne peut jamais être affecté.

Les absences peuvent être ajoutées avant ou après la génération du planning.

---

# 9. Génération avant les congés

Le planning peut être généré avant que tous les congés soient connus.

Le planning généré est alors considéré comme prévisionnel.

Lorsque des congés sont ajoutés :

1. identifier les affectations concernées ;
2. supprimer ou désactiver l'affectation devenue impossible ;
3. rechercher une solution de remplacement ;
4. appliquer les règles de compatibilité ;
5. appliquer les règles de temps de travail ;
6. appliquer les règles de rotation ;
7. enregistrer la modification.

---

# 10. Recalcul automatique

Lorsqu'une absence est ajoutée après génération :

Le système doit automatiquement analyser les conséquences.

Deux résultats sont possibles.

## Solution trouvée

Le moteur propose ou applique le remplacement selon le mode configuré.

## Aucune solution

La case concernée doit apparaître comme non couverte.

Le planning affiche :

?

Le responsable doit alors effectuer une intervention manuelle.

---

# 11. Remplacements

Un remplaçant doit respecter les mêmes contraintes qu'une affectation normale.

Le système doit vérifier :

- profil ;
- compétences ;
- disponibilité ;
- absence ;
- horaires ;
- temps de repos ;
- temps de travail ;
- laboratoire.

---

# 12. Sélection du meilleur remplaçant

Lorsque plusieurs employés sont compatibles, le moteur doit calculer un score.

Le score doit notamment prendre en compte :

1. compatibilité du profil ;
2. compétences ;
3. disponibilité ;
4. heures déjà planifiées ;
5. équilibre des heures ;
6. nombre de samedis déjà travaillés ;
7. distance ou laboratoire de rattachement si cette règle est activée.

Le moteur doit privilégier l'employé ayant le meilleur score.

---

# 13. Rotation du planning

Le planning peut fonctionner selon une période de rotation configurable.

La période de rotation peut être :

- 1 semaine ;
- 2 semaines ;
- 3 semaines.

La valeur doit être paramétrable.

## Principe

Le moteur génère un planning correspondant à la période de rotation choisie.

Une fois la période définie, les affectations sont répétées selon le même cycle.

### Rotation de 2 semaines

Cycle 3 semaines
     │
     ├── Semaine 1
     ├── Semaine 2


Puis :

Janvier
 ├── S1 → modèle semaine 1
 ├── S2 → modèle semaine 2
 ├── S3 → modèle semaine 1
 ├── S4 → modèle semaine 2
 └── S5 → modèle semaine 2
 
Et ainsi de suite.

### Rotation de 3 semaines

Cycle 3 semaines
     │
     ├── Semaine 1
     ├── Semaine 2
     └── Semaine 3

Puis :

Janvier
 ├── S1 → modèle semaine 1
 ├── S2 → modèle semaine 2
 ├── S3 → modèle semaine 3
 ├── S4 → modèle semaine 1
 └── S5 → modèle semaine 2

Et ainsi de suite.

---

## Conservation du planning

Lorsque le cycle est actif, les affectations restent identiques d'un cycle à l'autre.

Le système ne doit pas recalculer aléatoirement les affectations à chaque nouvelle semaine.

L'objectif est de permettre aux équipes de connaître leur organisation à l'avance.

---

## Exemple

Rotation de 3 semaines :

| Employé | Semaine 1 | Semaine 2 | Semaine 3 |
|---|---|---|---|
| Employé A | Poste matin | Poste après-midi | Repos |
| Employé B | Poste après-midi | Repos | Poste matin |
| Employé C | Repos | Poste matin | Poste après-midi |

Le cycle suivant reprend exactement le même modèle :

| Employé | Semaine 4 | Semaine 5 | Semaine 6 |
|---|---|---|---|
| Employé A | Poste matin | Poste après-midi | Repos |
| Employé B | Poste après-midi | Repos | Poste matin |
| Employé C | Repos | Poste matin | Poste après-midi |

---

## Modification du cycle

Le responsable peut modifier la rotation.

Toute modification d'une rotation existante doit :

- créer une nouvelle version ;
- conserver l'ancien cycle ;
- indiquer la date d'entrée en vigueur ;
- conserver l'historique.

---

## Congés et absences

Les congés et absences peuvent modifier temporairement une occurrence du cycle.

Exemple :

Le cycle prévoit :

Employé A → Poste matin

Mais l'employé est en congé.

Le système doit rechercher un remplacement pour cette occurrence.

Le cycle de référence ne doit pas être détruit par ce remplacement.

Lorsque l'absence prend fin, le cycle normal reprend.

---

## Repos compensateur du samedi

Le cycle doit également intégrer les règles liées aux samedis travaillés.

Un samedi travaillé doit générer le repos compensateur prévu par la configuration.

Le repos doit faire partie du cycle ou être calculé automatiquement selon la règle configurée.

---

## Période de validité

Une rotation possède :

- une date de début ;
- une date de fin éventuelle ;
- une durée de cycle ;
- un statut actif/inactif.

---

## Changement de cycle

Lorsqu'un responsable passe par exemple d'une rotation de 2 semaines à une rotation de 3 semaines :

Le nouveau cycle ne doit pas écraser l'ancien.

Le système doit :

1. clôturer l'ancien cycle ;
2. conserver son historique ;
3. créer le nouveau cycle ;
4. définir sa date de début ;
5. générer le nouveau planning.

---

## Priorité

Le cycle de rotation constitue le planning de référence.

Les éléments suivants peuvent modifier temporairement une occurrence :

- congé ;
- absence ;
- fermeture exceptionnelle ;
- remplacement ;
- modification exceptionnelle validée.

Ces modifications ne doivent pas modifier le modèle de rotation original.

La fréquence de rotation doit être paramétrable par employé ou par règle d'équipe.

Exemples :

- 1 samedi sur 2 ;
- 1 samedi sur 3.

Le moteur doit conserver l'historique nécessaire pour calculer la rotation.

Le système doit éviter de sélectionner systématiquement les mêmes employés.

---

# 13.1 Repos compensateur après un samedi travaillé

Lorsqu'un employé travaille un samedi, le moteur doit prévoir un jour de repos en semaine selon les règles configurées du laboratoire.

Le jour de repos compensateur doit être considéré comme une indisponibilité planifiée pour les autres affectations.

## Principe

Un samedi travaillé génère automatiquement un repos compensateur.

Exemple :

Samedi :

08:00 - 13:00

Le moteur doit attribuer un jour de repos pendant la semaine concernée ou selon la règle configurée.

---

## Paramétrage

La règle doit être configurable.

Paramètres possibles :

- nombre de jours de repos générés ;
- période pendant laquelle le repos doit être pris ;
- jours autorisés pour le repos ;
- jours interdits ;
- possibilité de choisir automatiquement le jour ;
- possibilité de modifier manuellement le jour par le responsable.

---

## Choix du jour de repos

Lorsque plusieurs jours sont possibles, le moteur doit choisir le jour permettant de respecter au mieux :

1. les contraintes légales et conventionnelles ;
2. les besoins minimums des postes ;
3. les compétences nécessaires ;
4. l'équilibre des heures de l'équipe ;
5. les autres absences ;
6. les préférences configurées.

---

## Interdiction de double affectation

Le jour de repos compensateur doit être pris en compte comme une indisponibilité.

L'employé ne peut donc pas être affecté à un poste ce jour-là.

---

## Modification manuelle

Le responsable peut modifier le jour de repos si les règles obligatoires restent respectées.

Toute modification doit être historisée.

---

## Cas de plusieurs samedis travaillés

Le moteur doit prendre en compte l'historique des samedis travaillés et des repos déjà attribués afin d'éviter :

- un dépassement du temps de travail ;
- une absence de repos compensateur ;
- une accumulation incorrecte des repos.

---

## Recalcul

Si le planning est recalculé après :

- ajout d'un congé ;
- modification d'un poste ;
- modification des horaires ;
- modification de la rotation du samedi ;

le moteur doit vérifier que le repos compensateur reste valide.

Si le repos devient impossible, le système doit signaler le conflit au responsable.

---

# 14. Temps de travail

Le moteur doit respecter le contrat de travail.

Paramètres possibles :

- heures hebdomadaires ;
- temps partiel ;
- jours travaillés ;
- heures supplémentaires autorisées.

Le dépassement doit générer une alerte ou être interdit selon la configuration.

---

# 15. Temps de repos

Un temps de repos minimum doit être configurable.

Le moteur doit vérifier le repos entre deux affectations.

Exemple :

Fin :

21:00

Début suivant :

07:00

Si le repos minimum configuré est de 11 heures :

=> affectation interdite.

---

# 16. Chevauchements

Un employé ne peut pas avoir deux affectations qui se chevauchent.

Exemple :

08:00 - 12:00

et

10:00 - 14:00

=> interdit.

---

# 17. Effectif minimum

Chaque poste peut définir un nombre minimum d'employés.

Exemple :

Accueil :

minimum 2 secrétaires.

Si seulement 1 personne est disponible :

Le planning doit signaler le manque.

---

# 18. Effectif maximum

Chaque poste peut également définir un nombre maximum d'employés.

Le moteur ne doit pas dépasser cette limite sans autorisation explicite.

---

# 19. Équilibrage

Lorsque plusieurs solutions sont possibles, le moteur doit rechercher une répartition équitable.

Critères :

- heures travaillées ;
- nombre de jours ;
- nombre de samedis ;
- répartition des postes.

L'objectif est d'éviter de surcharger toujours les mêmes employés.

---

# 20. Préférences

Les préférences personnelles peuvent être prises en compte lorsqu'elles ne sont pas incompatibles avec les contraintes obligatoires.

Exemples :

- préférence pour un poste ;
- préférence horaire ;
- indisponibilité déclarée.

Une préférence ne doit jamais permettre de violer une contrainte obligatoire.

---

# 21. Planning prévisionnel

Un planning peut être généré comme :

Brouillon

puis :

Prévisionnel

puis :

Validé

puis :

Verrouillé

---

# 22. Planning verrouillé

Un planning verrouillé ne peut pas être modifié directement.

Toute modification doit créer une nouvelle version.

L'ancienne version doit rester accessible.

---

# 23. Versionnement

Chaque modification importante doit créer une nouvelle version du planning.

Exemple :

Planning version 1

Après ajout d'un congé :

Planning version 2

Après remplacement :

Planning version 3

---

# 24. Historique

Toutes les modifications importantes doivent être enregistrées.

Le journal doit contenir :

- utilisateur ;
- date ;
- action ;
- ancienne valeur ;
- nouvelle valeur ;
- motif.

---

# 25. Intervention manuelle

Le responsable doit pouvoir modifier manuellement une affectation.

Cependant, les règles bloquantes doivent rester contrôlées.

Une intervention manuelle ne doit pas permettre :

- d'affecter un employé absent ;
- de créer une affectation pendant une fermeture ;
- de créer un chevauchement ;
- d'affecter un profil incompatible ;
- de violer une règle obligatoire.

---

# 26. Case non couverte

Lorsqu'aucune solution n'est trouvée :

La cellule affiche :

?

Elle doit également afficher une indication permettant au responsable de comprendre pourquoi elle n'est pas couverte.

Exemples :

- aucun employé disponible ;
- compétence manquante ;
- dépassement du temps de travail ;
- laboratoire fermé ;
- aucun remplaçant compatible.

---

# 27. Mode simulation

Le moteur doit pouvoir simuler une modification avant de l'appliquer.

Exemple :

Le responsable ajoute un congé.

Le système peut afficher :

Affectations impactées :

3

Remplacements possibles :

2

Aucune solution :

1

Le responsable valide ensuite les modifications.

---

# 28. Principe de sécurité

Le moteur ne doit jamais modifier silencieusement un planning validé.

Toute modification automatique doit être :

- détectable ;
- historisée ;
- réversible.

---

# 29. Extensibilité

Les règles doivent être implémentées de manière modulaire.

Il doit être possible d'ajouter ultérieurement :

- jours fériés spécifiques ;
- règles conventionnelles ;
- nouvelles rotations ;
- nouveaux profils ;
- nouvelles compétences ;
- nouveaux types de postes ;
- nouvelles contraintes horaires.

Les règles métier ne doivent pas être dispersées dans les composants Livewire.