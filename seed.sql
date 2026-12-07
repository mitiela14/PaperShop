INSERT OR IGNORE INTO roles (nom, description) VALUES
('ADMINISTRATEUR', 'Acces complet a l application'),
('GESTIONNAIRE', 'Gestion des produits, stocks et commandes'),
('UTILISATEUR', 'Acces aux operations autorisees'),
('CLIENT', 'Utilisateur qui effectue des achats');

-- =====================================================
-- 20. DONNEES INITIALES : CATEGORIES
-- =====================================================

INSERT OR IGNORE INTO categories (nom, description) VALUES
('Cahiers', 'Cahiers et blocs-notes'),
('Stylos', 'Stylos, crayons et marqueurs'),
('Papier', 'Papier et feuilles'),
('Fournitures scolaires', 'Fournitures pour les eleves'),
('Materiel de bureau', 'Equipements et accessoires de bureau');

COMMIT;