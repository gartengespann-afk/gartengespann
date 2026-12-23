<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_smtp.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'POST') {
    header('Allow: POST');
    api_json(['message' => 'Méthode non autorisée.'], 405);
}

api_require_csrf();
$input = api_input();

$name = trim((string) ($input['name'] ?? ''));
$orderNumber = trim((string) ($input['order_number'] ?? ''));
$email = strtolower(trim((string) ($input['email'] ?? '')));
$articles = trim((string) ($input['articles'] ?? ''));
$orderId = filter_var($orderNumber, FILTER_VALIDATE_INT);

if (
    $name === '' || strlen($name) > 150 ||
    $orderId === false || $orderId < 1 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 ||
    strlen($articles) > 4000
) {
    api_json(['message' => 'Bitte prüfen Sie Name, Bestellnummer und E-Mail-Adresse.'], 422);
}

$from = api_env('ORDER_EMAIL_FROM') ?: api_env('MAIL_FROM');
$replyTo = api_env('ORDER_EMAIL_REPLY_TO');
if (
    !filter_var($from, FILTER_VALIDATE_EMAIL) ||
    !filter_var($replyTo, FILTER_VALIDATE_EMAIL)
) {
    api_json([
        'message' => 'Die E-Mail-Konfiguration ist unvollständig.',
        'missingVariables' => [
            ...(!filter_var($from, FILTER_VALIDATE_EMAIL) ? ['ORDER_EMAIL_FROM'] : []),
            ...(!filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? ['ORDER_EMAIL_REPLY_TO'] : []),
        ],
    ], 500);
}

$pdo = api_db();

try {
    $pdo->beginTransaction();

    $orderStatement = $pdo->prepare(
        'SELECT id, email, full_name
         FROM orders
         WHERE id = :id AND LOWER(email) = :email
         LIMIT 1'
    );
    $orderStatement->execute([
        'id' => $orderId,
        'email' => $email,
    ]);
    $order = $orderStatement->fetch();

    if (!$order) {
        $pdo->rollBack();
        api_json(['message' => 'Bestellnummer und E-Mail-Adresse stimmen nicht überein.'], 404);
    }

    if ($name !== (string) $order['full_name']) {
        $pdo->rollBack();
        api_json(['message' => 'Der Name stimmt nicht mit dem Namen der Bestellung überein.'], 422);
    }

    $insert = $pdo->prepare(
        'INSERT INTO withdrawal_requests (order_id, name, email, articles)
         VALUES (:order_id, :name, :email, :articles)'
    );
    $insert->execute([
        'order_id' => $orderId,
        'name' => $name,
        'email' => $email,
        'articles' => $articles !== '' ? $articles : null,
    ]);

    $esc = static fn(string $value): string =>
        htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $subject = 'Bestätigung Ihres Widerrufs – Bestellung #' . $orderId;
    $articleText = $articles !== ''
        ? "Betroffene Artikel:\n{$articles}\n\n"
        : "Widerruf der gesamten Bestellung.\n\n";
    $textBody = "Hallo {$name},\n\n"
        . "wir haben Ihre Widerrufserklärung für Bestellung #{$orderId} erhalten.\n\n"
        . $articleText
        . "Ihre Anfrage wurde bei GARTEN-GESPANN registriert.\n\n"
        . "Bei Fragen antworten Sie bitte auf diese E-Mail.\n\n"
        . "Ihr Team von GARTEN-GESPANN";
    $htmlBody = '<!doctype html><html lang="de"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width">'
        . '<title>' . $esc($subject) . '</title></head>'
        . '<body style="margin:0;padding:24px;background:#f4f7f5;font-family:Arial,sans-serif;color:#1f2937">'
        . '<div style="max-width:620px;margin:0 auto;background:#fff;border:1px solid #dce7df;border-radius:18px;padding:32px">'
        . '<h1 style="font-size:24px;color:#2d4b73">Widerruf bestätigt</h1>'
        . '<p>Hallo ' . $esc($name) . ',</p>'
        . '<p>Wir haben Ihre Widerrufserklärung für Bestellung <strong>#' . $orderId . '</strong> erhalten.</p>'
        . '<p>' . ($articles !== ''
            ? 'Betroffene Artikel:<br><strong>' . nl2br($esc($articles)) . '</strong>'
            : 'Widerruf der gesamten Bestellung.') . '</p>'
        . '<p>Ihre Anfrage wurde bei GARTEN-GESPANN registriert.</p>'
        . '<p>Bei Fragen antworten Sie bitte auf diese E-Mail.</p>'
        . '<p>Ihr Team von GARTEN-GESPANN</p>'
        . '</div></body></html>';

    smtp_send_authenticated($email, $from, $replyTo, $subject, $htmlBody, $textBody);
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Échec de l’enregistrement du widerruf : ' . $error->getMessage());
    api_json(['message' => 'Ihre Widerrufserklärung konnte nicht gesendet werden. Bitte versuchen Sie es später erneut.'], 500);
}

api_json([
    'message' => 'Ihre Widerrufserklärung wurde erfolgreich übermittelt.',
], 201);
