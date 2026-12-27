<?php

require_once __DIR__ . '/../lib/roles.php';
require_once __DIR__ . '/omcryfiobackendexception.class.php';
require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Client of the backend's admin API. The backend has no admin users: it trusts one
 * secret key per role, and Dolibarr picks the key from the signed-in user's role.
 * The backend enforces what each key may do, so a Dolibarr bug could not give an
 * Admin an Owner's actions.
 *
 * The address and the keys come from environment variables, so no secret sits in
 * the database or in a form.
 */
class OmCryfioBackend
{
    /** Address of the backend, for example http://backend:8080 */
    const ENV_URL = 'OMCRYFIO_BACKEND_URL';

    /** Environment variable holding the key of each role. */
    const ENV_KEYS = array(
        'owner' => 'OMCRYFIO_ADMIN_KEY_OWNER',
        'admin' => 'OMCRYFIO_ADMIN_KEY_ADMIN',
    );

    const API_PATH = '/api/v1/admin';
    const CONNECT_TIMEOUT = 3;
    const TIMEOUT = 10;

    /** @var string owner or admin: also the name the backend gives the key */
    private $role;

    /** @var string Backend address without a trailing slash */
    private $baseUrl;

    /** @var string */
    private $key;

    /** @var string Login of the user who clicked, kept by the backend in its audit log */
    private $actingUser;

    /** @var bool True once the backend has confirmed that the key is the role's */
    private $keyChecked = false;

    private function __construct(string $role, string $baseUrl, string $key, string $actingUser)
    {
        $this->role = $role;
        $this->baseUrl = $baseUrl;
        $this->key = $key;
        $this->actingUser = $actingUser;
    }

    /**
     * Builds the client for a user, with the key of their role.
     *
     * @throws OmCryfioBackendException If the user has no role or the settings are missing
     */
    public static function forUser(User $user): self
    {
        $role = omcryfioadmin_role($user);
        if ($role === '') {
            throw new OmCryfioBackendException(OmCryfioBackendException::NO_ROLE);
        }

        try {
            $localConfig = \Dotenv\Dotenv::createArrayBacked(dirname(__DIR__, 2))->safeLoad();
        } catch (Dotenv\Exception\InvalidFileException $exception) {
            throw new OmCryfioBackendException(
                OmCryfioBackendException::NOT_CONFIGURED,
                'The local .env file is invalid.'
            );
        }
        $baseUrl = getenv(self::ENV_URL);
        if ($baseUrl === false) {
            $baseUrl = $localConfig[self::ENV_URL] ?? '';
        }
        $keyName = self::ENV_KEYS[$role];
        $key = getenv($keyName);
        if ($key === false) {
            $key = $localConfig[$keyName] ?? '';
        }
        $baseUrl = rtrim($baseUrl, '/');
        $scheme = parse_url($baseUrl, PHP_URL_SCHEME);

        if (!in_array($scheme, array('http', 'https'), true) || $key === '') {
            throw new OmCryfioBackendException(
                OmCryfioBackendException::NOT_CONFIGURED,
                'Set ' . self::ENV_URL . ' to an http(s) address and ' . self::ENV_KEYS[$role] . ' to the key of the ' . $role . ' role'
            );
        }

        return new self($role, $baseUrl, $key, (string)$user->login);
    }

    /**
     * Asks the backend which key it sees and what that key may do. This is the
     * connection test: it works with any valid key.
     *
     * @return array{key_name: string, scopes: string[]}
     * @throws OmCryfioBackendException
     */
    public function whoami(): array
    {
        $data = $this->send('/whoami');

        $keyName = $data['keyname'] ?? null;
        $scopes = $data['scopes'] ?? null;
        if (!is_string($keyName) || !is_array($scopes) || $scopes !== array_filter($scopes, 'is_string')) {
            $this->fail(OmCryfioBackendException::UNEXPECTED, 'whoami has no key name or scopes');
        }

        // Catches the two keys set the wrong way round, which would silently change what people may do.
        if ($keyName !== $this->role) {
            $this->fail(OmCryfioBackendException::WRONG_KEY, 'the ' . $this->role . ' role reached the key "' . $keyName . '"');
        }

        $this->keyChecked = true;

        return array('key_name' => $keyName, 'scopes' => array_values($scopes));
    }

    /**
     * Search accounts. Pages are zero-based.
     */
    public function listAccounts(
        ?string $email = null,
        ?string $status = null,
        int     $page = 0,
        int     $size = 20
    ): array
    {
        if ($page < 0 || $size < 1 || $size > 100) {
            throw new InvalidArgumentException('Invalid page or page size.');
        }

        $allowedStatuses = array(
            'PENDING_REGISTRATION',
            'ACTIVE',
            'SUSPENDED',
            'DELETION_PENDING',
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

        $data = $this->get('/accounts', $query);

        if (!isset($data['items']) || !is_array($data['items'])) {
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

        $data = $this->get('/accounts/' . rawurlencode($accountId));

        if (!isset($data['id']) || !is_string($data['id'])) {
            throw new RuntimeException('The backend returned invalid account details.');
        }

        return $data;
    }

    /**
     * Calls a GET endpoint of the admin API and returns the "data" of the reply.
     * The key is checked before the first call, so swapped keys can never give an
     * Admin the Owner's data, whichever page makes the call.
     *
     * @param string $path Path under /api/v1/admin, for example /accounts
     * @param array $query Query parameters
     * @throws OmCryfioBackendException
     */
    public function get(string $path, array $query = array()): array
    {
        if (!$this->keyChecked) {
            $this->whoami();
        }

        return $this->send($path, $query);
    }

    /**
     * Send a state-changing request after checking the user's role key.
     */
    private function write(string $method, string $path, ?array $payload = null): array
    {
        if (!in_array($method, array('PUT', 'POST', 'DELETE'), true)) {
            throw new InvalidArgumentException('Unsupported HTTP method.');
        }

        if (!$this->keyChecked) {
            $this->whoami();
        }

        return $this->send($path, array(), $method, $payload);
    }

    /**
     * Sends the request without checking the key first. Only whoami(), which is
     * that check, and the public methods that have done it may call this.
     *
     * @throws OmCryfioBackendException
     */
    private function send(
        string $path,
        array  $query = array(),
        string $method = 'GET',
        ?array $payload = null
    ): array
    {
        $url = $this->baseUrl . $path;
        if ($query) {
            $url .= '?' . http_build_query($query);
        }
        // Sent to the backend and kept in its audit log, to follow one action across both logs.
        $requestId = bin2hex(random_bytes(8));
        $retryAfter = null;
        $jsonPayload = null;

        if ($payload !== null) {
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
        }
        $curl = curl_init($url);
        curl_setopt_array($curl, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            // A redirect would send the key to another address.
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            // The backend is on a private network, so never through a proxy.
            CURLOPT_NOPROXY => '*',
            CURLOPT_HTTPHEADER => array(
                'Accept: application/json',
                'Content-Type: application/json',
                'X-Admin-Key: ' . $this->key,
                'X-Acting-User: ' . $this->actingUser,
                'X-Request-Id: ' . $requestId,
            ),
            CURLOPT_HEADERFUNCTION => static function ($handle, string $header) use (&$retryAfter): int {
                if (preg_match('/^HTTP\/\S+\s+\d{3}/i', $header)) {
                    $retryAfter = null;
                } elseif (stripos($header, 'Retry-After:') === 0) {
                    $retryAfter = substr(trim(substr($header, strlen('Retry-After:'))), 0, 128);
                }

                return strlen($header);
            },
        ));
        if ($method !== 'GET') {
            curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $method);
        }

        if ($jsonPayload !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $jsonPayload);
        }
        $body = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($curl);

        // Only the path is logged: a query may hold an email address, and the key is never logged.
        $logLine = $method . ' ' . self::API_PATH . ' request ' . $requestId . ' -> ' . ($body === false ? $curlError : $status);
        if ($body === false) {
            $this->fail(OmCryfioBackendException::UNREACHABLE, $logLine);
        }
        if ($status === 429) {
            $this->fail(
                OmCryfioBackendException::RATE_LIMITED,
                $logLine,
                $status,
                $retryAfter
            );
        }
        if ($status === 403) {
            $this->fail(OmCryfioBackendException::REFUSED, $logLine, $status);
        }

        // The reply must follow the backend's envelope: success, a status equal to the HTTP one, data.
        $reply = json_decode($body, true);
        $isValid = $status >= 200 && $status < 300
            && is_array($reply)
            && ($reply['success'] ?? null) === true
            && ($reply['status'] ?? null) === $status
            && is_array($reply['data'] ?? array());
        if (!$isValid) {
            $this->fail(OmCryfioBackendException::UNEXPECTED, $logLine, $status);
        }

        dol_syslog('OmCryfioBackend ' . $logLine, LOG_DEBUG);

        return $reply['data'] ?? array();
    }

    /**
     * Logs why a call failed, then stops it.
     *
     * @throws OmCryfioBackendException
     */
    private function fail(
        string  $reason,
        string  $detail,
        ?int    $httpStatus = null,
        ?string $retryAfter = null
    ): void
    {
        dol_syslog('OmCryfioBackend failed (' . $reason . '): ' . $detail, LOG_WARNING);

        throw new OmCryfioBackendException(
            $reason,
            $detail,
            $httpStatus,
            $retryAfter
        );
    }
}
