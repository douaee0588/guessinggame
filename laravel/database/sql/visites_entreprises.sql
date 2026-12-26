-- SYNKRA — visites de chaque entreprise, pour les statistiques de son propriétaire.
-- Sans danger si le fichier est importé plusieurs fois. Aucune donnée n'est effacée.
-- Une ligne par personne, par entreprise et par jour. Aucune adresse IP : « visitor » est un numéro au hasard.
CREATE TABLE IF NOT EXISTS business_visits (
  business_id INT UNSIGNED NOT NULL,
  visit_day DATE NOT NULL,
  visitor CHAR(32) NOT NULL,
  user_id INT UNSIGNED NULL,
  pages INT UNSIGNED NOT NULL DEFAULT 1,
  last_seen_at DATETIME NOT NULL,
  PRIMARY KEY (business_id, visit_day, visitor),
  KEY idx_business_visits_user (business_id, user_id),
  CONSTRAINT fk_business_visits_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_business_visits_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
