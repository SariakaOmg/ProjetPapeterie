PRAGMA foreign_keys = ON;

-- 1. User
CREATE TABLE IF NOT EXISTS users (
    idUser INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT,
    prenom TEXT,
    email TEXT,
    password TEXT,
    role TEXT DEFAULT 'utilisateur',
    telephone TEXT,
    salaire REAL,
    photo TEXT,
    actif INTEGER NOT NULL DEFAULT 1,
    deleted_at TEXT,
    email_verified_at TEXT
);

CREATE TABLE IF NOT EXISTS user_preferences (
    user_id INTEGER PRIMARY KEY REFERENCES users(idUser) ON DELETE CASCADE,
    language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS email_verification_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(idUser) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE,
    pending_email TEXT,
    expires_at TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS email_verification_limits (
    email_hash TEXT PRIMARY KEY,
    request_count INTEGER NOT NULL,
    window_started_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS AuditLog (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    action TEXT NOT NULL,
    actor_id INTEGER REFERENCES users(idUser) ON DELETE SET NULL,
    actor_name TEXT NOT NULL DEFAULT 'Système',
    target_type TEXT,
    target_id INTEGER,
    target_name TEXT,
    details TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS password_resets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(idUser) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS password_reset_limits (
    email_hash TEXT PRIMARY KEY,
    request_count INTEGER NOT NULL,
    window_started_at TEXT NOT NULL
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
    reference TEXT UNIQUE,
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
    idUser INTEGER REFERENCES users(idUser),
    statut TEXT DEFAULT 'en attente',
    request_key TEXT UNIQUE
);

-- 6. OrderLine
CREATE TABLE IF NOT EXISTS order_lines (
    idOrder_lines INTEGER PRIMARY KEY AUTOINCREMENT,
    idOrder INTEGER,
    idProduct INTEGER,
    qte INTEGER,
    line_key TEXT UNIQUE
);

CREATE TABLE IF NOT EXISTS order_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL REFERENCES orders(idOrder) ON DELETE CASCADE,
    from_status TEXT,
    to_status TEXT NOT NULL,
    changed_by INTEGER REFERENCES users(idUser) ON DELETE SET NULL,
    actor_role TEXT NOT NULL,
    changed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 7. Collection (ex. Rentrée scolaire, Bureau, Fêtes)
CREATE TABLE IF NOT EXISTS collections (
    idCollection INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    description TEXT,
    date_debut TEXT,
    date_fin TEXT
);

-- Liaison Produits <-> Collections (un produit peut appartenir à 0, 1 ou plusieurs collections)
CREATE TABLE IF NOT EXISTS product_collections (
    idProduct_collections INTEGER PRIMARY KEY AUTOINCREMENT,
    idProduct INTEGER NOT NULL,
    idCollection INTEGER NOT NULL
);

-- 8. Promotion (campagne promo : pourcentage ou montant fixe, sur période)
CREATE TABLE IF NOT EXISTS promotions (
    idPromotion INTEGER PRIMARY KEY AUTOINCREMENT,
    titre TEXT NOT NULL,
    description TEXT,
    type_remise TEXT NOT NULL DEFAULT 'pourcentage', -- 'pourcentage' ou 'montant'
    valeur REAL NOT NULL DEFAULT 0,               -- ex. 15 pour 15%, ou 2000 pour 2000 Ar
    date_debut TEXT,
    date_fin TEXT,
    actif INTEGER NOT NULL DEFAULT 1
);

-- Liaison Produits <-> Promotions
CREATE TABLE IF NOT EXISTS product_promotions (
    idProduct_promotions INTEGER PRIMARY KEY AUTOINCREMENT,
    idProduct INTEGER NOT NULL,
    idPromotion INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS remises (
    idRemise INTEGER PRIMARY KEY AUTOINCREMENT,
    remise REAL NOT NULL DEFAULT 0,
    dateDebut TEXT,
    dateFin TEXT
);

CREATE TABLE IF NOT EXISTS order_line_remises (
    idOrder_line_remises INTEGER PRIMARY KEY AUTOINCREMENT,
    idOrder_lines INTEGER NOT NULL,
    idRemise INTEGER NOT NULL
);

CREATE TABLE commandes (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    client   TEXT NOT NULL,
    montant  INTEGER NOT NULL,       -- en Ariary
    statut   TEXT NOT NULL DEFAULT 'en_attente',
    date_cmd TEXT NOT NULL           -- 'AAAA-MM-JJ'
);

-------mot de passe en clair anizy 3: password
INSERT INTO users (nom, email, password, role, email_verified_at) VALUES
('Admin Papeterie', 'admin@papeterie.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', datetime('now')),
('Miora Gestionnaire', 'gestionnaire@papeterie.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'gestionnaire', datetime('now')),
('Lova Employe', 'employe@papeterie.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'utilisateur', datetime('now'));


INSERT INTO categories (cat) VALUES
('Stylos & Crayonnerie'),
('Cahiers & Blocs'),
('Papier & Impression'),
('Classement & Bureau'),
('Geometrie & Dessin');

INSERT INTO products (produit, idCategory, description, prix, stock, image) VALUES
('Stylo bille bleu pointe moyenne', 1, 'Encre bleue fluide, corps transparent', 800, 120, 'assets/products/stylo_bille_bleu.jpeg'),
('Stylo bille noir pointe moyenne', 1, 'Encre noire resistante, ecriture reguliere', 800, 95, 'assets/products/stylo_bille_noir.jpeg'),
('Cahier 200 pages spirale A4', 2, 'Grands carreaux, couverture rigide', 6500, 45, 'assets/products/cahier.jpeg'),
('Ramette papier A4 80g (500 feuilles)', 3, 'Papier blanc multifonction impression et copie', 27000, 18, 'assets/products/rametteA4.jpeg'),
('Classeur a levier rigide A4', 4, 'Dos 75 mm avec porte-etiquette', 8500, 4, 'assets/products/classeur.jpeg'),
('Colle baton 21g', 4, 'Formule sans solvant, collage propre', 2800, 30, 'assets/products/colleBaton.jpeg'),
('Compas metallique avec etui', 5, 'Reglage de precision avec mine de rechange', 5500, 15, 'assets/products/compas.jpeg'),
('Surligneur jaune fluo', 1, 'Pointe biseautee 1-5 mm', 2500, 25, 'assets/products/surligneur.jpeg'),
('Gomme MAPED Duo-Gom bicolore', 1, ' Pour papier et surfaces plus résistantes', 2500, 50, 'assets/products/gomme.jpeg'),
('Agrafeuse', 4, 'Agrafeuse avec base en plastique.', 5000, 20, 'assets/products/agrafeuse.jpeg');

INSERT INTO products (produit, idCategory, description, prix, stock, image) VALUES
('Stylo bille bleu pointe fine', 1, 'Stylo à encre bleue pour une écriture précise au quotidien.', 900, 80, 'assets/products/stylo_bille_bleu.jpeg'),
('Stylo bille noir pointe fine', 1, 'Stylo à encre noire pour les notes et les documents.', 900, 75, 'assets/products/stylo_bille_noir.jpeg'),
('Cahier de notes petit format', 2, 'Cahier compact pour prendre des notes en déplacement.', 3500, 40, 'assets/products/cahier.jpeg'),
('Bloc de papier pour impression', 3, 'Papier blanc adapté à l’impression et aux travaux de bureau.', 12000, 25, 'assets/products/rametteA4.jpeg'),
('Classeur de rangement bleu', 4, 'Classeur rigide pour ranger et organiser les documents.', 9000, 16, 'assets/products/classeur.jpeg'),
('Colle bâton scolaire', 4, 'Colle propre et pratique pour les activités scolaires.', 2200, 35, 'assets/products/colleBaton.jpeg'),
('Compas de géométrie', 5, 'Compas pour tracer des cercles et réaliser des exercices de géométrie.', 6000, 14, 'assets/products/compas.jpeg'),
('Surligneur rose', 1, 'Surligneur à pointe biseautée pour mettre en évidence les textes.', 2500, 28, 'assets/products/surligneur.jpeg'),
('Gomme blanche souple', 1, 'Gomme souple pour effacer les traits de crayon sans abîmer le papier.', 1800, 45, 'assets/products/gomme.jpeg'),
('Agrafeuse de bureau compacte', 4, 'Agrafeuse compacte pour assembler les documents au bureau.', 5500, 18, 'assets/products/agrafeuse.jpeg');



INSERT INTO orders (date, idCustomer, statut) VALUES
('2026-12-02 09:15:00', 1, 'en cours'),
('2026-12-04 14:30:00', 2, 'livrée'),
('2026-12-06 11:05:00', 3, 'en attente'),
('2026-12-07 08:45:00', 4, 'annulée');

INSERT INTO order_lines (idOrder, idProduct, qte) VALUES
(1, 1, 10),
(1, 3, 8),
(1, 6, 2),
(2, 4, 2),
(2, 5, 1),
(3, 1, 2),
(3, 3, 2),
(4, 7, 1);

INSERT INTO remises (remise, dateDebut, dateFin) VALUES
(5000, '2026-12-01', '2026-12-31'),
(10, '2026-12-01', '2026-12-20'),
(2000, '2026-11-01', '2026-11-30');

INSERT INTO order_line_remises (idOrder_lines, idRemise) VALUES
(1, 1),
(4, 2),
(6, 3);

INSERT INTO commandes (client, montant, statut, date_cmd) VALUES
    ('Sariaka Rakoto', 25000, 'en_attente', '2026-12-10'),
    ('Liantsoa Randria', 48000, 'validee', '2026-12-11'),
    ('Faneva Andriamahefa', 15000, 'en_attente', '2026-12-12'),
    ('Papeterie Centrale', 120000, 'livree', '2026-12-13'),
    ('Naina Razafindrabe', 32500, 'annulee', '2026-12-14');