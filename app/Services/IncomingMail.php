<?php

namespace App\Services;

use Illuminate\Support\Str;

class IncomingMail
{
    /** @return array{contact:?string,subject:string,body:string,message_id:?string,automatic:bool} */
    public static function parse(string $raw, string $account): array
    {
        [$headers, $body] = self::parts(str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], $raw));
        $subject = $headers['subject'] ?? '';
        if (str_contains($subject, '=?')) {
            $subject = mb_decode_mimeheader($subject);
        }
        $contact = self::email($headers['from'] ?? '');
        $messageId = trim($headers['message-id'] ?? '', '<>');
        $subject = Str::limit(trim(preg_replace('/[\x00-\x1f\x7f]/', ' ', mb_scrub($subject))), 240, '');
        $recipient = strtolower($headers['to'] ?? '');
        $automatic = $contact && strcasecmp($contact, $account) !== 0
            && self::email($headers['return-path'] ?? '') === $contact
            && preg_match('/(?:^|[<,\s])'.preg_quote(strtolower($account), '/').'(?:$|[>,\s])/', $recipient)
            && strtolower($headers['auto-submitted'] ?? 'no') === 'no'
            && ! array_intersect(['precedence', 'list-id', 'list-unsubscribe', 'x-auto-response-suppress', 'x-autoreply', 'x-autorespond', 'x-loop'], array_keys($headers))
            && ! preg_match('/^(postmaster|mailer-daemon|no[._-]?reply|bounce)/i', $contact)
            && ! preg_match('/^(auto(matic)?[ -]?(reply|response)|out of office|自动回复|退信)/iu', $subject)
            && ! str_starts_with(strtolower($headers['content-type'] ?? ''), 'multipart/report');

        return [
            'contact' => $contact,
            'subject' => $subject,
            'body' => mb_substr(self::text($headers, $body), 0, 50000),
            'message_id' => filter_var($messageId, FILTER_VALIDATE_EMAIL) ? $messageId : null,
            'automatic' => (bool) $automatic,
        ];
    }

    private static function email(string $value): ?string
    {
        if (preg_match('/^[^<>,]*<([^<>]+)>$/D', $value, $match)) {
            $value = $match[1];
        }

        return filter_var($value, FILTER_VALIDATE_EMAIL) ? strtolower($value) : null;
    }

    /** @return array{array<string,string>, string} */
    private static function parts(string $raw): array
    {
        [$head, $body] = array_pad(explode("\n\n", $raw, 2), 2, '');
        $headers = [];
        foreach (explode("\n", preg_replace('/\n[ \t]+/', ' ', substr($head, 0, 65536))) as $line) {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $name = strtolower(trim($name));
                $headers[$name] = isset($headers[$name]) ? $headers[$name].', '.trim($value) : trim($value);
            }
        }

        return [$headers, $body];
    }

    private static function text(array $headers, string $body, int $depth = 0): string
    {
        $type = $headers['content-type'] ?? 'text/plain';
        if ($depth > 5 || stripos($headers['content-disposition'] ?? '', 'attachment') !== false || stripos($type, 'name=') !== false) {
            return '';
        }
        if (stripos($type, 'multipart/') === 0 && preg_match('/boundary\s*=\s*"?([^";\n]{1,70})/i', $type, $match)) {
            $fallback = '';
            foreach (array_slice(explode("\n--".trim($match[1]), "\n".$body, 32), 1) as $part) {
                if (str_starts_with($part, '--')) {
                    break;
                }
                [$subHeaders, $content] = self::parts(ltrim($part));
                $text = self::text($subHeaders, $content, $depth + 1);
                if ($text !== '') {
                    if (stripos($subHeaders['content-type'] ?? '', 'text/html') !== 0) {
                        return $text;
                    }
                    $fallback = $text;
                }
            }

            return $fallback;
        }
        if (! preg_match('~^text/(plain|html)\b~i', $type)) {
            return '';
        }
        $body = match (strtolower($headers['content-transfer-encoding'] ?? '')) {
            'quoted-printable' => quoted_printable_decode($body),
            'base64' => base64_decode($body, true) ?: '',
            default => $body,
        };
        if (preg_match('/charset\s*=\s*"?([\w.-]+)/i', $type, $match)) {
            $body = @iconv($match[1], 'UTF-8//IGNORE', $body) ?: $body;
        }
        $body = mb_scrub($body);
        if (stripos($type, 'text/html') === 0) {
            $body = html_entity_decode(strip_tags(preg_replace('~<br\s*/?>|</(?:p|div)>~i', "\n", $body)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return trim(str_replace("\0", '', $body));
    }
}
