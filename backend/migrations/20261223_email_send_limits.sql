-- Limite les e-mails du site à 3 envois par adresse sur une fenêtre de 24 heures.
CREATE TABLE IF NOT EXISTS email_send_limits (
  email VARCHAR(254) NOT NULL,
  window_started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (email),
  CONSTRAINT chk_email_send_limits_count CHECK (sent_count <= 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
