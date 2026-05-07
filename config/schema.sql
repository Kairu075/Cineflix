-- =============================================
-- CINEFLIX DATABASE SCHEMA + SEED DATA v2
-- =============================================

CREATE DATABASE IF NOT EXISTS cineflix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cineflix;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reviews, payments, orders, food_items, booking_seats, bookings, seats, schedules, movies, rooms, branches, users;
SET FOREIGN_KEY_CHECKS = 1;

-- Users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('user','admin') DEFAULT 'user',
    loyalty_points INT DEFAULT 0,
    avatar VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Branches
CREATE TABLE branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    location VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(150),
    image VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Rooms
CREATE TABLE rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    branch_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    type ENUM('Regular','3D','VIP','IMAX','4DX') DEFAULT 'Regular',
    total_rows INT NOT NULL DEFAULT 10,
    seats_per_row INT NOT NULL DEFAULT 12,
    base_price DECIMAL(10,2) NOT NULL DEFAULT 250.00,
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE
);

-- Movies
CREATE TABLE movies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    genre VARCHAR(100),
    duration INT NOT NULL COMMENT 'minutes',
    rating ENUM('G','PG','PG-13','R','NC-17') DEFAULT 'PG-13',
    director VARCHAR(150),
    cast_list TEXT,
    poster VARCHAR(255),
    trailer_url VARCHAR(500),
    release_date DATE,
    is_active TINYINT(1) DEFAULT 1,
    discount_percent DECIMAL(5,2) DEFAULT 0.00,
    is_classic TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Schedules
CREATE TABLE schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    movie_id INT NOT NULL,
    room_id INT NOT NULL,
    show_date DATE NOT NULL,
    show_time TIME NOT NULL,
    price_override DECIMAL(10,2) NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- Seats (10 rows x 12 cols = 120 seats per room by default)
CREATE TABLE seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    row_label CHAR(1) NOT NULL,
    seat_number INT NOT NULL,
    seat_type ENUM('regular','vip') DEFAULT 'regular',
    is_active TINYINT(1) DEFAULT 1,
    UNIQUE KEY unique_seat (room_id, row_label, seat_number),
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- Bookings
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    schedule_id INT NOT NULL,
    booking_code VARCHAR(20) UNIQUE NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending','confirmed','cancelled','used') DEFAULT 'confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (schedule_id) REFERENCES schedules(id)
);

-- Booking Seats (one booking -> many seats)
CREATE TABLE booking_seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    seat_id INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (seat_id) REFERENCES seats(id)
);

-- Food Items
CREATE TABLE food_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    category ENUM('snack','drink','combo','meal') DEFAULT 'snack',
    image VARCHAR(255),
    is_available TINYINT(1) DEFAULT 1
);

-- Orders
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    food_item_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (food_item_id) REFERENCES food_items(id)
);

-- Payments
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash','gcash','maya','credit_card','debit_card') NOT NULL,
    payment_status ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
    transaction_reference VARCHAR(100),
    payment_date TIMESTAMP NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

-- Reviews
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    movie_id INT NOT NULL,
    booking_id INT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_review (user_id, movie_id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (movie_id) REFERENCES movies(id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL
);

-- =============================================
-- SEED DATA
-- =============================================

-- Admin (password: admin123)
INSERT INTO users (name, email, password, role) VALUES
('Cineflix Admin', 'admin@cineflix.ph', '$2y$10$cMn26ZHohYhqdM0ZSvB9nOmRISzIF2.fXb1kiEbgMX5eq89IQIo5a', 'admin');

-- Demo user (password: user123)
INSERT INTO users (name, email, password, phone, loyalty_points) VALUES
('Juan dela Cruz', 'juan@email.com', '$2y$10$C0A8pEI4.XMAtKjAA3Is2.S.fjrZ.fAfKikcTUgGkdszOdt1tEX7a', '09171234567', 150);

-- Branches (6 total)
INSERT INTO branches (name, location, city, address, phone, email) VALUES
('Cineflix SM Megamall',   'Ortigas Center',        'Mandaluyong', 'Level 4, SM Megamall, EDSA cor. Julia Vargas Ave', '02-8888-0001', 'megamall@cineflix.ph'),
('Cineflix BGC',           'Bonifacio Global City', 'Taguig',      '3F Bonifacio High Street, BGC',                    '02-8888-0002', 'bgc@cineflix.ph'),
('Cineflix Trinoma',       'North Triangle',        'Quezon City', 'Level 3, TriNoma Mall, EDSA cor. North Ave',        '02-8888-0003', 'trinoma@cineflix.ph'),
('Cineflix Eastwood',      'Libis',                 'Quezon City', 'Eastwood City Walk, Libis, Quezon City',            '02-8888-0004', 'eastwood@cineflix.ph'),
('Cineflix Marikina',      'Marikina Heights',      'Marikina',    'LRT 2 Marikina Station Mall, Marcos Highway',       '02-8888-0005', 'marikina@cineflix.ph'),
('Cineflix Manila Bay',    'Roxas Boulevard',       'Manila',      'SM Mall of Asia, Entertainment Mall, Pasay',        '02-8888-0006', 'manila@cineflix.ph');

-- Rooms: 10 rows x 12 seats = 120 seats each (Regular), 10x10=100 (3D/VIP)
-- Branch 1 - Megamall
INSERT INTO rooms (branch_id, name, type, total_rows, seats_per_row, base_price) VALUES
(1, 'Cinema 1',        'Regular', 10, 12, 250.00),
(1, 'Cinema 2 - 3D',   '3D',      10, 10, 380.00),
(1, 'VIP Lounge',      'VIP',      8,  8, 650.00),
(1, 'IMAX Hall',       'IMAX',    12, 14, 500.00);

-- Branch 2 - BGC
INSERT INTO rooms (branch_id, name, type, total_rows, seats_per_row, base_price) VALUES
(2, 'Hall A - Regular','Regular', 10, 12, 270.00),
(2, 'Hall B - 3D',     '3D',      10, 10, 400.00),
(2, 'The VIP Suite',   'VIP',      8,  8, 750.00);

-- Branch 3 - Trinoma
INSERT INTO rooms (branch_id, name, type, total_rows, seats_per_row, base_price) VALUES
(3, 'Screen 1',        'Regular', 10, 12, 240.00),
(3, 'Screen 2 - 3D',   '3D',      10, 10, 360.00),
(3, 'Screen 3 - 4DX',  '4DX',      8, 10, 600.00);

-- Branch 4 - Eastwood
INSERT INTO rooms (branch_id, name, type, total_rows, seats_per_row, base_price) VALUES
(4, 'Cinema A',        'Regular', 10, 12, 260.00),
(4, 'Cinema B - 3D',   '3D',      10, 10, 390.00);

-- Branch 5 - Marikina
INSERT INTO rooms (branch_id, name, type, total_rows, seats_per_row, base_price) VALUES
(5, 'Screen 1',        'Regular', 10, 12, 230.00),
(5, 'Screen 2 - 3D',   '3D',      10, 10, 340.00),
(5, 'VIP Room',        'VIP',      6,  8, 580.00);

-- Branch 6 - Manila Bay
INSERT INTO rooms (branch_id, name, type, total_rows, seats_per_row, base_price) VALUES
(6, 'Cinema 1 - IMAX', 'IMAX',    12, 14, 520.00),
(6, 'Cinema 2',        'Regular', 10, 12, 260.00),
(6, 'Cinema 3 - 4DX',  '4DX',      8, 10, 620.00);

-- Movies: Current + Classic (older, discounted)
INSERT INTO movies (title, description, genre, duration, rating, director, cast_list, release_date, discount_percent, is_classic, trailer_url) VALUES

-- Current releases
('Avengers: Endgame',
 'After the devastating events of Infinity War, the Avengers assemble once more to reverse Thanos\'s actions and restore balance to the universe.',
 'Action', 181, 'PG-13', 'Anthony & Joe Russo',
 'Robert Downey Jr., Chris Evans, Mark Ruffalo, Chris Hemsworth, Scarlett Johansson',
 '2019-04-26', 0.00, 0, 'https://www.youtube.com/embed/TcMBFSGVi1c'),

('Spider-Man: No Way Home',
 'With his identity revealed, Peter Parker asks Doctor Strange for help. When a spell goes wrong, dangerous foes from other worlds appear.',
 'Action', 148, 'PG-13', 'Jon Watts',
 'Tom Holland, Zendaya, Benedict Cumberbatch, Jamie Foxx, Alfred Molina',
 '2021-12-17', 0.00, 0, 'https://www.youtube.com/embed/JfVOs4VSpmA'),

('Oppenheimer',
 'The story of J. Robert Oppenheimer and his role in the development of the atomic bomb during World War II.',
 'Drama', 180, 'R', 'Christopher Nolan',
 'Cillian Murphy, Emily Blunt, Matt Damon, Robert Downey Jr., Florence Pugh',
 '2023-07-21', 0.00, 0, 'https://www.youtube.com/embed/uYPbbksJxIg'),

('Barbie',
 'Barbie and Ken are having the time of their lives in Barbie Land. When they get a chance to go to the real world, they discover the joys and perils of living among humans.',
 'Comedy', 114, 'PG-13', 'Greta Gerwig',
 'Margot Robbie, Ryan Gosling, America Ferrera, Kate McKinnon, Issa Rae',
 '2023-07-21', 0.00, 0, 'https://www.youtube.com/embed/pBk4NYhWNMM'),

('Dune: Part Two',
 'Paul Atreides unites with Chani and the Fremen while seeking revenge against the conspirators who destroyed his family.',
 'Sci-Fi', 166, 'PG-13', 'Denis Villeneuve',
 'Timothee Chalamet, Zendaya, Rebecca Ferguson, Josh Brolin, Austin Butler',
 '2024-03-01', 0.00, 0, 'https://www.youtube.com/embed/Way9Dexny3w'),

('The Nun II',
 'In 1956 France, a priest is murdered. A nun and a novitiate investigate an unholy force as the threat of the demon Valak grows.',
 'Horror', 110, 'R', 'Michael Chaves',
 'Taissa Farmiga, Jonas Bloquet, Storm Reid, Bonnie Aarons',
 '2023-09-08', 0.00, 0, 'https://www.youtube.com/embed/ExIAQMbGaTc'),

('Five Nights at Freddy''s',
 'A troubled security guard takes a job at Freddy Fazbear''s Pizza, only to discover the restaurant''s animatronic characters come alive at night.',
 'Horror', 110, 'PG-13', 'Emma Tammi',
 'Josh Hutcherson, Elizabeth Lail, Piper Rubio, Matthew Lillard',
 '2023-10-27', 0.00, 0, 'https://www.youtube.com/embed/0XKMKbFBQDo'),

('Mission: Impossible - Dead Reckoning',
 'Ethan Hunt and his IMF team must track down a terrifying new weapon that threatens all of humanity before it falls into the wrong hands.',
 'Action', 163, 'PG-13', 'Christopher McQuarrie',
 'Tom Cruise, Hayley Atwell, Ving Rhames, Simon Pegg, Rebecca Ferguson',
 '2023-07-12', 0.00, 0, 'https://www.youtube.com/embed/avz06PDqDbM'),

('Killers of the Flower Moon',
 'Members of the Osage Nation are murdered under mysterious circumstances in the 1920s, sparking a major FBI investigation.',
 'Thriller', 206, 'R', 'Martin Scorsese',
 'Leonardo DiCaprio, Robert De Niro, Lily Gladstone, Jesse Plemons',
 '2023-10-20', 0.00, 0, 'https://www.youtube.com/embed/EP34Yoxs3FQ'),

('Elemental',
 'In a city where fire, water, land, and air residents live together, a fiery young woman and a go-with-the-flow guy discover something elemental: how much they have in common.',
 'Animation', 101, 'PG', 'Peter Sohn',
 'Leah Lewis, Mamoudou Athie, Ronnie Del Carmen, Shila Ommi',
 '2023-06-16', 0.00, 0, 'https://www.youtube.com/embed/6RMuE5aFoI0'),

('Wonka',
 'The story of how the world''s greatest inventor, magician, and chocolate-maker became the beloved Willy Wonka.',
 'Fantasy', 116, 'PG', 'Paul King',
 'Timothee Chalamet, Calah Lane, Keegan-Michael Key, Olivia Colman, Rowan Atkinson',
 '2023-12-15', 0.00, 0, 'https://www.youtube.com/embed/otNh9bTjXWg'),

('Anatomy of a Fall',
 'A woman is accused of her husband''s murder. The only witness is their blind son. The truth must be found in an avalanche of details.',
 'Thriller', 152, 'R', 'Justine Triet',
 'Sandra Huller, Swann Arlaud, Milo Machado Graner, Antoine Reinartz',
 '2023-08-23', 0.00, 0, NULL),

-- Classic / discounted films (is_classic = 1)
('Interstellar',
 'A team of explorers travel through a wormhole near Saturn to find habitable planets, racing against time as Earth faces collapse.',
 'Sci-Fi', 169, 'PG-13', 'Christopher Nolan',
 'Matthew McConaughey, Anne Hathaway, Jessica Chastain, Michael Caine, Matt Damon',
 '2014-11-07', 40.00, 1, 'https://www.youtube.com/embed/zSWdZVtXT7E'),

('The Dark Knight',
 'Batman faces the Joker, a criminal mastermind who plunges Gotham City into anarchy and tests the hero''s commitment to justice.',
 'Action', 152, 'PG-13', 'Christopher Nolan',
 'Christian Bale, Heath Ledger, Aaron Eckhart, Michael Caine, Maggie Gyllenhaal',
 '2008-07-18', 50.00, 1, 'https://www.youtube.com/embed/kmJLuwP3MbY'),

('Inception',
 'A thief who steals corporate secrets through the use of dream-sharing technology is given the task of planting an idea into the mind of a CEO.',
 'Sci-Fi', 148, 'PG-13', 'Christopher Nolan',
 'Leonardo DiCaprio, Joseph Gordon-Levitt, Elliot Page, Tom Hardy, Ken Watanabe',
 '2010-07-16', 45.00, 1, 'https://www.youtube.com/embed/YoHD9XEInc0'),

('The Lion King',
 'A young lion prince flees his kingdom after the murder of his father. Years later, he must return and face his past.',
 'Animation', 88, 'G', 'Roger Allers, Rob Minkoff',
 'Matthew Broderick, Jeremy Irons, James Earl Jones, Jonathan Taylor Thomas, Moira Kelly',
 '1994-06-24', 55.00, 1, 'https://www.youtube.com/embed/4sj1MT05lAA'),

('Get Out',
 'A young African-American man visits his white girlfriend''s family estate, where an ominous series of discoveries reveal a disturbing truth.',
 'Horror', 104, 'R', 'Jordan Peele',
 'Daniel Kaluuya, Allison Williams, Bradley Whitford, Catherine Keener',
 '2017-02-24', 40.00, 1, 'https://www.youtube.com/embed/DzfpyUB60YY'),

('Coco',
 'A young musician travels to the Land of the Dead to find his great-great-grandfather and learns the truth about his family''s ban on music.',
 'Animation', 105, 'PG', 'Lee Unkrich',
 'Anthony Gonzalez, Gael Garcia Bernal, Benjamin Bratt, Alanna Ubach',
 '2017-10-27', 40.00, 1, 'https://www.youtube.com/embed/Ga6RYejo6Hk'),

('Parasite',
 'A poor family schemes to become employed by a wealthy family, but an unexpected incident disrupts their plans.',
 'Thriller', 132, 'R', 'Bong Joon-ho',
 'Song Kang-ho, Lee Sun-kyun, Cho Yeo-jeong, Choi Woo-shik, Park So-dam',
 '2019-05-30', 35.00, 1, 'https://www.youtube.com/embed/5xH0HfJHsaY'),

('Midsommar',
 'A couple travel to Sweden for a midsummer festival. What begins as an idyllic retreat turns into a violent and bizarre communal ritual.',
 'Horror', 148, 'R', 'Ari Aster',
 'Florence Pugh, Jack Reynor, Vilhelm Blomgren, William Jackson Harper',
 '2019-07-03', 40.00, 1, 'https://www.youtube.com/embed/1Vnghdsjmd0'),

('Knives Out',
 'A detective investigates the death of the patriarch of an eccentric, combative family after his bestselling mystery novelist grandfather dies.',
 'Thriller', 130, 'PG-13', 'Rian Johnson',
 'Daniel Craig, Chris Evans, Ana de Armas, Jamie Lee Curtis, Michael Shannon',
 '2019-11-27', 35.00, 1, 'https://www.youtube.com/embed/qGqiHJTsRkQ');

-- Schedules: populate for next 7 days across branches
-- Branch 1 (rooms 1-4)
INSERT INTO schedules (movie_id, room_id, show_date, show_time) VALUES
(1, 1, CURDATE(), '10:00:00'), (1, 1, CURDATE(), '14:30:00'), (1, 1, CURDATE(), '19:00:00'),
(2, 2, CURDATE(), '11:00:00'), (2, 2, CURDATE(), '15:00:00'),
(3, 4, CURDATE(), '12:00:00'), (3, 4, CURDATE(), '17:00:00'),
(4, 3, CURDATE(), '13:00:00'),
(5, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:30:00'),
(6, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00'),
(7, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:00:00'),
(13, 1, CURDATE(), '11:30:00'), (13, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '16:00:00'),
(14, 4, CURDATE(), '09:00:00'), (14, 4, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '13:30:00'),
(15, 2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '11:00:00');

-- Branch 2 (rooms 5-7)
INSERT INTO schedules (movie_id, room_id, show_date, show_time) VALUES
(1, 5, CURDATE(), '11:00:00'), (2, 6, CURDATE(), '14:00:00'),
(3, 5, CURDATE(), '17:30:00'), (4, 7, CURDATE(), '13:00:00'),
(5, 6, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '16:00:00'),
(8, 5, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00'),
(16, 6, CURDATE(), '09:30:00'), (17, 5, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:30:00');

-- Branch 3 (rooms 8-10)
INSERT INTO schedules (movie_id, room_id, show_date, show_time) VALUES
(1, 8, CURDATE(), '10:30:00'), (2, 9, CURDATE(), '13:30:00'),
(6, 10, CURDATE(), '11:00:00'), (7, 8, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00'),
(9, 9, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:30:00'),
(18, 8, CURDATE(), '09:00:00'), (19, 9, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '15:00:00');

-- Branch 4 (rooms 11-12)
INSERT INTO schedules (movie_id, room_id, show_date, show_time) VALUES
(3, 11, CURDATE(), '12:00:00'), (4, 12, CURDATE(), '15:30:00'),
(10, 11, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '11:00:00'),
(20, 12, CURDATE(), '09:30:00'), (15, 11, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '17:00:00');

-- Branch 5 (rooms 13-15)
INSERT INTO schedules (movie_id, room_id, show_date, show_time) VALUES
(5, 13, CURDATE(), '10:00:00'), (6, 14, CURDATE(), '14:30:00'),
(11, 15, CURDATE(), '12:30:00'), (12, 13, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '16:00:00'),
(16, 14, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00');

-- Branch 6 (rooms 16-18)
INSERT INTO schedules (movie_id, room_id, show_date, show_time) VALUES
(1, 16, CURDATE(), '11:30:00'), (3, 17, CURDATE(), '15:00:00'),
(8, 18, CURDATE(), '13:00:00'), (9, 16, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:00:00'),
(14, 17, CURDATE(), '09:00:00'), (13, 16, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '12:00:00');

-- Food Items
INSERT INTO food_items (name, description, price, category, image) VALUES
('Classic Popcorn (Large)',   'Buttery, extra large movie popcorn',          150.00, 'snack', '/cineflix/assets/images/food-popcorn-classic.jpg'),
('Cheese Popcorn (Large)',    'Loaded with real cheddar',                    170.00, 'snack', '/cineflix/assets/images/food-popcorn-cheese.jpg'),
('Caramel Popcorn',           'Sweet and crunchy caramel glaze',             160.00, 'snack', '/cineflix/assets/images/food-popcorn-caramel.jpg'),
('Nachos with Cheese Dip',   'Crispy tortilla chips, warm cheese sauce',     180.00, 'snack', '/cineflix/assets/images/food-nachos.jpg'),
('Hotdog on Stick',           'Jumbo jumbo hotdog, cinema classic',            80.00, 'snack', '/cineflix/assets/images/food-hotdog.jpg'),
('Coca-Cola (Large)',         '32oz classic cola',                             90.00, 'drink', '/cineflix/assets/images/food-coca-cola.jpg'),
('Sprite (Large)',            'Refreshingly citrusy, 32oz',                   90.00, 'drink', '/cineflix/assets/images/food-sprite.jpg'),
('Bottled Water',             'Ice cold mineral water',                        50.00, 'drink', '/cineflix/assets/images/food-water.jpg'),
('Iced Coffee',               'Cold brew with cream and sugar',               120.00, 'drink', '/cineflix/assets/images/food-iced-coffee.jpg'),
('Movie Combo 1',             'Large popcorn + 2 drinks',                    300.00, 'combo', '/cineflix/assets/images/food-combo-1.jpg'),
('Movie Combo 2',             'Large popcorn + nachos + 2 drinks',           420.00, 'combo', '/cineflix/assets/images/food-combo-2.jpg'),
('Family Feast',              '2 large popcorns + 4 drinks + nachos',        750.00, 'combo', '/cineflix/assets/images/food-family-feast.jpg');

-- Generate seats via stored procedure
DELIMITER $$
DROP PROCEDURE IF EXISTS GenerateSeats$$
CREATE PROCEDURE GenerateSeats()
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE rid INT;
    DECLARE rows_n INT;
    DECLARE cols_n INT;
    DECLARE room_type VARCHAR(20);
    DECLARE r INT;
    DECLARE c INT;
    DECLARE lbl CHAR(1);
    DECLARE stype VARCHAR(10);
    DECLARE cur CURSOR FOR SELECT id, total_rows, seats_per_row, type FROM rooms;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;

    OPEN cur;
    read_loop: LOOP
        FETCH cur INTO rid, rows_n, cols_n, room_type;
        IF done THEN LEAVE read_loop; END IF;

        SET r = 0;
        WHILE r < rows_n DO
            SET lbl = CHAR(65 + r);
            SET c = 1;
            WHILE c <= cols_n DO
                IF room_type = 'VIP' THEN
                    SET stype = 'vip';
                ELSE
                    SET stype = 'regular';
                END IF;
                INSERT IGNORE INTO seats (room_id, row_label, seat_number, seat_type)
                VALUES (rid, lbl, c, stype);
                SET c = c + 1;
            END WHILE;
            SET r = r + 1;
        END WHILE;
    END LOOP;
    CLOSE cur;
END$$
DELIMITER ;

CALL GenerateSeats();
DROP PROCEDURE IF EXISTS GenerateSeats;

-- Sample reviews
INSERT INTO reviews (user_id, movie_id, rating, comment) VALUES
(2, 1, 5, 'Absolutely phenomenal. The best Marvel movie ever made. The ending left me in tears.'),
(2, 2, 5, 'No Way Home delivered on every level. Emotional, action-packed, and full of surprises.'),
(2, 13, 4, 'Still holds up beautifully. Christopher Nolan at his finest. A must-watch on the big screen.');
