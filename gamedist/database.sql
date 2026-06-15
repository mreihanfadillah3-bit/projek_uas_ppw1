-- ============================================================
--  DATABASE: Game Distribution Website (NexusPlay)
--  Author  : Muhammad Reihan Fadillah
--  NIM     : 25/556528/SV/25950
--  Dosen   : Basis Data & Web 1
-- ============================================================

CREATE DATABASE IF NOT EXISTS nexusplay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nexusplay;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
--  TABLE: user
-- ============================================================
CREATE TABLE IF NOT EXISTS `user` (
    user_id     INT           NOT NULL AUTO_INCREMENT,
    username    VARCHAR(50)   NOT NULL UNIQUE,
    email       VARCHAR(100)  NOT NULL UNIQUE,
    password    VARCHAR(255)  NOT NULL,
    full_name   VARCHAR(100),
    avatar      VARCHAR(500)  DEFAULT NULL,
    is_verified BOOLEAN       NOT NULL DEFAULT FALSE,
    is_active   BOOLEAN       NOT NULL DEFAULT TRUE,
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id)
);

-- ============================================================
--  TABLE: game
-- ============================================================
CREATE TABLE IF NOT EXISTS `game` (
    game_id           INT            NOT NULL AUTO_INCREMENT,
    game_title        VARCHAR(150)   NOT NULL,
    price             DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    release_date      TIMESTAMP      NULL,
    developer         VARCHAR(100),
    publisher         VARCHAR(100),
    description       TEXT,
    platform          VARCHAR(100),
    discount          DECIMAL(5,2)   NOT NULL DEFAULT 0.00,
    discount_end_date TIMESTAMP      NULL,
    is_active         BOOLEAN        NOT NULL DEFAULT TRUE,
    updated_at        TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (game_id)
);

-- ============================================================
--  TABLE: game_images
-- ============================================================
CREATE TABLE IF NOT EXISTS `game_images` (
    image_id   INT          NOT NULL AUTO_INCREMENT,
    game_id    INT          NOT NULL,
    image_url  VARCHAR(500) NOT NULL,
    image_type VARCHAR(20)  NOT NULL DEFAULT 'screenshot' COMMENT 'cover | screenshot | banner',
    sort_order INT          NOT NULL DEFAULT 0,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (image_id),
    FOREIGN KEY (game_id) REFERENCES `game`(game_id) ON DELETE CASCADE
);

-- ============================================================
--  TABLE: genres
-- ============================================================
CREATE TABLE IF NOT EXISTS `genres` (
    genre_id   INT         NOT NULL AUTO_INCREMENT,
    genre_name VARCHAR(50) NOT NULL UNIQUE,
    PRIMARY KEY (genre_id)
);

-- ============================================================
--  TABLE: game_genres  (many-to-many)
-- ============================================================
CREATE TABLE IF NOT EXISTS `game_genres` (
    game_id  INT NOT NULL,
    genre_id INT NOT NULL,
    PRIMARY KEY (game_id, genre_id),
    FOREIGN KEY (game_id)  REFERENCES `game`(game_id)   ON DELETE CASCADE,
    FOREIGN KEY (genre_id) REFERENCES `genres`(genre_id) ON DELETE CASCADE
);

-- ============================================================
--  TABLE: orders
-- ============================================================
CREATE TABLE IF NOT EXISTS `orders` (
    order_id        INT            NOT NULL AUTO_INCREMENT,
    user_id         INT            NOT NULL,
    total_price     DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    status          VARCHAR(20)    NOT NULL DEFAULT 'pending' COMMENT 'pending | paid | cancelled | refunded',
    payment_method  VARCHAR(50),
    discount_amount DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    created_at      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (order_id),
    FOREIGN KEY (user_id) REFERENCES `user`(user_id) ON DELETE CASCADE
);

-- ============================================================
--  TABLE: order_items
-- ============================================================
CREATE TABLE IF NOT EXISTS `order_items` (
    order_item_id     INT            NOT NULL AUTO_INCREMENT,
    order_id          INT            NOT NULL,
    game_id           INT            NOT NULL,
    price_at_purchase DECIMAL(10,2)  NOT NULL,
    original_price    DECIMAL(10,2)  NOT NULL,
    discount_applied  DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    PRIMARY KEY (order_item_id),
    FOREIGN KEY (order_id) REFERENCES `orders`(order_id)  ON DELETE CASCADE,
    FOREIGN KEY (game_id)  REFERENCES `game`(game_id)     ON DELETE RESTRICT
);

-- ============================================================
--  TABLE: libraries
-- ============================================================
CREATE TABLE IF NOT EXISTS `libraries` (
    library_id    INT       NOT NULL AUTO_INCREMENT,
    user_id       INT       NOT NULL,
    order_item_id INT       NOT NULL,
    game_id       INT       NOT NULL,
    added_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (library_id),
    UNIQUE KEY uq_user_game (user_id, game_id),
    FOREIGN KEY (user_id)       REFERENCES `user`(user_id)              ON DELETE CASCADE,
    FOREIGN KEY (order_item_id) REFERENCES `order_items`(order_item_id) ON DELETE RESTRICT,
    FOREIGN KEY (game_id)       REFERENCES `game`(game_id)              ON DELETE RESTRICT
);

-- ============================================================
--  TABLE: shopping_carts
-- ============================================================
CREATE TABLE IF NOT EXISTS `shopping_carts` (
    cart_id  INT       NOT NULL AUTO_INCREMENT,
    user_id  INT       NOT NULL,
    game_id  INT       NOT NULL,
    added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (cart_id),
    UNIQUE KEY uq_cart_user_game (user_id, game_id),
    FOREIGN KEY (user_id) REFERENCES `user`(user_id) ON DELETE CASCADE,
    FOREIGN KEY (game_id) REFERENCES `game`(game_id) ON DELETE CASCADE
);

-- ============================================================
--  TABLE: wishlist
-- ============================================================
CREATE TABLE IF NOT EXISTS `wishlist` (
    wishlist_id INT       NOT NULL AUTO_INCREMENT,
    user_id     INT       NOT NULL,
    game_id     INT       NOT NULL,
    added_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (wishlist_id),
    UNIQUE KEY uq_wish_user_game (user_id, game_id),
    FOREIGN KEY (user_id) REFERENCES `user`(user_id) ON DELETE CASCADE,
    FOREIGN KEY (game_id) REFERENCES `game`(game_id) ON DELETE CASCADE
);

-- ============================================================
--  TABLE: reviews
-- ============================================================
CREATE TABLE IF NOT EXISTS `reviews` (
    review_id            INT       NOT NULL AUTO_INCREMENT,
    user_id              INT       NOT NULL,
    game_id              INT       NOT NULL,
    rating               INT       NOT NULL CHECK (rating BETWEEN 1 AND 10),
    review_text          TEXT,
    is_recommended       BOOLEAN   NOT NULL DEFAULT TRUE,
    is_verified_purchase BOOLEAN   NOT NULL DEFAULT FALSE,
    helpful_count        INT       NOT NULL DEFAULT 0,
    created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (review_id),
    UNIQUE KEY uq_review_user_game (user_id, game_id),
    FOREIGN KEY (user_id) REFERENCES `user`(user_id) ON DELETE CASCADE,
    FOREIGN KEY (game_id) REFERENCES `game`(game_id) ON DELETE CASCADE
);

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  VIEWS  (min. 2)
-- ============================================================

-- VIEW 1: Katalog game lengkap dengan harga efektif & cover image
CREATE OR REPLACE VIEW vw_game_catalog AS
SELECT
    g.game_id,
    g.game_title,
    g.price,
    g.discount,
    g.discount_end_date,
    CASE
        WHEN g.discount > 0 AND (g.discount_end_date IS NULL OR g.discount_end_date > NOW())
        THEN ROUND(g.price * (1 - g.discount / 100), 2)
        ELSE g.price
    END AS effective_price,
    g.developer,
    g.publisher,
    g.platform,
    g.release_date,
    g.description,
    g.is_active,
    gi.image_url AS cover_image,
    ROUND(AVG(r.rating), 1) AS avg_rating,
    COUNT(DISTINCT r.review_id) AS review_count,
    COUNT(DISTINCT oi.order_item_id) AS purchase_count,
    GROUP_CONCAT(DISTINCT ge.genre_name ORDER BY ge.genre_name SEPARATOR ', ') AS genres
FROM `game` g
LEFT JOIN `game_images` gi   ON gi.game_id = g.game_id AND gi.image_type = 'cover'
LEFT JOIN `reviews` r        ON r.game_id  = g.game_id
LEFT JOIN `order_items` oi   ON oi.game_id = g.game_id
LEFT JOIN `game_genres` gg   ON gg.game_id = g.game_id
LEFT JOIN `genres` ge        ON ge.genre_id = gg.genre_id
WHERE g.is_active = TRUE
GROUP BY g.game_id, gi.image_url;

-- VIEW 2: Ringkasan statistik per user (total belanja, jumlah game, dll)
CREATE OR REPLACE VIEW vw_user_stats AS
SELECT
    u.user_id,
    u.username,
    u.full_name,
    u.email,
    u.created_at AS member_since,
    COUNT(DISTINCT l.game_id)  AS total_games_owned,
    COUNT(DISTINCT o.order_id) AS total_orders,
    COALESCE(SUM(CASE WHEN o.status = 'paid' THEN o.total_price ELSE 0 END), 0) AS total_spent,
    COUNT(DISTINCT w.wishlist_id) AS wishlist_count,
    COUNT(DISTINCT rv.review_id)  AS review_count
FROM `user` u
LEFT JOIN `libraries` l  ON l.user_id = u.user_id
LEFT JOIN `orders` o     ON o.user_id = u.user_id
LEFT JOIN `wishlist` w   ON w.user_id = u.user_id
LEFT JOIN `reviews` rv   ON rv.user_id = u.user_id
WHERE u.is_active = TRUE
GROUP BY u.user_id;

-- VIEW 3: Top 10 game terlaris (bonus)
CREATE OR REPLACE VIEW vw_top_selling_games AS
SELECT
    g.game_id,
    g.game_title,
    g.developer,
    gc.cover_image,
    gc.avg_rating,
    gc.effective_price,
    COUNT(oi.order_item_id) AS units_sold,
    SUM(oi.price_at_purchase) AS total_revenue
FROM `game` g
JOIN `order_items` oi ON oi.game_id = g.game_id
JOIN `orders` ord     ON ord.order_id = oi.order_id AND ord.status = 'paid'
LEFT JOIN vw_game_catalog gc ON gc.game_id = g.game_id
GROUP BY g.game_id, g.game_title, g.developer, gc.cover_image, gc.avg_rating, gc.effective_price
ORDER BY units_sold DESC
LIMIT 10;

-- ============================================================
--  FUNCTIONS  (min. 2)
-- ============================================================

DELIMITER $$

-- FUNCTION 1: Hitung harga efektif game setelah diskon
CREATE FUNCTION IF NOT EXISTS fn_effective_price(
    p_game_id INT
)
RETURNS DECIMAL(10,2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_price    DECIMAL(10,2);
    DECLARE v_discount DECIMAL(5,2);
    DECLARE v_end_date TIMESTAMP;

    SELECT price, discount, discount_end_date
    INTO   v_price, v_discount, v_end_date
    FROM   `game`
    WHERE  game_id = p_game_id;

    IF v_discount > 0 AND (v_end_date IS NULL OR v_end_date > NOW()) THEN
        RETURN ROUND(v_price * (1 - v_discount / 100), 2);
    ELSE
        RETURN v_price;
    END IF;
END$$

-- FUNCTION 2: Cek apakah user sudah memiliki game tertentu di library
CREATE FUNCTION IF NOT EXISTS fn_user_owns_game(
    p_user_id INT,
    p_game_id INT
)
RETURNS BOOLEAN
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_count INT;
    SELECT COUNT(*) INTO v_count
    FROM   `libraries`
    WHERE  user_id = p_user_id AND game_id = p_game_id;
    RETURN v_count > 0;
END$$

-- FUNCTION 3: Hitung total harga cart user (bonus)
CREATE FUNCTION IF NOT EXISTS fn_cart_total(
    p_user_id INT
)
RETURNS DECIMAL(10,2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(10,2);
    SELECT COALESCE(SUM(fn_effective_price(sc.game_id)), 0)
    INTO   v_total
    FROM   `shopping_carts` sc
    WHERE  sc.user_id = p_user_id;
    RETURN v_total;
END$$

DELIMITER ;

-- ============================================================
--  TRIGGERS  (min. 2)
-- ============================================================

DELIMITER $$

-- TRIGGER 1: Setelah order_item dibuat dengan order paid, otomatis tambah ke library
CREATE TRIGGER IF NOT EXISTS trg_add_to_library_after_payment
AFTER UPDATE ON `orders`
FOR EACH ROW
BEGIN
    IF NEW.status = 'paid' AND OLD.status != 'paid' THEN
        INSERT IGNORE INTO `libraries` (user_id, order_item_id, game_id)
        SELECT NEW.user_id, oi.order_item_id, oi.game_id
        FROM   `order_items` oi
        WHERE  oi.order_id = NEW.order_id;

        -- Hapus game yang sudah dibeli dari cart
        DELETE FROM `shopping_carts`
        WHERE user_id = NEW.user_id
          AND game_id IN (
              SELECT game_id FROM `order_items` WHERE order_id = NEW.order_id
          );
    END IF;
END$$

-- TRIGGER 2: Sebelum INSERT review, cek apakah user sudah membeli game tsb
CREATE TRIGGER IF NOT EXISTS trg_verify_purchase_before_review
BEFORE INSERT ON `reviews`
FOR EACH ROW
BEGIN
    DECLARE v_owned BOOLEAN;
    SET v_owned = fn_user_owns_game(NEW.user_id, NEW.game_id);
    IF v_owned THEN
        SET NEW.is_verified_purchase = TRUE;
    ELSE
        SET NEW.is_verified_purchase = FALSE;
    END IF;
END$$

-- TRIGGER 3: Setelah review, update rata-rata rating di log (bonus trigger)
-- Mencatat aktivitas pembuatan order (audit log sederhana via status)
CREATE TRIGGER IF NOT EXISTS trg_set_order_total_on_insert
BEFORE INSERT ON `orders`
FOR EACH ROW
BEGIN
    IF NEW.total_price < 0 THEN
        SET NEW.total_price = 0;
    END IF;
    IF NEW.discount_amount < 0 THEN
        SET NEW.discount_amount = 0;
    END IF;
END$$

DELIMITER ;

-- ============================================================
--  COMPLEX QUERIES (min. 3) — disertakan sebagai komentar
--  dokumentasi untuk demo video
-- ============================================================

-- QUERY KOMPLEKS 1: Game populer dengan avg rating, jumlah review & penjualan
-- (JOIN 4 tabel + aggregasi)
-- SELECT g.game_id, g.game_title, g.developer,
--        ROUND(AVG(r.rating),1) AS avg_rating,
--        COUNT(DISTINCT r.review_id) AS total_reviews,
--        COUNT(DISTINCT oi.order_item_id) AS units_sold,
--        fn_effective_price(g.game_id) AS current_price
-- FROM game g
-- LEFT JOIN reviews r ON r.game_id = g.game_id
-- LEFT JOIN order_items oi ON oi.game_id = g.game_id
-- LEFT JOIN orders o ON o.order_id = oi.order_id AND o.status = 'paid'
-- WHERE g.is_active = TRUE
-- GROUP BY g.game_id ORDER BY units_sold DESC, avg_rating DESC;

-- QUERY KOMPLEKS 2: Wishlist user beserta info game dan status kepemilikan (subquery)
-- SELECT w.wishlist_id, g.game_title, fn_effective_price(g.game_id) AS price,
--        gc.cover_image, gc.avg_rating,
--        (SELECT COUNT(*) FROM libraries l WHERE l.user_id = w.user_id AND l.game_id = g.game_id) AS already_owned
-- FROM wishlist w
-- JOIN game g ON g.game_id = w.game_id
-- LEFT JOIN vw_game_catalog gc ON gc.game_id = g.game_id
-- WHERE w.user_id = ?;

-- QUERY KOMPLEKS 3: Riwayat pembelian user lengkap (JOIN 4 tabel)
-- SELECT o.order_id, o.created_at, o.status, o.payment_method,
--        o.total_price, g.game_title, oi.price_at_purchase, oi.discount_applied,
--        gi.image_url AS cover
-- FROM orders o
-- JOIN order_items oi ON oi.order_id = o.order_id
-- JOIN game g ON g.game_id = oi.game_id
-- LEFT JOIN game_images gi ON gi.game_id = g.game_id AND gi.image_type = 'cover'
-- WHERE o.user_id = ? ORDER BY o.created_at DESC;

-- ============================================================
--  SEED DATA
-- ============================================================

-- Genres
INSERT INTO `genres` (genre_name) VALUES
('Action'), ('RPG'), ('Strategy'), ('Simulation'), ('Adventure'),
('Horror'), ('Puzzle'), ('Sports'), ('Racing'), ('Shooter');

-- Games (10 popular PC games)
INSERT INTO `game` (game_title, price, release_date, developer, publisher, description, platform, discount, discount_end_date) VALUES
('Cyberpunk 2077',
 299000.00, '2020-12-10 00:00:00',
 'CD Projekt Red', 'CD Projekt',
 'Cyberpunk 2077 adalah RPG action open-world yang berlatar di Night City, kota megapolitan futuristik yang terobsesi dengan kekuasaan, kemewahan, dan modifikasi tubuh. Kamu bermain sebagai V, seorang tentara bayaran yang mengejar implan unik yang merupakan kunci keabadian.',
 'Windows, Linux', 30.00, DATE_ADD(NOW(), INTERVAL 30 DAY)),

('Elden Ring',
 349000.00, '2022-02-25 00:00:00',
 'FromSoftware', 'Bandai Namco',
 'Elden Ring adalah action RPG yang dikembangkan bersama penulis Game of Thrones George R.R. Martin. Jelajahi dunia The Lands Between yang luas, hadapi bos-bos legendaris, dan temukan takdirmu sebagai Tarnished.',
 'Windows', 0.00, NULL),

('Baldur''s Gate 3',
 399000.00, '2023-08-03 00:00:00',
 'Larian Studios', 'Larian Studios',
 'Baldur''s Gate 3 adalah RPG turn-based epik berbasis D&D 5e. Bangun party dari berbagai ras dan kelas, buat keputusan yang mengubah dunia, dan hadapi ancaman mind flayer yang mengancam Faerûn.',
 'Windows, Linux', 0.00, NULL),

('Stardew Valley',
 79000.00, '2016-02-26 00:00:00',
 'ConcernedApe', 'ConcernedApe',
 'Tinggalkan kehidupan kota yang membosankan dan pindah ke pertanian warisan kakekmu di Lembah Stardew. Tanam tanaman, beternak, berteman dengan warga desa, dan temukan misteri Stardew Valley.',
 'Windows, Linux', 20.00, DATE_ADD(NOW(), INTERVAL 15 DAY)),

('Counter-Strike 2',
 0.00, '2023-09-27 00:00:00',
 'Valve', 'Valve',
 'Counter-Strike 2 adalah upgrade gratis terbesar dalam sejarah CS. Dibangun di atas Source 2 engine, CS2 membawa peningkatan visual, sistem sub-tick baru, dan pengalaman FPS kompetitif yang lebih tajam dari sebelumnya.',
 'Windows, Linux', 0.00, NULL),

('The Witcher 3: Wild Hunt',
 199000.00, '2015-05-19 00:00:00',
 'CD Projekt Red', 'CD Projekt',
 'The Witcher 3 adalah RPG action open-world yang memenangkan lebih dari 250 penghargaan GOTY. Mainkan sebagai Geralt of Rivia, pemburu monster profesional, dalam petualangan epik mencari putri angkatnya.',
 'Windows, Linux', 50.00, DATE_ADD(NOW(), INTERVAL 7 DAY)),

('Hades',
 159000.00, '2020-09-17 00:00:00',
 'Supergiant Games', 'Supergiant Games',
 'Hades adalah roguelike action dungeon crawler di mana kamu memerankan putra dewa kematian Yunani, berusaha melarikan diri dari dunia bawah. Setiap run menawarkan pengalaman baru dengan kombinasi senjata dan boon unik.',
 'Windows', 25.00, DATE_ADD(NOW(), INTERVAL 20 DAY)),

('Grand Theft Auto V',
 249000.00, '2013-09-17 00:00:00',
 'Rockstar North', 'Rockstar Games',
 'GTA V menghadirkan kota Los Santos yang luas dan detail dengan kisah tiga protagonis berbeda. Mode Online memungkinkan petualangan tak terbatas bersama jutaan pemain di seluruh dunia.',
 'Windows', 0.00, NULL),

('Minecraft',
 229000.00, '2011-11-18 00:00:00',
 'Mojang Studios', 'Mojang Studios',
 'Minecraft adalah game sandbox yang memungkinkan kamu membangun apa saja dari bata satu per satu dalam dunia yang dihasilkan secara prosedural. Jelajahi, bertahan hidup, dan ciptakan kreasi tanpa batas.',
 'Windows, Linux', 0.00, NULL),

('Dark Souls III',
 249000.00, '2016-04-12 00:00:00',
 'FromSoftware', 'Bandai Namco',
 'Dark Souls III adalah puncak dari seri Souls legendaris. Hadapi musuh-musuh yang mematikan, temukan lore tersembunyi di balik setiap sudut dunia Lothric, dan rasakan kepuasan mengalahkan bos paling brutal.',
 'Windows', 40.00, DATE_ADD(NOW(), INTERVAL 10 DAY));

-- Game covers (menggunakan placeholder images publik)
INSERT INTO `game_images` (game_id, image_url, image_type, sort_order) VALUES
(1, 'https://cdn.cloudflare.steamstatic.com/steam/apps/1091500/header.jpg', 'cover', 0),
(1, 'https://cdn.cloudflare.steamstatic.com/steam/apps/1091500/ss_c3e529c8a7b0f8af1a9c5a3b4f7e2d1c.jpg', 'screenshot', 1),
(2, 'https://cdn.cloudflare.steamstatic.com/steam/apps/1245620/header.jpg', 'cover', 0),
(2, 'https://cdn.cloudflare.steamstatic.com/steam/apps/1245620/ss_e8c9b4a7.jpg', 'screenshot', 1),
(3, 'https://cdn.cloudflare.steamstatic.com/steam/apps/1086940/header.jpg', 'cover', 0),
(4, 'https://cdn.cloudflare.steamstatic.com/steam/apps/413150/header.jpg', 'cover', 0),
(5, 'https://cdn.cloudflare.steamstatic.com/steam/apps/730/header.jpg', 'cover', 0),
(6, 'https://cdn.cloudflare.steamstatic.com/steam/apps/292030/header.jpg', 'cover', 0),
(7, 'https://cdn.cloudflare.steamstatic.com/steam/apps/1145360/header.jpg', 'cover', 0),
(8, 'https://cdn.cloudflare.steamstatic.com/steam/apps/271590/header.jpg', 'cover', 0),
(9, 'https://cdn.cloudflare.steamstatic.com/steam/apps/1672970/header.jpg', 'cover', 0),
(10, 'https://cdn.cloudflare.steamstatic.com/steam/apps/374320/header.jpg', 'cover', 0);

-- Game genres mapping
INSERT INTO `game_genres` (game_id, genre_id) VALUES
(1, 1), (1, 2),   -- Cyberpunk: Action, RPG
(2, 1), (2, 2),   -- Elden Ring: Action, RPG
(3, 2), (3, 3),   -- BG3: RPG, Strategy
(4, 4), (4, 5),   -- Stardew: Simulation, Adventure
(5, 10),(5, 1),   -- CS2: Shooter, Action
(6, 1), (6, 2), (6, 5), -- Witcher 3: Action, RPG, Adventure
(7, 1), (7, 5),   -- Hades: Action, Adventure
(8, 1), (8, 5),   -- GTA V: Action, Adventure
(9, 4), (9, 5),   -- Minecraft: Simulation, Adventure
(10, 1),(10, 2);  -- Dark Souls: Action, RPG

-- Demo users (password = "password123" di-hash bcrypt)
-- Hash ini: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
INSERT INTO `user` (username, email, password, full_name, is_verified, is_active) VALUES
('reihan_dev', 'reihan@nexusplay.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Muhammad Reihan Fadillah', TRUE, TRUE),
('gamer_pro',  'gamerpro@email.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Gamer Pro Indonesia', TRUE, TRUE),
('andi_play',  'andi@email.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Andi Saputra', TRUE, TRUE);

-- Sample orders (user 1 membeli Cyberpunk & Stardew)
INSERT INTO `orders` (user_id, total_price, status, payment_method, discount_amount) VALUES
(1, 278000.00, 'paid', 'transfer_bank', 21000.00),  -- Cyberpunk 30% disc + Stardew 20% disc
(2, 349000.00, 'paid', 'e_wallet', 0.00),           -- Elden Ring
(3, 199000.00, 'paid', 'kartu_kredit', 0.00);       -- Witcher 3 (sudah 50% disc)

INSERT INTO `order_items` (order_id, game_id, price_at_purchase, original_price, discount_applied) VALUES
(1, 1, 209300.00, 299000.00, 89700.00),  -- Cyberpunk 30% off
(1, 4, 63200.00,  79000.00,  15800.00),  -- Stardew 20% off
(2, 2, 349000.00, 349000.00, 0.00),
(3, 6, 99500.00,  199000.00, 99500.00);  -- Witcher 50% off

-- Library (game yang sudah terbeli — akan diisi otomatis oleh trigger saat status paid)
INSERT INTO `libraries` (user_id, order_item_id, game_id) VALUES
(1, 1, 1),
(1, 2, 4),
(2, 3, 2),
(3, 4, 6);

-- Wishlist
INSERT INTO `wishlist` (user_id, game_id) VALUES
(1, 2), (1, 3), (1, 7),
(2, 3), (2, 6),
(3, 1), (3, 9);

-- Reviews
INSERT INTO `reviews` (user_id, game_id, rating, review_text, is_recommended, is_verified_purchase, helpful_count) VALUES
(1, 1, 9, 'Game luar biasa! Night City terasa hidup dan cerita V sangat memukau. Setelah patch 2.0 dan DLC Phantom Liberty, ini benar-benar game yang sangat berbeda dari launch awalnya. Wajib main!', TRUE, TRUE, 42),
(1, 4, 10, 'Stardew Valley adalah game yang menenangkan jiwa. Sempurna untuk relaksasi setelah hari yang panjang. Konten-nya juga terus diupdate gratis oleh developernya!', TRUE, TRUE, 28),
(2, 2, 10, 'Elden Ring adalah mahakarya. Open world FromSoftware pertama yang benar-benar terasa luas dan penuh misteri. Setiap sudut peta menyimpan kejutan. Bossnya brutal tapi memuaskan.', TRUE, TRUE, 67),
(3, 6, 10, 'The Witcher 3 adalah RPG terbaik sepanjang masa. Cerita Geralt dan Ciri menyentuh hati, side quest-nya bahkan lebih baik dari main quest game lain. Dunia Novigrad dan Skellige sangat indah.', TRUE, TRUE, 89);

-- Cart untuk demo checkout
INSERT INTO `shopping_carts` (user_id, game_id) VALUES
(1, 10),  -- user 1 mau beli Dark Souls 3
(2, 9),   -- user 2 mau beli Minecraft
(3, 5);   -- user 3 mau beli CS2 (gratis)
