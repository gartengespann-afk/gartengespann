<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    api_json(['message' => 'Méthode non autorisée.'], 405);
}

$invoiceId = filter_var($_GET['invoice_id'] ?? null, FILTER_VALIDATE_INT);
if ($invoiceId === false || $invoiceId < 1) {
    api_json(['message' => 'La facture demandée est invalide.'], 422);
}

$user = api_current_user();
if ($user === null) {
    api_json(['message' => 'Connectez-vous pour télécharger cette facture.'], 401);
}

$pdo = api_db();
$invoiceStatement = $pdo->prepare(
    'SELECT i.id, i.invoice_number, i.status, i.total_eur, i.issued_at,
            o.id AS order_id, o.email, o.full_name, o.address, o.city, o.postal_code, o.country
     FROM invoices i
     INNER JOIN orders o ON o.id = i.order_id
     WHERE i.id = :invoice_id AND o.user_id = :user_id
     LIMIT 1'
);
$invoiceStatement->execute([
    'invoice_id' => $invoiceId,
    'user_id' => $user['id'],
]);
$invoice = $invoiceStatement->fetch();
if (!$invoice) {
    api_json(['message' => 'Facture introuvable.'], 404);
}

$itemsStatement = $pdo->prepare(
    'SELECT product_name, quantity, unit_price_eur
     FROM order_items
     WHERE order_id = :order_id
     ORDER BY id ASC'
);
$itemsStatement->execute(['order_id' => (int) $invoice['order_id']]);
$items = $itemsStatement->fetchAll();

$esc = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$frontendOrigin = rtrim(api_env('FRONTEND_ORIGIN'), '/');
$logoUrl = $frontendOrigin !== '' ? $frontendOrigin . '/Ic%C3%B4ne_Bout.png' : '';
$deliveryAddress = trim(
    (string) $invoice['address'] . ', ' . (string) $invoice['postal_code'] . ' '
        . (string) $invoice['city'] . ', ' . (string) $invoice['country'],
    " ,"
);

$rows = '';
foreach ($items as $item) {
    $quantity = (int) $item['quantity'];
    $unitPrice = (float) $item['unit_price_eur'];
    $lineTotal = $unitPrice * $quantity;
    $rows .= '<tr><td>' . $esc((string) $item['product_name']) . '</td>'
        . '<td style="text-align:center">' . $quantity . '</td>'
        . '<td style="text-align:right">' . number_format($unitPrice, 2, ',', ' ') . ' EUR</td>'
        . '<td style="text-align:right;font-weight:700">' . number_format($lineTotal, 2, ',', ' ') . ' EUR</td></tr>';
}

$invoiceNumber = $esc((string) $invoice['invoice_number']);
$html = '<!doctype html><html lang="de"><head><meta charset="utf-8">'
    . '<meta name="viewport" content="width=device-width"><title>Rechnung ' . $invoiceNumber . '</title>'
    . '<style>body{margin:0;background:#f4f7f5;font-family:Arial,Helvetica,sans-serif;color:#1f2937}'
    . '.wrap{max-width:760px;margin:24px auto;background:#fff;border:1px solid #dce7df;border-radius:18px;overflow:hidden}'
    . '.head{background:#2d4b73;color:#fff;padding:28px 32px}.brand{font-weight:700;letter-spacing:1px;text-transform:uppercase}'
    . '.head h1{margin:10px 0 0;font-size:28px}.content{padding:32px}.card{border:1px solid #dce7df;border-radius:12px;padding:18px;background:#fbfcfb}'
    . 'table{width:100%;border-collapse:collapse;margin-top:18px}th{background:#edf2f7;color:#52615a;text-align:left;padding:10px 8px;font-size:12px}'
    . 'td{padding:11px 8px;border-bottom:1px solid #dce7df;font-size:14px}.total{text-align:right;font-size:19px;font-weight:700;color:#2d4b73;margin-top:18px}'
    . '.footer{background:#f7faf8;padding:18px 32px;color:#64748b;font-size:12px;text-align:center}'
    . '@media print{body{background:#fff}.wrap{margin:0;border:none}.head{print-color-adjust:exact;-webkit-print-color-adjust:exact}}</style></head>'
    . '<body><div class="wrap"><div class="head">'
    . ($logoUrl !== '' ? '<img src="' . $esc($logoUrl) . '" alt="GARTEN-GESPANN" width="52" height="52" style="display:block;width:52px;height:52px;object-fit:contain;margin-bottom:12px">' : '')
    . '<div class="brand">GARTEN-GESPANN</div><h1>Rechnung ' . $invoiceNumber . '</h1></div>'
    . '<div class="content"><p>Rechnung zur Bestellung #' . (int) $invoice['order_id'] . '</p>'
    . '<div class="card"><strong>Kunde:</strong> ' . $esc((string) $invoice['full_name']) . '<br>'
    . '<strong>E-Mail:</strong> ' . $esc((string) $invoice['email']) . '<br>'
    . '<strong>Lieferadresse:</strong> ' . $esc($deliveryAddress) . '<br>'
    . '<strong>Ausgestellt am:</strong> ' . $esc((string) $invoice['issued_at']) . '</div>'
    . '<table><thead><tr><th>Artikel</th><th style="text-align:center">Menge</th><th style="text-align:right">Einzelpreis</th><th style="text-align:right">Gesamt</th></tr></thead><tbody>'
    . $rows . '</tbody></table><div class="total">Rechnungsbetrag: '
    . number_format((float) $invoice['total_eur'], 2, ',', ' ') . ' EUR</div>'
    . '<p style="margin-top:24px;color:#52615a;font-size:14px">Diese Rechnung wurde für Ihre Bestellung erstellt.</p>'
    . '</div><div class="footer">GARTEN-GESPANN · Rechnung</div></div></body></html>';

header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $invoiceNumber . '.html"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
echo $html;
