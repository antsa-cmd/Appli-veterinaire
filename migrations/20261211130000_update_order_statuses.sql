-- Migration pour mettre à jour les statuts de commande
-- Anciens statuts: pending, confirmed, completed, cancelled
-- Nouveaux statuts: draft, validated, delivered, cancelled

-- Mise à jour de la contrainte CHECK pour les nouveaux statuts
-- SQLite ne supporte pas directement ALTER COLUMN avec CHECK, donc on recrée la table

-- Créer la nouvelle table avec les nouveaux statuts
CREATE TABLE orders_new (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id     INTEGER NOT NULL,
    animal_id       INTEGER,
    created_by      INTEGER NOT NULL,
    order_number    TEXT NOT NULL UNIQUE,
    order_date      TEXT NOT NULL DEFAULT (date('now')),
    status          TEXT NOT NULL DEFAULT 'draft'
                    CHECK (status IN ('draft', 'validated', 'delivered', 'cancelled')),
    payment_status  TEXT NOT NULL DEFAULT 'unpaid'
                    CHECK (payment_status IN ('unpaid', 'partial', 'paid')),
    total_amount    REAL NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
    notes           TEXT,
    created_at      TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at      TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (customer_id) REFERENCES customers(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (animal_id) REFERENCES animals(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

-- Copier les données avec conversion des statuts
INSERT INTO orders_new (id, customer_id, animal_id, created_by, order_number, order_date, status, payment_status, total_amount, notes, created_at, updated_at)
SELECT 
    id, 
    customer_id, 
    animal_id, 
    created_by, 
    order_number, 
    order_date,
    CASE 
        WHEN status = 'pending' THEN 'draft'
        WHEN status = 'confirmed' THEN 'validated'
        WHEN status = 'completed' THEN 'delivered'
        WHEN status = 'cancelled' THEN 'cancelled'
        ELSE 'draft'
    END AS status,
    payment_status,
    total_amount,
    notes,
    created_at,
    updated_at
FROM orders;

-- Supprimer l'ancienne table
DROP TABLE orders;

-- Renommer la nouvelle table
ALTER TABLE orders_new RENAME TO orders;

-- Recréer les index
CREATE INDEX idx_orders_customer ON orders(customer_id);
CREATE INDEX idx_orders_date ON orders(order_date);
CREATE INDEX idx_orders_status ON orders(status);
