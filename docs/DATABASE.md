# DATABASE — Modèle de données

## Application de gestion de planning multi-laboratoires

Version : 1.0

---

# 1. Principes

La base de données doit être conçue pour :

- gérer plusieurs laboratoires ;
- gérer plusieurs équipes ;
- gérer plusieurs profils métier ;
- gérer les postes et leurs horaires ;
- gérer les compétences ;
- gérer les congés et absences ;
- générer et modifier les plannings ;
- gérer les remplacements ;
- conserver l'historique des modifications.

Les règles métier complexes ne doivent pas être stockées directement dans les contrôleurs Laravel.

Elles doivent être implémentées dans des services métier dédiés.

---

# 2. Utilisateurs

## users

Table Laravel standard des utilisateurs.

Champs principaux :

- id
- name
- email
- password
- email_verified_at
- created_at
- updated_at

Un utilisateur peut être associé à un employé.

---

# 3. Rôles

## roles

Champs :

- id
- name
- slug
- description
- created_at
- updated_at

Rôles initiaux :

- administrateur
- responsable_laboratoire
- employe

Le système doit permettre d'ajouter d'autres rôles.

---

# 4. Laboratoires

## laboratories

Champs :

- id
- name
- code
- address
- postal_code
- city
- phone
- email
- timezone
- active
- created_at
- updated_at

Un laboratoire possède :

- des employés ;
- des postes ;
- des horaires d'ouverture ;
- des règles de planning.

---

# 5. Jours et horaires d'ouverture

## laboratory_opening_hours

Champs :

- id
- laboratory_id
- day_of_week
- is_open
- opening_time
- closing_time
- created_at
- updated_at

Un laboratoire peut avoir des horaires différents selon le jour.

Exemple :

Lundi :

07:00 → 19:00

Samedi :

07:00 → 13:00

Dimanche :

fermé

---

# 6. Profils métier

## profiles

Champs :

- id
- name
- slug
- description
- active
- created_at
- updated_at

Exemples :

- technicien
- secretaire

---

# 7. Employés

## employees

Champs :

- id
- user_id
- laboratory_id
- profile_id
- employee_number
- first_name
- last_name
- email
- phone
- hire_date
- contract_hours_week
- employment_type
- active
- created_at
- updated_at

Un employé appartient à un laboratoire et possède un profil métier.

---

# 8. Compétences

## skills

Champs :

- id
- name
- slug
- description
- active
- created_at
- updated_at

---

## employee_skill

Table pivot.

Champs :

- employee_id
- skill_id
- level
- valid_from
- valid_until
- created_at
- updated_at

Un employé peut posséder plusieurs compétences.

---

# 9. Postes

## positions

Champs :

- id
- laboratory_id
- name
- code
- description
- active
- created_at
- updated_at

Un poste appartient à un laboratoire.

---

# 10. Compatibilité profil / poste

## position_profile

Table pivot.

Champs :

- position_id
- profile_id

Un poste peut être accessible à plusieurs profils.

---

# 11. Compétences nécessaires pour un poste

## position_skill

Table pivot.

Champs :

- position_id
- skill_id
- required_level

Un poste peut nécessiter plusieurs compétences.

---

# 12. Horaires des postes

## position_schedules

Champs :

- id
- position_id
- day_of_week
- start_time
- end_time
- minimum_staff
- maximum_staff
- active
- created_at
- updated_at

Cette table définit les besoins du poste selon le jour.

Exemple :

Prélèvement :

Lundi

07:30 → 12:00

Minimum :

2 techniciens

---

# 13. Règles de rotation

## rotation_rules

Champs :

- id
- laboratory_id
- name
- frequency
- reference_date
- active
- created_at
- updated_at

Exemples :

- samedi sur deux
- samedi sur trois

La logique précise de rotation sera définie dans RULES.md.

---

# 14. Affectation des employés aux rotations

## employee_rotation_rules

Champs :

- id
- employee_id
- rotation_rule_id
- priority
- active
- created_at
- updated_at

---

# 15. Disponibilités

## employee_availabilities

Champs :

- id
- employee_id
- date
- start_time
- end_time
- available
- reason
- created_at
- updated_at

---

# 16. Congés et absences

## absences

Champs :

- id
- employee_id
- type
- start_datetime
- end_datetime
- status
- comment
- created_at
- updated_at

Types initiaux :

- congé
- maladie
- formation
- absence_exceptionnelle
- autre

Statuts :

- demandé
- validé
- refusé
- annulé

---

# 17. Plannings

## schedules

Un planning correspond à une période pour un laboratoire.

Champs :

- id
- laboratory_id
- start_date
- end_date
- status
- version
- generated_at
- validated_at
- locked_at
- created_by
- validated_by
- created_at
- updated_at

Statuts :

- brouillon
- prévisionnel
- modifié
- validé
- verrouillé

---

# 18. Affectations du planning

## schedule_assignments

Chaque ligne correspond à l'affectation d'un employé à un poste à une date et une période donnée.

Champs :

- id
- schedule_id
- employee_id
- position_id
- date
- start_time
- end_time
- status
- source
- replacement_for_id
- created_at
- updated_at

Sources possibles :

- automatique
- manuel
- remplacement

Statuts :

- prévu
- confirmé
- absent
- remplacement
- non_couvert

---

# 19. Cases non couvertes

Une affectation peut être marquée `non_couvert`.

Dans l'interface, elle doit être représentée par :

?

Le responsable pourra rechercher un remplaçant compatible.

---

# 20. Remplacements

## replacements

Champs :

- id
- schedule_assignment_id
- absent_employee_id
- replacement_employee_id
- reason
- status
- created_by
- created_at
- updated_at

Statuts :

- proposé
- accepté
- refusé
- annulé

---

# 21. Historique des modifications

## planning_change_logs

Champs :

- id
- schedule_id
- user_id
- action
- entity_type
- entity_id
- old_values
- new_values
- reason
- created_at

Les anciennes et nouvelles valeurs peuvent être stockées en JSON.

---

# 22. Contraintes importantes

Les clés étrangères doivent être utilisées.

Les index doivent être ajoutés notamment sur :

- laboratory_id
- employee_id
- profile_id
- position_id
- date
- start_datetime
- end_datetime
- schedule_id

Les contraintes d'unicité doivent être définies lorsque nécessaire.

---

# 23. Règle importante concernant les congés

Un planning peut être généré AVANT que tous les congés soient connus.

Lorsqu'un congé est ajouté après génération :

1. identifier les affectations impactées ;
2. recalculer les conflits ;
3. rechercher des remplaçants compatibles ;
4. proposer une nouvelle affectation ;
5. mettre à jour le planning ;
6. enregistrer la modification dans l'historique.

Le moteur ne doit jamais supprimer silencieusement une affectation existante.

---

# 24. Règle importante concernant les plannings validés

Un planning verrouillé ne doit plus être modifiable directement.

Une modification exceptionnelle doit :

- créer une nouvelle version ;
- conserver l'ancienne version ;
- enregistrer la raison ;
- enregistrer l'utilisateur ;
- conserver l'historique.

---

# 25. Évolution future

Le modèle doit pouvoir évoluer pour intégrer :

- jours fériés ;
- fermetures exceptionnelles ;
- multi-sites ;
- équipes mobiles ;
- compétences avec expiration ;
- demandes de congés ;
- échanges de postes entre employés ;
- notifications ;
- statistiques ;
- heures supplémentaires ;
- export Excel avancé.

---

# 26. Jours fériés

## holidays

Champs :

- id
- date
- name
- active
- created_at
- updated_at

---

# Ouvertures / fermetures exceptionnelles

## laboratory_closures

Champs :

- id
- laboratory_id
- start_datetime
- end_datetime
- type
- reason
- created_at
- updated_at

Types :

- jour_ferie
- fermeture_exceptionnelle
- fermeture_annuelle
- autre

---

# 27. Règles de nullabilité des données

Par défaut, les informations personnelles ou administratives qui ne sont pas indispensables au fonctionnement du système doivent être `nullable` en base de données.

Cela concerne notamment :

- téléphone ;
- téléphone secondaire ;
- email ;
- adresse ;
- complément d'adresse ;
- code postal ;
- ville ;
- date de naissance ;
- numéro de téléphone professionnel ;
- informations administratives facultatives ;
- identifiants ou références externes facultatifs.

## Principe

L'absence d'une information ne doit jamais empêcher la création ou la modification d'une entité lorsque cette information n'est pas indispensable au fonctionnement métier.

Exemple :

Un employé peut être créé sans :

- numéro de téléphone ;
- adresse ;
- email personnel.

---

## Champs obligatoires

Un champ ne doit être `NOT NULL` que lorsqu'il est réellement nécessaire au fonctionnement du système ou imposé par une règle métier.

Exemples possibles :

- nom d'un laboratoire ;
- nom d'un poste ;
- nom d'un profil ;
- date d'une affectation ;
- employé d'une affectation ;
- laboratoire d'une affectation.

---

## Données de contact

Les données de contact doivent être facultatives sauf lorsqu'une règle métier impose leur présence.

Exemple :

```text
email       nullable
phone       nullable
address     nullable
postal_code nullable
city        nullable