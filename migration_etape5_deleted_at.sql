-- Étape 5 : suppression logique (soft delete) via ALTER TABLE
-- Appliquer sur une base existante (ex: app/database/papergest.sqlite).
-- Si la colonne existe déjà, ignorer l'erreur "duplicate column name".

ALTER TABLE categories ADD COLUMN deleted_at DATETIME;
ALTER TABLE produits ADD COLUMN deleted_at DATETIME;
ALTER TABLE utilisateurs ADD COLUMN deleted_at DATETIME;
