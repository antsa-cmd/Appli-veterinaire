-- Donnees de demonstration pour tester les rendez-vous, les clients et les animaux.
-- Les adresses example.test et les rendez-vous identifies par demo_code sont fictifs.
-- Reexecution: les 20 fiches de demonstration sont actualisees sans toucher aux autres.
PRAGMA foreign_keys = ON;
BEGIN;

CREATE TEMP TABLE demo_appointment_data (
    demo_code TEXT PRIMARY KEY,
    customer_name TEXT NOT NULL,
    phone TEXT NOT NULL,
    email TEXT NOT NULL,
    address TEXT NOT NULL,
    customer_note TEXT,
    animal_name TEXT NOT NULL,
    species TEXT NOT NULL,
    breed TEXT NOT NULL,
    sex TEXT NOT NULL,
    age_years INTEGER NOT NULL,
    animal_note TEXT NOT NULL,
    service_slot INTEGER NOT NULL,
    day_offset INTEGER NOT NULL,
    requested_time TEXT NOT NULL,
    status TEXT NOT NULL,
    decision_reason TEXT,
    is_cancelled INTEGER NOT NULL,
    service_detail TEXT NOT NULL,
    symptoms TEXT NOT NULL,
    coat_description TEXT NOT NULL,
    current_diet TEXT NOT NULL,
    message TEXT NOT NULL
);

INSERT INTO temp.demo_appointment_data VALUES
('DEMO-RDV-01', 'Rakotoarisoa Hery', '034 00 100 01', 'demo-client-01@example.test', 'Analamahitsy, Antananarivo', 'Disponible plutot le matin.', 'Simba', 'Chien', 'Labrador', 'male', 4, 'Vaccins a jour; un peu anxieux en voiture.', 0, 1, '09:00:00', 'pending', NULL, 0, 'Controle annuel et baisse d''appetit depuis deux jours.', 'Mange moins mais reste actif.', 'Poil court; brossage leger.', 'Croquettes adultes, environ 250 g par jour.', 'Merci de proposer un horaire en matinee.'),
('DEMO-RDV-02', 'Andrianina Mialy', '032 00 100 02', 'demo-client-02@example.test', 'Ambohijatovo, Antananarivo', 'Prevenir par telephone avant la visite.', 'Minou', 'Chat', 'Europeen', 'female', 2, 'Chat d''interieur; stress en transport.', 1, 2, '10:30:00', 'accepted', NULL, 0, 'Rappel du vaccin contre la rage.', 'Aucun symptome signale.', 'Poil court et dense.', 'Croquettes pour chat adulte.', 'Son carnet de sante sera apporte.'),
('DEMO-RDV-03', 'Raveloson Tiana', '033 00 100 03', 'demo-client-03@example.test', 'Ankadifotsy, Antananarivo', NULL, 'Bibi', 'Lapin', 'Lapin nain', 'male', 1, 'Vit en interieur; mange du foin quotidiennement.', 2, 3, '14:00:00', 'rejected', 'Le creneau demande est deja reserve. Merci de choisir une autre date.', 0, 'Demeler le pelage et couper les griffes; manipuler avec douceur.', 'Aucun symptome signale.', 'Poil mi-long; petit gabarit.', 'Foin a volonte et quelques granules.', 'Le lapin est sensible aux bruits forts.'),
('DEMO-RDV-04', 'Randriamahery Tojo', '034 00 100 04', 'demo-client-04@example.test', 'Ivandry, Antananarivo', 'Disponible apres 15 h.', 'Kito', 'Oiseau', 'Perruche ondulee', 'unknown', 3, 'Vit avec une autre perruche; alimentation variee.', 3, 4, '15:30:00', 'pending', NULL, 1, 'Prise de poids legere; verifier les quantites de graines.', 'Activite normale, poids en hausse.', 'Plumage propre; griffes a verifier.', 'Melange de graines et legumes frais.', 'Une pesee recente sera utile.'),
('DEMO-RDV-05', 'Razafindrakoto Fara', '032 00 100 05', 'demo-client-05@example.test', 'Ankorondrano, Antananarivo', NULL, 'Rocky', 'Chien', 'Berger allemand', 'male', 2, 'Chien actif; sort deux fois par jour.', 0, 5, '08:30:00', 'accepted', NULL, 0, 'Toux seche apparue hier soir.', 'Toux legere; appetit conserve.', 'Poil dense; brossage regulier.', 'Croquettes pour chien actif.', 'Aucun traitement en cours.'),
('DEMO-RDV-06', 'Rakotomalala Hanitra', '033 00 100 06', 'demo-client-06@example.test', 'Isoraka, Antananarivo', 'Prefere les rendez-vous en fin de matinee.', 'Mia', 'Chat', 'Siamois', 'female', 5, 'Chat d''interieur; carnet de vaccination disponible.', 1, 6, '11:00:00', 'rejected', 'Le veterinaire est deja engage a cet horaire. Veuillez proposer un autre creneau.', 0, 'Rappel du vaccin annuel pour chat.', 'Aucun symptome signale.', 'Poil court; entretien simple.', 'Croquettes pour chat adulte sterilise.', 'Merci de noter le rappel dans le carnet.'),
('DEMO-RDV-07', 'Andriamihaja Lova', '034 00 100 07', 'demo-client-07@example.test', 'Mahamasina, Antananarivo', NULL, 'Toby', 'Chien', 'Bouledogue francais', 'male', 6, 'Peau sensible; eviter les produits parfumes.', 2, 7, '13:30:00', 'pending', NULL, 0, 'Bain doux et soin des plis, sans parfum.', 'Peau sensible mais sans irritation actuelle.', 'Poil court; petit gabarit.', 'Croquettes pour chien adulte.', 'Utiliser un shampoing hypoallergenique.'),
('DEMO-RDV-08', 'Rasolofonirina Aina', '032 00 100 08', 'demo-client-08@example.test', 'Tsiadana, Antananarivo', 'Contacter par SMS si le rendez-vous change.', 'Lila', 'Chat', 'Maine coon', 'female', 1, 'Chaton; transition recente vers la nourriture adulte.', 3, 8, '09:30:00', 'accepted', NULL, 0, 'Verifier les portions depuis le changement d''alimentation.', 'Digestion parfois sensible.', 'Poil long; brossage a prevoir.', 'Croquettes pour chaton, transition vers adulte.', 'La transition alimentaire est en cours.'),
('DEMO-RDV-09', 'Rasoanaivo Toky', '033 00 100 09', 'demo-client-09@example.test', 'Anjanahary, Antananarivo', NULL, 'Koko', 'Oiseau', 'Gris du Gabon', 'unknown', 7, 'Vit en voliere interieure; alimentation controlee.', 0, 9, '10:00:00', 'pending', NULL, 0, 'Controle de routine et verification du plumage.', 'Quelques plumes abimees; comportement habituel.', 'Plumage a examiner; griffes a verifier.', 'Granules adaptes et fruits en petite quantite.', 'Le comportement reste normal a la maison.'),
('DEMO-RDV-10', 'Rakotozafy Miora', '034 00 100 10', 'demo-client-10@example.test', 'Ambohibao, Antananarivo', NULL, 'Nono', 'Rongeur', 'Hamster syrien', 'male', 2, 'Vit seul dans une cage avec roue et litiere adaptee.', 1, 10, '14:30:00', 'accepted', NULL, 0, 'Vaccination et examen general du hamster.', 'Aucun symptome signale.', 'Pelage court; griffes a examiner.', 'Melange pour hamster et legumes en petite quantite.', 'Apporter si possible son poids recent.'),
('DEMO-RDV-11', 'Randriatsiferana Voahirana', '032 00 100 11', 'demo-client-11@example.test', 'Antanimena, Antananarivo', 'Disponible le mercredi.', 'Charly', 'Chat', 'Persan', 'female', 8, 'Pelage long; yeux a nettoyer regulierement.', 2, 11, '08:45:00', 'pending', NULL, 0, 'Demelage du pelage et nettoyage doux autour des yeux.', 'Larmoiement leger habituel.', 'Poil long; gabarit moyen.', 'Croquettes pour chat senior.', 'Merci de prendre en compte son age.'),
('DEMO-RDV-12', 'Razafimahatratra Nantenaina', '033 00 100 12', 'demo-client-12@example.test', 'Ambohitrarahaba, Antananarivo', NULL, 'Max', 'Chien', 'Beagle', 'male', 9, 'Chien senior; activite reduite depuis quelques mois.', 3, 12, '16:00:00', 'rejected', 'La consultation nutritionnelle ne peut pas etre assuree a l''heure demandee. Merci de choisir un autre horaire.', 0, 'Adapter les portions a son activite reduite et a son age.', 'Prend du poids depuis que les promenades sont plus courtes.', 'Poil court; entretien courant.', 'Croquettes senior, portion estimee a 220 g par jour.', 'Une pesée recente aidera a ajuster la ration.'),
('DEMO-RDV-13', 'Rasoamanana Kanto', '034 00 100 13', 'demo-client-13@example.test', 'Ampefiloha, Antananarivo', NULL, 'Flocon', 'Lapin', 'Lapin nain', 'male', 3, 'Vit en interieur; alimentation riche en foin.', 0, 13, '09:15:00', 'pending', NULL, 0, 'Controle des dents et de l''etat general.', 'Mange normalement; dents a surveiller.', 'Poil court; griffes a verifier.', 'Foin a volonte et granules en petite quantite.', 'Le dernier controle remonte a plus d''un an.'),
('DEMO-RDV-14', 'Andrianjafy Mamy', '032 00 100 14', 'demo-client-14@example.test', 'Ambohipo, Antananarivo', NULL, 'Tina', 'Chat', 'Europeen', 'female', 4, 'Chatte d''interieur; carnet de sante a jour.', 1, 14, '11:45:00', 'accepted', NULL, 0, 'Rappel du vaccin annuel et controle du carnet.', 'Aucun symptome signale.', 'Poil court; brossage occasionnel.', 'Croquettes pour chat adulte sterilise.', 'Le carnet de sante sera apporte.'),
('DEMO-RDV-15', 'Ralaivao Tahina', '033 00 100 15', 'demo-client-15@example.test', 'Behoririka, Antananarivo', 'A appeler en cas de retard.', 'Kiwi', 'Oiseau', 'Canari', 'unknown', 1, 'Vit en cage spacieuse; sorties surveillees.', 2, 15, '13:00:00', 'rejected', 'La clinique ne peut pas assurer le toilettage a l''heure demandee. Merci de choisir un autre creneau.', 0, 'Verifier les griffes et le bec; manipulation calme.', 'Aucun symptome signale.', 'Plumage propre; griffes a controler.', 'Melange pour canari et verdure occasionnelle.', 'Le canari est peu habitue aux manipulations.'),
('DEMO-RDV-16', 'Randrianarisoa Voara', '034 00 100 16', 'demo-client-16@example.test', 'Ambatonakanga, Antananarivo', NULL, 'Roxy', 'Chien', 'Teckel', 'female', 10, 'Chienne senior; surveiller son poids et son dos.', 3, 16, '15:00:00', 'pending', NULL, 1, 'Ajuster l''alimentation pour limiter la prise de poids.', 'Mobilite correcte; poids en legere hausse.', 'Poil court; gabarit petit.', 'Croquettes senior, ration partagee en deux repas.', 'Les friandises sont deja limitees.'),
('DEMO-RDV-17', 'Ramanantsoa Hery', '032 00 100 17', 'demo-client-17@example.test', 'Ambohimangakely, Antananarivo', NULL, 'Momo', 'Chat', 'Europeen', 'male', 11, 'Chat senior; boit davantage depuis peu.', 0, 17, '10:15:00', 'pending', NULL, 1, 'Soif plus frequente depuis une semaine.', 'Boit davantage; appetit conserve.', 'Poil court; entretien simple.', 'Croquettes pour chat senior.', 'Un examen clinique est souhaite rapidement.'),
('DEMO-RDV-18', 'Razafindrabe Mialy', '033 00 100 18', 'demo-client-18@example.test', 'Talatamaty, Antananarivo', NULL, 'Pacha', 'Chien', 'Golden retriever', 'male', 5, 'Chien familial; carnet de vaccination disponible.', 1, 18, '08:00:00', 'rejected', 'Le creneau de vaccination est complet. Merci de choisir une autre date.', 0, 'Rappel du vaccin annuel du chien.', 'Aucun symptome signale.', 'Poil long; brossage regulier.', 'Croquettes pour chien adulte de grande taille.', 'Le carnet sera apporte au rendez-vous.'),
('DEMO-RDV-19', 'Ramiaramanana Tovo', '034 00 100 19', 'demo-client-19@example.test', 'Alasora, Antananarivo', NULL, 'Caramel', 'Lapin', 'Lapin belier', 'female', 2, 'Lapine d''interieur; pelage dense autour des oreilles.', 2, 19, '14:15:00', 'pending', NULL, 1, 'Brossage soigneux et controle des griffes.', 'Aucun symptome signale.', 'Poil dense; oreilles a verifier.', 'Foin a volonte et granules adaptes.', 'La manipulation doit rester calme.'),
('DEMO-RDV-20', 'Rakotondrazaka Fanja', '032 00 100 20', 'demo-client-20@example.test', 'Andoharanofotsy, Antananarivo', 'Disponible en debut d''apres-midi.', 'Tia', 'Reptile', 'Tortue terrestre', 'unknown', 6, 'Vit dans un enclos adapte avec une zone chauffee.', 3, 20, '13:45:00', 'pending', NULL, 1, 'Verifier les apports en calcium et la croissance.', 'Activite saisonniere; alimentation stable.', 'Carapace propre; griffes a controler.', 'Verdure variee et apport de calcium.', 'Les conditions de temperature seront precisees.');

CREATE TEMP TABLE demo_service_map (
    service_slot INTEGER PRIMARY KEY,
    service_id INTEGER NOT NULL
);

INSERT INTO temp.demo_service_map (service_slot, service_id)
SELECT
    (ROW_NUMBER() OVER (ORDER BY p.id) - 1) %
        (SELECT COUNT(*) FROM products WHERE item_type = 'service'),
    p.id
FROM products p
WHERE p.item_type = 'service'
  AND (SELECT COUNT(*) FROM products WHERE item_type = 'service') > 0;

INSERT INTO customers (full_name, phone, email, address, notes)
SELECT data.customer_name, data.phone, data.email, data.address, data.customer_note
FROM temp.demo_appointment_data data
WHERE NOT EXISTS (
    SELECT 1 FROM customers existing WHERE existing.email = data.email
);

UPDATE customers AS existing
SET full_name = data.customer_name,
    phone = data.phone,
    address = data.address,
    notes = data.customer_note
FROM temp.demo_appointment_data data
WHERE existing.email = data.email;

UPDATE animals AS existing
SET customer_id = customer.id,
    name = data.animal_name,
    species = data.species,
    breed = data.breed,
    sex = data.sex,
    birth_date = date('now', '-' || data.age_years || ' years'),
    notes = data.animal_note
FROM appointment_animals animal_link
JOIN appointments appointment ON appointment.id = animal_link.appointment_id
JOIN temp.demo_appointment_data data
    ON instr(appointment.request_details, data.demo_code) > 0
JOIN customers customer ON customer.email = data.email
WHERE existing.id = animal_link.animal_id
  AND appointment.customer_id = customer.id;

INSERT INTO animals (customer_id, name, species, breed, sex, birth_date, notes)
SELECT customer.id,
       data.animal_name,
       data.species,
       data.breed,
       data.sex,
       date('now', '-' || data.age_years || ' years'),
       data.animal_note
FROM temp.demo_appointment_data data
JOIN customers customer ON customer.email = data.email
WHERE NOT EXISTS (
    SELECT 1
    FROM animals existing
    WHERE existing.customer_id = customer.id
      AND existing.name = data.animal_name
      AND existing.species = data.species
);

CREATE TEMP TABLE demo_prepared_appointments (
    demo_code TEXT PRIMARY KEY,
    customer_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    animal_name TEXT NOT NULL,
    animal_species TEXT NOT NULL,
    requested_at TEXT NOT NULL,
    request_details TEXT NOT NULL,
    status TEXT NOT NULL,
    decision_reason TEXT,
    is_cancelled INTEGER NOT NULL
);

INSERT INTO temp.demo_prepared_appointments
SELECT data.demo_code,
       customer.id,
       service_map.service_id,
       data.animal_name,
       data.species,
       date('now', '+' || data.day_offset || ' days') || ' ' || data.requested_time,
       CASE
           WHEN lower(product.name) LIKE '%vaccin%' THEN
               '{"fields":{"vaccine_requested":"' || data.service_detail ||
               '","last_vaccination_date":"' || date('now', '-1 year') ||
               '"},"message":"' || data.message || '","demo_code":"' || data.demo_code || '"}'
           WHEN lower(product.name) LIKE '%toilettage%' OR lower(product.name) LIKE '%hygiene%' THEN
               '{"fields":{"coat_size":"' || data.coat_description ||
               '","special_needs":"' || data.service_detail ||
               '"},"message":"' || data.message || '","demo_code":"' || data.demo_code || '"}'
           WHEN lower(product.name) LIKE '%nutrition%' OR lower(product.name) LIKE '%aliment%' THEN
               '{"fields":{"current_diet":"' || data.current_diet ||
               '","nutrition_concern":"' || data.service_detail ||
               '"},"message":"' || data.message || '","demo_code":"' || data.demo_code || '"}'
           ELSE
               '{"fields":{"reason":"' || data.service_detail ||
               '","symptoms":"' || data.symptoms ||
               '"},"message":"' || data.message || '","demo_code":"' || data.demo_code || '"}'
       END,
       data.status,
       data.decision_reason,
       data.is_cancelled
FROM temp.demo_appointment_data data
JOIN customers customer ON customer.email = data.email
JOIN temp.demo_service_map service_map
    ON service_map.service_slot = data.service_slot %
        (SELECT COUNT(*) FROM products WHERE item_type = 'service')
JOIN products product ON product.id = service_map.service_id;

INSERT INTO appointments (
    customer_id,
    service_id,
    animal_name,
    animal_species,
    requested_at,
    request_details,
    status,
    decision_reason
)
SELECT prepared.customer_id,
       prepared.service_id,
       prepared.animal_name,
       prepared.animal_species,
       prepared.requested_at,
       prepared.request_details,
       prepared.status,
       prepared.decision_reason
FROM temp.demo_prepared_appointments prepared
WHERE NOT EXISTS (
    SELECT 1
    FROM appointments existing
    WHERE instr(existing.request_details, prepared.demo_code) > 0
);

UPDATE appointments AS existing
SET customer_id = prepared.customer_id,
    service_id = prepared.service_id,
    animal_name = prepared.animal_name,
    animal_species = prepared.animal_species,
    requested_at = prepared.requested_at,
    request_details = prepared.request_details,
    status = prepared.status,
    decision_reason = prepared.decision_reason
FROM temp.demo_prepared_appointments prepared
WHERE instr(existing.request_details, prepared.demo_code) > 0;

INSERT INTO appointment_animals (appointment_id, animal_id)
SELECT appointment.id, animal.id
FROM temp.demo_prepared_appointments prepared
JOIN appointments appointment
    ON appointment.customer_id = prepared.customer_id
   AND instr(appointment.request_details, prepared.demo_code) > 0
JOIN animals animal
    ON animal.customer_id = prepared.customer_id
   AND animal.name = prepared.animal_name
   AND animal.species = prepared.animal_species
WHERE NOT EXISTS (
    SELECT 1
    FROM appointment_animals existing
    WHERE existing.appointment_id = appointment.id
      AND existing.animal_id = animal.id
);

DELETE FROM appointment_cancellations
WHERE appointment_id IN (
    SELECT appointment.id
    FROM appointments appointment
    JOIN temp.demo_prepared_appointments prepared
        ON instr(appointment.request_details, prepared.demo_code) > 0
    WHERE prepared.is_cancelled = 0
);

INSERT INTO appointment_cancellations (appointment_id, user_id, cancelled_at)
SELECT appointment.id, NULL, datetime('now')
FROM appointments appointment
JOIN temp.demo_prepared_appointments prepared
    ON instr(appointment.request_details, prepared.demo_code) > 0
WHERE prepared.is_cancelled = 1
  AND NOT EXISTS (
      SELECT 1
      FROM appointment_cancellations existing
      WHERE existing.appointment_id = appointment.id
  );

DROP TABLE temp.demo_prepared_appointments;
DROP TABLE temp.demo_service_map;
DROP TABLE temp.demo_appointment_data;
COMMIT;
