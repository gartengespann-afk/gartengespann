<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_smtp.php';

function checkout_env(string $key): string
{
    return api_env($key);
}

function checkout_send_order_email(
    string $email,
    int $orderId,
    float $totalEur,
    string $fullName,
    string $address,
    string $city,
    string $postalCode,
    string $country,
    array $orderItems,
    string $from,
    string $replyTo,
    string $accountHolder,
    string $iban,
    string $bic,
    string $bankName,
    string $receiptUrl,
    string $logoUrl
): bool {
    $esc = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $subject = 'Ihre Bestellung #' . $orderId . ' – Bankverbindung';
    $amount = number_format($totalEur, 2, ',', ' ') . ' EUR';
    $deliveryAddress = trim($address . ', ' . $postalCode . ' ' . $city . ', ' . $country, " ,");
    $bankNameLine = $bankName !== ''
        ? '<tr><td style="padding:8px 0;color:#64748b">Bank</td><td style="padding:8px 0;text-align:right;font-weight:700;color:#0f172a">' . $esc($bankName) . '</td></tr>'
        : '';
    $itemRows = '';
    $textItems = '';
    foreach ($orderItems as $item) {
        $name = $esc((string) $item['product_name']);
        $quantity = (int) $item['quantity'];
        $unitPrice = number_format((float) $item['unit_price_eur'], 2, ',', ' ') . ' EUR';
        $lineTotal = number_format((float) $item['unit_price_eur'] * $quantity, 2, ',', ' ') . ' EUR';
        $itemRows .= '<tr><td style="padding:10px 8px;border-bottom:1px solid #dce7df;color:#0f172a">' . $name . '</td>'
            . '<td style="padding:10px 8px;border-bottom:1px solid #dce7df;text-align:center;color:#52615a">' . $quantity . '</td>'
            . '<td style="padding:10px 8px;border-bottom:1px solid #dce7df;text-align:right;color:#52615a">' . $esc($unitPrice) . '</td>'
            . '<td style="padding:10px 8px;border-bottom:1px solid #dce7df;text-align:right;font-weight:700;color:#0f172a">' . $esc($lineTotal) . '</td></tr>';
        $textItems .= '- ' . (string) $item['product_name'] . ' | Menge: ' . $quantity
            . ' | Einzelpreis: ' . $unitPrice . ' | Gesamt: ' . $lineTotal . "\n";
    }

    $body = '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
        . '<title>' . $esc($subject) . '</title></head><body style="margin:0;padding:0;background:#f4f7f5;font-family:Arial,Helvetica,sans-serif;color:#1f2937">'
        . '<div style="display:none;max-height:0;overflow:hidden">Ihre Bestellung ist registriert. Bitte führen Sie die Überweisung mit den Angaben unten aus.</div>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f7f5"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #dce7df">'
        . '<tr><td style="background:#2d4b73;padding:26px 32px;color:#ffffff">'
        . '<img src="' . $esc($logoUrl) . '" alt="GARTEN-GESPANN" width="52" height="52" style="display:block;width:52px;height:52px;object-fit:contain;background:transparent;margin-bottom:12px">'
        . '<div style="font-size:14px;font-weight:700;letter-spacing:1px;text-transform:uppercase">GARTEN-GESPANN</div>'
        . '<div style="margin-top:8px;font-size:26px;font-weight:700">Vielen Dank für Ihre Bestellung!</div></td></tr>'
        . '<tr><td style="padding:32px">'
        . '<p style="margin:0 0 18px;font-size:16px;line-height:1.6">Hallo ' . $esc($fullName) . ',</p>'
        . '<p style="margin:0 0 18px;font-size:16px;line-height:1.6">Ihre Bestellung <strong>#' . $orderId . '</strong> wurde registriert, ist aber noch nicht abgeschlossen.</p>'
        . '<div style="background:#fff4e8;border-left:4px solid #ee8b26;padding:16px 18px;margin:22px 0;border-radius:8px"><strong style="font-size:17px;color:#2d4b73">Letzter Schritt: Überweisung durchführen</strong><br><span style="font-size:14px;line-height:1.6;color:#52615a">Bitte nutzen Sie die Angaben unten und verwenden Sie Ihre Bestellnummer als Verwendungszweck.</span></div>'
        . '<h2 style="margin:24px 0 10px;font-size:18px;color:#2d4b73">Lieferadresse</h2>'
        . '<div style="padding:15px 18px;border:1px solid #dce7df;border-radius:12px;background:#fbfcfb;font-size:15px;line-height:1.7">' . $esc($deliveryAddress) . '</div>'
        . '<h2 style="margin:24px 0 10px;font-size:18px;color:#2d4b73">Ihre Artikel</h2>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #dce7df;border-radius:12px;border-collapse:collapse">'
        . '<tr><th style="padding:10px 8px;background:#edf2f7;text-align:left;font-size:12px;color:#52615a">Artikel</th><th style="padding:10px 8px;background:#edf2f7;text-align:center;font-size:12px;color:#52615a">Menge</th><th style="padding:10px 8px;background:#edf2f7;text-align:right;font-size:12px;color:#52615a">Einzelpreis</th><th style="padding:10px 8px;background:#edf2f7;text-align:right;font-size:12px;color:#52615a">Gesamt</th></tr>'
        . $itemRows . '</table>'
        . '<div style="margin-top:14px;text-align:right;font-size:18px;font-weight:700;color:#2d4b73">Gesamtbetrag: ' . $esc($amount) . '</div>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-top:24px;border:1px solid #dce7df;border-radius:12px;background:#fbfcfb">'
        . '<tr><td style="padding:18px 20px"><div style="font-size:13px;color:#64748b;text-transform:uppercase;letter-spacing:.6px">Bankverbindung</div>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-top:10px">'
        . '<tr><td style="padding:8px 0;color:#64748b">Kontoinhaber</td><td style="padding:8px 0;text-align:right;font-weight:700;color:#0f172a">' . $esc($accountHolder) . '</td></tr>'
        . '<tr><td style="padding:8px 0;color:#64748b">IBAN</td><td style="padding:8px 0;text-align:right;font-weight:700;color:#0f172a">' . $esc($iban) . '</td></tr>'
        . '<tr><td style="padding:8px 0;color:#64748b">BIC</td><td style="padding:8px 0;text-align:right;font-weight:700;color:#0f172a">' . $esc($bic) . '</td></tr>'
        . $bankNameLine
        . '<tr><td style="padding:8px 0;color:#64748b">Betrag</td><td style="padding:8px 0;text-align:right;font-weight:700;color:#0f172a">' . $esc($amount) . '</td></tr>'
        . '<tr><td style="padding:8px 0;color:#64748b">Verwendungszweck</td><td style="padding:8px 0;text-align:right;font-weight:700;color:#0f172a">Bestellung #' . $orderId . '</td></tr>'
        . '</table></td></tr></table>'
        . '<div style="margin-top:24px;text-align:center"><a href="' . $esc($receiptUrl) . '" style="display:inline-block;padding:13px 22px;background:#ee8b26;color:#ffffff;text-decoration:none;font-weight:700;border-radius:8px">Bestellbeleg herunterladen</a></div>'
        . '<p style="margin:22px 0 0;font-size:14px;line-height:1.7;color:#52615a"><strong>Reservierung:</strong> Bitte bezahlen Sie möglichst schnell, damit Ihre Artikel reserviert bleiben.</p>'
        . '<p style="margin:18px 0 0;font-size:14px;line-height:1.7;color:#52615a">Sobald die Zahlung eingegangen ist, bereiten und versenden wir Ihre Bestellung. Bei Fragen erreichen Sie uns unter <a href="mailto:' . $esc($replyTo) . '" style="color:#2d4b73">' . $esc($replyTo) . '</a>.</p>'
        . '<p style="margin:24px 0 0;font-size:15px;line-height:1.6">Vielen Dank für Ihr Vertrauen,<br><strong>Ihr Team von GARTEN-GESPANN</strong></p>'
        . '</td></tr><tr><td style="padding:18px 32px;background:#f7faf8;font-size:12px;line-height:1.6;color:#64748b;text-align:center">GARTEN-GESPANN · Diese E-Mail enthält die Informationen zur Finalisierung Ihrer Bestellung.</td></tr>'
        . '</table></td></tr></table></body></html>';
    $textBody = "Hallo {$fullName},\n\nIhre Bestellung #{$orderId} wurde registriert, ist aber noch nicht abgeschlossen.\n\n"
        . "Lieferadresse\n{$deliveryAddress}\n\nIhre Artikel\n{$textItems}\n"
        . "Gesamtbetrag: {$amount}\n\nBankverbindung\nKontoinhaber: {$accountHolder}\nIBAN: {$iban}\nBIC: {$bic}\n"
        . ($bankName !== '' ? "Bank: {$bankName}\n" : '')
        . "Verwendungszweck: Bestellung #{$orderId}\n\n"
        . "Bitte führen Sie die Überweisung aus. Sobald die Zahlung eingegangen ist, bereiten und versenden wir Ihre Bestellung.\n"
        . "Bestellbeleg herunterladen: {$receiptUrl}\n\n"
        . "Bei Fragen: {$replyTo}\n\nVielen Dank für Ihr Vertrauen,\nIhr Team von GARTEN-GESPANN";

    try {
        smtp_send_authenticated($email, $from, $replyTo, $subject, $body, $textBody);
        return true;
    } catch (Throwable $error) {
        error_log('Erreur SMTP pour la commande #' . $orderId . ' : ' . $error->getMessage());
        return false;
    }
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'POST') {
    header('Allow: POST');
    api_json(['message' => 'Méthode non autorisée.'], 405);
}

api_require_csrf();
$input = api_input();

$email = trim((string) ($input['email'] ?? ''));
$fullName = trim((string) ($input['full_name'] ?? ''));
$address = trim((string) ($input['address'] ?? ''));
$city = trim((string) ($input['city'] ?? ''));
$postalCode = trim((string) ($input['postal_code'] ?? ''));
$country = trim((string) ($input['country'] ?? ''));
$phone = trim((string) ($input['phone'] ?? ''));
$notes = trim((string) ($input['notes'] ?? ''));
$items = $input['items'] ?? null;
$orderEmailFrom = checkout_env('ORDER_EMAIL_FROM') ?: checkout_env('MAIL_FROM');
$orderEmailReplyTo = checkout_env('ORDER_EMAIL_REPLY_TO');

if (
    !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 ||
    $fullName === '' || strlen($fullName) > 201 ||
    $address === '' || strlen($address) > 255 ||
    $city === '' || strlen($city) > 120 ||
    $postalCode === '' || strlen($postalCode) > 32 ||
    $country === '' || strlen($country) > 120 ||
    strlen($phone) > 40 ||
    !is_array($items) || count($items) === 0 || count($items) > 100
) {
    api_json(['message' => 'Vérifiez les informations de commande et votre panier.'], 422);
}

$emailConfiguration = [
    'ORDER_EMAIL_FROM' => $orderEmailFrom,
    'ORDER_EMAIL_REPLY_TO' => $orderEmailReplyTo,
];
$missingConfiguration = [];
foreach ($emailConfiguration as $key => $value) {
    $invalidEmail = (
        ($key === 'ORDER_EMAIL_FROM' || $key === 'ORDER_EMAIL_REPLY_TO')
        && !filter_var($value, FILTER_VALIDATE_EMAIL)
    );
    if ($value === '' || $invalidEmail) {
        $missingConfiguration[] = $key;
    }
}
if ($missingConfiguration !== []) {
    api_json([
        'message' => 'La configuration de l’e-mail bancaire est incomplète.',
        'missingVariables' => $missingConfiguration,
    ], 500);
}

$pdo = api_db();
$user = api_current_user();

try {
    $bankSettingsStatement = $pdo->prepare(
        'SELECT account_holder, iban, bic, bank_name
         FROM bank_settings
         WHERE id = 1
         LIMIT 1'
    );
    $bankSettingsStatement->execute();
    $bankSettings = $bankSettingsStatement->fetch();
    if (
        !$bankSettings ||
        trim((string) $bankSettings['account_holder']) === '' ||
        trim((string) $bankSettings['iban']) === '' ||
        trim((string) $bankSettings['bic']) === ''
    ) {
        api_json(['message' => 'Les informations bancaires ne sont pas configurées.'], 500);
    }

    $pdo->beginTransaction();

    $orderItems = [];
    $totalEur = 0.0;

    $productStatement = $pdo->prepare(
        'SELECT id, name_fr, name_de, name_en, price_eur
         FROM products
         WHERE slug = :slug AND is_active = 1
         LIMIT 1'
    );

    foreach ($items as $item) {
        if (!is_array($item)) {
            $pdo->rollBack();
            api_json(['message' => 'Votre panier contient un article invalide.'], 422);
        }

        $slug = trim((string) ($item['slug'] ?? ''));
        $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
        if ($slug === '' || strlen($slug) > 190 || $quantity === false || $quantity < 1 || $quantity > 999) {
            $pdo->rollBack();
            api_json(['message' => 'Votre panier contient un article invalide.'], 422);
        }

        $productStatement->execute(['slug' => $slug]);
        $product = $productStatement->fetch();
        $productStatement->closeCursor();
        if (!$product) {
            $pdo->rollBack();
            api_json(['message' => 'Un produit de votre panier est introuvable ou indisponible.'], 404);
        }

        $unitPrice = (float) $product['price_eur'];
        $productName = (string) ($product['name_de'] ?: ($product['name_en'] ?: ($product['name_fr'] ?: $slug)));
        $lineTotal = $unitPrice * $quantity;
        $totalEur += $lineTotal;

        $orderItems[] = [
            'product_id' => (int) $product['id'],
            'product_name' => $productName,
            'unit_price_eur' => $unitPrice,
            'quantity' => $quantity,
        ];
    }

    $totalEur = round($totalEur, 2);
    if ($totalEur <= 0) {
        $pdo->rollBack();
        api_json(['message' => 'Le montant de la commande est invalide.'], 422);
    }

    $receiptToken = bin2hex(random_bytes(32));
    $orderInsert = $pdo->prepare(
        'INSERT INTO orders (user_id, email, full_name, address, city, postal_code, country, phone, notes, status, receipt_token, total_eur)
         VALUES (:user_id, :email, :full_name, :address, :city, :postal_code, :country, :phone, :notes, :status, :receipt_token, :total_eur)'
    );
    $orderInsert->execute([
        'user_id' => $user['id'] ?? null,
        'email' => $email,
        'full_name' => $fullName,
        'address' => $address,
        'city' => $city,
        'postal_code' => $postalCode,
        'country' => $country,
        'phone' => $phone !== '' ? $phone : null,
        'notes' => $notes !== '' ? $notes : null,
        'status' => 'pending_payment',
        'receipt_token' => $receiptToken,
        'total_eur' => $totalEur,
    ]);

    $orderId = (int) $pdo->lastInsertId();
    $invoiceNumber = 'FAC-' . date('Y') . '-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
    $invoiceInsert = $pdo->prepare(
        'INSERT INTO invoices (order_id, invoice_number, status, total_eur)
         VALUES (:order_id, :invoice_number, :status, :total_eur)'
    );
    $invoiceInsert->execute([
        'order_id' => $orderId,
        'invoice_number' => $invoiceNumber,
        'status' => 'issued',
        'total_eur' => $totalEur,
    ]);

    $itemInsert = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, unit_price_eur, quantity)
         VALUES (:order_id, :product_id, :product_name, :unit_price_eur, :quantity)'
    );
    foreach ($orderItems as $orderItem) {
        $itemInsert->execute([
            'order_id' => $orderId,
            'product_id' => $orderItem['product_id'],
            'product_name' => $orderItem['product_name'],
            'unit_price_eur' => $orderItem['unit_price_eur'],
            'quantity' => $orderItem['quantity'],
        ]);
    }

    $frontendOrigin = rtrim(api_env('FRONTEND_ORIGIN'), '/');
    if ($frontendOrigin === '') {
        $pdo->rollBack();
        api_json(['message' => 'La configuration de l’adresse du site est incomplète.'], 500);
    }
    $receiptUrl = $frontendOrigin . '/api/receipt.php?order=' . $orderId
        . '&token=' . rawurlencode($receiptToken);
    $logoUrl = $frontendOrigin . '/Ic%C3%B4ne_Bout.png';

    if (!checkout_send_order_email(
        $email,
        $orderId,
        $totalEur,
        $fullName,
        $address,
        $city,
        $postalCode,
        $country,
        $orderItems,
        $orderEmailFrom,
        $orderEmailReplyTo,
        (string) $bankSettings['account_holder'],
        (string) $bankSettings['iban'],
        (string) $bankSettings['bic'],
        (string) $bankSettings['bank_name'],
        $receiptUrl,
        $logoUrl
    )) {
        $pdo->rollBack();
        error_log('Impossible d’envoyer l’e-mail bancaire pour la commande #' . $orderId . '.');
        api_json(['message' => 'La commande n’a pas pu être finalisée car l’e-mail n’a pas pu être envoyé.'], 500);
    }

    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Échec de création de commande : ' . $error->getMessage());
    api_json(['message' => 'La commande n’a pas pu être enregistrée. Réessayez plus tard.'], 500);
}

api_json([
    'orderId' => $orderId,
    'confirmationUrl' => '/order-confirmation?order=' . $orderId,
    'emailSent' => true,
]);
