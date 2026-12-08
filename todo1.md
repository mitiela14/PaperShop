# TODO — Projet PaperGest

**Application de gestion commerciale d'une papeterie**

## 1. Présentation du projet

### Technologies utilisées

- Backend : PHP avec FlightPHP.
- Frontend : Ionic + Vue.js + TypeScript.
- Base de données : SQLite.
- API : REST.
- Architecture backend : Controller, Service, Repository, Model.

### Objectif

Développer une application permettant de gérer les utilisateurs, les points de vente, les produits, les stocks, les inventaires, les commandes, les ventes, les promotions et les statistiques commerciales d'une papeterie.

---

# PHASE 1 — Initialisation du projet

## 1.1. Préparation de l'environnement

- [ ] Créer le projet PaperGest.
- [ ] Installer PHP.
- [ ] Installer Composer.
- [ ] Installer FlightPHP.
- [ ] Installer Node.js et npm.
- [ ] Installer Ionic CLI.
- [ ] Installer Vue.js.
- [ ] Configurer TypeScript.
- [ ] Installer les dépendances nécessaires.

## 1.2. Configuration du backend

- [ ] Configurer FlightPHP.
- [ ] Configurer le fichier `index.php`.
- [ ] Configurer les routes.
- [ ] Configurer les réponses JSON.
- [ ] Configurer les erreurs HTTP.
- [ ] Configurer CORS.
- [ ] Configurer les variables d'environnement `.env`.
- [ ] Tester le lancement du serveur PHP.

## 1.3. Configuration de SQLite

- [ ] Créer le dossier `database`.
- [ ] Créer le fichier `papergest.sql`.
- [ ] Créer le fichier `papergest.sqlite`.
- [ ] Importer les tables SQL.
- [ ] Activer les clés étrangères.
- [ ] Configurer PDO.
- [ ] Tester la connexion SQLite.
- [ ] Tester les requêtes SQL.

---

# PHASE 2 — Architecture du projet

## 2.1. Organisation du backend

- [ ] Créer le dossier `controllers`.
- [ ] Créer le dossier `models`.
- [ ] Créer le dossier `repositories`.
- [ ] Créer le dossier `services`.
- [ ] Créer le dossier `routes`.
- [ ] Créer le dossier `middlewares`.
- [ ] Créer le dossier `config`.
- [ ] Créer le dossier `database`.
- [ ] Créer le dossier `utils`.

## 2.2. Organisation du frontend

- [ ] Créer les pages.
- [ ] Créer les composants réutilisables.
- [ ] Créer les services API.
- [ ] Créer les modèles TypeScript.
- [ ] Configurer Vue Router.
- [ ] Configurer les interfaces Ionic.
- [ ] Configurer la gestion des états.
- [ ] Configurer les appels HTTP.
- [ ] Configurer les notifications visuelles.

## 2.3. Architecture logicielle

- [ ] Séparer les responsabilités.
- [ ] Centraliser les connexions à la base de données.
- [ ] Centraliser les validations.
- [ ] Centraliser la gestion des erreurs.
- [ ] Standardiser les réponses API.
- [ ] Configurer l'autoloading Composer.

---

# PHASE 3 — Gestion des rôles et utilisateurs

## 3.1. Gestion des rôles

Rôles initiaux :

- ADMINISTRATEUR
- GESTIONNAIRE
- UTILISATEUR
- CLIENT

Tâches :

- [ ] Créer les rôles initiaux.
- [ ] Ajouter un rôle.
- [ ] Modifier un rôle.
- [ ] Supprimer un rôle non utilisé.
- [ ] Consulter les rôles.
- [ ] Définir les permissions.
- [ ] Associer les utilisateurs aux rôles.

## 3.2. Gestion des utilisateurs

- [ ] Ajouter un utilisateur.
- [ ] Modifier un utilisateur.
- [ ] Désactiver un utilisateur.
- [ ] Supprimer un utilisateur si autorisé.
- [ ] Consulter les utilisateurs.
- [ ] Consulter le profil d'un utilisateur.
- [ ] Rechercher un utilisateur.
- [ ] Filtrer par rôle.
- [ ] Vérifier l'unicité de l'email.
- [ ] Enregistrer les mots de passe avec `password_hash()`.
- [ ] Vérifier les mots de passe avec `password_verify()`.
- [ ] Gérer les comptes actifs et inactifs.

---

# PHASE 4 — Authentification et autorisations

- [ ] Développer la connexion.
- [ ] Développer la déconnexion.
- [ ] Développer l'inscription client.
- [ ] Développer la récupération du profil connecté.
- [ ] Développer la modification du profil.
- [ ] Mettre en place une gestion sécurisée des sessions ou jetons.
- [ ] Créer un middleware d'authentification.
- [ ] Créer un middleware de vérification des rôles.
- [ ] Protéger les routes administrateur.
- [ ] Protéger les routes gestionnaire.
- [ ] Protéger les routes utilisateur.
- [ ] Protéger les routes client.
- [ ] Gérer les erreurs d'authentification.
- [ ] Empêcher les accès non autorisés.

---

# PHASE 5 — Gestion des points de vente

## 5.1. Gestion des points de vente

- [ ] Ajouter un point de vente.
- [ ] Générer un code unique.
- [ ] Modifier les informations.
- [ ] Désactiver un point de vente.
- [ ] Supprimer un point de vente non utilisé.
- [ ] Consulter tous les points de vente.
- [ ] Consulter les détails d'un point de vente.
- [ ] Rechercher un point de vente.
- [ ] Filtrer les points de vente actifs et inactifs.
- [ ] Gérer l'adresse.
- [ ] Gérer le téléphone.

## 5.2. Affectation des utilisateurs

- [ ] Affecter un utilisateur à un point de vente.
- [ ] Affecter un utilisateur à plusieurs points de vente.
- [ ] Modifier une affectation.
- [ ] Supprimer une affectation.
- [ ] Consulter les employés d'un point de vente.
- [ ] Consulter les points de vente d'un utilisateur.
- [ ] Définir le point de vente actif.
- [ ] Vérifier les autorisations d'accès.

---

# PHASE 6 — Gestion des catégories

- [ ] Ajouter une catégorie.
- [ ] Modifier une catégorie.
- [ ] Désactiver une catégorie.
- [ ] Supprimer une catégorie non utilisée.
- [ ] Consulter les catégories.
- [ ] Rechercher une catégorie.
- [ ] Afficher les produits d'une catégorie.
- [ ] Filtrer les catégories actives.

---

# PHASE 7 — Gestion des produits

## 7.1. Informations des produits

- [ ] Ajouter un produit.
- [ ] Générer une référence unique.
- [ ] Modifier un produit.
- [ ] Désactiver un produit.
- [ ] Supprimer un produit non utilisé.
- [ ] Consulter les produits.
- [ ] Consulter les détails d'un produit.
- [ ] Associer un produit à une catégorie.
- [ ] Modifier le prix de vente.
- [ ] Ajouter une description.
- [ ] Définir le seuil d'alerte.
- [ ] Rechercher un produit.
- [ ] Filtrer par catégorie.
- [ ] Filtrer par prix.
- [ ] Filtrer par disponibilité.
- [ ] Trier les produits.

## 7.2. Historique des prix de vente

- [ ] Enregistrer chaque nouveau prix de vente.
- [ ] Enregistrer l'utilisateur responsable.
- [ ] Enregistrer la date de modification.
- [ ] Ajouter un motif de modification.
- [ ] Consulter l'historique des prix.
- [ ] Filtrer par période.
- [ ] Consulter l'évolution du prix d'un produit.

---

# PHASE 8 — Gestion du stock

## 8.1. Stock par point de vente

- [ ] Créer une table de stock par point de vente.
- [ ] Associer chaque produit à un point de vente.
- [ ] Enregistrer la quantité disponible.
- [ ] Consulter le stock d'un point de vente.
- [ ] Consulter le stock global.
- [ ] Rechercher un produit dans le stock.
- [ ] Filtrer les stocks par point de vente.
- [ ] Détecter les ruptures de stock.
- [ ] Détecter les stocks sous le seuil d'alerte.

## 8.2. Mouvements de stock

Types de mouvements :

- ENTREE
- SORTIE
- AJUSTEMENT

Tâches :

- [ ] Créer un mouvement.
- [ ] Générer un numéro de mouvement.
- [ ] Ajouter plusieurs produits.
- [ ] Enregistrer une entrée.
- [ ] Enregistrer une sortie.
- [ ] Enregistrer un ajustement.
- [ ] Associer un mouvement à un point de vente.
- [ ] Associer un mouvement à un utilisateur.
- [ ] Ajouter un motif.
- [ ] Enregistrer un mouvement en brouillon.
- [ ] Valider un mouvement.
- [ ] Annuler un mouvement.
- [ ] Mettre à jour le stock après validation.
- [ ] Consulter l'historique des mouvements.
- [ ] Filtrer par type.
- [ ] Filtrer par période.
- [ ] Filtrer par point de vente.

## 8.3. Alertes de stock

- [ ] Afficher les produits en rupture.
- [ ] Afficher les produits sous le seuil d'alerte.
- [ ] Afficher les quantités disponibles.
- [ ] Filtrer les alertes par point de vente.
- [ ] Afficher les derniers mouvements.

---

# PHASE 9 — Gestion des inventaires

- [ ] Créer un inventaire.
- [ ] Générer un numéro d'inventaire.
- [ ] Associer un inventaire à un point de vente.
- [ ] Ajouter les produits à inventorier.
- [ ] Récupérer les quantités théoriques.
- [ ] Saisir les quantités physiques.
- [ ] Calculer automatiquement les écarts.
- [ ] Identifier les excédents.
- [ ] Identifier les manquants.
- [ ] Enregistrer un inventaire en brouillon.
- [ ] Modifier un inventaire en brouillon.
- [ ] Valider un inventaire.
- [ ] Ajuster le stock après validation.
- [ ] Consulter les inventaires précédents.
- [ ] Consulter les détails d'un inventaire.
- [ ] Filtrer par point de vente.
- [ ] Filtrer par période.
- [ ] Générer un rapport d'inventaire.

---

# PHASE 10 — Gestion des clients

Les clients sont des utilisateurs ayant le rôle `CLIENT`.

- [ ] Créer un compte client.
- [ ] Modifier les informations du client.
- [ ] Désactiver un compte client.
- [ ] Consulter la liste des clients.
- [ ] Rechercher un client.
- [ ] Consulter le profil client.
- [ ] Consulter l'historique des commandes.
- [ ] Filtrer les clients.
- [ ] Consulter les coordonnées du client.

---

# PHASE 11 — Gestion des commandes et ventes

## 11.1. Gestion des commandes

- [ ] Créer une commande.
- [ ] Générer un numéro de commande.
- [ ] Sélectionner un client.
- [ ] Sélectionner un point de vente.
- [ ] Associer l'employé responsable.
- [ ] Ajouter plusieurs produits.
- [ ] Modifier les quantités.
- [ ] Supprimer un produit de la commande.
- [ ] Récupérer automatiquement les prix de vente.
- [ ] Calculer les sous-totaux.
- [ ] Calculer le montant total.
- [ ] Calculer les réductions.
- [ ] Calculer le montant net.
- [ ] Enregistrer une commande en brouillon.
- [ ] Valider une commande.
- [ ] Annuler une commande.
- [ ] Vérifier les disponibilités.
- [ ] Déduire le stock après validation.
- [ ] Empêcher les ventes avec stock insuffisant.
- [ ] Consulter les commandes.
- [ ] Rechercher une commande.
- [ ] Filtrer par client.
- [ ] Filtrer par point de vente.
- [ ] Filtrer par statut.
- [ ] Filtrer par période.
- [ ] Consulter les détails d'une commande.

## 11.2. Gestion des paiements

- [ ] Créer une table `paiements`.
- [ ] Enregistrer un paiement.
- [ ] Gérer les paiements en espèces.
- [ ] Gérer les paiements par Mobile Money.
- [ ] Gérer les paiements par carte si nécessaire.
- [ ] Gérer les paiements partiels.
- [ ] Calculer le montant restant.
- [ ] Enregistrer la date du paiement.
- [ ] Consulter l'historique des paiements.
- [ ] Gérer les remboursements si nécessaire.

## 11.3. Tickets de vente

- [ ] Générer un ticket.
- [ ] Afficher les informations du point de vente.
- [ ] Afficher les informations du client.
- [ ] Afficher les produits vendus.
- [ ] Afficher les quantités.
- [ ] Afficher les prix unitaires.
- [ ] Afficher les réductions.
- [ ] Afficher le montant payé.
- [ ] Afficher le montant restant.
- [ ] Imprimer le ticket.
- [ ] Exporter le ticket en PDF.

---

# PHASE 12 — Gestion des promotions

## 12.1. Promotions

- [ ] Créer une promotion.
- [ ] Modifier une promotion.
- [ ] Activer une promotion.
- [ ] Désactiver une promotion.
- [ ] Supprimer une promotion non utilisée.
- [ ] Définir une réduction en pourcentage.
- [ ] Définir une réduction en montant fixe.
- [ ] Définir une date de début.
- [ ] Définir une date de fin.
- [ ] Associer des produits à une promotion.
- [ ] Consulter les promotions actives.
- [ ] Consulter les promotions expirées.
- [ ] Vérifier automatiquement la validité.
- [ ] Appliquer une promotion à une commande.
- [ ] Enregistrer le montant de la réduction.

---

# PHASE 13 — Tableau de bord et statistiques

## 13.1. Tableau de bord général

- [ ] Afficher le nombre total de produits.
- [ ] Afficher le nombre total de clients.
- [ ] Afficher le nombre total d'utilisateurs.
- [ ] Afficher le nombre de points de vente.
- [ ] Afficher le nombre de commandes.
- [ ] Afficher les produits en rupture.
- [ ] Afficher les produits sous le seuil d'alerte.
- [ ] Afficher le chiffre d'affaires.
- [ ] Afficher les dernières commandes.
- [ ] Afficher les derniers mouvements de stock.

## 13.2. Statistiques commerciales

- [ ] Calculer le chiffre d'affaires journalier.
- [ ] Calculer le chiffre d'affaires hebdomadaire.
- [ ] Calculer le chiffre d'affaires mensuel.
- [ ] Calculer le chiffre d'affaires annuel.
- [ ] Comparer les ventes entre périodes.
- [ ] Identifier les produits les plus vendus.
- [ ] Identifier les produits les moins vendus.
- [ ] Identifier les meilleurs clients.
- [ ] Afficher les ventes par catégorie.
- [ ] Afficher les ventes par point de vente.
- [ ] Afficher les ventes par employé.
- [ ] Générer des graphiques statistiques.

---

# PHASE 14 — Historique et traçabilité

- [ ] Enregistrer les créations.
- [ ] Enregistrer les modifications.
- [ ] Enregistrer les suppressions.
- [ ] Enregistrer les validations de commandes.
- [ ] Enregistrer les annulations.
- [ ] Enregistrer les mouvements de stock.
- [ ] Enregistrer les modifications de prix.
- [ ] Enregistrer les inventaires validés.
- [ ] Associer chaque action à un utilisateur.
- [ ] Associer chaque action à un point de vente.
- [ ] Consulter l'historique.
- [ ] Filtrer par utilisateur.
- [ ] Filtrer par date.
- [ ] Filtrer par type d'action.

---

# PHASE 15 — Développement de l'API REST

- [ ] Développer les routes d'authentification.
- [ ] Développer les routes des utilisateurs.
- [ ] Développer les routes des rôles.
- [ ] Développer les routes des points de vente.
- [ ] Développer les routes des affectations.
- [ ] Développer les routes des catégories.
- [ ] Développer les routes des produits.
- [ ] Développer les routes de l'historique des prix.
- [ ] Développer les routes des stocks.
- [ ] Développer les routes des mouvements.
- [ ] Développer les routes des inventaires.
- [ ] Développer les routes des clients.
- [ ] Développer les routes des commandes.
- [ ] Développer les routes des paiements.
- [ ] Développer les routes des promotions.
- [ ] Développer les routes du tableau de bord.
- [ ] Développer les routes des statistiques.
- [ ] Développer les routes de l'historique.
- [ ] Tester les endpoints avec Postman ou Insomnia.
- [ ] Documenter les endpoints.
- [ ] Vérifier les codes HTTP.
- [ ] Gérer les erreurs et les validations.

---

# PHASE 16 — Interface Ionic + Vue.js

## 16.1. Interface générale

- [ ] Créer le thème général.
- [ ] Créer la page de connexion.
- [ ] Créer la page d'inscription client.
- [ ] Créer la page de récupération du mot de passe.
- [ ] Créer le menu de navigation.
- [ ] Créer les composants réutilisables.
- [ ] Créer les formulaires.
- [ ] Créer les tableaux de données.
- [ ] Créer les fenêtres modales.
- [ ] Créer les notifications visuelles.
- [ ] Créer les indicateurs de chargement.
- [ ] Adapter l'interface aux téléphones.
- [ ] Adapter l'interface aux tablettes.
- [ ] Adapter l'interface aux ordinateurs.

## 16.2. Interface administrateur

- [ ] Tableau de bord.
- [ ] Gestion des utilisateurs.
- [ ] Gestion des rôles.
- [ ] Gestion des points de vente.
- [ ] Gestion des affectations.
- [ ] Gestion des catégories.
- [ ] Gestion des produits.
- [ ] Historique des prix.
- [ ] Gestion des stocks.
- [ ] Gestion des mouvements.
- [ ] Gestion des inventaires.
- [ ] Gestion des clients.
- [ ] Gestion des commandes.
- [ ] Gestion des paiements.
- [ ] Gestion des promotions.
- [ ] Statistiques.
- [ ] Historique des actions.

## 16.3. Interface gestionnaire et utilisateur

- [ ] Tableau de bord adapté aux permissions.
- [ ] Consultation des produits.
- [ ] Consultation des stocks autorisés.
- [ ] Gestion des commandes autorisées.
- [ ] Enregistrement des ventes.
- [ ] Consultation des mouvements.
- [ ] Consultation des inventaires.
- [ ] Gestion des clients selon les permissions.

## 16.4. Interface client

- [ ] Accueil client.
- [ ] Catalogue des produits.
- [ ] Recherche de produits.
- [ ] Consultation des détails.
- [ ] Consultation des prix.
- [ ] Consultation des promotions.
- [ ] Création d'une commande.
- [ ] Consultation des commandes.
- [ ] Consultation du profil.
- [ ] Modification des informations personnelles.

---

# PHASE 17 — Sécurité et fiabilité

- [ ] Utiliser les requêtes PDO préparées.
- [ ] Activer les clés étrangères SQLite sur chaque connexion.
- [ ] Valider toutes les données reçues par l'API.
- [ ] Protéger les routes avec les middlewares.
- [ ] Vérifier les permissions côté backend.
- [ ] Sécuriser les mots de passe.
- [ ] Prévenir les injections SQL.
- [ ] Vérifier les accès aux commandes.
- [ ] Vérifier les accès aux points de vente.
- [ ] Utiliser les transactions SQLite.
- [ ] Prévenir les ventes avec stock insuffisant.
- [ ] Prévenir les doubles validations.
- [ ] Prévoir les sauvegardes de la base.
- [ ] Tester la restauration des sauvegardes.

---

# PHASE 18 — Tests et validation

## 18.1. Tests fonctionnels

- [ ] Tester la connexion.
- [ ] Tester les permissions.
- [ ] Tester la création d'un utilisateur.
- [ ] Tester la création d'un point de vente.
- [ ] Tester les affectations.
- [ ] Tester la création d'une catégorie.
- [ ] Tester la création d'un produit.
- [ ] Tester la modification des prix.
- [ ] Tester les mouvements de stock.
- [ ] Tester les inventaires.
- [ ] Tester les commandes.
- [ ] Tester les paiements.
- [ ] Tester les promotions.
- [ ] Tester les statistiques.
- [ ] Tester les accès multi-points de vente.

## 18.2. Tests techniques

- [ ] Tester les endpoints REST.
- [ ] Tester les erreurs de validation.
- [ ] Tester les transactions.
- [ ] Tester les annulations.
- [ ] Tester les contraintes SQLite.
- [ ] Tester les performances.
- [ ] Tester les interfaces mobiles.
- [ ] Tester les interfaces ordinateur.
- [ ] Corriger les anomalies.

---

# PHASE 19 — Déploiement et maintenance

- [ ] Préparer l'environnement de production.
- [ ] Configurer le serveur PHP.
- [ ] Configurer le serveur web.
- [ ] Configurer HTTPS.
- [ ] Configurer les variables d'environnement.
- [ ] Déployer le backend FlightPHP.
- [ ] Déployer le frontend Ionic.
- [ ] Initialiser SQLite.
- [ ] Créer le premier administrateur.
- [ ] Configurer les sauvegardes automatiques.
- [ ] Vérifier les permissions des fichiers.
- [ ] Tester l'application en production.
- [ ] Documenter l'installation.
- [ ] Documenter l'utilisation.
- [ ] Préparer les futures mises à jour.

---

# ORDRE RECOMMANDÉ DE DÉVELOPPEMENT

| Ordre | Module | Priorité |
|---|---|---|
| 1 | Initialisation et configuration | Essentielle |
| 2 | Base de données et architecture | Essentielle |
| 3 | Authentification et rôles | Essentielle |
| 4 | Utilisateurs | Essentielle |
| 5 | Points de vente et affectations | Essentielle |
| 6 | Catégories et produits | Essentielle |
| 7 | Stock par point de vente | Essentielle |
| 8 | Mouvements de stock | Essentielle |
| 9 | Inventaires | Haute |
| 10 | Clients | Haute |
| 11 | Commandes et ventes | Essentielle |
| 12 | Paiements et tickets | Haute |
| 13 | Promotions | Moyenne |
| 14 | Tableau de bord | Haute |
| 15 | Historique et traçabilité | Haute |
| 16 | Interface client | Moyenne |
| 17 | Tests et sécurité | Essentielle |
| 18 | Déploiement | Essentielle |

---

# POINTS TECHNIQUES À FINALISER

Avant le développement complet, les éléments suivants doivent être intégrés à la conception :

- [ ] Ajouter la table `stocks_points_vente` pour gérer le stock indépendant de chaque magasin.
- [ ] Ajouter la table `paiements` pour gérer les règlements.
- [ ] Définir la gestion des commandes en attente et des ventes validées.
- [ ] Définir les règles de déduction du stock.
- [ ] Définir les règles d'annulation et de remboursement.
- [ ] Définir les permissions par rôle.
- [ ] Définir les règles d'accès aux points de vente.
- [ ] Définir les règles de sauvegarde SQLite.

---

# OBJECTIF FINAL

Obtenir une application PaperGest complète permettant :

1. De gérer plusieurs points de vente.
2. De gérer les utilisateurs et leurs permissions.
3. De gérer les produits et leurs catégories.
4. De suivre les prix de vente et leur historique.
5. De gérer le stock indépendamment par point de vente.
6. De gérer les entrées, sorties et ajustements de stock.
7. De réaliser des inventaires.
8. De gérer les clients et leurs commandes.
9. D'enregistrer les paiements et de générer des tickets.
10. De gérer les promotions et les réductions.
11. De consulter les statistiques commerciales.
12. De conserver un historique complet des opérations.