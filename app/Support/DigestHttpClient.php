<?php

namespace App\Support;

use GuzzleHttp\Client;
use Psr\Http\Message\ResponseInterface;

class DigestHttpClient
{
    public static function request(
        Client $client,
        string $method,
        string $url,
        array $options,
        string $username,
        string $password,
    ): ResponseInterface {
        $options['http_errors'] = false;
        $response = $client->request($method, $url, $options);

        if ($response->getStatusCode() !== 401) {
            return $response;
        }

        $challenge = self::parseChallenge($response->getHeader('WWW-Authenticate'));
        if ($challenge === null) {
            return $response;
        }

        $authorization = self::authorizationHeader($method, $url, $options, $username, $password, $challenge);
        if ($authorization === null) {
            return $response;
        }

        $options['headers'] = array_merge($options['headers'] ?? [], ['Authorization' => $authorization]);

        return $client->request($method, $url, $options);
    }

    private static function parseChallenge(array $headers): ?array
    {
        foreach ($headers as $header) {
            if (! preg_match('/^\s*Digest\s+(.+)$/i', $header, $matches)) {
                continue;
            }

            preg_match_all(
                '/([a-z][a-z0-9_-]*)\s*=\s*("(?:\\\\.|[^"])*"|[^,\s]+)/i',
                $matches[1],
                $pairs,
                PREG_SET_ORDER,
            );

            $challenge = [];
            foreach ($pairs as $pair) {
                $value = $pair[2];
                if (str_starts_with($value, '"')) {
                    $value = stripcslashes(substr($value, 1, -1));
                }
                $challenge[strtolower($pair[1])] = $value;
            }

            if (isset($challenge['realm'], $challenge['nonce'])) {
                return $challenge;
            }
        }

        return null;
    }

    private static function authorizationHeader(
        string $method,
        string $url,
        array $options,
        string $username,
        string $password,
        array $challenge,
    ): ?string {
        $algorithm = strtoupper($challenge['algorithm'] ?? 'MD5');
        $hashAlgorithm = match ($algorithm) {
            'MD5', 'MD5-SESS' => 'md5',
            'SHA-256', 'SHA-256-SESS' => 'sha256',
            default => null,
        };
        if ($hashAlgorithm === null) {
            return null;
        }

        $qops = isset($challenge['qop'])
            ? array_map('trim', explode(',', strtolower($challenge['qop'])))
            : [];
        $qop = in_array('auth', $qops, true)
            ? 'auth'
            : (in_array('auth-int', $qops, true) ? 'auth-int' : null);
        if ($qops !== [] && $qop === null) {
            return null;
        }

        $cnonce = bin2hex(random_bytes(16));
        $nonceCount = '00000001';
        $realm = $challenge['realm'];
        $nonce = $challenge['nonce'];
        $ha1 = hash($hashAlgorithm, "{$username}:{$realm}:{$password}");

        if (str_ends_with($algorithm, '-SESS')) {
            $ha1 = hash($hashAlgorithm, "{$ha1}:{$nonce}:{$cnonce}");
        }

        $uri = parse_url($url, PHP_URL_PATH) ?: '/';
        $query = parse_url($url, PHP_URL_QUERY);
        if ($query !== null) {
            $uri .= "?{$query}";
        }

        $ha2Input = strtoupper($method) . ':' . $uri;
        if ($qop === 'auth-int') {
            $body = $options['body'] ?? '';
            if (! is_string($body)) {
                return null;
            }
            $ha2Input .= ':' . hash($hashAlgorithm, $body);
        }
        $ha2 = hash($hashAlgorithm, $ha2Input);
        $response = $qop === null
            ? hash($hashAlgorithm, "{$ha1}:{$nonce}:{$ha2}")
            : hash($hashAlgorithm, "{$ha1}:{$nonce}:{$nonceCount}:{$cnonce}:{$qop}:{$ha2}");

        $parameters = [
            'username=' . self::quote($username),
            'realm=' . self::quote($realm),
            'nonce=' . self::quote($nonce),
            'uri=' . self::quote($uri),
            'response=' . self::quote($response),
        ];

        if (isset($challenge['algorithm'])) {
            $parameters[] = 'algorithm=' . $algorithm;
        }
        if ($qop !== null) {
            $parameters[] = "qop={$qop}";
            $parameters[] = "nc={$nonceCount}";
            $parameters[] = 'cnonce=' . self::quote($cnonce);
        } elseif (str_ends_with($algorithm, '-SESS')) {
            $parameters[] = 'cnonce=' . self::quote($cnonce);
        }
        if (isset($challenge['opaque'])) {
            $parameters[] = 'opaque=' . self::quote($challenge['opaque']);
        }

        return 'Digest ' . implode(', ', $parameters);
    }

    private static function quote(string $value): string
    {
        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
    }
}
