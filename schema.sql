
-- =====================================================
-- PAPERGEST
-- BASE DE DONNEES SQLITE
-- Gestion commerciale d'une papeterie
-- =====================================================

PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- =====================================================
-- 1. ROLES
-- =====================================================

CREATE TABLE IF NOT EXISTS roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE,
    description TEXT
);

-- =====================================================
-- 2. UTILISATEURS
-- =====================================================

CREATE TABLE IF NOT EXISTS utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT,
    email TEXT NOT NULL UNIQUE,
    mot_de_passe TEXT NOT NULL,
    telephone TEXT,
    adresse TEXT,
    role_id INTEGER NOT NULL,
    actif INTEGER NOT NULL DEFAULT 1,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME,
    email_verifie_le DATETIME,

    FOREIGN KEY (role_id) REFERENCES roles(id),

    CHECK (actif IN (0, 1))
);

-- =====================================================
-- 3. POINTS DE VENTE
-- =====================================================

CREATE TABLE IF NOT EXISTS points_vente (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    code TEXT NOT NULL UNIQUE,
    adresse TEXT,
    telephone TEXT,
    description TEXT,
    actif INTEGER NOT NULL DEFAULT 1,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME,

    CHECK (actif IN (0, 1))
);

-- =====================================================
-- 4. UTILISATEURS ET POINTS DE VENTE
-- =====================================================

CREATE TABLE IF NOT EXISTS utilisateurs_points_vente (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    point_vente_id INTEGER NOT NULL,
    date_affectation DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),
    FOREIGN KEY (point_vente_id) REFERENCES points_vente(id),

    UNIQUE (utilisateur_id, point_vente_id)
);

-- =====================================================
-- 5. CATEGORIES
-- =====================================================

CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE,
    description TEXT,
    actif INTEGER NOT NULL DEFAULT 1,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,

    CHECK (actif IN (0, 1))
);

-- =====================================================
-- 6. PRODUITS
-- =====================================================

CREATE TABLE IF NOT EXISTS produits (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NOT NULL UNIQUE,
    nom TEXT NOT NULL,
    description TEXT,
    prix_vente INTEGER NOT NULL,
    quantite_stock INTEGER NOT NULL DEFAULT 0,
    seuil_alerte INTEGER NOT NULL DEFAULT 5,
    categorie_id INTEGER NOT NULL,
    actif INTEGER NOT NULL DEFAULT 1,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME,

    FOREIGN KEY (categorie_id) REFERENCES categories(id),

    CHECK (prix_vente >= 0),
    CHECK (quantite_stock >= 0),
    CHECK (seuil_alerte >= 0),
    CHECK (actif IN (0, 1))
);

-- =====================================================
-- 7. HISTORIQUE DES PRIX DE VENTE
-- =====================================================

CREATE TABLE IF NOT EXISTS historique_prix_vente (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    produit_id INTEGER NOT NULL,
    prix_vente INTEGER NOT NULL,
    utilisateur_id INTEGER,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP,
    motif TEXT,

    FOREIGN KEY (produit_id) REFERENCES produits(id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),

    CHECK (prix_vente >= 0)
);

-- =====================================================
-- 8. COMMANDES
-- =====================================================

CREATE TABLE IF NOT EXISTS commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    numero_commande TEXT NOT NULL UNIQUE,
    client_id INTEGER NOT NULL,
    utilisateur_id INTEGER,
    point_vente_id INTEGER NOT NULL,
    date_commande DATETIME DEFAULT CURRENT_TIMESTAMP,
    montant_total DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    montant_reduction DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    montant_net DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    statut TEXT NOT NULL DEFAULT 'draft',
    idempotency_key TEXT,

    FOREIGN KEY (client_id) REFERENCES utilisateurs(id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),
    FOREIGN KEY (point_vente_id) REFERENCES points_vente(id),

    CHECK (montant_total >= 0),
    CHECK (montant_reduction >= 0),
    CHECK (montant_net >= 0),
    CHECK (statut IN ('draft', 'validated', 'delivered', 'cancelled'))
);

-- =====================================================
-- 9. DETAILS DES COMMANDES
-- =====================================================

CREATE TABLE IF NOT EXISTS details_commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    produit_id INTEGER NOT NULL,
    quantite INTEGER NOT NULL,
    prix_unitaire DECIMAL(12, 2) NOT NULL,
    sous_total DECIMAL(12, 2) NOT NULL,

    FOREIGN KEY (commande_id) REFERENCES commandes(id),
    FOREIGN KEY (produit_id) REFERENCES produits(id),

    CHECK (quantite > 0),
    CHECK (prix_unitaire >= 0),
    CHECK (sous_total >= 0)
);

-- =====================================================
-- 9 bis. HISTORIQUE DES STATUTS DES COMMANDES
-- =====================================================

CREATE TABLE IF NOT EXISTS historique_statuts_commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    ancien_statut TEXT NOT NULL,
    nouveau_statut TEXT NOT NULL,
    utilisateur_id INTEGER,
    date_changement DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (commande_id) REFERENCES commandes(id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),

    CHECK (ancien_statut IN ('draft', 'validated', 'delivered', 'cancelled')),
    CHECK (nouveau_statut IN ('draft', 'validated', 'delivered', 'cancelled'))
);

-- =====================================================
-- 10. MOUVEMENTS DE STOCK
-- =====================================================

CREATE TABLE IF NOT EXISTS mouvements_stock (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    numero_mouvement TEXT NOT NULL UNIQUE,
    point_vente_id INTEGER NOT NULL,
    type_mouvement TEXT NOT NULL,
    motif TEXT,
    utilisateur_id INTEGER NOT NULL,
    date_mouvement DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut TEXT NOT NULL DEFAULT 'BROUILLON',

    FOREIGN KEY (point_vente_id) REFERENCES points_vente(id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),

    CHECK (type_mouvement IN ('ENTREE', 'SORTIE', 'AJUSTEMENT')),
    CHECK (statut IN ('BROUILLON', 'VALIDE', 'ANNULE'))
);

-- =====================================================
-- 11. DETAILS DES MOUVEMENTS DE STOCK
-- =====================================================

CREATE TABLE IF NOT EXISTS details_mouvements_stock (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    mouvement_id INTEGER NOT NULL,
    produit_id INTEGER NOT NULL,
    quantite INTEGER NOT NULL,

    FOREIGN KEY (mouvement_id) REFERENCES mouvements_stock(id),
    FOREIGN KEY (produit_id) REFERENCES produits(id),

    CHECK (quantite > 0),
    UNIQUE (mouvement_id, produit_id)
);

-- =====================================================
-- 12. INVENTAIRES
-- =====================================================

CREATE TABLE IF NOT EXISTS inventaires (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    numero_inventaire TEXT NOT NULL UNIQUE,
    point_vente_id INTEGER NOT NULL,
    date_inventaire DATETIME DEFAULT CURRENT_TIMESTAMP,
    motif TEXT,
    utilisateur_id INTEGER NOT NULL,
    statut TEXT NOT NULL DEFAULT 'BROUILLON',

    FOREIGN KEY (point_vente_id) REFERENCES points_vente(id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),

    CHECK (statut IN ('BROUILLON', 'VALIDE', 'ANNULE'))
);

-- =====================================================
-- 13. DETAILS DES INVENTAIRES
-- =====================================================

CREATE TABLE IF NOT EXISTS details_inventaires (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    inventaire_id INTEGER NOT NULL,
    produit_id INTEGER NOT NULL,
    stock_theorique INTEGER NOT NULL,
    stock_physique INTEGER NOT NULL,
    ecart INTEGER NOT NULL,

    FOREIGN KEY (inventaire_id) REFERENCES inventaires(id),
    FOREIGN KEY (produit_id) REFERENCES produits(id),

    CHECK (stock_theorique >= 0),
    CHECK (stock_physique >= 0),
    CHECK (ecart = stock_physique - stock_theorique),

    UNIQUE (inventaire_id, produit_id)
);

-- =====================================================
-- 14. PROMOTIONS
-- =====================================================

CREATE TABLE IF NOT EXISTS promotions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    description TEXT,
    type_reduction TEXT NOT NULL,
    valeur REAL NOT NULL,
    date_debut DATETIME NOT NULL,
    date_fin DATETIME NOT NULL,
    actif INTEGER NOT NULL DEFAULT 1,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,

    CHECK (type_reduction IN ('POURCENTAGE', 'MONTANT')),
    CHECK (valeur >= 0),
    CHECK (actif IN (0, 1)),
    CHECK (date_fin >= date_debut)
);

-- =====================================================
-- 15. DETAILS DES PROMOTIONS
-- =====================================================

CREATE TABLE IF NOT EXISTS details_promotions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    promotion_id INTEGER NOT NULL,
    produit_id INTEGER NOT NULL,

    FOREIGN KEY (promotion_id) REFERENCES promotions(id),
    FOREIGN KEY (produit_id) REFERENCES produits(id),

    UNIQUE (promotion_id, produit_id)
);

-- =====================================================
-- 16. PROMOTIONS APPLIQUEES AUX COMMANDES
-- =====================================================

CREATE TABLE IF NOT EXISTS promotions_commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    promotion_id INTEGER NOT NULL,
    montant_reduction INTEGER NOT NULL,

    FOREIGN KEY (commande_id) REFERENCES commandes(id),
    FOREIGN KEY (promotion_id) REFERENCES promotions(id),

    CHECK (montant_reduction >= 0),

    UNIQUE (commande_id, promotion_id)
);

-- =====================================================
-- 17. HISTORIQUE DES ACTIONS
-- =====================================================

-- Journal d'audit applicatif (table AuditLog dans le suivi des fonctions).
CREATE TABLE IF NOT EXISTS historique_actions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER,
    point_vente_id INTEGER,
    action TEXT NOT NULL,
    table_concernee TEXT,
    enregistrement_id INTEGER,
    details TEXT,
    date_action DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),
    FOREIGN KEY (point_vente_id) REFERENCES points_vente(id)
);

-- =====================================================
-- 17 bis. PREFERENCES UTILISATEUR
-- =====================================================

CREATE TABLE IF NOT EXISTS preferences_utilisateur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL UNIQUE,
    langue TEXT NOT NULL DEFAULT 'fr',
    notifications_actives INTEGER NOT NULL DEFAULT 1,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME,

    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,

    CHECK (langue IN ('fr', 'en')),
    CHECK (notifications_actives IN (0, 1))
);

-- =====================================================
-- 18. INDEX
-- =====================================================

CREATE INDEX IF NOT EXISTS idx_utilisateurs_role
ON utilisateurs(role_id);

CREATE INDEX IF NOT EXISTS idx_utilisateurs_email
ON utilisateurs(email);

CREATE INDEX IF NOT EXISTS idx_affectations_utilisateur
ON utilisateurs_points_vente(utilisateur_id);

CREATE INDEX IF NOT EXISTS idx_affectations_point_vente
ON utilisateurs_points_vente(point_vente_id);

CREATE INDEX IF NOT EXISTS idx_produits_categorie
ON produits(categorie_id);

CREATE INDEX IF NOT EXISTS idx_produits_nom
ON produits(nom);

CREATE INDEX IF NOT EXISTS idx_historique_prix_produit
ON historique_prix_vente(produit_id);

CREATE INDEX IF NOT EXISTS idx_commandes_client
ON commandes(client_id);

CREATE INDEX IF NOT EXISTS idx_commandes_utilisateur
ON commandes(utilisateur_id);

CREATE INDEX IF NOT EXISTS idx_commandes_point_vente
ON commandes(point_vente_id);

CREATE INDEX IF NOT EXISTS idx_commandes_date
ON commandes(date_commande);

CREATE INDEX IF NOT EXISTS idx_commandes_statut
ON commandes(statut);
CREATE UNIQUE INDEX IF NOT EXISTS idx_commandes_idempotency_key
ON commandes(idempotency_key);

CREATE INDEX IF NOT EXISTS idx_historique_statuts_commande
ON historique_statuts_commandes(commande_id, date_changement);

CREATE INDEX IF NOT EXISTS idx_details_commandes_commande
ON details_commandes(commande_id);

CREATE INDEX IF NOT EXISTS idx_details_commandes_produit
ON details_commandes(produit_id);

CREATE INDEX IF NOT EXISTS idx_mouvements_point_vente
ON mouvements_stock(point_vente_id);

CREATE INDEX IF NOT EXISTS idx_mouvements_date
ON mouvements_stock(date_mouvement);

CREATE INDEX IF NOT EXISTS idx_mouvements_type
ON mouvements_stock(type_mouvement);

CREATE INDEX IF NOT EXISTS idx_details_mouvements
ON details_mouvements_stock(mouvement_id);

CREATE INDEX IF NOT EXISTS idx_inventaires_point_vente
ON inventaires(point_vente_id);

CREATE INDEX IF NOT EXISTS idx_inventaires_date
ON inventaires(date_inventaire);

CREATE INDEX IF NOT EXISTS idx_historique_actions_date
ON historique_actions(date_action);

CREATE UNIQUE INDEX IF NOT EXISTS idx_preferences_utilisateur
ON preferences_utilisateur(utilisateur_id);

-- =====================================================
-- 19. DONNEES INITIALES : ROLES
-- =====================================================



-- =====================================================
-- 20. TOKENS AUTHENTIFICATION (RESET / VERIFICATION)
-- =====================================================

CREATE TABLE IF NOT EXISTS reinitialisations_mot_de_passe (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expire_le DATETIME NOT NULL,
    utilise_le DATETIME,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
);

CREATE TABLE IF NOT EXISTS verifications_email (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expire_le DATETIME NOT NULL,
    verifie_le DATETIME,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
);

CREATE TABLE IF NOT EXISTS changements_email (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL UNIQUE,
    nouvel_email TEXT NOT NULL UNIQUE,
    token_hash TEXT NOT NULL UNIQUE,
    expire_le DATETIME NOT NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
);

-- Une ligne par demande de réinitialisation (adresse + IP) afin de limiter les demandes.
CREATE TABLE IF NOT EXISTS demandes_reinitialisation_mot_de_passe (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    ip TEXT,
    date_demande DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_reset_user ON reinitialisations_mot_de_passe(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_verif_user ON verifications_email(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_changements_email_expiration ON changements_email(expire_le);
CREATE INDEX IF NOT EXISTS idx_demande_reset_email ON demandes_reinitialisation_mot_de_passe(email, date_demande);
CREATE INDEX IF NOT EXISTS idx_demande_reset_ip ON demandes_reinitialisation_mot_de_passe(ip, date_demande);

-- Authentification / utilisateurs

ALTER TABLE utilisateurs ADD COLUMN deleted_at DATETIME;

-- Limitation des tentatives de connexion (étape 1)
ALTER TABLE utilisateurs ADD COLUMN login_attempts INTEGER NOT NULL DEFAULT 0;
ALTER TABLE utilisateurs ADD COLUMN locked_until DATETIME;
--
-- Soft delete métier (étape 5)
ALTER TABLE categories ADD COLUMN deleted_at DATETIME;
ALTER TABLE produits ADD COLUMN deleted_at DATETIME;

-- =====================================================
-- FIN DE PAPERGEST
-- =====================================================