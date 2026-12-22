-- SYNKRA — photos envoyées par les entreprises : couverture, galerie et photo de chaque prestation.
-- Sans danger si le fichier est importé plusieurs fois. Aucune donnée n'est effacée.
-- Sur XAMPP, la page « Mes photos » l'applique toute seule la première fois.
CREATE TABLE IF NOT EXISTS business_photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id INT UNSIGNED NOT NULL,
  kind VARCHAR(20) NOT NULL COMMENT 'cover, gallery, ou type de prestation : car, dish, menu, chef_dish, item, experience, service, room',
  offer_id INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Identifiant de la prestation (0 pour cover et gallery)',
  path VARCHAR(190) NOT NULL,
  caption VARCHAR(120) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_business_photos_path (path),
  KEY idx_business_photos_offer (kind, offer_id),
  KEY idx_business_photos_business (business_id, kind),
  CONSTRAINT fk_business_photos_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
