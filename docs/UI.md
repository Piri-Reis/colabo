# UI — Interface utilisateur

## Application de gestion de planning multi-laboratoires

Version : 1.0

---

# 1. Principes généraux

L'interface doit être :

* simple ;
* rapide ;
* responsive ;
* adaptée à une utilisation professionnelle ;
* utilisable sur ordinateur et tablette.

La majorité des opérations de gestion doivent pouvoir être réalisées sans rechargement complet de la page lorsque Livewire est pertinent.

Technologies utilisées :

* Laravel Blade ;
* Livewire ;
* Volt ;
* Tailwind CSS ;
* Alpine.js lorsque nécessaire.

---

# 2. Navigation principale

La navigation principale doit contenir :

* Tableau de bord ;
* Planning ;
* Laboratoires ;
* Équipes ;
* Employés ;
* Postes ;
* Congés et absences ;
* Paramètres.

Les éléments affichés doivent dépendre des permissions de l'utilisateur.

---

# 3. Tableau de bord

Le tableau de bord doit présenter :

* nombre de laboratoires ;
* nombre d'employés ;
* plannings à valider ;
* absences à venir ;
* postes non couverts ;
* alertes ;
* prochains samedis travaillés.

Le responsable doit pouvoir accéder rapidement à son laboratoire principal.

---

# 4. Gestion des laboratoires

## Liste

Afficher :

* nom ;
* code ;
* ville ;
* statut ;
* nombre d'employés ;
* actions.

Actions :

* consulter ;
* modifier ;
* désactiver.

## Création / modification

Le formulaire doit permettre de définir :

### Informations générales

* nom ;
* code ;
* adresse ;
* code postal ;
* ville ;
* téléphone ;
* email.

Les informations de contact doivent être facultatives.

### Horaires

Pour chaque jour :

* ouvert / fermé ;
* heure d'ouverture ;
* heure de fermeture.

### Paramètres de planning

* durée de rotation ;
* règle du samedi ;
* repos compensateur ;
* temps de repos minimum ;
* autres règles configurables.

---

# 5. Gestion des équipes

## Liste

Afficher :

* nom ;
* laboratoire ;
* responsable ;
* nombre d'employés ;
* statut.

## Équipe

Afficher :

* informations générales ;
* membres ;
* profils ;
* compétences ;
* règles de rotation ;
* horaires.

---

# 6. Gestion des employés

## Liste

Filtres :

* laboratoire ;
* équipe ;
* profil ;
* statut.

Afficher :

* nom ;
* prénom ;
* profil ;
* laboratoire ;
* équipe ;
* heures contractuelles ;
* statut.

## Fiche employé

### Informations personnelles

* nom ;
* prénom ;
* email ;
* téléphone ;
* adresse.

Toutes les informations facultatives doivent pouvoir être laissées vides.

### Informations professionnelles

* numéro employé ;
* profil ;
* laboratoire ;
* équipe ;
* date d'entrée ;
* type de contrat ;
* nombre d'heures hebdomadaires.

### Compétences

Afficher les compétences et niveaux.

### Disponibilités

Permettre de définir les disponibilités et indisponibilités.

### Rotation

Afficher :

* fréquence des samedis ;
* cycle ;
* historique.

---

# 7. Gestion des profils

Permettre :

* création ;
* modification ;
* activation ;
* désactivation.

Exemples :

* Technicien ;
* Secrétaire.

---

# 8. Gestion des compétences

Permettre :

* création ;
* modification ;
* activation ;
* désactivation.

Afficher :

* nom ;
* description ;
* niveau.

---

# 9. Gestion des postes

## Liste

Afficher :

* nom ;
* code ;
* laboratoire ;
* profils compatibles ;
* statut.

## Création / modification

Permettre de définir :

* nom ;
* code ;
* description ;
* profils compatibles ;
* compétences nécessaires ;
* horaires ;
* effectif minimum ;
* effectif maximum.

---

# 10. Gestion des congés et absences

## Liste

Filtres :

* laboratoire ;
* employé ;
* type ;
* période ;
* statut.

Afficher :

* employé ;
* type ;
* début ;
* fin ;
* statut.

## Création

Permettre :

* choix de l'employé ;
* type ;
* date de début ;
* date de fin ;
* commentaire.

Après enregistrement d'une absence :

Le système doit vérifier si elle impacte un planning existant.

---

# 11. Planning

Le planning constitue l'écran principal de l'application.

## Sélecteurs

L'utilisateur doit pouvoir choisir :

* laboratoire ;
* équipe ;
* période ;
* semaine ;
* mois ;
* cycle.

---

# 12. Vue planning

Le planning doit être présenté sous forme de grille.

Exemple :

| Employé | Lundi      | Mardi | Mercredi | Jeudi      | Vendredi   | Samedi |
| ------- | ---------- | ----- | -------- | ---------- | ---------- | ------ |
| Dupont  | Matin      | Matin | Repos    | Après-midi | Matin      | Repos  |
| Martin  | Après-midi | Repos | Matin    | Matin      | Après-midi | Samedi |
| Durand  | Repos      | Matin | Matin    | Repos      | Matin      | Repos  |

Chaque cellule doit afficher :

* poste ;
* horaire ;
* statut.

---

# 13. États visuels du planning

Une cellule peut représenter :

* travail normal ;
* repos ;
* congé ;
* absence ;
* remplacement ;
* poste non couvert ;
* laboratoire fermé ;
* jour férié.

Une case non couverte doit afficher :

?

Elle doit permettre d'ouvrir les possibilités de remplacement.

Un laboratoire fermé doit être clairement identifiable dans le planning et aucune affectation ne doit être possible.

---

# 14. Génération du planning

Le responsable doit pouvoir sélectionner :

* laboratoire ;
* période ;
* cycle ;
* date de début ;
* règles applicables.

Puis :

**Générer le planning**

Le système doit afficher un résumé avant validation :

* nombre d'affectations ;
* postes couverts ;
* postes non couverts ;
* conflits ;
* alertes ;
* jours de fermeture.

---

# 15. Modification du planning

Le responsable doit pouvoir :

* déplacer une affectation ;
* changer un poste ;
* changer un employé ;
* ajouter un remplacement.

Les règles bloquantes doivent être vérifiées immédiatement.

---

# 16. Gestion des conflits

Lorsqu'une modification est impossible, l'interface doit expliquer clairement pourquoi.

Exemples :

> Employé absent pendant cette période.

> Temps de repos minimum non respecté.

> Profil incompatible avec ce poste.

> Laboratoire fermé.

> Jour férié et laboratoire fermé.

> Compétence requise absente.

> Dépassement du temps de travail.

---

# 17. Congé ajouté après génération

Lorsqu'un congé est ajouté sur une période déjà planifiée :

L'interface doit afficher les affectations impactées.

Exemple :

> 2 affectations impactées.

Le système doit afficher :

* solutions proposées ;
* remplaçants possibles ;
* affectations restant non couvertes.

Le responsable peut valider les changements.

Le cycle de référence ne doit pas être modifié par le congé.

Seule l'occurrence concernée doit être modifiée.

---

# 18. Rotation

L'interface doit afficher clairement le cycle.

Exemple :

```text
Cycle : 3 semaines

Semaine 1 → 01/09 - 07/09
Semaine 2 → 08/09 - 14/09
Semaine 3 → 15/09 - 21/09

Puis répétition du cycle.
```

Les rotations disponibles sont :

* 1 semaine ;
* 2 semaines ;
* 3 semaines.

Le cycle doit rester identique lorsqu'il se répète.

---

# 19. Samedi et repos compensateur

Le planning doit permettre d'identifier facilement :

* qui travaille le samedi ;
* quelle règle de rotation est appliquée ;
* quel repos compensateur est prévu ;
* quel jour de la semaine correspond au repos compensateur.

Exemple :

```text
Samedi travaillé
        ↓
Repos compensateur
        ↓
Mercredi
```

Le repos compensateur doit apparaître directement dans le planning comme un jour de repos.

Il doit empêcher une autre affectation le même jour.

Si le jour de repos compensateur est modifié, le système doit vérifier toutes les contraintes du planning.

---

# 20. Planning verrouillé

Un planning verrouillé doit être affiché en lecture seule.

Les modifications doivent passer par un processus spécifique de modification exceptionnelle.

---

# 21. Version du planning

Afficher :

```text
Planning
Version 3
Dernière modification : 12/09/2026
```

Permettre de consulter les versions précédentes selon les permissions.

---

# 22. Export Excel

Depuis l'écran planning :

**Exporter Excel**

Options :

* planning affiché ;
* période ;
* laboratoire ;
* équipe ;
* cycle.

L'export doit être lisible et exploitable directement dans Excel.

---

# 23. Responsive

L'application doit être utilisable :

* desktop ;
* tablette.

La vue planning doit rester exploitable sur écran plus petit.

Les écrans de gestion classiques peuvent utiliser des tableaux responsive.

---

# 24. Accessibilité

Prévoir :

* labels explicites ;
* messages d'erreur compréhensibles ;
* navigation clavier lorsque possible ;
* contrastes suffisants ;
* indications textuelles ne reposant pas uniquement sur la couleur.

---

# 25. Confirmation des actions sensibles

Demander une confirmation avant :

* suppression ;
* désactivation ;
* verrouillage d'un planning ;
* modification importante d'un cycle ;
* remplacement définitif.

---

# 26. Notifications

Prévoir des notifications pour :

* planning généré ;
* planning modifié ;
* planning à valider ;
* congé impactant un planning ;
* poste non couvert ;
* conflit ;
* remplacement nécessaire ;
* modification du cycle ;
* planning verrouillé.

