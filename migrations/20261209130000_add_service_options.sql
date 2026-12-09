CREATE TABLE IF NOT EXISTS service_options (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    option_type TEXT NOT NULL CHECK (option_type IN ('vaccine', 'coat')),
    name TEXT NOT NULL,
    sort_order INTEGER NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    UNIQUE (option_type, name)
);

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
