-- =====================================================================
-- Module 36 — Statistiques : table journalière + vues prêtes à l'emploi
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, resources
-- Modules requis avant celui-ci   : 14-reviews
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- Remplie chaque nuit par un script cron (plus rapide que recalculer à chaque visite).
CREATE TABLE IF NOT EXISTS business_daily_stats (
  business_id      INT UNSIGNED NOT NULL,
  stat_date        DATE NOT NULL,
  resource_id      INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = total de l''entreprise',
  reservations_created   INT UNSIGNED NOT NULL DEFAULT 0,
  reservations_confirmed INT UNSIGNED NOT NULL DEFAULT 0,
  reservations_cancelled INT UNSIGNED NOT NULL DEFAULT 0,
  no_shows         INT UNSIGNED NOT NULL DEFAULT 0,
  booked_minutes   INT UNSIGNED NOT NULL DEFAULT 0,
  open_minutes     INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Pour le taux d''occupation',
  revenue          DECIMAL(12,2) NOT NULL DEFAULT 0,
  new_customers    INT UNSIGNED NOT NULL DEFAULT 0,
  site_visits      INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (business_id, stat_date, resource_id),
  CONSTRAINT fk_business_daily_stats_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Visites du site public (anonymisées : pas d'IP stockée)
CREATE TABLE IF NOT EXISTS site_visits (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  visited_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  page             VARCHAR(60) NOT NULL,
  referrer_host    VARCHAR(190) NULL,
  device           ENUM('desktop','mobile','tablet','other') NOT NULL DEFAULT 'other',
  visitor_hash     CHAR(64) NULL COMMENT 'Hash journalier non réversible, pour compter les visiteurs uniques',
  KEY idx_site_visits_business (business_id, visited_at),
  CONSTRAINT fk_site_visits_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chiffre d'affaires et réservations par entreprise et par mois
CREATE OR REPLACE VIEW v_business_monthly_revenue AS
SELECT r.business_id,
       DATE_FORMAT(r.starts_at, '%Y-%m') AS month,
       r.currency,
       COUNT(*)                                       AS reservations,
       SUM(r.status = 'confirmed')                    AS confirmed,
       SUM(r.status = 'cancelled')                    AS cancelled,
       SUM(CASE WHEN r.status = 'confirmed' THEN r.total_price ELSE 0 END) AS confirmed_revenue
FROM reservations r
GROUP BY r.business_id, DATE_FORMAT(r.starts_at, '%Y-%m'), r.currency;

-- Ressources les plus réservées
CREATE OR REPLACE VIEW v_resource_popularity AS
SELECT res.business_id,
       res.id   AS resource_id,
       res.name AS resource_name,
       COUNT(r.id) AS total_reservations,
       COALESCE(SUM(CASE WHEN r.status = 'confirmed'
                         THEN TIMESTAMPDIFF(MINUTE, r.starts_at, r.ends_at) END), 0) AS confirmed_minutes,
       COALESCE(SUM(CASE WHEN r.status = 'confirmed' THEN r.total_price END), 0)     AS confirmed_revenue
FROM resources res
LEFT JOIN reservations r ON r.resource_id = res.id
GROUP BY res.business_id, res.id, res.name;

-- Heures de pointe (jour de la semaine × heure)
CREATE OR REPLACE VIEW v_business_peak_hours AS
SELECT r.business_id,
       WEEKDAY(r.starts_at) + 1 AS weekday,
       HOUR(r.starts_at)        AS hour_utc,
       COUNT(*)                 AS reservations
FROM reservations r
WHERE r.status IN ('pending', 'confirmed')
GROUP BY r.business_id, WEEKDAY(r.starts_at) + 1, HOUR(r.starts_at);

-- Clients d'une entreprise : nombre de visites, total dépensé, dernière venue
CREATE OR REPLACE VIEW v_business_customer_summary AS
SELECT r.business_id,
       r.client_user_id,
       COUNT(*)                                     AS reservations,
       SUM(r.status = 'confirmed')                  AS confirmed_reservations,
       SUM(CASE WHEN r.status = 'confirmed' THEN r.total_price ELSE 0 END) AS total_spent,
       MIN(r.starts_at)                             AS first_visit,
       MAX(r.starts_at)                             AS last_visit
FROM reservations r
GROUP BY r.business_id, r.client_user_id;

-- Note moyenne publique (à copier dans marketplace_listings par le cron)
CREATE OR REPLACE VIEW v_business_rating AS
SELECT business_id,
       ROUND(AVG(rating), 2) AS rating_average,
       COUNT(*)              AS rating_count
FROM reviews
WHERE status = 'published'
GROUP BY business_id;
