-- =====================================================================
-- Module 22 — Campagnes marketing (e-mail / SMS / WhatsApp)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : 12-promo-codes, 20-notifications
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- Consentement explicite et révocable, par entreprise (loi 09-08 / RGPD).
CREATE TABLE IF NOT EXISTS marketing_consents (
  business_id      INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  channel          ENUM('email','sms','whatsapp') NOT NULL,
  granted_at       DATETIME NULL,
  revoked_at       DATETIME NULL,
  source           VARCHAR(60) NOT NULL COMMENT 'Ex. booking_form, account_settings',
  PRIMARY KEY (business_id, user_id, channel),
  CONSTRAINT fk_marketing_consents_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_marketing_consents_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS marketing_campaigns (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(150) NOT NULL,
  channel          ENUM('email','sms','whatsapp') NOT NULL,
  subject          VARCHAR(190) NULL,
  body             TEXT NOT NULL,
  audience_filter_json LONGTEXT NULL COMMENT 'Ex. {"tags":["VIP"],"inactive_days":60}' CHECK (audience_filter_json IS NULL OR JSON_VALID(audience_filter_json)),
  promo_code_id    INT UNSIGNED NULL,
  status           ENUM('draft','scheduled','sending','sent','cancelled') NOT NULL DEFAULT 'draft',
  scheduled_at     DATETIME NULL,
  sent_at          DATETIME NULL,
  created_by_user_id INT UNSIGNED NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_marketing_campaigns_public (public_id),
  KEY idx_marketing_campaigns_business (business_id, status),
  CONSTRAINT fk_marketing_campaigns_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_marketing_campaigns_promo FOREIGN KEY (promo_code_id) REFERENCES promo_codes(id) ON DELETE SET NULL,
  CONSTRAINT fk_marketing_campaigns_creator FOREIGN KEY (created_by_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS campaign_recipients (
  campaign_id      INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  notification_id  BIGINT UNSIGNED NULL,
  status           ENUM('queued','sent','failed','opened','clicked','unsubscribed') NOT NULL DEFAULT 'queued',
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (campaign_id, user_id),
  CONSTRAINT fk_campaign_recipients_campaign FOREIGN KEY (campaign_id) REFERENCES marketing_campaigns(id) ON DELETE CASCADE,
  CONSTRAINT fk_campaign_recipients_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_campaign_recipients_notification FOREIGN KEY (notification_id) REFERENCES notification_queue(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
