PRAGMA foreign_keys = OFF;

-- 1. User
CREATE TABLE IF NOT EXISTS users (
    idUser INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT,
    email TEXT,
    password TEXT,
    role TEXT DEFAULT 'utilisateur'
);

-- 2. Customer
CREATE TABLE IF NOT EXISTS customers (
    idCustomer INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT,
    email TEXT
);

-- 3. Category
CREATE TABLE IF NOT EXISTS categories (
    idCategory INTEGER PRIMARY KEY AUTOINCREMENT,
    cat TEXT
);

-- 4. Product
CREATE TABLE IF NOT EXISTS products (
    idProduct INTEGER PRIMARY KEY AUTOINCREMENT,
    produit TEXT,
    idCategory INTEGER,
    description TEXT,
    image TEXT,
    prix REAL DEFAULT 0,
    stock INTEGER DEFAULT 0
);

-- 5. Order (commande)
CREATE TABLE IF NOT EXISTS orders (
    idOrder INTEGER PRIMARY KEY AUTOINCREMENT,
    date TEXT DEFAULT (datetime('now')),
    idCustomer INTEGER,
    statut TEXT DEFAULT 'en attente'
);

-- 6. OrderLine
CREATE TABLE IF NOT EXISTS order_lines (
    idOrder_lines INTEGER PRIMARY KEY AUTOINCREMENT,
    idOrder INTEGER,
    idProduct INTEGER,
    qte INTEGER
);


-------mot de passe en clair anizy 3: password
INSERT INTO users (nom, email, password, role) VALUES
('Admin Papeterie', 'admin@papeterie.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Miora Gestionnaire', 'gestionnaire@papeterie.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'gestionnaire'),
('Lova Employe', 'employe@papeterie.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'utilisateur');


INSERT INTO categories (cat) VALUES
('Stylos & Crayonnerie'),
('Cahiers & Blocs'),
('Papier & Impression'),
('Classement & Bureau'),
('Geometrie & Dessin');

INSERT INTO products (produit, idCategory, description, prix, stock, image) VALUES
('Stylo bille bleu pointe moyenne', 1, 'Encre bleue fluide, corps transparent', 800, 120, 'assets/products/stylo-bleu.jpg'),
('Stylo bille noir pointe moyenne', 1, 'Encre noire resistante, ecriture reguliere', 800, 95, 'assets/products/stylo-noir.jpg'),
('Cahier 200 pages spirale A4', 2, 'Grands carreaux, couverture rigide', 6500, 45, 'assets/products/cahier-a4.jpg'),
('Ramette papier A4 80g (500 feuilles)', 3, 'Papier blanc multifonction impression et copie', 27000, 18, 'assets/products/ramette-a4.jpg'),
('Classeur a levier rigide A4', 4, 'Dos 75 mm avec porte-etiquette', 8500, 12, 'assets/products/classeur-a4.jpg'),
('Colle baton 21g', 4, 'Formule sans solvant, collage propre', 2800, 30, 'assets/products/colle-21g.jpg'),
('Compas metallique avec etui', 5, 'Reglage de precision avec mine de rechange', 5500, 15, 'assets/products/compas.jpg'),
('Surligneur jaune fluo', 1, 'Pointe biseautee 1-5 mm', 2500, 25, 'assets/products/surligneur-jaune.jpg');

INSERT INTO orders (date, idCustomer, statut) VALUES
('2026-12-02 09:15:00', 1, 'validee'),
('2026-12-04 14:30:00', 2, 'livree'),
('2026-12-06 11:05:00', 3, 'en attente'),
('2026-12-07 08:45:00', 4, 'annulee');

INSERT INTO order_lines (idOrder, idProduct, qte) VALUES
(1, 1, 10),
(1, 3, 8),
(1, 6, 2),
(2, 4, 2),
(2, 5, 1),
(3, 1, 2),
(3, 3, 2),
(4, 7, 1);