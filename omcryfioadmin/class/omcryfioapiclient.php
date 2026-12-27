<?php
require_once __DIR__ . '/../vendor/autoload.php';

class omcryfioapiclient
{
    private string $baseUrl;
    private string $apiKey;
    private string $actingUser;

    public function __construct(string $role, string $actingUser)
    {
        if (!in_array($role, array('admin', 'owner'), true)) {
            throw new InvalidArgumentException('An authorized role is required.');
        }
        $localConfig = Dotenv\Dotenv::createArrayBacked(dirname(__DIR__, 2))->safeLoad();
        $baseUrl = getenv('OMCRYFIO_API_BASE_URL');
        if ($baseUrl === false) {
            $baseUrl = $localConfig['OMCRYFIO_API_BASE_URL'] ?? false;
        }
        $keyName = $role === 'owner' ? 'OMCRYFIO_API_OWNER_KEY' : 'OMCRYFIO_API_ADMIN_KEY';
        $apiKey = getenv($keyName);
        if ($apiKey === false) {
            $apiKey = $localConfig[$keyName] ?? false;
        }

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
     * Search accounts. Pages are zero-based.
     *
     * @return array Account items and pagination information
     */
    public function listAccounts(
        ?string $email = null,
        ?string $status = null,
        int     $page = 0,
        int     $size = 20
    ): array
    {
        if ($page < 0 || $size < 1 || $size > 100) {
            throw new InvalidArgumentException('Page must be zero or greater, and size must be between 1 and 100.');
        }

        $allowedStatuses = array(
            'PENDING_REGISTRATION',
            'ACTIVE',
            'SUSPENDED',
            'DELETION_PENDING'
        );

        if ($status !== null && !in_array($status, $allowedStatuses, true)) {
            throw new InvalidArgumentException('Invalid account status.');
        }
        $query = array('page' => $page, 'size' => $size);
        if ($email !== null && trim($email) !== '') {
            $query['email'] = trim($email);
        }
        if ($status !== null) {
            $query['status'] = $status;
        }
        $response = $this->get('/accounts?' . http_build_query(
                $query,
                '',
                '&',
                PHP_QUERY_RFC3986
            ));
        $data = $response['data'] ?? null;
        if (
            !is_array($data) ||
            !isset($data['items']) ||
            !is_array($data['items'])
        ) {
            throw new RuntimeException('The backend returned an invalid account list.');
        }
        return $data;
    }

    /**
     * Retrieve one account by its UUID.
     */
    public function getAccount(string $accountId): array
    {
        if (!preg_match(
            '/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i',
            $accountId
        )) {
            throw new InvalidArgumentException('Invalid account ID.');
        }
        $response = $this->get('/accounts/' . rawurlencode($accountId));
        $data = $response['data'] ?? null;
        if (
            !is_array($data) ||
            !isset($data['id']) ||
            !is_string($data['id'])
        ) {
            throw new RuntimeException('The backend returned invalid account details.');
        }
        return $data;
    }

    /**
     * Retrieve the current registration settings.
     *
     * The backend requires the REGISTRATION_MANAGE scope.
     */
    public function getRegistrationSettings(): array
    {
        $response = $this->get('/registration');
        $data = $response['data'] ?? null;
        if (
            !is_array($data) ||
            !isset($data['mode']) ||
            !is_string($data['mode'])
        ) {
            throw new RuntimeException('The backend returned invalid registration settings.');
        }
        return $data;
    }

    /**
     * Change the registration mode.
     */
    public function changeRegistrationMode(string $mode): array
    {
        if (!in_array($mode, array('OPEN', 'INVITE_ONLY', 'CLOSED'), true)) {
            throw new InvalidArgumentException('Invalid registration mode.');
        }
        return $this->registrationResult(
            $this->put('/registration/mode', array('mode' => $mode))
        );
    }

    /**
     * Set an invite code, or generate one when $code is null or blank.
     */
    public function changeInviteCode(?string $code = null): array
    {
        if ($code !== null) {
            $code = trim($code);
        }
        if (
            $code !== null &&
            $code !== '' &&
            !preg_match('/\A[A-Za-z0-9_-]{6,64}\z/', $code)
        ) {
            throw new InvalidArgumentException('Invalid invite code.');
        }
        return $this->registrationResult(
            $this->put('/registration/invite-code', array('inviteCode' => $code))
        );
    }

    /**
     * Read the current maintenance state.
     *
     * The backend requires the OPS_MAINTENANCE scope.
     */
    public function getMaintenance(): array
    {
        $response = $this->get('/maintenance');
        $data = $response['data'] ?? null;

        if (
            !is_array($data) ||
            !isset($data['enabled']) ||
            !is_bool($data['enabled'])
        ) {
            throw new RuntimeException('The backend returned an invalid maintenance state.');
        }
        return $data;
    }

    /**
     * Enable maintenance with an optional message.
     */
    public function enableMaintenance(?string $message = null): void
    {
        $this->request('POST', '/maintenance', array('message' => $message));
    }

    /**
     * Disable maintenance.
     */
    public function disableMaintenance(): void
    {
        $this->request('DELETE', '/maintenance');
    }

    private function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    private function put(string $path, array $payload): array
    {
        return $this->request('PUT', $path, $payload);
    }

    private function request(
        string $method,
        string $path,
        ?array $payload = null
    ): array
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
                'Content-Type: application/json',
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
        if ($method === 'PUT' || $method === 'POST') {
            try {
                $jsonPayload = json_encode(
                    $payload,
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                );
            } catch (JsonException $exception) {
                throw new InvalidArgumentException(
                    'The request body cannot be encoded as JSON.',
                    0,
                    $exception
                );
            }

            curl_setopt($handle, CURLOPT_CUSTOMREQUEST, $method);
            curl_setopt($handle, CURLOPT_POSTFIELDS, $jsonPayload);
        } elseif ($method === 'DELETE') {
            curl_setopt($handle, CURLOPT_CUSTOMREQUEST, 'DELETE');
        }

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

    /**
     * Validate the registration settings returned by the backend.
     */
    private function registrationResult(array $respone): array
    {
        $data = $respone['data'] ?? null;
        if (
            !is_array($data) ||
            !isset($data['mode']) ||
            !is_string($data['mode'])
        ) {
            throw new RuntimeException('The backend returned invalid registration settings.');
        }
        return $data;
    }
}