# CLAUDE.md

## Projet

Application web de gestion de planning pour plusieurs laboratoires.

L'application permet de gérer :

* plusieurs laboratoires ;
* équipes ;
* employés ;
* profils métier ;
* compétences ;
* postes ;
* horaires ;
* rotations ;
* samedis travaillés ;
* repos compensateurs ;
* congés ;
* absences ;
* remplacements ;
* plannings ;
* versions de planning ;
* exports Excel.

---

# 1. Documents de référence

Avant toute modification importante du projet, lire les documents suivants :

```text
docs/SPEC.md
docs/DATABASE.md
docs/RULES.md
docs/ROADMAP.md
docs/UI.md
```

Ces documents constituent la référence fonctionnelle du projet.

## Règle fondamentale

Ne jamais inventer une règle métier lorsque celle-ci n'est pas définie.

Si une décision métier importante manque :

1. identifier le point ambigu ;
2. ne pas inventer une logique complexe ;
3. demander une clarification avant de l'implémenter.

---

# 2. Stack technique

Le projet utilise :

* Laravel dernière version stable installée dans le projet ;
* PHP compatible avec cette version ;
* MySQL ;
* Livewire ;
* Livewire Volt ;
* Tailwind CSS ;
* Alpine.js ;
* Laravel Breeze ;
* Docker ;
* Laravel Sail.

Les dépendances doivent être utilisées uniquement lorsqu'elles apportent une réelle valeur.

Ne pas ajouter une nouvelle dépendance sans justification.

---

# 3. Environnement

Le projet fonctionne avec Docker.

Le développement doit être réalisé dans l'environnement Docker existant.

Ne pas supposer que PHP, Composer, Node ou MySQL doivent être installés directement sur Ubuntu.

Utiliser les conteneurs du projet lorsque cela est nécessaire.

Le projet est situé dans :

```text
/home/malfi/projets/colabo
```

---

# 4. Architecture

Respecter les conventions Laravel.

Utiliser :

* Models pour les données et relations ;
* Form Requests pour les validations complexes ;
* Policies pour les autorisations ;
* Services pour la logique métier ;
* Actions lorsque cela améliore la lisibilité ;
* Livewire pour les interfaces interactives ;
* Jobs pour les traitements longs ou asynchrones ;
* Events/Listeners lorsque pertinent.

Ne pas mettre la logique complexe du moteur de planning directement dans :

* les contrôleurs ;
* les composants Livewire ;
* les vues Blade.

---

# 5. Moteur de planning

Le moteur de planning est une partie critique du projet.

Il doit être isolé de l'interface utilisateur.

La logique doit être testable indépendamment de Livewire.

Prévoir une architecture permettant de faire évoluer les règles.

Le moteur doit distinguer :

* contraintes bloquantes ;
* contraintes importantes ;
* critères d'optimisation.

---

# 6. Contraintes bloquantes

Une affectation ne peut jamais être créée si elle viole une contrainte bloquante.

Notamment :

* laboratoire fermé ;
* jour férié avec laboratoire fermé ;
* employé absent ;
* employé indisponible ;
* chevauchement horaire ;
* temps de repos minimum non respecté ;
* dépassement interdit du temps de travail ;
* profil incompatible ;
* compétence obligatoire absente.

Ces règles doivent également être vérifiées lors des modifications manuelles.

---

# 7. Laboratoires fermés

Un laboratoire fermé ne peut avoir aucune affectation.

Cela s'applique à :

* génération automatique ;
* modification manuelle ;
* remplacement ;
* déplacement d'une affectation.

Ne jamais contourner cette règle dans l'interface.

---

# 8. Jours fériés

Par défaut, les jours fériés entraînent la fermeture du laboratoire.

Aucune affectation ne doit être générée.

Une ouverture exceptionnelle doit être explicitement configurée.

---

# 9. Rotation du planning

Le planning doit pouvoir fonctionner sur une rotation configurable.

Valeurs prévues :

* 1 semaine ;
* 2 semaines ;
* 3 semaines.

Un cycle de 2 semaines se répète :

```text
S1 → S2 → S1 → S2
```

Un cycle de 3 semaines se répète :

```text
S1 → S2 → S3 → S1 → S2 → S3
```

Le modèle de rotation ne doit pas être modifié lorsqu'une occurrence particulière est modifiée.

---

# 10. Congés après génération

Un planning peut être généré avant la saisie de tous les congés.

Lorsqu'un congé est ajouté après génération :

1. identifier les affectations impactées ;
2. rechercher les solutions ;
3. proposer ou appliquer les remplacements selon la configuration ;
4. conserver le modèle de rotation ;
5. modifier uniquement l'occurrence concernée ;
6. historiser la modification.

Une absence ne doit jamais modifier silencieusement le cycle de référence.

---

# 11. Samedi travaillé

La fréquence des samedis doit être paramétrable.

Exemples :

* 1 samedi sur 2 ;
* 1 samedi sur 3.

Le moteur doit tenir compte de l'historique des samedis travaillés.

---

# 12. Repos compensateur

Lorsqu'un employé travaille un samedi, le système doit appliquer la règle de repos compensateur configurée.

Par défaut :

```text
1 samedi travaillé = 1 journée de repos en semaine
```

Le jour de repos doit être intégré au planning.

Le repos compensateur interdit toute autre affectation sur cette journée.

---

# 13. Remplacements

Un remplaçant doit respecter les mêmes contraintes qu'une affectation normale.

Le système doit contrôler :

* profil ;
* compétences ;
* disponibilité ;
* absence ;
* horaires ;
* repos ;
* temps de travail ;
* laboratoire.

Lorsqu'il existe plusieurs candidats, le système doit utiliser un mécanisme de classement permettant de privilégier la solution la plus équilibrée.

---

# 14. Cases non couvertes

Lorsqu'aucune solution n'est possible, afficher :

```text
?
```

Le système doit également indiquer la raison.

Exemples :

* aucun employé disponible ;
* compétence manquante ;
* dépassement horaire ;
* aucun remplaçant compatible.

---

# 15. Versionnement

Un planning possède un état.

États :

```text
brouillon
prévisionnel
modifié
validé
verrouillé
```

Un planning verrouillé ne doit pas être modifié directement.

Toute modification exceptionnelle doit être historisée et versionnée.

---

# 16. Base de données

Respecter `docs/DATABASE.md`.

Ne pas créer de nouvelles tables ou colonnes importantes sans vérifier leur cohérence avec le modèle de données.

Les relations doivent utiliser des clés étrangères lorsque cela est pertinent.

Ajouter les index nécessaires aux requêtes fréquentes.

---

# 17. Nullabilité

Les informations personnelles, administratives et de contact facultatives doivent être `nullable`.

Exemples :

```text
email
phone
address
postal_code
city
```

Ne pas rendre une information obligatoire sans justification métier.

Les champs réellement nécessaires au fonctionnement restent obligatoires.

Exemples :

```text
laboratory_id
employee_id
position_id
date
```

La validation Laravel et les contraintes MySQL doivent rester cohérentes.

---

# 18. Validation

Toute donnée utilisateur doit être validée.

Les validations doivent être placées au bon niveau :

* Form Requests ;
* règles Livewire ;
* validations métier ;
* contraintes de base de données.

Les règles métier critiques ne doivent pas dépendre uniquement de la validation HTML.

---

# 19. Autorisations

Toutes les opérations sensibles doivent être protégées.

Utiliser les Policies et/ou Gates Laravel.

Un utilisateur ne doit pas pouvoir :

* accéder à un autre laboratoire sans autorisation ;
* modifier un planning qui ne lui appartient pas ;
* modifier un planning verrouillé ;
* modifier les paramètres réservés aux administrateurs.

---

# 20. Livewire

Utiliser Livewire pour les interfaces nécessitant de l'interactivité.

Éviter les composants Livewire gigantesques.

Préférer plusieurs composants ayant chacun une responsabilité claire.

La logique métier complexe doit rester dans les Services/Actions.

---

# 21. Interface

Respecter `docs/UI.md`.

Utiliser Tailwind CSS.

L'interface doit être :

* claire ;
* professionnelle ;
* responsive ;
* cohérente ;
* accessible.

Ne pas ajouter de couleurs ou de comportements arbitraires sans cohérence avec l'interface existante.

---

# 22. Tests

Toute fonctionnalité métier importante doit avoir des tests.

Priorité aux tests du moteur de planning.

Tester notamment :

* laboratoire fermé ;
* jour férié ;
* congé ;
* absence ;
* chevauchement ;
* repos minimum ;
* profil incompatible ;
* compétence manquante ;
* rotation 2 semaines ;
* rotation 3 semaines ;
* samedi sur deux ;
* samedi sur trois ;
* repos compensateur ;
* remplacement ;
* absence ajoutée après génération ;
* case non couverte ;
* planning verrouillé ;
* versionnement.

---

# 23. Tests du moteur

Le moteur doit être testable avec des scénarios réalistes.

Un test métier doit décrire clairement :

```text
Étant donné...
Lorsque...
Alors...
```

Exemple :

```text
Étant donné qu'un laboratoire est fermé un jour férié
Lorsque le planning est généré
Alors aucune affectation ne doit être créée.
```

---

# 24. Migrations

Les migrations doivent être :

* cohérentes ;
* réversibles lorsque possible ;
* correctement indexées ;
* accompagnées des contraintes nécessaires.

Ne pas modifier une migration déjà utilisée en production.

Créer une nouvelle migration pour une modification de structure.

---

# 25. Seeders

Les données de démonstration doivent être créées avec des seeders.

Les seeders doivent permettre de générer un environnement de test réaliste.

Prévoir notamment :

* plusieurs laboratoires ;
* plusieurs profils ;
* plusieurs employés ;
* plusieurs compétences ;
* plusieurs postes ;
* horaires ;
* rotations ;
* congés ;
* planning de démonstration.

---

# 26. Code

Respecter les conventions Laravel et PHP.

Privilégier :

* code lisible ;
* petites méthodes ;
* responsabilités uniques ;
* noms explicites ;
* typage lorsque pertinent ;
* commentaires uniquement lorsque la logique n'est pas évidente.

Ne pas produire volontairement du code complexe lorsque le problème peut être résolu simplement.

---

# 27. Dépendances

Avant d'ajouter une dépendance Composer ou NPM :

1. vérifier si Laravel fournit déjà la fonctionnalité ;
2. vérifier si une dépendance existante permet de répondre au besoin ;
3. ajouter la dépendance uniquement si elle est réellement nécessaire.

Documenter la raison lorsqu'une nouvelle dépendance importante est ajoutée.

---

# 28. Commandes

Avant de terminer une fonctionnalité importante :

* vérifier les erreurs PHP ;
* exécuter les tests concernés ;
* vérifier les migrations ;
* vérifier le formatage ;
* vérifier que l'application démarre correctement.

Ne pas déclarer une fonctionnalité terminée sans vérification.

---

# 29. Git

Faire des commits cohérents.

Un commit doit correspondre autant que possible à une fonctionnalité ou une étape logique.

Éviter les commits contenant de nombreuses modifications sans rapport.

Ne pas supprimer ou réécrire l'historique Git sans demande explicite.

---

# 30. Documentation

Lorsque le comportement métier change :

mettre à jour le document correspondant dans `docs/`.

Les documents doivent rester cohérents entre eux.

Si une modification du code contredit la documentation :

ne pas ignorer la contradiction.

Identifier le conflit et le résoudre explicitement.

---

# 31. Ordre de développement

Respecter `docs/ROADMAP.md`.

Ne pas commencer directement par le moteur complexe de planning.

Construire progressivement :

1. fondations ;
2. utilisateurs ;
3. laboratoires ;
4. employés ;
5. profils ;
6. compétences ;
7. postes ;
8. horaires ;
9. rotations ;
10. moteur ;
11. congés ;
12. remplacements ;
13. interface planning ;
14. export ;
15. optimisation.

---

# 32. Règle fondamentale

Le projet doit privilégier :

```text
Fiabilité
>
Respect des règles métier
>
Testabilité
>
Maintenabilité
>
Performance
>
Vitesse de développement
```

Une fonctionnalité ne doit pas être considérée comme terminée simplement parce qu'elle fonctionne visuellement.

Elle doit également respecter :

* la spécification ;
* les règles métier ;
* la base de données ;
* les autorisations ;
* les tests ;
* l'architecture du projet.
