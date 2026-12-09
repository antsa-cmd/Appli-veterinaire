-- VetCare - Jeu de données de démonstration
-- À exécuter après schema.sql.
-- Comptes de démonstration : tous utilisent le mot de passe VetCare123!
-- Le mot de passe est stocké sous forme de hash bcrypt (pas en clair).

PRAGMA foreign_keys = ON;

INSERT OR IGNORE INTO users
    (id, full_name, email, password_hash, role, is_active)
VALUES
    (1, 'Administrateur VetCare', 'admin@vetcare.test',
     '$2y$12$mPq6cFldGEfsBoTOssHODuUcvFOJJ0qVK/2WzeXVHepT9GypDCZ52', 'admin', 1),
    (2, 'Employé VetCare', 'employe@vetcare.test',
     '$2y$12$mPq6cFldGEfsBoTOssHODuUcvFOJJ0qVK/2WzeXVHepT9GypDCZ52', 'user', 1),
    (3, 'Gestionnaire VetCare', 'gestionnaire@vetcare.test',
     '$2y$12$mPq6cFldGEfsBoTOssHODuUcvFOJJ0qVK/2WzeXVHepT9GypDCZ52', 'manager', 1);

INSERT OR IGNORE INTO email_verifications (user_id, verified_at)
SELECT id, created_at FROM users;

INSERT OR IGNORE INTO customers
    (id, full_name, phone, email, address, notes)
VALUES
    (1, 'Razanajatovo Hery', '034 12 345 67', 'hery@example.test',
     'Analamahitsy, Antananarivo', 'Client régulier.'),
    (2, 'Rakotoarisoa Miora', '032 98 765 43', 'miora@example.test',
     'Ambohijatovo, Antananarivo', 'Préfère être contactée par téléphone.'),
    (3, 'Andrianina Toky', '033 45 678 90', 'toky@example.test',
     'Ivandry, Antananarivo', NULL),
    (4, 'Raveloson Fara', '034 56 789 01', 'fara@example.test',
     'Ankorondrano, Antananarivo', NULL);

INSERT OR IGNORE INTO animals
    (id, customer_id, name, species, breed, sex, birth_date, notes)
VALUES
    (1, 1, 'Milo', 'Chien', 'Caniche', 'male', '2021-04-12', 'Vaccination à jour.'),
    (2, 1, 'Luna', 'Chat', 'Européen', 'female', '2022-08-03', NULL),
    (3, 2, 'Max', 'Chien', 'Berger allemand', 'male', '2020-01-20', 'Surveiller le poids.'),
    (4, 3, 'Coco', 'Perroquet', 'Gris du Gabon', 'unknown', '2019-06-15', NULL),
    (5, 4, 'Bella', 'Chat', 'Persan', 'female', '2023-02-10', NULL);

INSERT OR IGNORE INTO categories (id, name, description)
VALUES
    (1, 'Alimentation', 'Nourriture et alimentation pour animaux.'),
    (2, 'Hygiène', 'Produits de soin et d''hygiène.'),
    (3, 'Consultations', 'Prestations de consultation vétérinaire.'),
    (4, 'Soins', 'Actes et prestations de soins vétérinaires.');

INSERT OR IGNORE INTO products
    (id, category_id, name, description, item_type, sku, unit_price, stock_quantity, is_active)
VALUES
    (1, 1, 'Croquettes chien 3 kg', 'Sac de croquettes pour chien.', 'product', 'ALIM-CHI-003', 65000, 18, 1),
    (2, 1, 'Croquettes chat 2 kg', 'Sac de croquettes pour chat.', 'product', 'ALIM-CHA-002', 48000, 12, 1),
    (3, 2, 'Shampooing doux', 'Shampooing adapté aux animaux.', 'product', 'HYGI-SHAM-001', 25000, 9, 1),
    (4, 3, 'Consultation générale', 'Examen général de l''animal.', 'service', 'SERV-CONS-001', 30000, NULL, 1),
    (5, 4, 'Vaccination', 'Prestation de vaccination.', 'service', 'SERV-VACC-001', 45000, NULL, 1),
    (6, 4, 'Toilettage simple', 'Nettoyage et toilettage.', 'service', 'SERV-TOIL-001', 35000, NULL, 1);

INSERT OR IGNORE INTO service_options (option_type, name, sort_order)
VALUES
    ('vaccine', 'Vaccin antirabique', 1),
    ('vaccine', 'Vaccin CHPP (chien)', 2),
    ('vaccine', 'Vaccin trivalent félin', 3),
    ('vaccine', 'Vaccin polyvalent félin', 4),
    ('coat', 'Poil court', 1),
    ('coat', 'Poil mi-long', 2),
    ('coat', 'Poil long', 3),
    ('coat', 'Pelage dense', 4),
    ('coat', 'Pelage emmêlé', 5);

INSERT OR IGNORE INTO orders
    (id, customer_id, animal_id, created_by, order_number, order_date,
     status, payment_status, total_amount, notes)
VALUES
    (1, 1, 1, 2, 'VET-2026-001', '2026-12-01',
     'completed', 'paid', 95000, 'Consultation et achat de croquettes.'),
    (2, 2, 3, 2, 'VET-2026-002', '2026-12-03',
     'confirmed', 'unpaid', 75000, 'Consultation et shampooing.'),
    (3, 3, 4, 3, 'VET-2026-003', '2026-12-05',
     'pending', 'partial', 60000, 'Consultation de contrôle.'),
    (4, 4, 5, 2, 'VET-2026-004', '2026-12-06',
     'pending', 'unpaid', 45000, 'Vaccination.');

INSERT OR IGNORE INTO order_lines
    (id, order_id, product_id, quantity, unit_price, line_total)
VALUES
    (1, 1, 4, 1, 30000, 30000),
    (2, 1, 1, 1, 65000, 65000),
    (3, 2, 4, 1, 30000, 30000),
    (4, 2, 3, 1, 25000, 25000),
    (5, 2, 6, 1, 20000, 20000),
    (6, 3, 4, 2, 30000, 60000),
    (7, 4, 5, 1, 45000, 45000);