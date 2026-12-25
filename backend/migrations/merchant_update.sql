-- Ajoute uniquement les colonnes Merchant Center encore absentes.
-- Aucun produit, prix ou stock n'est inséré, supprimé ou modifié.

DELIMITER //

DROP PROCEDURE IF EXISTS add_missing_merchant_columns//

CREATE PROCEDURE add_missing_merchant_columns()
BEGIN
  IF NOT EXISTS (
    SELECT 1
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'products'
      AND column_name = 'brand'
  ) THEN
    ALTER TABLE products ADD COLUMN brand VARCHAR(255) NULL;
  END IF;

  IF NOT EXISTS (
    SELECT 1
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'products'
      AND column_name = 'gtin'
  ) THEN
    ALTER TABLE products ADD COLUMN gtin VARCHAR(14) NULL;
  END IF;

  IF NOT EXISTS (
    SELECT 1
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'products'
      AND column_name = 'mpn'
  ) THEN
    ALTER TABLE products ADD COLUMN mpn VARCHAR(255) NULL;
  END IF;

  IF NOT EXISTS (
    SELECT 1
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'products'
      AND column_name = 'merchant_condition'
  ) THEN
    ALTER TABLE products ADD COLUMN merchant_condition VARCHAR(20) NULL;
  END IF;

  IF NOT EXISTS (
    SELECT 1
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'products'
      AND column_name = 'identifier_exists'
  ) THEN
    ALTER TABLE products ADD COLUMN identifier_exists TINYINT(1) NULL;
  END IF;

  IF NOT EXISTS (
    SELECT 1
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'products'
      AND column_name = 'is_bundle'
  ) THEN
    ALTER TABLE products ADD COLUMN is_bundle TINYINT(1) NULL;
  END IF;
END//

DELIMITER ;

CALL add_missing_merchant_columns();
DROP PROCEDURE IF EXISTS add_missing_merchant_columns;

-- Mise à jour des produits par external_id provenant du seed SQL.

START TRANSACTION;

UPDATE products SET brand = 'UNITRAILER', gtin = NULL, mpn = 'SOLID 300/2', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-1';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-2';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-3';
UPDATE products SET brand = 'UNITRAILER', gtin = NULL, mpn = 'MOTO 2', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-4';
UPDATE products SET brand = 'UNITRAILER', gtin = NULL, mpn = 'Garden Trailer 200 Kipp', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-5';
UPDATE products SET brand = 'UNITRAILER', gtin = NULL, mpn = 'TASKER 400/3C', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-6';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-7';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-8';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-9';
UPDATE products SET brand = 'UNITRAILER', gtin = NULL, mpn = 'Garden Trailer 201 Kipp', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-10';
UPDATE products SET brand = 'UNITRAILER', gtin = NULL, mpn = 'Garden Trailer 201 Kipp', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-11';
UPDATE products SET brand = 'ALPINA', gtin = '8008984799813', mpn = '2T0053404/A18', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-12';
UPDATE products SET brand = 'ALPINA', gtin = NULL, mpn = 'AT2 72 A', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-13';
UPDATE products SET brand = 'ALPINA', gtin = '8008984851177', mpn = '2T0510404/A22', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-14';
UPDATE products SET brand = 'ALPINA', gtin = '8008984851337', mpn = '2T2000404/A22', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-15';
UPDATE products SET brand = 'Black Edition', gtin = '8008984858572', mpn = '2T2111484/BOR', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-16';
UPDATE products SET brand = 'Castelgarden', gtin = '8008984851719', mpn = '2T0610473/C22', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-17';
UPDATE products SET brand = 'Castelgarden', gtin = '8008984851245', mpn = '2T2100473/C22', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-18';
UPDATE products SET brand = 'Castelgarden', gtin = '8008984850279', mpn = '2T0070473/C21', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-19';
UPDATE products SET brand = 'Honda', gtin = '3573390013556', mpn = 'HF2317HME', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-20';
UPDATE products SET brand = 'Honda', gtin = NULL, mpn = 'HF2417K5HM', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-21';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = '970622401', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-22';
UPDATE products SET brand = 'Husqvarna', gtin = '7391736549592', mpn = '967178402', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-23';
UPDATE products SET brand = 'Husqvarna', gtin = '7392930759947', mpn = '970542901', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-24';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = 'R 316TX AWD', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-25';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = '960510189', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-26';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = '960510190', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-27';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = 'TC 238TX', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-28';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = 'TC 242T', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-29';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = 'TS 146TXD', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-30';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = '960410451', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-31';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = 'R 214C', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-32';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = '967846601', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-33';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = 'R 214C', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-34';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = '970542301', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-35';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = '970542301', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-36';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = '970542401', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-37';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = 'TC 242T', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = TRUE WHERE external_id = 'prod-38';
UPDATE products SET brand = 'Husqvarna', gtin = NULL, mpn = '960510189', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-39';
UPDATE products SET brand = 'Husqvarna', gtin = '7392930964549', mpn = 'Z454X', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-40';
UPDATE products SET brand = 'Husqvarna', gtin = '9145368974196', mpn = '967665704', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-41';
UPDATE products SET brand = 'MTD', gtin = '4008423872361', mpn = '60 RDE', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-42';
UPDATE products SET brand = 'MTD', gtin = '4008423873429', mpn = '76 RDE', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-43';
UPDATE products SET brand = 'MTD', gtin = NULL, mpn = 'MTD 92', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-44';
UPDATE products SET brand = 'MTD', gtin = NULL, mpn = 'MTD 96', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-45';
UPDATE products SET brand = 'Shindaiwa', gtin = '4934110711913', mpn = '431SX-40', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-46';
UPDATE products SET brand = 'Dolmar', gtin = '4002829836255', mpn = 'PS-6100', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-47';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-48';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-49';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-50';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-51';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-52';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-53';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-54';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-55';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-56';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-57';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-58';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-59';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-60';
UPDATE products SET brand = NULL, gtin = NULL, mpn = NULL, merchant_condition = 'new', identifier_exists = FALSE, is_bundle = FALSE WHERE external_id = 'prod-61';
UPDATE products SET brand = 'Wamsler', gtin = NULL, mpn = 'W2000108100025', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-62';
UPDATE products SET brand = 'Sannover', gtin = NULL, mpn = 'Dita14', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-63';
UPDATE products SET brand = 'ACCENTE', gtin = '4007871637225', mpn = 'UNI-1963 4.0', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-64';
UPDATE products SET brand = 'Hanseatic', gtin = '4262489960268', mpn = 'Santos', merchant_condition = 'new', identifier_exists = TRUE, is_bundle = FALSE WHERE external_id = 'prod-65';

COMMIT;
