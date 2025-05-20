-- USERS
INSERT INTO users (name, username, email, password_hash, role, created_at) VALUES
('Ana Silva', 'ana', 'ana@music.pt', 'hash123', 'musician', CURRENT_TIMESTAMP),
('Bruno Costa', 'bruno', 'bruno@eventos.com', 'hash234', 'client', CURRENT_TIMESTAMP),
('Carla Mendes', 'carla', 'carla@jazzin.pt', 'hash345', 'musician', CURRENT_TIMESTAMP),
('Daniel Rocha', 'daniel', 'daniel@clientmail.com', 'hash456', 'client', CURRENT_TIMESTAMP),
('Elisa Martins', 'elisa', 'elisa@violin.pt', 'hash567', 'musician', CURRENT_TIMESTAMP),
('Filipe Gomes', 'filipe', 'filipe@clientmail.com', 'hash678', 'client', CURRENT_TIMESTAMP),
('Gabriela Lopes', 'gabriela', 'gabriela@popmusic.pt', 'hash789', 'musician', CURRENT_TIMESTAMP),
('Helena Ferreira', 'helena', 'admin@musicbooker.com', 'adminhash', 'admin', CURRENT_TIMESTAMP);

-- MUSICIAN PROFILES
INSERT INTO musician_profiles (user_id, bio, location, profile_picture, genres, instruments) VALUES
(1, 'Cantora e compositora com experiência em eventos privados e casamentos.', 'Lisboa', NULL, '["Pop", "R&B", "Acústico"]', '["Voz", "Guitarra"]'),
(3, 'Saxofonista profissional, especializado em jazz e bossa nova.', 'Porto', NULL, '["Jazz", "Bossa Nova"]', '["Saxofone"]'),
(5, 'Violinista clássica, disponível para eventos formais, casamentos e gravações.', 'Coimbra', NULL, '["Clássica", "Instrumental"]', '["Violino"]'),
(7, 'Artista pop com banda completa, repertório moderno e energético.', 'Braga', NULL, '["Pop", "Rock"]', '["Voz", "Teclado"]');

-- SERVICES
INSERT INTO services (title, description, genre_id, min_duration_minutes, max_duration_minutes, price_per_hour, available, created_at) VALUES
('Concerto acústico íntimo', 'Música pop e acústica para pequenos eventos.', 1, 30, 60, 100.00, TRUE, CURRENT_TIMESTAMP),
('Set romântico para casamentos', 'Músicas suaves para cerimónias e receções.', 1, 60, 90, 120.00, TRUE, CURRENT_TIMESTAMP),
('Saxofone ao vivo - Jazz clássico', 'Performance relaxante e envolvente para eventos elegantes.', 3, 60, 90, 150.00, TRUE, CURRENT_TIMESTAMP),
('Recital de violino solo', 'Repertório clássico para ocasiões especiais.', 4, 45, 60, 100.00, TRUE, CURRENT_TIMESTAMP),
('Concerto pop/rock animado', 'Show ao vivo com banda completa, ideal para festas.', 1, 60, 120, 200.00, TRUE, CURRENT_TIMESTAMP),
('Set de covers pop', 'Covers populares, ideal para aniversários e bares.', 1, 45, 60, 120.00, TRUE, CURRENT_TIMESTAMP),
('Dueto acústico romântico', 'Concerto acústico com voz e violino.', 9, 30, 60, 130.00, TRUE, CURRENT_TIMESTAMP);

-- SERVICE-MUSICIAN RELATION
INSERT INTO service_musicians (service_id, musician_id) VALUES
(1, 1),
(2, 1),
(3, 3),
(4, 5),
(5, 7),
(6, 7),
(7, 1),
(7, 5);

-- BOOKINGS
INSERT INTO bookings (service_id, client_id, event_date, location, status, created_at) VALUES
(1, 2, '2025-05-10 18:00:00', 'Lisboa - Casa privada', 'accepted', CURRENT_TIMESTAMP),
(3, 4, '2025-06-15 20:00:00', 'Porto - Restaurante Jazz Club', 'pending', CURRENT_TIMESTAMP),
(5, 6, '2025-07-01 22:00:00', 'Braga - Evento corporativo', 'accepted', CURRENT_TIMESTAMP),
(2, 4, '2025-06-21 15:00:00', 'Cascais - Quinta para casamentos', 'completed', CURRENT_TIMESTAMP),
(4, 2, '2025-08-10 17:00:00', 'Coimbra - Palácio da Música', 'cancelled', CURRENT_TIMESTAMP),
(7, 6, '2025-08-20 19:00:00', 'Sintra - Pousada Real', 'pending', CURRENT_TIMESTAMP);

-- REVIEWS
INSERT INTO reviews (service_id, client_id, rating, comment, created_at) VALUES
(1, 2, 5, 'Ana foi fantástica! Pontual, simpática e com uma voz incrível.', CURRENT_TIMESTAMP),
(2, 4, 5, 'Emocionante e perfeito para o nosso casamento.', CURRENT_TIMESTAMP),
(3, 4, 3, 'Boa performance, mas começou com atraso.', CURRENT_TIMESTAMP),
(4, 2, 5, 'Elisa é uma violinista excepcional! Todos adoraram.', CURRENT_TIMESTAMP),
(5, 6, 4, 'A banda animou a festa, ótimo repertório!', CURRENT_TIMESTAMP),
(6, 2, 4, 'Ótimo set de covers, mas poderia ter mais variedade.', CURRENT_TIMESTAMP);

-- GENRES
INSERT INTO genres (name) VALUES 
('Pop'), 
('Rock'), 
('Jazz'), 
('Classical'), 
('Hip-Hop'), 
('Electronic'), 
('Country'), 
('Blues'), 
('Reggae'), 
('Folk'), 
('R&B'), 
('Soul'), 
('Metal'), 
('Punk'), 
('Indie'), 
('Latin'), 
('Gospel'), 
('Opera'), 
('Instrumental'),
('Acoustic'), 
('Funk'), 
('Disco'), 
('House'), 
('Techno');