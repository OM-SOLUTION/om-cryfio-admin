<?php

class omcryfioapiclien
{
    private string $baseUrl;
    private string $apiKey;
    private string $actingUser;

    public function __construct(string $role, string $actingUser)
    {
        if (!in_array($role, array('admin', 'owner'), true)) {
            throw new InvalidArgumentException('An authorized role is required.');
        }
        $baseUrl = getenv('OMCRYFIO_API_BASE_URL');
        $apiKey = getenv($role == 'owner' ? 'OMCRYFIO_API_OWNER_KEY' : 'OMCRYFIO_API_ADMIN_KEY');

        if ($baseUrl === false || $baseUrl === '') {
            throw new RuntimeException('The backend API URL is not configured.');
        }
        $parts = parse_url($baseUrl);
        if (
            $parts === false ||
            !isset($parts['scheme'], $parts['host']) ||
            !in_array(strtolower(($parts['scheme'])), array('http', 'https')) ||
            isset($parts['user']) ||
            isset($parts['pass']) ||
            isset($parts['query']) ||
            isset($parts['fragment'])
        ) {
            throw new RuntimeException('The backend API URL is invalid.');
        }

        if (
            $apiKey === false ||
            strlen($apiKey) < 32 ||
            strlen($apiKey) > 256 ||
            preg_match('/[\x00-\x1F\x7F]/', $apiKey)
        ) {
            throw new RuntimeException('The backend API key is missing or invalid.');
        }

        $actingUser = trim($actingUser);
        if (
            $actingUser === '' ||
            strlen($actingUser) > 128 ||
            preg_match('/[\x00-\x1F\x7F]/', $actingUser)
        ) {
            throw new InvalidArgumentException('The acting user identifier is invalid.');
        }
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey;
        $this->actingUser = $actingUser;
    }

    /**
     * Identifies the configured key and its backend scopes.
     *
     * @return array{keyname: string, scopes: array, actingUser?: ?string}
     */
    public function whoami(): array
    {
        $reponse = $this->get('/whoami');
        $data = $reponse['data'] ?? null;
        if (
            !is_array($data) ||
            !isset($data['keyname'], $data['scopes']) ||
            !is_string($data['keyname']) ||
            !is_array($data['scopes'])
        ) {
            throw new RuntimeException('The backend returned an invalid whoami response.');
        }
        return $data;
    }

    /**
     * Sends a GET request to a fixed admin endpoint.
     */
    private function get(string $path): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The PHP cURL extension is required.');
        }
        $handle = curl_init($this->baseUrl . $path);
        if ($handle === false) {
            throw new RuntimeException('Could not initialize the backend connection.');
        }
        $body = '';
        $maxReponseBytes = 1024 * 1024;
        curl_setopt_array($handle, array(
            CURLOPT_HTTPHEADER => array(
                'Accept: application/json',
                'X-Admin-Key: ' . $this->apiKey,
                'X-Acting-User: ' . $this->actingUser,
                'X-Request-Id: ' . bin2hex(random_bytes(16)),
            ),
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_WRITEFUNCTION =>
                static function ($handle, string $chunk) use (&$body, $maxReponseBytes): int {
                    if (strlen($body) + strlen($chunk) > $maxReponseBytes) {
                        return 0;
                    }
                    $body .= $chunk;
                    return strlen($chunk);
                }
        ));
        try {
            $success = curl_exec($handle);
            $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
        } finally {
            curl_close($handle);
        }
        if ($success === false) {
            throw new RuntimeException('The backend request failed or timed out.');
        }
        if ($status < 200 || $status > 299) {
            throw new RuntimeException('The backend returned HTTP ' . $status . '.');
        }
        try {
            $respone = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('The backend returned invalid JSON.', 0, $exception);
        }
        if (!is_array($respone) || ($respone['success'] ?? null) !== true) {
            throw new RuntimeException('The backend returned an invalid success response.');
        }
        return $respone;
    }

}