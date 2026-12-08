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

-- =====================================================
-- 21. DONNEES DE TEST : UTILISATEURS (4 ROLES)
-- Mots de passe de test :
-- admin@papershop.mg      / Admin1234!
-- gestion@papershop.mg    / Gestion1234!
-- user@papershop.mg       / User1234!
-- client@papershop.mg     / Client1234!
-- =====================================================

INSERT OR IGNORE INTO utilisateurs (nom, prenom, email, mot_de_passe, telephone, adresse, role_id, actif)
VALUES
('Admin', 'PaperShop', 'admin@papershop.mg', '$2y$10$/eV5PrQNSb94XI3tObiZPePLbouUqc9Q8JfRBwxkphCvmcEzYONfu', '0340000001', 'Antananarivo', (SELECT id FROM roles WHERE nom = 'ADMINISTRATEUR'), 1),
('Gestion', 'PaperShop', 'gestion@papershop.mg', '$2y$10$VxenhEFck8vwA1jqcRMYZuyv44F/GATP2a6uAEr0C7VsL7uFcDJDy', '0340000002', 'Antananarivo', (SELECT id FROM roles WHERE nom = 'GESTIONNAIRE'), 1),
('Utilisateur', 'PaperShop', 'user@papershop.mg', '$2y$10$WTG/YfvHwDRx0CYPAPWWsegagbQjVot3lwZErjpuM//5V9vHArdIq', '0340000003', 'Antananarivo', (SELECT id FROM roles WHERE nom = 'UTILISATEUR'), 1),
('Client', 'PaperShop', 'client@papershop.mg', '$2y$10$mBMlsQImq6TiV1ZzSNu8eupwAGk/GtiXf5CWpX6bfAyFvpLYl2/1G', '0340000004', 'Antananarivo', (SELECT id FROM roles WHERE nom = 'CLIENT'), 1);

COMMIT;


insert into points_vente (nom, adresse, telephone, actif ,code ) values
('Point de vente Antananarivo', 'Lot II A 123, Antananarivo', '0340000005', 1, 'p001');