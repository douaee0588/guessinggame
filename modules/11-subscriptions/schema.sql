-- =====================================================================
-- Module 11 — Abonnements des entreprises (modèle économique SYNKRA)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS platform_plans (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  plan_key         VARCHAR(40) NOT NULL,
  name             VARCHAR(100) NOT NULL,
  monthly_price    DECIMAL(10,2) NOT NULL,
  yearly_price     DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL DEFAULT 'MAD',
  commission_percent DECIMAL(5,2) NOT NULL DEFAULT 0 COMMENT 'Commission prélevée sur les paiements en ligne',
  max_resources    SMALLINT UNSIGNED NULL COMMENT 'NULL = illimité',
  max_staff        SMALLINT UNSIGNED NULL,
  max_locations    SMALLINT UNSIGNED NULL,
  features_json    LONGTEXT NOT NULL CHECK (JSON_VALID(features_json)),
  trial_days       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_public        TINYINT(1) NOT NULL DEFAULT 1,
  sort_order       SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  UNIQUE KEY uq_platform_plans_key (plan_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO platform_plans
  (plan_key, name, monthly_price, yearly_price, commission_percent, max_resources, max_staff, max_locations, features_json, trial_days, sort_order) VALUES
  ('free',    'Gratuit', 0,   0,    5.00, 3,    1,    1,    '{"custom_domain":false,"online_payments":true,"sms":false,"whatsapp":false,"analytics":"basic","ai_assistant":false,"api":false}', 0, 10),
  ('pro',     'Pro',     199, 1990, 2.00, 20,   5,    2,    '{"custom_domain":true,"online_payments":true,"sms":true,"whatsapp":true,"analytics":"full","ai_assistant":true,"api":false}', 14, 20),
  ('premium', 'Premium', 499, 4990, 1.00, NULL, NULL, NULL, '{"custom_domain":true,"online_payments":true,"sms":true,"whatsapp":true,"analytics":"full","ai_assistant":true,"api":true}', 14, 30);

CREATE TABLE IF NOT EXISTS business_subscriptions (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  plan_id          INT UNSIGNED NOT NULL,
  billing_cycle    ENUM('monthly','yearly') NOT NULL DEFAULT 'monthly',
  status           ENUM('trialing','active','past_due','cancelled','expired') NOT NULL DEFAULT 'trialing',
  trial_ends_at    DATETIME NULL,
  current_period_start DATETIME NOT NULL,
  current_period_end   DATETIME NOT NULL,
  cancel_at_period_end TINYINT(1) NOT NULL DEFAULT 0,
  provider_subscription_id VARCHAR(190) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cancelled_at     DATETIME NULL,
  UNIQUE KEY uq_business_subscriptions_public (public_id),
  KEY idx_business_subscriptions_business (business_id, status),
  KEY idx_business_subscriptions_renewal (status, current_period_end),
  CONSTRAINT fk_business_subscriptions_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_business_subscriptions_plan FOREIGN KEY (plan_id) REFERENCES platform_plans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
