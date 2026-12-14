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
    string $from,
    string $replyTo,
    string $accountHolder,
    string $iban,
    string $bic,
    string $bankName
): bool {
    $esc = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $subject = 'Votre commande #' . $orderId . ' – coordonnées bancaires';
    $amount = number_format($totalEur, 2, ',', ' ') . ' €';
    $bankNameLine = $bankName !== '' ? '<tr><td style="padding:8px 0;color:#64748b">Banque</td><td style="padding:8px 0;text-align:right;font-weight:700;color:#0f172a">' . $esc($bankName) . '</td></tr>' : '';
    $body = '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
        . '<title>' . $esc($subject) . '</title></head><body style="margin:0;padding:0;background:#f4f7f5;font-family:Arial,Helvetica,sans-serif;color:#1f2937">'
        . '<div style="display:none;max-height:0;overflow:hidden">Votre commande est enregistrée. Effectuez le virement avec les coordonnées ci-dessous.</div>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f7f5"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #dce7df">'
        . '<tr><td style="background:#24543a;padding:26px 32px;color:#ffffff"><div style="font-size:14px;font-weight:700;letter-spacing:1px;text-transform:uppercase">GARTEN-GESPANN</div><div style="margin-top:8px;font-size:26px;font-weight:700">Merci pour votre commande !</div></td></tr>'
        . '<tr><td style="padding:32px">'
        . '<p style="margin:0 0 18px;font-size:16px;line-height:1.6">Bonjour,</p>'
        . '<p style="margin:0 0 18px;font-size:16px;line-height:1.6">Votre commande <strong>#' . $orderId . '</strong> a bien été enregistrée, mais elle n’est pas encore finalisée.</p>'
        . '<div style="background:#eef8f1;border-left:4px solid #2f7d4c;padding:16px 18px;margin:22px 0;border-radius:8px"><strong style="font-size:17px;color:#24543a">Dernière étape : effectuez votre virement</strong><br><span style="font-size:14px;line-height:1.6;color:#3f5148">Utilisez les coordonnées ci-dessous et indiquez la référence de votre commande.</span></div>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #dce7df;border-radius:12px;background:#fbfcfb">'
        . '<tr><td style="padding:18px 20px"><div style="font-size:13px;color:#64748b;text-transform:uppercase;letter-spacing:.6px">Coordonnées bancaires</div>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-top:10px">'
        . '<tr><td style="padding:8px 0;color:#64748b">Titulaire</td><td style="padding:8px 0;text-align:right;font-weight:700;color:#0f172a">' . $esc($accountHolder) . '</td></tr>'
        . '<tr><td style="padding:8px 0;color:#64748b">IBAN</td><td style="padding:8px 0;text-align:right;font-weight:700;color:#0f172a">' . $esc($iban) . '</td></tr>'
        . '<tr><td style="padding:8px 0;color:#64748b">BIC</td><td style="padding:8px 0;text-align:right;font-weight:700;color:#0f172a">' . $esc($bic) . '</td></tr>'
        . $bankNameLine
        . '<tr><td style="padding:8px 0;color:#64748b">Montant</td><td style="padding:8px 0;text-align:right;font-weight:700;color:#0f172a">' . $esc($amount) . '</td></tr>'
        . '<tr><td style="padding:8px 0;color:#64748b">Référence</td><td style="padding:8px 0;text-align:right;font-weight:700;color:#0f172a">Commande #' . $orderId . '</td></tr>'
        . '</table></td></tr></table>'
        . '<h2 style="margin:26px 0 12px;font-size:18px;color:#24543a">Ce qu’il vous reste à faire</h2>'
        . '<ol style="margin:0;padding-left:22px;font-size:15px;line-height:1.7"><li>Effectuez le virement avec les coordonnées ci-dessus.</li><li>Indiquez <strong>Commande #' . $orderId . '</strong> comme référence.</li><li>Dès réception du paiement, nous préparons et expédions votre commande.</li></ol>'
        . '<p style="margin:22px 0 0;font-size:14px;line-height:1.7;color:#52615a"><strong>Réservation :</strong> nous vous conseillons de régler dans les plus brefs délais afin que vos articles restent réservés.</p>'
        . '<p style="margin:18px 0 0;font-size:14px;line-height:1.7;color:#52615a">Vous ne trouvez pas cet e-mail ? Vérifiez vos courriers indésirables. Pour toute question, contactez-nous à <a href="mailto:' . $esc($replyTo) . '" style="color:#24543a">' . $esc($replyTo) . '</a>.</p>'
        . '<p style="margin:24px 0 0;font-size:15px;line-height:1.6">Merci pour votre confiance,<br><strong>L’équipe GARTEN-GESPANN</strong></p>'
        . '</td></tr><tr><td style="padding:18px 32px;background:#f7faf8;font-size:12px;line-height:1.6;color:#64748b;text-align:center">GARTEN-GESPANN · Cet e-mail contient les informations nécessaires pour finaliser votre commande.</td></tr>'
        . '</table></td></tr></table></body></html>';
    $textBody = "Bonjour,\n\nVotre commande #{$orderId} a bien été enregistrée, mais elle n'est pas encore finalisée.\n\n"
        . "Coordonnées bancaires\nTitulaire : {$accountHolder}\nIBAN : {$iban}\nBIC : {$bic}\n"
        . ($bankName !== '' ? "Banque : {$bankName}\n" : '')
        . "Montant : {$amount}\nRéférence : Commande #{$orderId}\n\n"
        . "Effectuez le virement avec cette référence. Dès réception du paiement, nous préparons et expédions votre commande.\n"
        . "Nous vous conseillons de régler dans les plus brefs délais afin que vos articles restent réservés.\n\n"
        . "Pour toute question : {$replyTo}\n\nMerci pour votre confiance,\nL'équipe GARTEN-GESPANN";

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
$bankAccountHolder = checkout_env('BANK_ACCOUNT_HOLDER');
$bankIban = checkout_env('BANK_IBAN');
$bankBic = checkout_env('BANK_BIC');
$bankName = checkout_env('BANK_NAME');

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
    'BANK_ACCOUNT_HOLDER' => $bankAccountHolder,
    'BANK_IBAN' => $bankIban,
    'BANK_BIC' => $bankBic,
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
        $productName = (string) ($product['name_fr'] ?: ($product['name_de'] ?: ($product['name_en'] ?: $slug)));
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

    $orderInsert = $pdo->prepare(
        'INSERT INTO orders (user_id, email, full_name, address, city, postal_code, country, phone, notes, status, total_eur)
         VALUES (:user_id, :email, :full_name, :address, :city, :postal_code, :country, :phone, :notes, :status, :total_eur)'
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
        'total_eur' => $totalEur,
    ]);

    $orderId = (int) $pdo->lastInsertId();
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

    if (!checkout_send_order_email(
        $email,
        $orderId,
        $totalEur,
        $orderEmailFrom,
        $orderEmailReplyTo,
        $bankAccountHolder,
        $bankIban,
        $bankBic,
        $bankName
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
