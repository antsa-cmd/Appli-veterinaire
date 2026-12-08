CREATE TABLE IF NOT EXISTS appointment_animals (
    appointment_id INTEGER PRIMARY KEY,
    animal_id INTEGER NOT NULL,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (animal_id) REFERENCES animals(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_appointment_animals_animal
    ON appointment_animals(animal_id);
