-- ============================================================================
-- Données de démonstration SQLite (mot de passe commun : password123)
-- ============================================================================

INSERT INTO roles (id, label, description) VALUES
(1, 'VISITEUR', 'Accès public en lecture à la carte et aux tables'),
(2, 'UTILISATEUR', 'Employé de salle saisissant les commandes et clients'),
(3, 'GESTIONNAIRE', 'Responsable de la carte, des tables, des stocks et des ventes'),
(4, 'ADMINISTRATEUR', 'Administration complète des comptes, corbeille et audit');

INSERT INTO users (id, username, email, password, first_name, last_name, phone, id_role, is_active, email_verified_at) VALUES
(1, 'admin', 'admin@kalyflow.mg', '$2y$12$vsTIE7UdZyI1HpsBm70Nu.WGSln5Y.uLi73UWMzR/ysZo1Dj8Kk9m', 'Hery', 'Randria', '034 12 345 67', 4, 1, CURRENT_TIMESTAMP),
(2, 'gestionnaire', 'gestion@kalyflow.mg', '$2y$12$vsTIE7UdZyI1HpsBm70Nu.WGSln5Y.uLi73UWMzR/ysZo1Dj8Kk9m', 'Fara', 'Rakotomalala', '032 45 678 90', 3, 1, CURRENT_TIMESTAMP),
(3, 'serveur', 'serveur@kalyflow.mg', '$2y$12$vsTIE7UdZyI1HpsBm70Nu.WGSln5Y.uLi73UWMzR/ysZo1Dj8Kk9m', 'Tiana', 'Rasoa', '033 98 765 43', 2, 1, CURRENT_TIMESTAMP);

INSERT INTO customers (id, name, nickname, phone, notes) VALUES
(1, 'Client de passage', 'Passage', NULL, 'Client sans fiche nominative'),
(2, 'Jean Rakoto', 'Jean Midi', '034 11 223 34', 'Habitué du midi, préfère le riz bien chaud'),
(3, 'Miora Rasoanirina', 'Miora', '032 55 667 78', 'Allergie aux arachides, aime sans piment'),
(4, 'Andry Nirina', 'Andry Bureau', '033 44 556 67', 'Commande souvent à emporter pour son équipe');

INSERT INTO dining_tables (id, code, name, capacity, status) VALUES
(1, 'T1', 'Table Salle 1', 4, 'OCCUPEE'),
(2, 'T2', 'Table Salle 2', 4, 'LIBRE'),
(3, 'T3', 'Terrasse 1', 6, 'OCCUPEE'),
(4, 'T4', 'Terrasse 2', 2, 'RESERVEE'),
(5, 'T5', 'Comptoir Express', 2, 'LIBRE'),
(6, 'T6', 'Grand Salon', 8, 'LIBRE');

INSERT INTO categories (id, name, description, sort_order) VALUES
(1, 'Plats principaux', 'Plats chauds servis avec riz ou accompagnement du jour', 1),
(2, 'Accompagnements', 'Riz, lasary, achards et suppléments', 2),
(3, 'Boissons', 'Boissons fraîches, ranovola et jus naturels', 3),
(4, 'Desserts & Snacks', 'Douceurs locales et encas de gargote', 4);

INSERT INTO products (id, category_id, name, description, unit_price, stock_qty, is_available) VALUES
(1, 1, 'Vary amin''anana & Kitoza', 'Riz aux brèdes mafana accompagné de kitoza fumé grillé', 8500.00, 24, 1),
(2, 1, 'Ravitoto sy Henakisoa', 'Feuilles de manioc pilées mijotées au porc tendre', 9500.00, 18, 1),
(3, 1, 'Hen''omby ritra', 'Bœuf mijoté fondant façon traditionnelle', 10000.00, 15, 1),
(4, 1, 'Akoho gasy saosy', 'Poulet fermier en sauce tomate et gingembre', 11000.00, 12, 1),
(5, 2, 'Vary fotsy (Bol)', 'Portion de riz blanc parfumé', 2000.00, 60, 1),
(6, 2, 'Lasary voatabia & sakay', 'Salade de tomates fraîches et piment maison', 1500.00, 40, 1),
(7, 3, 'Ranovola glacé', 'Eau de riz grillé servie fraîche en carafe', 1500.00, 50, 1),
(8, 3, 'Jus de tamarin frais', 'Jus naturel pressé du jour', 3000.00, 22, 1),
(9, 4, 'Koba ravina', 'Gâteau traditionnel à la banane, arachide et farine de riz', 2500.00, 20, 1),
(10, 4, 'Mofo gasy (3 pièces)', 'Beignets de riz tièdes du matin', 2000.00, 0, 0);

INSERT INTO orders (id, order_number, customer_id, table_id, user_id, status, total_amount, notes, created_at) VALUES
(1, 'CMD-2026-001', 2, 1, 3, 'EN_COURS', 20500.00, 'Service rapide demandé', datetime('now', 'localtime')),
(2, 'CMD-2026-002', 3, 3, 3, 'SERVIE', 14000.00, 'Sans piment', datetime('now', 'localtime', '-1 hour')),
(3, 'CMD-2026-003', 4, 2, 2, 'PAYEE', 29000.00, 'Réglé en espèces', datetime('now', 'localtime', '-1 day')),
(4, 'CMD-2026-004', 1, 5, 3, 'PAYEE', 12500.00, NULL, datetime('now', 'localtime', '-2 days')),
(5, 'CMD-2026-005', 2, 6, 2, 'PAYEE', 31000.00, 'Table groupe midi', datetime('now', 'localtime', '-3 days'));

INSERT INTO order_lines (order_id, product_id, quantity, unit_price, subtotal, prep_note) VALUES
(1, 2, 2, 9500.00, 19000.00, 'Bien chaud'),
(1, 7, 1, 1500.00, 1500.00, NULL),
(2, 4, 1, 11000.00, 11000.00, 'Sans piment'),
(2, 8, 1, 3000.00, 3000.00, NULL),
(3, 1, 2, 8500.00, 17000.00, NULL),
(3, 3, 1, 10000.00, 10000.00, NULL),
(3, 5, 1, 2000.00, 2000.00, NULL),
(4, 3, 1, 10000.00, 10000.00, NULL),
(4, 9, 1, 2500.00, 2500.00, NULL),
(5, 4, 2, 11000.00, 22000.00, NULL),
(5, 8, 3, 3000.00, 9000.00, 'Peu sucré');

INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details) VALUES
(1, 'INIT_SYSTEM', 'system', NULL, 'Initialisation du jeu de données KalyFlow'),
(2, 'CREATE_ORDER', 'order', 3, 'Commande CMD-2026-003 créée et encaissée'),
(3, 'CREATE_ORDER', 'order', 1, 'Commande CMD-2026-001 ouverte sur T1');