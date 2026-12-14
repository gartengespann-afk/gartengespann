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
    $bankNameHtml = $bankName !== '' ? '<div><strong>Banque :</strong> ' . $esc($bankName) . '</div>' : '';
    $subject = 'Votre commande #' . $orderId . ' – coordonnées bancaires';
    $body = '<!doctype html><html lang="fr"><head><meta charset="utf-8">'
        . '<title>' . $esc($subject) . '</title></head><body style="font-family:Arial,sans-serif;color:#1f2937">'
        . '<h1>🎉 Merci pour votre commande !</h1>'
        . '<p>Votre commande #' . $orderId . ' a bien été enregistrée, mais elle n\'est pas encore finalisée.</p>'
        . '<h2>Dernière étape : effectuez votre virement</h2>'
        . '<p>Nous vous envoyons nos coordonnées bancaires ci-dessous. Effectuez le virement pour que nous puissions préparer et expédier votre commande.</p>'
        . '<div style="border:1px solid #d1d5db;border-radius:12px;padding:16px;margin:20px 0">'
        . '<div><strong>Titulaire :</strong> ' . $esc($accountHolder) . '</div>'
        . '<div><strong>IBAN :</strong> ' . $esc($iban) . '</div>'
        . '<div><strong>BIC :</strong> ' . $esc($bic) . '</div>'
        . $bankNameHtml
        . '<div><strong>Montant :</strong> ' . number_format($totalEur, 2, ',', ' ') . ' €</div>'
        . '<div><strong>Référence :</strong> Commande #' . $orderId . '</div>'
        . '</div>'
        . '<p>Une fois le paiement reçu, nous traitons votre commande immédiatement.</p>'
        . '<p>Pour que vos articles soient réservés, nous vous conseillons de régler dans les plus brefs délais.</p>'
        . '<p>Si vous avez une question, contactez-nous à ' . $esc($replyTo) . '.</p>'
        . '<p>Merci pour votre confiance, à très vite ! 💙</p>'
        . '</body></html>';

    try {
        smtp_send_authenticated($email, $from, $replyTo, $subject, $body);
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
