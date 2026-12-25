-- SYNKRA — administration : visites de la plateforme et réclamations.
-- Sans danger si le fichier est importé plusieurs fois. Aucune donnée n'est effacée.

-- Une ligne par personne et par jour. Aucune adresse IP : « visitor » est un numéro au hasard.
CREATE TABLE IF NOT EXISTS platform_visits (
  visit_day DATE NOT NULL,
  visitor CHAR(32) NOT NULL,
  user_id INT UNSIGNED NULL,
  pages INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (visit_day, visitor),
  KEY idx_platform_visits_user (user_id, visit_day),
  CONSTRAINT fk_platform_visits_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS complaints (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(36) NOT NULL UNIQUE,
  user_id INT UNSIGNED NOT NULL,
  business_id INT UNSIGNED NULL,
  category ENUM('order','payment','behaviour','technical','other') NOT NULL,
  subject VARCHAR(150) NOT NULL,
  message VARCHAR(2000) NOT NULL,
  status ENUM('new','in_progress','resolved') NOT NULL DEFAULT 'new',
  admin_reply VARCHAR(2000) NULL,
  replied_by_user_id INT UNSIGNED NULL,
  replied_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_complaints_status (status, created_at),
  KEY idx_complaints_user (user_id, created_at),
  CONSTRAINT fk_complaints_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_complaints_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE SET NULL,
  CONSTRAINT fk_complaints_admin FOREIGN KEY (replied_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
