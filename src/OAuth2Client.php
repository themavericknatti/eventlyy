<?php

namespace Ace;

use RuntimeException;

class OAuth2Client
{
    public function authorizationUrl(string $endpoint, array $parameters): string
    {
        return $endpoint . '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
    }

    public function exchangeCode(string $endpoint, array $parameters, ?string $basicCredentials = null): array
    {
        $headers = ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'];
        if ($basicCredentials !== null) {
            $headers[] = 'Authorization: Basic ' . base64_encode($basicCredentials);
        }

        return $this->requestJson($endpoint, 'POST', $headers, http_build_query($parameters, '', '&', PHP_QUERY_RFC3986));
    }

    public function getJson(string $url, string $accessToken): array
    {
        if ($accessToken === '' || preg_match('/[\r\n]/', $accessToken)) {
            throw new RuntimeException('The identity provider returned an invalid access token.');
        }

        return $this->requestJson($url, 'GET', [
            'Accept: application/json',
            'Authorization: Bearer ' . $accessToken
        ]);
    }

    private function requestJson(string $url, string $method, array $headers, ?string $body = null): array
    {
        $urlParts = parse_url($url);
        if (($urlParts['scheme'] ?? '') !== 'https' || empty($urlParts['host'])) {
            throw new RuntimeException('OAuth requests must use a trusted HTTPS endpoint.');
        }

        $options = [
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'ignore_errors' => true,
                'timeout' => 15,
                'follow_location' => 0,
                'max_redirects' => 0
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'peer_name' => $urlParts['host']
            ]
        ];
        if ($body !== null) {
            $options['http']['content'] = $body;
        }

        $context = stream_context_create($options);
        $response = @file_get_contents($url, false, $context);
        $status = 0;
        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches)) {
                $status = (int)$matches[1];
                break;
            }
        }

        if ($response === false || $status < 200 || $status >= 300) {
            throw new RuntimeException('OAuth provider request failed with HTTP status ' . $status . '.');
        }

        $data = json_decode($response, true);
        if (!is_array($data)) {
            throw new RuntimeException('OAuth provider returned an invalid response.');
        }

        return $data;
    }
}
