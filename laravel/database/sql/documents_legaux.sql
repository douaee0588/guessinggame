-- SYNKRA — documents légaux obligatoires et résultat du contrôle automatique.
-- Sans danger si le fichier est importé plusieurs fois. Aucune donnée n'est effacée.
-- Sur XAMPP, la page « Documents légaux » l'applique toute seule la première fois.
ALTER TABLE business_documents MODIFY document_type
  ENUM('commercial_registration','professional_certificate','supporting_document','identity_card','tax_certificate') NOT NULL;

CREATE TABLE IF NOT EXISTS business_document_checks (
  document_id INT UNSIGNED PRIMARY KEY,
  reader ENUM('pdf','photo') NOT NULL,
  keywords VARCHAR(500) NOT NULL,
  notes VARCHAR(1000) NOT NULL DEFAULT '',
  checked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_business_document_checks_document FOREIGN KEY (document_id) REFERENCES business_documents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
