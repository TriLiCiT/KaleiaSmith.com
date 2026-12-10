<?php
/*
 * Sending email through the community's mailbox (SMTP), with no extra libraries.
 *
 * The settings file holds the mailbox:
 *   'mail' => ['from' => 'community@kaleiasmith.com', 'smtp_pass' => 'the mailbox password']
 * smtp_host and smtp_port default to Titan Email (smtp.titan.email, port 465), which runs kaleiasmith.com's email.
 * smtp_user defaults to the from address.
 */
declare(strict_types=1);

/** True once the settings file has a mailbox to send from. */
function kf_mail_enabled(): bool
{
    return kf_mail_setting('from') !== '' && kf_mail_setting('smtp_host') !== ''
        && kf_mail_setting('smtp_user') !== '' && kf_mail_setting('smtp_pass') !== '';
}

function kf_mail_setting(string $key): string
{
    $value = trim((string) kf_config('mail.' . $key, ''));
    if ($key === 'smtp_user' && $value === '') {
        return trim((string) kf_config('mail.from', '')); // the mailbox signs in with its own address
    }
    return $value;
}

/** The address shown in "From", like: Kaleia's Community <community@kaleiasmith.com> */
function kf_mail_from_header(): string
{
    $name = kf_mail_setting('from_name');
    if ($name === '') {
        $name = kf_forum_name();
    }
    return kf_mail_encode_header($name) . ' <' . kf_mail_setting('from') . '>';
}

/** Encodes a header value only when it needs it (non-ASCII or quotes). */
function kf_mail_encode_header(string $text): string
{
    $text = str_replace(["\r", "\n"], ' ', $text);
    if (preg_match('/^[\x20-\x7E]*$/', $text) && !preg_match('/["\\\\,;:<>()@\[\]]/', $text)) {
        return $text;
    }
    return mb_encode_mimeheader($text, 'UTF-8', 'B', "\r\n");
}

/**
 * Builds the whole message (headers and body) for one email.
 * $unsubscribe is the one-click link that turns this kind of email off.
 */
function kf_mail_build(string $to, string $subject, string $text, string $html, string $unsubscribe = ''): string
{
    $boundary = 'kf-' . bin2hex(random_bytes(12));
    $domain = substr(strrchr(kf_mail_setting('from'), '@') ?: '@localhost', 1);
    $headers = [
        'Date: ' . date('r'),
        'From: ' . kf_mail_from_header(),
        'To: <' . $to . '>',
        'Subject: ' . mb_encode_mimeheader(str_replace(["\r", "\n"], ' ', $subject), 'UTF-8', 'B', "\r\n"),
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
        'Auto-Submitted: auto-generated',
    ];
    if ($unsubscribe !== '') {
        $headers[] = 'List-Unsubscribe: <' . $unsubscribe . '>';
        $headers[] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click';
    }
    $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';

    $part = static function (string $type, string $content): string {
        $content = str_replace(["\r\n", "\r"], "\n", $content);
        $content = str_replace("\n", "\r\n", $content);
        return 'Content-Type: ' . $type . '; charset=UTF-8' . "\r\n"
            . 'Content-Transfer-Encoding: quoted-printable' . "\r\n\r\n"
            . quoted_printable_encode($content) . "\r\n";
    };

    return implode("\r\n", $headers) . "\r\n\r\n"
        . '--' . $boundary . "\r\n" . $part('text/plain', $text)
        . '--' . $boundary . "\r\n" . $part('text/html', $html)
        . '--' . $boundary . "--\r\n";
}

/** Raised when the mail server refuses something. permanent = true means retrying won't help (like a bad address). */
final class KfMailError extends RuntimeException
{
    public function __construct(string $message, public readonly bool $permanent = false)
    {
        parent::__construct($message);
    }
}

/** A tiny SMTP client: connect once, send several messages, then quit. */
final class KfSmtp
{
    /** @var resource|null */
    private $socket = null;

    public function connect(): void
    {
        $host = kf_mail_setting('smtp_host');
        $port = (int) (kf_mail_setting('smtp_port') ?: 465);
        // Port 465 is encrypted from the first byte; 587 (and 25) start plain and switch with STARTTLS.
        $secure = kf_mail_setting('smtp_secure');
        $implicitTls = $secure !== '' ? $secure !== 'starttls' : !in_array($port, [25, 587, 2525], true);
        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => $host,
        ]]);
        $address = ($implicitTls ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $socket = @stream_socket_client($address, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
        if ($socket === false) {
            throw new KfMailError('Could not reach the mail server ' . $host . ':' . $port . ' (' . trim($errstr) . ').');
        }
        stream_set_timeout($socket, 20);
        $this->socket = $socket;
        $this->expect(220);

        $helloName = parse_url((string) kf_config('site_url', ''), PHP_URL_HOST) ?: 'localhost';
        $this->command('EHLO ' . $helloName, 250);
        if (!$implicitTls) {
            $this->command('STARTTLS', 220);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new KfMailError('The mail server would not start a secure connection.');
            }
            $this->command('EHLO ' . $helloName, 250);
        }
        $auth = base64_encode("\0" . kf_mail_setting('smtp_user') . "\0" . kf_mail_setting('smtp_pass'));
        try {
            $this->command('AUTH PLAIN ' . $auth, 235);
        } catch (KfMailError $e) {
            throw new KfMailError('The mail server did not accept the mailbox name or password (' . $e->getMessage() . ').');
        }
    }

    public function send(string $to, string $message): void
    {
        if ($this->socket === null) {
            $this->connect();
        }
        $this->command('MAIL FROM:<' . kf_mail_setting('from') . '>', 250);
        try {
            $this->command('RCPT TO:<' . $to . '>', [250, 251]);
        } catch (KfMailError $e) {
            $this->command('RSET', 250);
            throw $e;
        }
        $this->command('DATA', 354);
        // A line that starts with a dot gets a second dot, so it isn't read as the end of the message.
        $body = preg_replace('/^\./m', '..', $message) ?? $message;
        $this->write($body . (str_ends_with($body, "\r\n") ? '' : "\r\n") . ".\r\n");
        $this->expect(250);
    }

    public function quit(): void
    {
        if ($this->socket !== null) {
            try {
                $this->write("QUIT\r\n");
            } catch (Throwable) {
            }
            fclose($this->socket);
            $this->socket = null;
        }
    }

    public function __destruct()
    {
        $this->quit();
    }

    private function command(string $line, int|array $expected): string
    {
        $this->write($line . "\r\n");
        return $this->expect($expected);
    }

    private function write(string $data): void
    {
        if ($this->socket === null || @fwrite($this->socket, $data) === false) {
            throw new KfMailError('The connection to the mail server was lost.');
        }
    }

    /** Reads one reply (which may span several lines) and checks its code. */
    private function expect(int|array $expected): string
    {
        $reply = '';
        while (true) {
            $line = $this->socket !== null ? fgets($this->socket, 1024) : false;
            if ($line === false) {
                throw new KfMailError('The mail server stopped answering.');
            }
            $reply .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        $code = (int) substr($reply, 0, 3);
        if (!in_array($code, (array) $expected, true)) {
            $short = trim(preg_replace('/\s+/', ' ', $reply) ?? '');
            throw new KfMailError(mb_substr($short, 0, 200), $code >= 500);
        }
        return $reply;
    }
}
