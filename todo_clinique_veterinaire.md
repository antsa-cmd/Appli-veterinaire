# To-do détaillé --- Application de gestion d'une clinique vétérinaire

L'objectif est de réaliser votre application étape par étape, en
respectant les 9 étapes du document de suivi du binôme.

Votre projet est actuellement au stade de la configuration de FlightPHP,
de la définition des fonctionnalités et de la conception de la base de
données. La priorité est donc de **terminer la base de données, définir
les rôles et permissions, puis développer l'authentification**.

------------------------------------------------------------------------

# PHASE 1 --- Organisation et préparation du projet

**Statut : principalement terminé**

## 1.1. Vérifier le dépôt GitHub

-   [x] Créer le dépôt GitHub.
-   [x] Donner accès aux deux membres.
-   [x] Créer le fichier `.gitignore`.
-   [x] Définir les règles de travail en équipe.
-   [ ] Vérifier que les deux membres peuvent récupérer le projet avec
    `git clone`.
-   [ ] Vérifier que les modifications de chacun peuvent être envoyées
    sur GitHub.

## 1.2. Vérifier l'environnement

-   [x] Installer PHP.
-   [x] Installer Composer.
-   [x] Vérifier l'extension `pdo_sqlite`.
-   [x] Installer FlightPHP.
-   [x] Tester une première route dans le navigateur.
-   [ ] Vérifier que les deux membres utilisent le même environnement de
    développement.

## 1.3. Organiser les dossiers du projet

Vérifier que votre projet possède une organisation claire.

Exemple d'organisation possible :

``` text
clinique-veterinaire/
│
├── app/
│   ├── Controllers/
│   ├── Models/
│   ├── Views/
│   └── Helpers/
│
├── config/
│   └── database.php
│
├── database/
│   ├── schema.sql
│   └── seed.sql
│
├── public/
│   └── index.php
│
├── vendor/
├── .env
├── .gitignore
├── composer.json
└── README.md
```

Cette organisation est une proposition à adapter à votre squelette
FlightPHP.

**Résultat attendu :** les deux membres disposent du même projet,
correctement configuré et accessible depuis GitHub.

------------------------------------------------------------------------

# PHASE 2 --- Terminer le cahier des charges

**Statut : en cours**

Avant de programmer, vous devez savoir exactement ce que chaque type
d'utilisateur peut faire.

## 2.1. Définir les rôles

Vous avez identifié quatre rôles :

-   [ ] Visiteur
-   [ ] Utilisateur (client)
-   [ ] Gestionnaire
-   [ ] Administrateur

Définissez précisément les responsabilités de chacun.

Exemple de répartition :

  ------------------------------------------------------------------------------
  Fonctionnalité   Visiteur       Utilisateur    Gestionnaire   Administrateur
  ---------------- -------------- -------------- -------------- ----------------
  Consulter les    Oui            Oui            Oui            Oui
  informations de                                               
  la clinique                                                   

  Consulter les    Oui            Oui            Oui            Oui
  services                                                      

  Créer un compte  Oui            Non            Non            Non

  Se connecter     Non            Oui            Oui            Oui

  Gérer ses        Non            Oui            Oui            Oui
  informations                                                  
  personnelles                                                  

  Ajouter ses      Non            Oui            Oui            Oui
  animaux                                                       

  Prendre un       Non            Oui            Non            Oui
  rendez-vous                                                   

  Consulter ses    Non            Oui            Oui            Oui
  rendez-vous                                                   

  Gérer les        Non            Non            Oui            Oui
  rendez-vous                                                   

  Enregistrer une  Non            Non            Oui            Oui
  consultation                                                  

  Gérer les        Non            Non            Oui            Oui
  dossiers des                                                  
  animaux                                                       

  Gérer les        Non            Non            Non            Oui
  comptes                                                       
  utilisateurs                                                  

  Attribuer les    Non            Non            Non            Oui
  rôles                                                         
  ------------------------------------------------------------------------------

Cette matrice est un exemple de départ : adaptez-la aux exigences de
votre cahier des charges.

## 2.2. Définir les fonctionnalités par espace

-   [ ] Déterminer les pages accessibles sans connexion.
-   [ ] Déterminer les pages accessibles aux clients.
-   [ ] Déterminer les pages accessibles aux gestionnaires.
-   [ ] Déterminer les pages accessibles aux administrateurs.
-   [ ] Identifier les actions interdites à chaque rôle.

## 2.3. Terminer les recherches

Vous devez pouvoir expliquer :

-   [ ] Le fonctionnement de l'architecture MVC.
-   [ ] Le fonctionnement de FlightPHP.
-   [ ] Le fonctionnement des routes.
-   [ ] La gestion des sessions PHP.
-   [ ] L'authentification.
-   [ ] La gestion des permissions.

**Résultat attendu :** un tableau des rôles et permissions validé par
les deux membres.

------------------------------------------------------------------------

# PHASE 3 --- Concevoir et créer la base de données SQLite

**Statut : en cours --- priorité actuelle**

C'est une étape importante : les autres fonctionnalités dépendront de la
structure de votre base de données.

## 3.1. Identifier les entités

Commencez par identifier les informations que votre application doit
enregistrer.

Voici des entités possibles pour une clinique vétérinaire :

  Entité         Rôle
  -------------- ------------------------------------------------------
  Utilisateur    Stocker les informations de connexion
  Role           Définir les différents rôles
  Client         Stocker les informations des propriétaires d'animaux
  Animal         Stocker les informations des animaux
  RendezVous     Enregistrer les rendez-vous
  Consultation   Enregistrer les consultations vétérinaires
  Service        Stocker les services proposés par la clinique

Attention : cette liste est une proposition. Vérifiez qu'elle correspond
bien à votre cahier des charges.

-   [ ] Identifier toutes les entités nécessaires.
-   [ ] Éviter de créer plusieurs tables pour les mêmes informations.
-   [ ] Identifier les informations qui doivent être stockées dans
    chaque table.

## 3.2. Définir les attributs

Pour chaque entité, déterminez :

-   [ ] Son identifiant primaire (`PRIMARY KEY`).
-   [ ] Ses attributs.
-   [ ] Le type de chaque attribut (`INTEGER`, `TEXT`, `REAL`, etc.).
-   [ ] Les champs obligatoires (`NOT NULL`).
-   [ ] Les champs uniques (`UNIQUE`).
-   [ ] Les clés étrangères (`FOREIGN KEY`).

Exemple :

  Table    Attribut    Type      Contrainte
  -------- ----------- --------- -------------
  Client   id          INTEGER   PRIMARY KEY
  Client   nom         TEXT      NOT NULL
  Client   prenom      TEXT      NOT NULL
  Client   email       TEXT      UNIQUE
  Client   telephone   TEXT      ---

## 3.3. Définir les relations entre les tables

Exemples de relations possibles :

-   Un client peut posséder plusieurs animaux.

-   Un animal appartient à un client.

-   Un animal peut avoir plusieurs rendez-vous.

-   Un rendez-vous concerne un animal.

-   Un rendez-vous peut donner lieu à une consultation.

-   Un utilisateur possède un rôle.

-   [ ] Identifier les relations entre toutes les entités.

-   [ ] Déterminer les relations 1 à 1, 1 à N et N à N.

-   [ ] Ajouter les clés étrangères nécessaires.

-   [ ] Déterminer les règles de suppression des données.

## 3.4. Dessiner le MCD ou le schéma relationnel

-   [ ] Dessiner toutes les entités.
-   [ ] Ajouter les attributs.
-   [ ] Identifier les clés primaires.
-   [ ] Identifier les clés étrangères.
-   [ ] Représenter les relations.
-   [ ] Vérifier le schéma avec les deux membres.

## 3.5. Créer le fichier `schema.sql`

-   [ ] Créer le fichier `database/schema.sql`.
-   [ ] Créer les tables.
-   [ ] Définir les clés primaires.
-   [ ] Définir les clés étrangères.
-   [ ] Ajouter les contraintes.
-   [ ] Vérifier l'ordre de création des tables.
-   [ ] Exécuter le script sans erreur.

## 3.6. Créer le fichier `seed.sql`

Ce fichier permettra d'insérer des données de démonstration.

-   [ ] Ajouter un compte administrateur.
-   [ ] Ajouter des comptes gestionnaires.
-   [ ] Ajouter des clients.
-   [ ] Ajouter des animaux.
-   [ ] Ajouter des rendez-vous.
-   [ ] Ajouter quelques consultations.
-   [ ] Vérifier les relations entre les données.

Attention : les mots de passe des comptes de démonstration doivent être
hachés, et non enregistrés en clair.

## 3.7. Créer et tester la base SQLite

-   [ ] Créer la base SQLite à partir de `schema.sql`.
-   [ ] Exécuter `seed.sql`.
-   [ ] Vérifier que toutes les tables existent.
-   [ ] Vérifier que les données sont présentes.
-   [ ] Vérifier les relations entre les tables.
-   [ ] Activer et vérifier les clés étrangères SQLite.

## 3.8. Configurer PDO

-   [ ] Créer le fichier de connexion à la base.
-   [ ] Configurer PDO.
-   [ ] Définir le mode d'erreur en exception.
-   [ ] Tester la connexion.
-   [ ] Vérifier qu'une requête SQL fonctionne depuis PHP.

**Résultat attendu :** une base SQLite fonctionnelle, créée à partir de
scripts et accessible depuis FlightPHP avec PDO.

------------------------------------------------------------------------

# PHASE 4 --- Développer l'authentification et les rôles

**Statut : commencé**

Une fois la base de données prête, vous pourrez développer le système de
connexion.

## 4.1. Créer le système d'inscription

-   [ ] Créer la page d'inscription.
-   [ ] Ajouter les champs nécessaires : nom, prénom, email, téléphone,
    mot de passe.
-   [ ] Vérifier les champs obligatoires.
-   [ ] Vérifier le format de l'adresse email.
-   [ ] Vérifier que l'email n'existe pas déjà.
-   [ ] Hacher le mot de passe avec `password_hash()`.
-   [ ] Enregistrer le nouvel utilisateur dans la base.
-   [ ] Afficher un message de confirmation.

## 4.2. Créer le système de connexion

-   [ ] Créer la page de connexion.
-   [ ] Ajouter le champ email.
-   [ ] Ajouter le champ mot de passe.
-   [ ] Rechercher l'utilisateur dans la base.
-   [ ] Vérifier son mot de passe avec `password_verify()`.
-   [ ] Créer une session après une connexion réussie.
-   [ ] Enregistrer les informations nécessaires dans la session.
-   [ ] Rediriger l'utilisateur selon son rôle.
-   [ ] Afficher un message si les identifiants sont incorrects.

## 4.3. Créer le système de déconnexion

-   [ ] Créer une route de déconnexion.
-   [ ] Détruire la session.
-   [ ] Rediriger vers la page de connexion ou d'accueil.
-   [ ] Vérifier qu'une page privée n'est plus accessible après
    déconnexion.

## 4.4. Protéger les pages

-   [ ] Vérifier si l'utilisateur est connecté.
-   [ ] Empêcher les visiteurs d'accéder aux pages privées.
-   [ ] Empêcher les clients d'accéder aux pages administrateur.
-   [ ] Empêcher les gestionnaires d'accéder aux fonctionnalités
    réservées à l'administrateur.
-   [ ] Rediriger les utilisateurs non autorisés.

## 4.5. Contrôler les permissions sur les routes FlightPHP

Exemple de logique :

``` php
Flight::route('/admin', function () {
    // Vérifier que l'utilisateur est connecté.
    // Vérifier que son rôle est administrateur.
    // Afficher la page si les conditions sont respectées.
});
```

-   [ ] Créer une fonction ou un mécanisme de vérification des rôles.
-   [ ] Réutiliser cette vérification sur les routes protégées.
-   [ ] Vérifier les permissions avant d'exécuter une action.
-   [ ] Protéger aussi les actions de modification et de suppression.

## 4.6. Tester la sécurité

-   [ ] Essayer d'accéder à une page privée sans connexion.
-   [ ] Essayer d'accéder à une page administrateur avec un compte
    client.
-   [ ] Essayer de modifier directement une URL.
-   [ ] Vérifier qu'un utilisateur ne peut pas modifier les données d'un
    autre client.
-   [ ] Vérifier qu'un utilisateur déconnecté ne peut pas réutiliser une
    page privée.

**Résultat attendu :** chaque utilisateur peut se connecter et accéder
uniquement aux fonctionnalités autorisées par son rôle.

------------------------------------------------------------------------

# PHASE 5 --- Développer la gestion des clients

**Statut : à faire**

Cette étape correspond à la première entité développée de bout en bout.

## 5.1. Créer le modèle Client

-   [ ] Créer `ClientModel.php`.
-   [ ] Définir les méthodes nécessaires.
-   [ ] Ajouter une méthode pour récupérer tous les clients.
-   [ ] Ajouter une méthode pour récupérer un client par son
    identifiant.
-   [ ] Ajouter une méthode pour enregistrer un client.
-   [ ] Ajouter une méthode pour modifier un client.
-   [ ] Ajouter une méthode pour supprimer un client.

## 5.2. Créer le contrôleur Client

-   [ ] Créer `ClientController.php`.
-   [ ] Définir les routes nécessaires.
-   [ ] Relier les routes au modèle.
-   [ ] Gérer les erreurs.
-   [ ] Vérifier les permissions.

## 5.3. Créer la liste des clients

-   [ ] Créer la page de liste.
-   [ ] Récupérer les clients depuis SQLite.
-   [ ] Afficher les informations dans un tableau.
-   [ ] Ajouter un bouton pour consulter un client.
-   [ ] Ajouter un bouton pour modifier un client.
-   [ ] Ajouter un bouton pour supprimer un client.

## 5.4. Ajouter la pagination

-   [ ] Déterminer le nombre de clients par page.
-   [ ] Utiliser `LIMIT` et `OFFSET`.
-   [ ] Afficher les numéros de page.
-   [ ] Ajouter les boutons précédent et suivant.

## 5.5. Créer la page de détail

-   [ ] Créer une route pour consulter un client.
-   [ ] Récupérer le client avec son identifiant.
-   [ ] Afficher ses informations.
-   [ ] Afficher une erreur 404 si le client n'existe pas.

## 5.6. Créer le formulaire d'ajout

-   [ ] Créer le formulaire.
-   [ ] Ajouter les champs nécessaires.
-   [ ] Vérifier les données côté serveur.
-   [ ] Vérifier les champs obligatoires.
-   [ ] Enregistrer les données avec PDO.
-   [ ] Afficher un message de succès ou d'erreur.

## 5.7. Créer la modification et la suppression

-   [ ] Créer le formulaire de modification.
-   [ ] Charger les anciennes informations.
-   [ ] Vérifier les nouvelles données.
-   [ ] Enregistrer les modifications.
-   [ ] Ajouter une confirmation avant suppression.
-   [ ] Vérifier les règles de suppression liées aux autres tables.

**Résultat attendu :** le CRUD Client fonctionne entièrement avec
SQLite.

------------------------------------------------------------------------

# PHASE 6 --- Développer les autres fonctionnalités métier

Une fois la gestion des clients terminée, développez les autres modules.

## 6.1. Gestion des animaux

-   [ ] Créer le modèle Animal.
-   [ ] Créer le contrôleur Animal.
-   [ ] Créer la liste des animaux.
-   [ ] Ajouter un animal.
-   [ ] Consulter les informations d'un animal.
-   [ ] Modifier les informations.
-   [ ] Supprimer un animal selon les règles définies.
-   [ ] Associer chaque animal à son propriétaire.

Informations possibles : nom, espèce, race, sexe, date de naissance et
propriétaire.

## 6.2. Gestion des rendez-vous

-   [ ] Créer le modèle RendezVous.
-   [ ] Créer le contrôleur RendezVous.
-   [ ] Créer le formulaire de prise de rendez-vous.
-   [ ] Sélectionner l'animal concerné.
-   [ ] Choisir une date.
-   [ ] Choisir une heure.
-   [ ] Enregistrer le rendez-vous.
-   [ ] Afficher les rendez-vous.
-   [ ] Permettre au gestionnaire de confirmer un rendez-vous.
-   [ ] Permettre de modifier ou d'annuler un rendez-vous.
-   [ ] Vérifier les disponibilités pour éviter les conflits.

## 6.3. Gestion des consultations

-   [ ] Créer le modèle Consultation.
-   [ ] Créer le contrôleur Consultation.
-   [ ] Associer une consultation à un animal et à un rendez-vous si
    nécessaire.
-   [ ] Enregistrer la date de consultation.
-   [ ] Ajouter les observations.
-   [ ] Ajouter le diagnostic.
-   [ ] Ajouter le traitement prescrit.
-   [ ] Afficher l'historique des consultations d'un animal.

## 6.4. Gestion des services

-   [ ] Créer le modèle Service.
-   [ ] Créer le contrôleur Service.
-   [ ] Afficher les services proposés.
-   [ ] Ajouter un service.
-   [ ] Modifier un service.
-   [ ] Supprimer ou désactiver un service.

## 6.5. Gestion des utilisateurs et des rôles

-   [ ] Afficher la liste des utilisateurs.
-   [ ] Consulter un utilisateur.
-   [ ] Modifier les informations d'un utilisateur.
-   [ ] Désactiver un compte si nécessaire.
-   [ ] Attribuer un rôle.
-   [ ] Modifier un rôle.
-   [ ] Réserver la gestion des rôles à l'administrateur.

**Résultat attendu :** les fonctionnalités principales de la clinique
vétérinaire sont opérationnelles.

------------------------------------------------------------------------

# PHASE 7 --- Créer les interfaces et les maquettes

**Statut : à faire**

Vous pouvez commencer les maquettes avant le développement des modules,
puis intégrer les interfaces progressivement.

## 7.1. Préparer les maquettes

-   [ ] Maquette de la page d'accueil.
-   [ ] Maquette de la page de connexion.
-   [ ] Maquette de la page d'inscription.
-   [ ] Maquette du tableau de bord administrateur.
-   [ ] Maquette du tableau de bord gestionnaire.
-   [ ] Maquette de l'espace client.
-   [ ] Maquette de la liste des clients.
-   [ ] Maquette de la liste des animaux.
-   [ ] Maquette de la gestion des rendez-vous.
-   [ ] Maquette des consultations.

## 7.2. Définir l'identité visuelle

-   [ ] Choisir les couleurs principales.
-   [ ] Choisir les polices.
-   [ ] Définir les boutons.
-   [ ] Définir les champs de formulaire.
-   [ ] Définir les tableaux.
-   [ ] Définir les menus de navigation.
-   [ ] Garder une cohérence entre les différentes pages.

## 7.3. Intégrer les interfaces

-   [ ] Créer les fichiers HTML/PHP.
-   [ ] Ajouter le CSS.
-   [ ] Créer un menu de navigation.
-   [ ] Créer les composants réutilisables.
-   [ ] Ajouter les messages de succès.
-   [ ] Ajouter les messages d'erreur.
-   [ ] Ajouter un affichage lorsqu'une liste est vide.
-   [ ] Ajouter un retour visuel après chaque action.

## 7.4. Vérifier le responsive design

-   [ ] Vérifier l'affichage sur ordinateur.
-   [ ] Vérifier l'affichage sur tablette.
-   [ ] Vérifier l'affichage sur téléphone.
-   [ ] Corriger les problèmes d'affichage.

**Résultat attendu :** une application claire, cohérente et agréable à
utiliser.

------------------------------------------------------------------------

# PHASE 8 --- Tests et validation

**Statut : à faire**

Ne testez pas uniquement lorsque tout le projet est terminé. Faites des
tests après chaque fonctionnalité.

## 8.1. Tester les formulaires

-   [ ] Tester les champs vides.
-   [ ] Tester les mauvaises adresses email.
-   [ ] Tester les emails déjà utilisés.
-   [ ] Tester les mots de passe incorrects.
-   [ ] Tester les valeurs trop longues.
-   [ ] Tester les caractères spéciaux.

## 8.2. Tester les fonctionnalités

-   [ ] Tester l'ajout d'un client.
-   [ ] Tester la modification d'un client.
-   [ ] Tester la suppression d'un client.
-   [ ] Tester l'ajout d'un animal.
-   [ ] Tester la modification d'un animal.
-   [ ] Tester la prise de rendez-vous.
-   [ ] Tester la confirmation d'un rendez-vous.
-   [ ] Tester l'enregistrement d'une consultation.

## 8.3. Tester les erreurs

-   [ ] Tester une route inexistante.
-   [ ] Tester un identifiant inexistant.
-   [ ] Vérifier la page 404.
-   [ ] Vérifier les messages d'erreur.
-   [ ] Vérifier les erreurs de connexion à la base.
-   [ ] Corriger les bugs détectés.

## 8.4. Tester les permissions

-   [ ] Tester chaque fonctionnalité avec un compte client.
-   [ ] Tester chaque fonctionnalité avec un compte gestionnaire.
-   [ ] Tester chaque fonctionnalité avec un compte administrateur.
-   [ ] Vérifier que les actions interdites sont bloquées.

**Résultat attendu :** les fonctionnalités fonctionnent correctement et
les utilisateurs ne peuvent pas accéder aux actions qui ne leur sont pas
autorisées.

------------------------------------------------------------------------

# PHASE 9 --- Finalisation et livraison

**Statut : à faire**

## 9.1. Nettoyer le projet

-   [ ] Supprimer les fichiers inutiles.
-   [ ] Vérifier les noms des fichiers.
-   [ ] Vérifier l'organisation des dossiers.
-   [ ] Vérifier les routes.
-   [ ] Vérifier les contrôleurs.
-   [ ] Vérifier les modèles.
-   [ ] Vérifier les vues.
-   [ ] Vérifier la configuration de la base.

## 9.2. Vérifier GitHub

-   [ ] Envoyer les dernières modifications.
-   [ ] Vérifier l'historique des commits.
-   [ ] Utiliser des messages de commit clairs.
-   [ ] Vérifier que le dépôt contient les fichiers nécessaires.
-   [ ] Vérifier que les fichiers sensibles ne sont pas publiés.

## 9.3. Rédiger le README

Le fichier `README.md` doit contenir :

-   [ ] Le nom du projet.
-   [ ] Une présentation de l'application.
-   [ ] Les fonctionnalités principales.
-   [ ] Les rôles disponibles.
-   [ ] Les technologies utilisées.
-   [ ] Les prérequis d'installation.
-   [ ] Les commandes d'installation.
-   [ ] Les instructions pour créer la base SQLite.
-   [ ] Les instructions pour lancer le projet.
-   [ ] Les comptes de démonstration, si nécessaire.

## 9.4. Vérification finale

-   [ ] Vérifier que l'application démarre correctement.
-   [ ] Vérifier que la base est créée par script.
-   [ ] Vérifier que les données de démonstration fonctionnent.
-   [ ] Vérifier la connexion.
-   [ ] Vérifier les permissions.
-   [ ] Vérifier la liste des clients.
-   [ ] Vérifier la gestion des animaux.
-   [ ] Vérifier la gestion des rendez-vous.
-   [ ] Vérifier les consultations.
-   [ ] Vérifier les interfaces.

**Résultat attendu :** une application fonctionnelle, testée, documentée
et déposée sur GitHub.

------------------------------------------------------------------------

# Répartition conseillée du travail en binôme

D'après votre répartition actuelle, Antsa s'occupe notamment de
l'environnement et de GitHub, tandis que Mialisoaa participe au cahier
des charges et à la base de données.

Voici une proposition pour la suite :

  -----------------------------------------------------------------------
  Étape                   Antsa --- ETU004270     Mialisoaa --- ETU004317
  ----------------------- ----------------------- -----------------------
  Base de données         Vérifier les relations  Finaliser le MCD et
                          et tester SQLite        écrire `schema.sql`

  Données de              Tester les données      Préparer `seed.sql`
  démonstration                                   

  Authentification        Développer les routes   Participer aux
                          et les sessions         formulaires et aux
                                                  tests

  Gestion des rôles       Développer la           Vérifier la matrice des
                          protection des routes   permissions

  Gestion des clients     Développer le           Développer les
                          contrôleur et le modèle interfaces

  Gestion des animaux     Participer au CRUD      Participer au CRUD

  Rendez-vous             Développer les          Développer les
                          traitements             interfaces et les tests

  Consultations           Participer au           Participer au
                          développement           développement

  Tests                   Tester les routes et    Tester les formulaires
                          les accès               et les fonctionnalités

  Livraison               GitHub et README        Vérification générale
                                                  et documentation
  -----------------------------------------------------------------------

Cette répartition peut évoluer selon vos compétences et votre
disponibilité. Chaque membre doit aussi comprendre les parties réalisées
par l'autre.

------------------------------------------------------------------------

# Ordre de priorité immédiat

Pour éviter de vous disperser, voici les tâches à réaliser en premier.

  -----------------------------------------------------------------------
  Priorité                Tâche                   Résultat attendu
  ----------------------- ----------------------- -----------------------
  1                       Finaliser le MCD        Toutes les entités et
                                                  relations sont définies

  2                       Finaliser les attributs Les tables sont
                          et contraintes          correctement
                                                  structurées

  3                       Écrire `schema.sql`     La base peut être créée
                                                  automatiquement

  4                       Écrire `seed.sql`       La base contient des
                                                  données de test

  5                       Tester PDO              FlightPHP communique
                                                  avec SQLite

  6                       Définir les rôles et    Chaque rôle a des
                          permissions             droits précis

  7                       Développer              Un client peut créer un
                          l'inscription           compte

  8                       Développer la connexion Un utilisateur peut se
                                                  connecter

  9                       Développer la           Une session peut être
                          déconnexion             terminée

  10                      Protéger les routes     Les accès sont
                                                  contrôlés selon les
                                                  rôles

  11                      Développer le CRUD      Les clients peuvent
                          Client                  être gérés

  12                      Développer les autres   Animaux, rendez-vous et
                          modules                 consultations
  -----------------------------------------------------------------------

**Mon conseil :** ne commencez pas les fonctionnalités métier tant que
votre base de données et votre système d'authentification ne sont pas
suffisamment stables. Cela vous évitera de devoir modifier plusieurs
parties du projet par la suite.

Vous pouvez utiliser cette liste comme votre feuille de route et cocher
chaque tâche au fur et à mesure de son achèvement.
