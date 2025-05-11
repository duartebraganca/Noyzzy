-- USERS: Musicians, clients and admins
INSERT INTO users (id, name, email, password_hash, role, created_at) VALUES
(1, 'Ana Silva', 'ana@music.pt', 'hash123', 'musician', CURRENT_TIMESTAMP),
(2, 'Bruno Costa', 'bruno@eventos.com', 'hash234', 'client', CURRENT_TIMESTAMP),
(3, 'Carla Mendes', 'carla@jazzin.pt', 'hash345', 'musician', CURRENT_TIMESTAMP),
(4, 'Daniel Rocha', 'daniel@clientmail.com', 'hash456', 'client', CURRENT_TIMESTAMP),
(5, 'Elisa Martins', 'elisa@violin.pt', 'hash567', 'musician', CURRENT_TIMESTAMP),
(6, 'Filipe Gomes', 'filipe@clientmail.com', 'hash678', 'client', CURRENT_TIMESTAMP),
(7, 'Gabriela Lopes', 'gabriela@popmusic.pt', 'hash789', 'musician', CURRENT_TIMESTAMP),
(8, 'Helena Ferreira', 'admin@musicbooker.com', 'adminhash', 'admin', CURRENT_TIMESTAMP);

-- MUSICIAN PROFILES
INSERT INTO musician_profiles (user_id, bio, location, profile_picture, genres, instruments) VALUES
(1, 'Cantora e compositora com experiência em eventos privados e casamentos.', 'Lisboa', NULL, '["Pop", "R&B", "Acústico"]', '["Voz", "Guitarra"]'),
(3, 'Saxofonista profissional, especializado em jazz e bossa nova.', 'Porto', NULL, '["Jazz", "Bossa Nova"]', '["Saxofone"]'),
(5, 'Violinista clássica, disponível para eventos formais, casamentos e gravações.', 'Coimbra', NULL, '["Clássica", "Instrumental"]', '["Violino"]'),
(7, 'Artista pop com banda completa, repertório moderno e energético.', 'Braga', NULL, '["Pop", "Rock"]', '["Voz", "Teclado"]');

-- SERVICES
INSERT INTO services (id, musician_id, title, description, genre, duration_minutes, price, available, created_at) VALUES
(1, 1, 'Concerto acústico íntimo', '30 minutos de música pop e acústica para pequenos eventos.', 'Pop', 30, 50.00, TRUE, CURRENT_TIMESTAMP),
(2, 1, 'Set romântico para casamentos', 'Músicas suaves para cerimónias e receções.', 'R&B', 60, 120.00, TRUE, CURRENT_TIMESTAMP),
(3, 3, 'Saxofone ao vivo - Jazz clássico', 'Performance relaxante e envolvente para eventos elegantes.', 'Jazz', 90, 150.00, TRUE, CURRENT_TIMESTAMP),
(4, 5, 'Recital de violino solo', 'Repertório clássico para ocasiões especiais.', 'Clássica', 60, 100.00, TRUE, CURRENT_TIMESTAMP),
(5, 7, 'Concerto pop/rock animado', 'Show ao vivo com banda completa, ideal para festas.', 'Pop', 60, 200.00, TRUE, CURRENT_TIMESTAMP),
(6, 7, 'Set de covers pop', 'Covers populares, ideal para aniversários e bares.', 'Pop', 45, 120.00, TRUE, CURRENT_TIMESTAMP);

-- BOOKINGS
INSERT INTO bookings (id, service_id, client_id, event_date, location, status, created_at) VALUES
(1, 1, 2, '2025-05-10 18:00:00', 'Lisboa - Casa privada', 'accepted', CURRENT_TIMESTAMP),
(2, 3, 4, '2025-06-15 20:00:00', 'Porto - Restaurante Jazz Club', 'pending', CURRENT_TIMESTAMP),
(3, 5, 6, '2025-07-01 22:00:00', 'Braga - Evento corporativo', 'accepted', CURRENT_TIMESTAMP),
(4, 2, 4, '2025-06-21 15:00:00', 'Cascais - Quinta para casamentos', 'completed', CURRENT_TIMESTAMP),
(5, 4, 2, '2025-08-10 17:00:00', 'Coimbra - Palácio da Música', 'cancelled', CURRENT_TIMESTAMP);

-- REVIEWS
INSERT INTO reviews (id, service_id, client_id, rating, comment, created_at) VALUES
(1, 1, 2, 5, 'Ana foi fantástica! Pontual, simpática e com uma voz incrível.', CURRENT_TIMESTAMP),
(2, 5, 6, 4, 'A banda animou a festa, ótimo repertório!', CURRENT_TIMESTAMP),
(3, 2, 4, 5, 'Emocionante e perfeito para o nosso casamento.', CURRENT_TIMESTAMP),
(4, 3, 4, 3, 'Boa performance, mas começou com atraso.', CURRENT_TIMESTAMP),
(5, 4, 2, 5, 'Elisa é uma violinista excepcional! Todos adoraram.', CURRENT_TIMESTAMP),
(6, 6, 2, 4, 'Ótimo set de covers, mas poderia ter mais variedade.', CURRENT_TIMESTAMP);