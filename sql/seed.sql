-- Pechpunt – test-data
-- Test-accounts voor de leerkracht:
--   admin@admin.com / Admin
--   user@user.com   / User
-- Extra: pechverhelper@pechpunt.be / Pechverhelper

USE pechpunt;

INSERT INTO users (id, email, password, role, firstname, lastname, phone, city, is_available) VALUES
(1, 'admin@admin.com',           '$2y$10$GF/csmrE5Lo1P9MDGjqc7uIqBQuyee1h75Hv/VJcZW6LNsnH6vAgy', 'admin',         'Sofie', 'Verhaeghe', '+32 9 123 45 67',  'Gent', 0),
(2, 'user@user.com',             '$2y$10$jkvaI01ZTFYim9ceJ9KMNObZUyv7faqamdkvBLgdP6nX8WzCZrfDG', 'klant',         'Lana',  'Dequevy',   '+32 470 12 34 56', 'Gent', 0),
(3, 'pechverhelper@pechpunt.be', '$2y$10$jeNFX/4C/WAIWnGDWz9SGuEIBVVYaV0P9Ex9ZioarEV6YS62jjH6q', 'pechverhelper', 'Jonas', 'De Smet',   '+32 478 11 22 33', 'Gent', 1);

-- Klant user@user.com heeft een actief jaarabonnement
INSERT INTO subscriptions (user_id, start_date, end_date, status, price_excl) VALUES
(2, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'actief', 200.00);

INSERT INTO vehicles (user_id, plate, brand, model, year, fuel) VALUES
(2, '1-ABC-123', 'Volkswagen', 'Golf', 2019, 'benzine');

INSERT INTO tow_trucks (user_id, plate, brand, model, max_load_kg, type) VALUES
(3, '1-TOW-123', 'Iveco', 'Daily', 3500, 'dieplader');

INSERT INTO invoices (user_id, type, amount_excl, vat, status, invoice_date, due_date) VALUES
(2, 'abonnement', 200.00, 42.00, 'betaald', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY));
