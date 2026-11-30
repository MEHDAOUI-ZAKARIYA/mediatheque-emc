# Modèle de données — Réseau de médiathèques

## 1. Contexte

Le projet concerne la gestion d'un réseau de deux médiathèques de quartier gérant environ 8 000 documents (livres, bandes dessinées et DVD) et 1 500 adhérents.

Le système doit permettre de gérer :
- le catalogue : œuvres, éditions et exemplaires ;
- les adhérents et leurs formules d'abonnement ;
- les prêts, retours et prolongations ;
- les réservations avec file d'attente ;
- les pénalités de retard ;
- les transferts d'exemplaires entre les sites.

---

## 2. Principes de modélisation

### Œuvre → Édition → Exemplaire

On distingue trois niveaux :

- **Œuvre** : représente le contenu intellectuel.
- **Édition** : représente une publication particulière de l'œuvre.
- **Exemplaire** : représente l'objet physique réellement prêté.

Cette distinction est importante car plusieurs éditions peuvent correspondre à une même œuvre et une édition peut posséder plusieurs exemplaires.

---

## 3. Entités

### SITE

Représente une médiathèque du réseau.

**Champs principaux :**
- `id`
- `nom`
- `adresse`

---

### OEUVRE

Représente le contenu intellectuel d'un document.

**Champs principaux :**
- `id`
- `titre`
- `description`
- `anneeCreation`

---

### PERSONNE

Représente une personne pouvant intervenir dans une œuvre ou une édition.

**Champs principaux :**
- `id`
- `nom`
- `prenom`

---

### EDITION

Représente une publication particulière d'une œuvre.

**Champs principaux :**
- `id`
- `isbn` — unique, facultatif
- `support` — livre, BD ou DVD
- `editeur`
- `anneePublication`
- `langue`
- `couvertureUrl`

---

### CONTRIBUTION

Permet de représenter le rôle d'une personne dans une édition.

**Champs principaux :**
- `id`
- `role` — traducteur, illustrateur, réalisateur
- `personne_id`
- `edition_id`

Les auteurs sont liés directement à l'œuvre. Les traducteurs et illustrateurs sont liés à l'édition, car ils peuvent varier d'une édition à l'autre.

---

### EXEMPLAIRE

Représente un exemplaire physique d'une édition.

**Champs principaux :**
- `id`
- `codeBarres` — unique
- `siteRattachement`
- `siteActuel`
- `statut`

**Statuts possibles :**
- disponible
- emprunté
- mis de côté
- en transfert
- abîmé
- perdu

Un exemplaire possède un site de rattachement et un site actuel. Ces deux informations peuvent différer après un déplacement.

---

### UTILISATEUR

Représente les utilisateurs du système.

**Champs principaux :**
- `id`
- `email` — unique
- `motDePasse`
- `roles`
- `nom`
- `prenom`

Les rôles prévus dans le projet sont notamment :
- adhérent
- bibliothécaire
- administrateur

---

### FORMULE

Définit les règles d'un abonnement.

**Champs principaux :**
- `id`
- `nom`
- `maxPrets`
- `dureePretJours`
- `prixCentimes`

La formule détermine notamment le nombre maximal de prêts simultanés et la durée de prêt.

---

### ABONNEMENT

Représente l'abonnement d'un utilisateur à une formule.

**Champs principaux :**
- `id`
- `dateDebut`
- `dateFin`
- `utilisateur_id`
- `formule_id`

---

### PRET

Représente un emprunt d'un exemplaire par un utilisateur.

**Champs principaux :**
- `id`
- `dateEmprunt`
- `dateRetourPrevue`
- `dateRetour`
- `nbProlongations`
- `utilisateur_id`
- `exemplaire_id`

`dateRetour` est vide/null lorsque le prêt est encore en cours.

Les prêts terminés doivent être conservés afin de permettre l'historique et les statistiques.

---

### RESERVATION

Représente une réservation effectuée par un utilisateur.

**Champs principaux :**
- `id`
- `creeLe`
- `statut`
- `expireLe`
- `utilisateur_id`
- `edition_id`

**Statuts possibles :**
- en attente
- disponible
- honorée
- annulée
- expirée

La réservation porte sur une **édition** et non directement sur un exemplaire. Le premier exemplaire disponible de cette édition peut être attribué au premier réservant de la file d'attente.

---

### PENALITE

Représente une pénalité liée notamment à un retard, une perte ou une dégradation.

**Champs principaux :**
- `id`
- `motif`
- `montantCentimes`
- `payeeLe`
- `pret_id`
- `utilisateur_id`

**Motifs possibles :**
- retard
- perte
- dégradation

Les montants sont stockés en centimes sous forme d'entiers afin d'éviter les erreurs d'arrondi.

---

### TRANSFERT

Représente le déplacement d'un exemplaire d'un site vers un autre.

**Champs principaux :**
- `id`
- `siteDepart`
- `siteArrivee`
- `expedieLe`
- `recuLe`
- `exemplaire_id`

---

## 4. Relations et cardinalités

### OEUVRE — EDITION

Une œuvre peut avoir plusieurs éditions.

```text
OEUVRE 1 ─────────── N EDITION
```

- Une édition appartient à une seule œuvre.
- Une œuvre peut posséder plusieurs éditions.

---

### EDITION — EXEMPLAIRE

Une édition peut avoir plusieurs exemplaires.

```text
EDITION 1 ─────────── N EXEMPLAIRE
```

- Un exemplaire correspond à une seule édition.
- Une édition peut avoir zéro ou plusieurs exemplaires.

---

### OEUVRE — PERSONNE

Une œuvre peut avoir plusieurs auteurs et une personne peut être associée à plusieurs œuvres.

```text
OEUVRE N ─────────── N PERSONNE
             auteur
```

Cette relation représente le rôle d'auteur.

---

### EDITION — PERSONNE via CONTRIBUTION

Une personne peut avoir une contribution sur plusieurs éditions et une édition peut avoir plusieurs contributeurs.

```text
PERSONNE 1 ───── N CONTRIBUTION N ───── 1 EDITION
```

Le champ `role` précise la contribution :
- traducteur
- illustrateur
- réalisateur

---

### SITE — EXEMPLAIRE

Chaque exemplaire possède :
- un site de rattachement ;
- un site actuel.

```text
SITE 1 ─────────── N EXEMPLAIRE
```

Le site actuel peut changer lors d'un transfert.

---

### UTILISATEUR — ABONNEMENT

Un utilisateur peut souscrire à des abonnements.

```text
UTILISATEUR 1 ─────────── N ABONNEMENT
```

Chaque abonnement correspond à une formule.

```text
FORMULE 1 ─────────── N ABONNEMENT
```

---

### UTILISATEUR — PRET

Un utilisateur peut effectuer plusieurs prêts.

```text
UTILISATEUR 1 ─────────── N PRET
```

Chaque prêt concerne un seul exemplaire.

```text
EXEMPLAIRE 1 ─────────── N PRET
```

Cela permet de conserver l'historique des prêts.

---

### UTILISATEUR — RESERVATION

Un utilisateur peut effectuer plusieurs réservations.

```text
UTILISATEUR 1 ─────────── N RESERVATION
```

Chaque réservation concerne une édition.

```text
EDITION 1 ─────────── N RESERVATION
```

L'ordre des réservations permet de gérer la file d'attente.

---

### EXEMPLAIRE — TRANSFERT

Un exemplaire peut faire l'objet de plusieurs transferts au cours de son cycle de vie.

```text
EXEMPLAIRE 1 ─────────── N TRANSFERT
```

Chaque transfert possède :
- un site de départ ;
- un site d'arrivée ;
- une date d'expédition ;
- une date de réception.

---

### PRET — PENALITE

Un prêt peut générer une ou plusieurs pénalités selon les règles métier.

```text
PRET 1 ─────────── N PENALITE
```

Une pénalité peut également être associée à l'utilisateur concerné.

---

## 5. Vue globale du modèle

```text
                         ┌──────────────┐
                         │    OEUVRE    │
                         │──────────────│
                         │ id           │
                         │ titre        │
                         │ description  │
                         │ anneeCreation│
                         └──────┬───────┘
                                │
                             1:N│
                                ▼
                         ┌──────────────┐
                         │    EDITION   │
                         │──────────────│
                         │ id           │
                         │ isbn         │
                         │ support      │
                         │ editeur      │
                         │ anneePub...  │
                         │ langue       │
                         └──────┬───────┘
                                │
                             1:N│
                                ▼
                         ┌──────────────┐
                         │  EXEMPLAIRE  │
                         │──────────────│
                         │ id           │
                         │ codeBarres   │
                         │ siteRatt...  │
                         │ siteActuel   │
                         │ statut       │
                         └──────┬───────┘
                                │
                  ┌─────────────┼─────────────┐
                  │             │             │
                  ▼             ▼             ▼
              ┌──────┐   ┌─────────────┐  ┌────────────┐
              │ PRET │   │ RESERVATION │  │ TRANSFERT  │
              └──┬───┘   └──────┬──────┘  └─────┬──────┘
                 │              │               │
                 ▼              ▼               ▼
            UTILISATEUR     UTILISATEUR        SITE
                 │
                 │
                 ▼
            ABONNEMENT
                 │
                 ▼
              FORMULE


PERSONNE ─────────────── CONTRIBUTION ─────────────── EDITION
   │
   └──────────────────── auteur ───────────────────── OEUVRE
```

---

## 6. Règles métier importantes

### Prêts

- Le nombre de prêts simultanés dépend de la formule d'abonnement.
- La durée du prêt dépend de la formule.
- Un prêt terminé reste enregistré dans la base.
- Une prolongation est possible uniquement si personne n'attend le document.
- `dateRetour = NULL` signifie que le prêt est toujours en cours.

### Réservations

- Les réservations sont organisées sous forme de file d'attente.
- Le premier réservant est servi lors du retour d'un exemplaire.
- Une réservation est faite sur une édition précise.
- Le premier exemplaire disponible de cette édition est attribué au premier réservant.
- Une réservation peut être en attente, disponible, honorée, annulée ou expirée.

### Exemplaires

Les états possibles sont :

```text
disponible
emprunté
mis de côté
en transfert
abîmé
perdu
```

### Transferts

Un exemplaire peut circuler entre les deux sites.

Le système conserve :
- le site de départ ;
- le site d'arrivée ;
- la date d'expédition ;
- la date de réception.

Le `siteActuel` de l'exemplaire est mis à jour lorsque le transfert est reçu.

### Pénalités

Une pénalité peut être générée notamment pour :
- un retard ;
- une perte ;
- une dégradation.

Le montant est stocké en centimes.

---

## 7. Contraintes d'intégrité recommandées

### Identifiants uniques

- `UTILISATEUR.email` : UNIQUE
- `EXEMPLAIRE.codeBarres` : UNIQUE
- `EDITION.isbn` : UNIQUE lorsque renseigné

### Clés étrangères

```text
EDITION.oeuvre_id
EXEMPLAIRE.edition_id
ABONNEMENT.utilisateur_id
ABONNEMENT.formule_id
PRET.utilisateur_id
PRET.exemplaire_id
RESERVATION.utilisateur_id
RESERVATION.edition_id
CONTRIBUTION.personne_id
CONTRIBUTION.edition_id
TRANSFERT.exemplaire_id
PENALITE.pret_id
PENALITE.utilisateur_id
```

### Cohérence des sites

Pour un transfert :

```text
siteDepart != siteArrivee
```

Pour un exemplaire :

```text
siteActuel = siteArrivee
```

après réception du transfert.

---

## 8. Décisions de conception

### Œuvre, édition et exemplaire

L'œuvre représente le contenu, l'édition représente sa publication et l'exemplaire représente l'objet physique prêté.

### Auteurs et contributions

Les auteurs sont liés à l'œuvre.

Les traducteurs et illustrateurs sont liés à l'édition, car leurs rôles peuvent changer d'une édition à l'autre.

### Réservation

La réservation se fait sur une édition précise. Le premier exemplaire revenu est attribué au premier réservant.

### Deux sites par exemplaire

Un exemplaire possède un site de rattachement et un site actuel. Ces valeurs peuvent être différentes après un déplacement.

### Montants

Les montants monétaires sont stockés en centimes sous forme d'entiers.

### Historique

Les prêts terminés sont conservés afin de permettre les statistiques et l'historique de l'utilisateur.

---

## 9. Fonctionnalités couvertes par le modèle

Le modèle permet de couvrir :

- gestion du catalogue ;
- gestion des œuvres ;
- gestion des éditions ;
- gestion des exemplaires ;
- gestion des sites ;
- gestion des auteurs et contributions ;
- gestion des utilisateurs et rôles ;
- gestion des abonnements ;
- gestion des formules ;
- gestion des prêts ;
- gestion des retours ;
- gestion des prolongations ;
- gestion des réservations ;
- gestion de la file d'attente ;
- gestion des pénalités ;
- gestion des transferts entre sites ;
- conservation de l'historique.

---

## 10. Schéma relationnel simplifié

```text
SITE(
    id PK,
    nom,
    adresse
)

OEUVRE(
    id PK,
    titre,
    description,
    anneeCreation
)

PERSONNE(
    id PK,
    nom,
    prenom
)

EDITION(
    id PK,
    oeuvre_id FK -> OEUVRE.id,
    isbn UNIQUE,
    support,
    editeur,
    anneePublication,
    langue,
    couvertureUrl
)

CONTRIBUTION(
    id PK,
    personne_id FK -> PERSONNE.id,
    edition_id FK -> EDITION.id,
    role
)

EXEMPLAIRE(
    id PK,
    edition_id FK -> EDITION.id,
    codeBarres UNIQUE,
    siteRattachement FK -> SITE.id,
    siteActuel FK -> SITE.id,
    statut
)

UTILISATEUR(
    id PK,
    email UNIQUE,
    motDePasse,
    roles,
    nom,
    prenom
)

FORMULE(
    id PK,
    nom,
    maxPrets,
    dureePretJours,
    prixCentimes
)

ABONNEMENT(
    id PK,
    utilisateur_id FK -> UTILISATEUR.id,
    formule_id FK -> FORMULE.id,
    dateDebut,
    dateFin
)

PRET(
    id PK,
    utilisateur_id FK -> UTILISATEUR.id,
    exemplaire_id FK -> EXEMPLAIRE.id,
    dateEmprunt,
    dateRetourPrevue,
    dateRetour,
    nbProlongations
)

RESERVATION(
    id PK,
    utilisateur_id FK -> UTILISATEUR.id,
    edition_id FK -> EDITION.id,
    creeLe,
    statut,
    expireLe
)

PENALITE(
    id PK,
    pret_id FK -> PRET.id,
    utilisateur_id FK -> UTILISATEUR.id,
    motif,
    montantCentimes,
    payeeLe
)

TRANSFERT(
    id PK,
    exemplaire_id FK -> EXEMPLAIRE.id,
    siteDepart FK -> SITE.id,
    siteArrivee FK -> SITE.id,
    expedieLe,
    recuLe
)
```

---

## 11. Points à valider avec l'équipe

Avant de finaliser le MCD/MLD, l'équipe doit confirmer :

1. Une œuvre peut-elle avoir zéro édition ou doit-elle toujours avoir au moins une édition ?
2. Un utilisateur peut-il avoir plusieurs abonnements actifs simultanément ?
3. Une réservation peut-elle être annulée par l'utilisateur ?
4. Une pénalité est-elle toujours liée à un prêt ?
5. Une prolongation est-elle limitée par `maxProlongations` ?
6. Un utilisateur peut-il réserver une édition disponible uniquement dans l'autre site ?
7. Combien de temps un exemplaire réservé reste-t-il mis de côté ?
8. Comment gérer les auteurs multiples ?
9. Comment gérer les données incomplètes provenant d'Open Library ?

---

## 12. Objectif du diagramme

Le diagramme de données final doit représenter clairement :

**Catalogue**

```text
OEUVRE → EDITION → EXEMPLAIRE
```

**Personnes et contributions**

```text
PERSONNE → OEUVRE
PERSONNE → CONTRIBUTION → EDITION
```

**Abonnements**

```text
UTILISATEUR → ABONNEMENT → FORMULE
```

**Emprunts**

```text
UTILISATEUR → PRET → EXEMPLAIRE
```

**Réservations**

```text
UTILISATEUR → RESERVATION → EDITION
```

**Circulation**

```text
EXEMPLAIRE → TRANSFERT → SITE
```

**Pénalités**

```text
PRET → PENALITE
```

Ce modèle constitue la base pour créer ensuite les migrations SQL, les données de démonstration et le back-office demandés dans le projet.
