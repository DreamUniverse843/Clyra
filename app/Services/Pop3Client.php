<?php

namespace App\Services;

use Closure;
use Generator;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

class Pop3Client
{
    private const LIMIT = 5242880;

    /** @var resource */
    private $stream;

    /**
     * @param  Closure(array<int, string>): array<int, int>  $select
     * @return Generator<int, string|null>
     */
    public function fetch(object $settings, Closure $select): Generator
    {
        $scheme = $settings->pop3_security === 'tls' ? 'tls' : 'tcp';
        $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $settings->pop3_host]]);
        $this->stream = @stream_socket_client("$scheme://{$settings->pop3_host}:{$settings->pop3_port}", $code, $message, 10, STREAM_CLIENT_CONNECT, $context);
        if (! $this->stream) {
            throw new RuntimeException('POP3 connection failed');
        }
        try {
            stream_set_timeout($this->stream, 10);
            $this->command();
            if ($scheme === 'tcp') {
                $this->command('STLS');
                if (! @stream_socket_enable_crypto($this->stream, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('POP3 TLS failed');
                }
            }
            $this->command('USER '.$settings->pop3_username);
            $this->command('PASS '.Crypt::decryptString($settings->pop3_password));
            $uids = [];
            foreach ($this->lines('UIDL') as $line) {
                if (! preg_match('/^([1-9]\d*) +([!-~]{1,70})$/D', $line, $parts)) {
                    throw new RuntimeException('Invalid UIDL');
                }
                $uids[(int) $parts[1]] = $parts[2];
            }
            $numbers = $select($uids);
            if ($numbers) {
                $sizes = [];
                foreach ($this->lines('LIST') as $line) {
                    if (preg_match('/^(\d+) +(\d+)/', $line, $parts)) {
                        $sizes[(int) $parts[1]] = (int) $parts[2];
                    }
                }
                foreach ($numbers as $number) {
                    if (! isset($sizes[$number])) {
                        throw new RuntimeException('Missing message size');
                    }
                    if ($sizes[$number] > self::LIMIT) {
                        yield $number => null;

                        continue;
                    }
                    $raw = '';
                    foreach ($this->lines('RETR '.$number) as $line) {
                        if ($raw !== null) {
                            $raw .= $line."\r\n";
                            if (strlen($raw) > self::LIMIT) {
                                $raw = null;
                            }
                        }
                    }
                    yield $number => $raw;
                }
            }
            $this->command('QUIT');
        } finally {
            fclose($this->stream);
        }
    }

    private function command(#[\SensitiveParameter] ?string $command = null): void
    {
        if ($command !== null && (strpbrk($command, "\r\n") !== false || @fwrite($this->stream, $command."\r\n") !== strlen($command) + 2)) {
            throw new RuntimeException('POP3 command failed');
        }
        if (! str_starts_with($this->readLine(), '+OK')) {
            throw new RuntimeException('POP3 server rejected command');
        }
    }

    private function lines(string $command): Generator
    {
        $this->command($command);
        while (($line = $this->readLine()) !== '.') {
            yield str_starts_with($line, '..') ? substr($line, 1) : $line;
        }
    }

    private function readLine(): string
    {
        $line = @fgets($this->stream, self::LIMIT + 5);
        if ($line === false || ! str_ends_with($line, "\n")) {
            throw new RuntimeException('POP3 response incomplete');
        }

        return rtrim($line, "\r\n");
    }
}
