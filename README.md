# VetCare — application de clinique vétérinaire

VetCare est une application web de démonstration pour une clinique vétérinaire. Elle permet de consulter les services et les produits, de demander des rendez-vous et, avec un compte administrateur, de suivre les dossiers et les demandes.

Ce guide explique comment installer et lancer le projet, quels comptes utiliser pour la correction et comment parcourir les fonctionnalités. Les données et adresses `*.test` sont fictives : l’application est destinée à une démonstration locale, pas à la gestion réelle d’une clinique.

## Prérequis

- PHP (PHP 8.1 ou plus récent est conseillé), avec **PDO** et **PDO SQLite** activés.
- [Composer](https://getcomposer.org/) 2.
- Un navigateur web récent.
- Facultatif : le programme en ligne de commande `sqlite3` pour charger le jeu additionnel de rendez-vous.

L’application utilise SQLite par défaut. Aucun serveur MySQL ni service de courriel n’est nécessaire pour la démonstration.

## Installation locale

Depuis un terminal, à la racine du dépôt :

```bash
composer install
cp .env.example .env
cp app/config/config_sample.php app/config/config.php
mkdir -p app/cache/twig app/log
```

Les fichiers `.env` et `app/config/config.php` sont des fichiers locaux ignorés par Git. Ne remplacez pas leur contenu s’ils contiennent déjà votre configuration.

Pour obtenir une base de démonstration neuve, ouvrez `.env` et vérifiez ces valeurs :

```dotenv
APP_ENV=development
APP_DEBUG=true
DB_DRIVER=sqlite
DB_SQLITE_PATH=database-demo.sqlite
```

`database-demo.sqlite` est un exemple de nom de fichier local; vous pouvez choisir un autre chemin SQLite accessible en écriture. Au premier démarrage, si cette base ne contient pas encore la table `users`, l’application crée le schéma et charge automatiquement `database/schema.sql` et `database/seed.sql`. Les données de démonstration ne sont chargées qu’une seule fois, à la création d’une base, et uniquement en environnement `development`.

> Si vous utilisez une base SQLite déjà initialisée, l’application ne réimporte pas les comptes de démonstration. Pour repartir sur une base vierge, configurez un nouveau chemin dans `DB_SQLITE_PATH`. Conservez une copie de toute base qui contient des données à garder.

## Lancement

À la racine du projet, démarrez le serveur PHP avec le contrôleur de routage de l’application :

```bash
php -S 127.0.0.1:8000 -t public public/index.php
```

Ouvrez ensuite [http://127.0.0.1:8000](http://127.0.0.1:8000). Gardez le terminal ouvert pendant l’utilisation; `Ctrl+C` arrête le serveur.

## Comptes de démonstration

Les trois comptes sont créés par `database/seed.sql`. Ils partagent le mot de passe suivant :

**Mot de passe : `VetCare123!`**

| Compte | Adresse de connexion | Rôle dans l’application |
|---|---|---|
| Administrateur | `admin@vetcare.test` | `admin` |
| Employé | `employe@vetcare.test` | `user` |
| Gestionnaire | `gestionnaire@vetcare.test` | `manager` |

Connectez-vous depuis **Connexion**. Le compte administrateur donne accès aux pages d’administration. Les comptes Employé et Gestionnaire sont des comptes non-administrateurs : ils peuvent utiliser les parcours destinés aux clients, mais le rôle `manager` ne donne pas accès à `/admin`.

Ces comptes et mots de passe sont réservés aux essais locaux. Ne les réutilisez pas dans un environnement public ou en production.

## Parcours de démonstration conseillé

### 1. Découvrir l’application comme visiteur

- Depuis l’accueil, consultez les horaires et les coordonnées de la clinique.
- Ouvrez **Services** pour voir les prestations disponibles et leur détail.
- Ouvrez **Produits** pour parcourir le catalogue.
- Les pages de services et le catalogue sont consultables sans connexion.

### 2. Demander un rendez-vous comme client

1. Connectez-vous avec le compte Employé ou Gestionnaire, ou créez un compte depuis **Inscription**.
2. Dans le menu, choisissez **Prendre rendez-vous**, puis un service.
3. Renseignez les informations demandées sur le client, l’animal et la date souhaitée. Un animal déjà enregistré peut être sélectionné.
4. Pour une vaccination, choisissez un vaccin dans la liste; pour un toilettage, choisissez le type de pelage.
5. Envoyez la demande. Elle reste en attente jusqu’à ce que la clinique l’accepte ou la refuse.
6. Consultez **Mes rendez-vous** et **Notifications** pour suivre son état et les décisions de la clinique.

Les formulaires de service demandent les informations propres à la prestation. Ils ne présentent pas de liste d’« animaux concernés » issue de la fiche du service.

### 3. Traiter les demandes comme administrateur

1. Déconnectez-vous, puis connectez-vous avec `admin@vetcare.test`.
2. Ouvrez **Rendez-vous à traiter** dans le menu.
3. Consultez une demande et acceptez-la ou refusez-la. Les demandes les plus récentes peuvent être affichées en premier; l’ordre peut aussi être inversé.
4. Ouvrez **Clients** ou **Animaux** pour consulter les dossiers et les rendez-vous associés.
5. Ouvrez **Produits** dans le menu d’administration pour ajouter, modifier ou supprimer les produits du catalogue.
6. Ouvrez **Historique des achats** pour consulter les commandes et accéder à leurs détails. **Journal des actions sensibles** donne accès aux événements suivis par l’application.

### 4. Tester les fonctions de compte

- **Inscription :** crée un compte local avec un mot de passe d’au moins 12 caractères.
- **Mot de passe oublié :** depuis la page de connexion, ouvrez le lien de récupération et saisissez une adresse de compte actif.
- En environnement `development`, aucun courriel n’est envoyé. Pour un compte existant, la page affiche un **lien de réinitialisation simulé**. Il est valable une heure et ne peut être utilisé qu’une seule fois. L’affichage de ce lien indique qu’un compte actif correspond à l’adresse saisie.
- Le lien simulé n’est pas affiché en production. La réponse de production reste générique.
- La vérification d’adresse e-mail est facultative par défaut. Un jeton de vérification est créé à l’inscription, mais aucun lien n’est envoyé tant qu’un expéditeur réel n’est pas configuré.

## Envoi des courriels

**L’envoi réel de courriels n’est pas configuré dans ce projet.** Il n’y a ni serveur SMTP, ni service transactionnel, ni bibliothèque d’envoi à paramétrer. Les adresses `vetcare.test` et `example.test` sont fictives et ne peuvent pas recevoir de messages.

Pour la démonstration de récupération de mot de passe, utilisez le lien simulé affiché en environnement `development`, comme décrit ci-dessus. Pour activer un jour la vérification d’adresse ou l’envoi de liens en production, il faudra intégrer un fournisseur de courriels et configurer ses secrets hors du dépôt avant d’activer `auth.require_email_verification`.

## Données de démonstration supplémentaires

Le seed initial contient déjà des utilisateurs, des clients, des animaux, des produits, des services et des commandes d’exemple. Un jeu distinct de demandes de rendez-vous fictives est disponible dans `database/demo-appointments.sql`. Après avoir démarré une première fois l’application pour créer le schéma, vous pouvez l’importer dans la base utilisée :

```bash
sqlite3 database-demo.sqlite < database/demo-appointments.sql
```

Si vous avez choisi un autre chemin dans `DB_SQLITE_PATH`, remplacez `database-demo.sqlite` par ce chemin. Ce script ajoute ou actualise des données fictives; ne l’exécutez pas sur une base contenant des données que vous souhaitez préserver.

## Fonctionnalités et limites de la démonstration

- **Services :** consultation publique des prestations; les options de vaccin et de pelage proviennent des données de la base.
- **Rendez-vous :** demande par un compte non-administrateur, traitement par un administrateur, suivi par le client et notifications internes.
- **Dossiers :** consultation administrative des clients, des animaux et de l’historique associé.
- **Produits :** catalogue public et gestion administrative du catalogue. Un client connecté peut commander une quantité disponible; la commande est ajoutée à son dossier et à l’historique administrateur, puis le stock est diminué. Le paiement reste à régler à la clinique : aucun paiement en ligne n’est traité.
- **Journal :** consultation par l’administrateur des actions sensibles suivies par l’application.
- **Courriels :** aucun message n’est envoyé; les notifications disponibles sont internes à l’application.

## Tests et analyse statique

Depuis la racine du dépôt :

```bash
composer test
composer analyse
```

Ou exécutez les deux vérifications dans l’ordre :

```bash
composer check
```

## Dépannage

- **Les pages internes affichent une erreur 404 :** lancez le serveur avec `public/index.php` comme script de routage, exactement comme dans la commande de lancement ci-dessus.
- **Les comptes de démonstration ne fonctionnent pas :** vérifiez que `APP_ENV=development` et que `DB_SQLITE_PATH` pointe vers une base neuve. Le seed n’est pas rejoué sur une base déjà initialisée.
- **La base SQLite ne peut pas être créée :** vérifiez que le chemin choisi existe ou que son dossier est accessible en écriture.
- **Les liens de récupération ne sont pas envoyés par courriel :** c’est le comportement prévu; l’application n’a pas de service d’envoi configuré. Le lien simulé n’est visible qu’en `development` et pour une adresse correspondant à un compte actif.
