-- Coordonnées bancaires modifiables depuis la base de données.
CREATE TABLE IF NOT EXISTS bank_settings (
  id TINYINT UNSIGNED NOT NULL DEFAULT 1,
  account_holder VARCHAR(255) NOT NULL,
  iban VARCHAR(34) NOT NULL,
  bic VARCHAR(11) NOT NULL,
  bank_name VARCHAR(255) NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT chk_bank_settings_id CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO bank_settings (id, account_holder, iban, bic, bank_name)
VALUES (1, 'Jean Exemple', 'DE00000000000000000000', 'EXAMPLEDE', 'Banque Exemple');

-- Jeton privé permettant de télécharger le Bestellbeleg depuis le lien de l'e-mail.
ALTER TABLE orders
  ADD COLUMN receipt_token VARCHAR(64) NULL AFTER status,
  ADD UNIQUE KEY uq_orders_receipt_token (receipt_token);
