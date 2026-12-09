CREATE TABLE IF NOT EXISTS service_options (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    option_type VARCHAR(20) NOT NULL,
    name VARCHAR(191) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_service_option (option_type, name),
    CONSTRAINT chk_service_options_type CHECK (option_type IN ('vaccine', 'coat')),
    CONSTRAINT chk_service_options_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO service_options (option_type, name, sort_order)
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
