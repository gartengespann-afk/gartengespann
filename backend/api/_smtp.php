<?php
declare(strict_types=1);

function smtp_env(string $key): string
{
    return api_env($key);
}

function smtp_read_response($stream): string
{
    $response = '';
    while (!feof($stream)) {
        $line = fgets($stream, 515);
        if ($line === false) {
            throw new RuntimeException('La réponse SMTP est interrompue.');
        }
        $response .= $line;
        if (strlen($line) < 4 || $line[3] !== '-') {
            break;
        }
    }
    return trim($response);
}

function smtp_expect($stream, array $codes): string
{
    $response = smtp_read_response($stream);
    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $codes, true)) {
        throw new RuntimeException('Réponse SMTP inattendue : ' . preg_replace('/[\r\n]+/', ' ', $response));
    }
    return $response;
}

function smtp_write($stream, string $data): void
{
    $sent = 0;
    $length = strlen($data);
    while ($sent < $length) {
        $written = fwrite($stream, substr($data, $sent));
        if ($written === false || $written === 0) {
            throw new RuntimeException('Impossible d’envoyer les données SMTP.');
        }
        $sent += $written;
    }
}

function smtp_command($stream, string $command, array $codes): string
{
    smtp_write($stream, $command . "\r\n");
    return smtp_expect($stream, $codes);
}

function smtp_reserve_daily_send(string $to): void
{
    $email = strtolower(trim($to));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Adresse e-mail destinataire invalide.');
    }

    $pdo = api_db();
    $statement = $pdo->prepare(
        'DELETE FROM email_send_limits
         WHERE email = :email
           AND window_started_at <= DATE_SUB(NOW(), INTERVAL 24 HOUR)'
    );
    $statement->execute(['email' => $email]);

    $statement = $pdo->prepare(
        'INSERT INTO email_send_limits (email, window_started_at, sent_count)
         VALUES (:email, NOW(), 0)
         ON DUPLICATE KEY UPDATE email = VALUES(email)'
    );
    $statement->execute(['email' => $email]);

    $statement = $pdo->prepare(
        'SELECT sent_count,
                TIMESTAMPDIFF(SECOND, window_started_at, NOW()) AS elapsed_seconds
         FROM email_send_limits
         WHERE email = :email
         FOR UPDATE'
    );
    $statement->execute(['email' => $email]);
    $limit = $statement->fetch();

    if (!$limit) {
        throw new RuntimeException('Impossible de vérifier la limite d’envoi e-mail.');
    }

    $sentCount = (int) $limit['sent_count'];
    $elapsedSeconds = (int) $limit['elapsed_seconds'];
    if ($elapsedSeconds >= 86400) {
        $sentCount = 0;
        $statement = $pdo->prepare(
            'UPDATE email_send_limits
             SET window_started_at = NOW(), sent_count = 0
             WHERE email = :email'
        );
        $statement->execute(['email' => $email]);
    }

    if ($sentCount >= 3) {
        throw new RuntimeException(
            'Cette adresse a déjà reçu 3 e-mails du site au cours des dernières 24 heures.'
        );
    }

    $statement = $pdo->prepare(
        'UPDATE email_send_limits
         SET sent_count = sent_count + 1
         WHERE email = :email'
    );
    $statement->execute(['email' => $email]);
}

function smtp_send_authenticated(
    string $to,
    string $from,
    string $replyTo,
    string $subject,
    string $htmlBody,
    string $textBody
): void {
    $pdo = api_db();
    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }

    try {
        smtp_reserve_daily_send($to);
        smtp_send_authenticated_transport($to, $from, $replyTo, $subject, $htmlBody, $textBody);
        if ($ownsTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $error) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function smtp_send_authenticated_transport(
    string $to,
    string $from,
    string $replyTo,
    string $subject,
    string $htmlBody,
    string $textBody
): void {
    $host = smtp_env('SMTP_HOST');
    $port = filter_var(smtp_env('SMTP_PORT') ?: '587', FILTER_VALIDATE_INT);
    $username = smtp_env('SMTP_USERNAME') ?: smtp_env('SMTP_USER');
    $password = smtp_env('SMTP_PASSWORD');
    $encryption = strtolower(smtp_env('SMTP_ENCRYPTION'));
    if ($encryption === '') {
        $secure = strtolower(smtp_env('SMTP_SECURE'));
        $encryption = $secure === 'true' || $secure === '1' || $secure === 'ssl' ? 'ssl' : 'tls';
    }

    if (
        $host === '' ||
        $port === false ||
        $port < 1 ||
        $port > 65535 ||
        $username === '' ||
        $password === '' ||
        !in_array($encryption, ['tls', 'ssl', 'none'], true)
    ) {
        throw new RuntimeException('Configuration SMTP incomplète.');
    }

    $transport = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ],
    ]);
    $stream = @stream_socket_client(
        $transport . $host . ':' . $port,
        $errorNumber,
        $errorMessage,
        30,
        STREAM_CLIENT_CONNECT,
        $context
    );
    if (!is_resource($stream)) {
        throw new RuntimeException('Connexion SMTP impossible : ' . $errorMessage);
    }

    try {
        stream_set_timeout($stream, 30);
        smtp_expect($stream, [220]);

        $hostname = gethostname() ?: 'localhost';
        smtp_command($stream, 'EHLO ' . $hostname, [250]);

        if ($encryption === 'tls') {
            smtp_command($stream, 'STARTTLS', [220]);
            if (!stream_socket_enable_crypto($stream, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Activation TLS SMTP impossible.');
            }
            smtp_command($stream, 'EHLO ' . $hostname, [250]);
        }

        smtp_command($stream, 'AUTH LOGIN', [334]);
        smtp_command($stream, base64_encode($username), [334]);
        smtp_command($stream, base64_encode($password), [235]);

        smtp_command($stream, 'MAIL FROM:<' . $from . '>', [250]);
        smtp_command($stream, 'RCPT TO:<' . $to . '>', [250, 251]);
        smtp_command($stream, 'DATA', [354]);

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $boundary = '=_GARTEN_GESPANN_' . bin2hex(random_bytes(12));
        $hostname = gethostname() ?: 'localhost';
        $messageId = '<' . time() . '.' . bin2hex(random_bytes(8)) . '@' . $hostname . '>';
        $headers = [
            'From: GARTEN-GESPANN <' . $from . '>',
            'To: <' . $to . '>',
            'Reply-To: <' . $replyTo . '>',
            'Subject: ' . $encodedSubject,
            'Date: ' . gmdate('D, d M Y H:i:s O'),
            'Message-ID: ' . $messageId,
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-Mailer: GARTEN-GESPANN',
        ];
        $plainPart = '--' . $boundary . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . rtrim(chunk_split(base64_encode($textBody), 76, "\r\n")) . "\r\n";
        $htmlPart = '--' . $boundary . "\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . rtrim(chunk_split(base64_encode($htmlBody), 76, "\r\n")) . "\r\n";
        $message = implode("\r\n", $headers) . "\r\n\r\n"
            . $plainPart . $htmlPart . '--' . $boundary . "--\r\n";
        $message = preg_replace('/(^|\r\n)\./', '$1..', $message) ?? $message;

        smtp_write($stream, $message . "\r\n.\r\n");
        smtp_expect($stream, [250]);
        smtp_command($stream, 'QUIT', [221]);
    } catch (Throwable $error) {
        try {
            smtp_write($stream, "QUIT\r\n");
        } catch (Throwable) {
        }
        throw $error;
    } finally {
        fclose($stream);
    }
}
