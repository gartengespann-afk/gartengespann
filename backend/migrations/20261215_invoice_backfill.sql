-- Crée une facture persistante pour les commandes déjà enregistrées.
INSERT IGNORE INTO invoices (order_id, invoice_number, status, total_eur, issued_at)
SELECT
  o.id,
  CONCAT('FAC-', YEAR(o.created_at), '-', LPAD(o.id, 6, '0')),
  'issued',
  o.total_eur,
  o.created_at
FROM orders o
LEFT JOIN invoices i ON i.order_id = o.id
WHERE i.id IS NULL;
