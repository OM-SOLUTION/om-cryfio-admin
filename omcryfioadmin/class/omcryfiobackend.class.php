<?php

use Dotenv\Dotenv;
use Dotenv\Exception\InvalidFileException;

require_once __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/../lib/roles.php';
require_once __DIR__.'/omcryfiobackendexception.class.php';

/**
 * Client of the backend's admin API. The backend has no admin users: it trusts one
 * secret key per role, and Dolibarr picks the key from the signed-in user's role.
 * The backend enforces what each key may do, so a Dolibarr bug could not give an
 * Admin an Owner's actions.
 *
 * The address and the keys come from environment variables or, in development,
 * from the .env file, so no secret sits in the database or in a form.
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

	/** States an account can have, as the backend names them. */
	const ACCOUNT_STATUSES = array('PENDING_REGISTRATION', 'ACTIVE', 'SUSPENDED', 'DELETION_PENDING');

	/** Who may create an account, as the backend names it. */
	const REGISTRATION_MODES = array('OPEN', 'INVITE_ONLY', 'CLOSED');

	/** Most accounts the backend returns at once. */
	const MAX_PAGE_SIZE = 100;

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

		$baseUrl = rtrim(self::setting(self::ENV_URL), '/');
		$key = self::setting(self::ENV_KEYS[$role]);
		$scheme = parse_url($baseUrl, PHP_URL_SCHEME);

		if (!in_array($scheme, array('http', 'https'), true) || $key === '') {
			throw new OmCryfioBackendException(
				OmCryfioBackendException::NOT_CONFIGURED,
				'Set '.self::ENV_URL.' to an http(s) address and '.self::ENV_KEYS[$role].' to the key of the '.$role.' role'
			);
		}

		return new self($role, $baseUrl, $key, (string) $user->login);
	}

	/**
	 * Reads a setting from the environment or, if it is not set there, from the
	 * .env file at the root of the repository. Production has no such file.
	 *
	 * @throws OmCryfioBackendException If the .env file cannot be understood
	 */
	private static function setting(string $name): string
	{
		$value = getenv($name);
		if ($value !== false) {
			return $value;
		}

		try {
			$file = Dotenv::createArrayBacked(dirname(__DIR__, 2))->safeLoad();
		} catch (InvalidFileException $exception) {
			// Its message is left out because it quotes the line, which may hold a secret.
			throw new OmCryfioBackendException(OmCryfioBackendException::NOT_CONFIGURED, 'The .env file has a syntax error');
		}

		return (string) ($file[$name] ?? '');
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
		$data = $this->send('GET', '/whoami');

		$keyName = $data['keyname'] ?? null;
		$scopes = $data['scopes'] ?? null;
		if (!is_string($keyName) || !is_array($scopes) || $scopes !== array_filter($scopes, 'is_string')) {
			$this->fail(OmCryfioBackendException::UNEXPECTED, 'whoami has no key name or scopes');
		}

		// Catches the two keys set the wrong way round, which would silently change what people may do.
		if ($keyName !== $this->role) {
			$this->fail(OmCryfioBackendException::WRONG_KEY, 'the '.$this->role.' role reached the key "'.$keyName.'"');
		}

		$this->keyChecked = true;

		return array('key_name' => $keyName, 'scopes' => array_values($scopes));
	}

	/**
	 * Searches accounts, newest first. Pages start at 0.
	 *
	 * @param string $email  Part of an email address, or empty for all
	 * @param string $status One of ACCOUNT_STATUSES, or empty for all
	 * @return array{items: array[], page: int, size: int, totalItems: int, totalPages: int}
	 * @throws InvalidArgumentException If a value is not one the backend accepts
	 * @throws OmCryfioBackendException
	 */
	public function listAccounts(string $email = '', string $status = '', int $page = 0, int $size = 20): array
	{
		if ($page < 0 || $size < 1 || $size > self::MAX_PAGE_SIZE) {
			throw new InvalidArgumentException('The page must be 0 or more and the size between 1 and '.self::MAX_PAGE_SIZE);
		}
		if ($status !== '' && !in_array($status, self::ACCOUNT_STATUSES, true)) {
			throw new InvalidArgumentException('Unknown account status');
		}

		$query = array('page' => $page, 'size' => $size);
		if (trim($email) !== '') {
			$query['email'] = trim($email);
		}
		if ($status !== '') {
			$query['status'] = $status;
		}

		$data = $this->call('GET', '/accounts', $query);
		if (!is_array($data['items'] ?? null) || !is_int($data['totalItems'] ?? null)) {
			$this->fail(OmCryfioBackendException::UNEXPECTED, 'the account list has no items or total');
		}

		return $data;
	}

	/**
	 * Reads one account, with the storage it uses and its open sessions.
	 *
	 * @throws InvalidArgumentException If the id is not a UUID
	 * @throws OmCryfioBackendException With NOT_FOUND if there is no such account
	 */
	public function getAccount(string $accountId): array
	{
		// Also keeps anything else out of the path of the request.
		if (!preg_match('/\A[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/i', $accountId)) {
			throw new InvalidArgumentException('The account id is not a UUID');
		}

		$data = $this->call('GET', '/accounts/'.$accountId);
		if (!is_string($data['id'] ?? null)) {
			$this->fail(OmCryfioBackendException::UNEXPECTED, 'the account has no id');
		}

		return $data;
	}

	/**
	 * Reads who may create an account, and the invite code. Owners only.
	 *
	 * @return array{mode: string, inviteCode: ?string, updatedAt: string}
	 * @throws OmCryfioBackendException
	 */
	public function getRegistration(): array
	{
		return $this->registration($this->call('GET', '/registration'));
	}

	/**
	 * Changes who may create an account. Owners only. The backend generates an
	 * invite code when the mode becomes INVITE_ONLY and there is none yet.
	 *
	 * @param string $mode One of REGISTRATION_MODES
	 * @return array The new settings, as getRegistration() returns them
	 * @throws InvalidArgumentException If the mode is unknown
	 * @throws OmCryfioBackendException
	 */
	public function changeRegistrationMode(string $mode): array
	{
		if (!in_array($mode, self::REGISTRATION_MODES, true)) {
			throw new InvalidArgumentException('Unknown registration mode');
		}

		return $this->registration($this->call('PUT', '/registration/mode', array(), array('mode' => $mode)));
	}

	/**
	 * Replaces the invite code. Owners only.
	 *
	 * @param string $code New code, or empty to let the backend generate one
	 * @return array The new settings, as getRegistration() returns them
	 * @throws InvalidArgumentException If the code does not have the right form
	 * @throws OmCryfioBackendException
	 */
	public function changeInviteCode(string $code = ''): array
	{
		$code = trim($code);
		if ($code !== '' && !preg_match('/\A[A-Za-z0-9_-]{6,64}\z/', $code)) {
			throw new InvalidArgumentException('An invite code is 6 to 64 letters, numbers, - or _');
		}

		$payload = array('inviteCode' => $code !== '' ? $code : null);

		return $this->registration($this->call('PUT', '/registration/invite-code', array(), $payload));
	}

	/**
	 * Checks the registration settings received.
	 *
	 * @throws OmCryfioBackendException
	 */
	private function registration(array $data): array
	{
		if (!in_array($data['mode'] ?? null, self::REGISTRATION_MODES, true)) {
			$this->fail(OmCryfioBackendException::UNEXPECTED, 'the registration settings have no known mode');
		}

		return $data;
	}

	/**
	 * Reads whether maintenance is on, and the message users see. Owners only.
	 *
	 * @return array{enabled: bool, message: ?string}
	 * @throws OmCryfioBackendException
	 */
	public function getMaintenance(): array
	{
		$data = $this->call('GET', '/maintenance');
		if (!is_bool($data['enabled'] ?? null)) {
			$this->fail(OmCryfioBackendException::UNEXPECTED, 'the maintenance state is missing');
		}

		return $data;
	}

	/**
	 * Closes the platform to its users. Owners only.
	 *
	 * @param string $message Shown to users, or empty for the backend's own message
	 * @throws OmCryfioBackendException With REJECTED if the message is too long or has line breaks
	 */
	public function enableMaintenance(string $message = ''): void
	{
		$this->call('POST', '/maintenance', array(), array('message' => $message));
	}

	/**
	 * Opens the platform again. Owners only.
	 *
	 * @throws OmCryfioBackendException
	 */
	public function disableMaintenance(): void
	{
		$this->call('DELETE', '/maintenance');
	}

	/**
	 * Calls an endpoint of the admin API and returns the "data" of the reply.
	 * The key is checked before the first call, so swapped keys can never let an
	 * Admin do what only an Owner may, whichever page makes the call.
	 *
	 * @param string     $method  GET, POST, PUT or DELETE
	 * @param string     $path    Path under /api/v1/admin, for example /accounts
	 * @param array      $query   Query parameters
	 * @param array|null $payload Body, sent as JSON; null for none
	 * @throws OmCryfioBackendException
	 */
	private function call(string $method, string $path, array $query = array(), ?array $payload = null): array
	{
		if (!$this->keyChecked) {
			$this->whoami();
		}

		return $this->send($method, $path, $query, $payload);
	}

	/**
	 * Sends the request without checking the key first. Only whoami(), which is
	 * that check, and call(), which has done it, may use this.
	 *
	 * @throws OmCryfioBackendException
	 */
	private function send(string $method, string $path, array $query = array(), ?array $payload = null): array
	{
		$url = $this->baseUrl.self::API_PATH.$path;
		if ($query) {
			$url .= '?'.http_build_query($query);
		}
		// Sent to the backend and kept in its audit log, to follow one action across both logs.
		$requestId = bin2hex(random_bytes(8));

		$headers = array(
			'Accept: application/json',
			'X-Admin-Key: '.$this->key,
			'X-Acting-User: '.$this->actingUser,
			'X-Request-Id: '.$requestId,
		);

		$curl = curl_init($url);
		if ($payload !== null) {
			$headers[] = 'Content-Type: application/json';
			// A broken character is replaced, so that it does not make the whole call fail.
			curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE));
		}
		curl_setopt_array($curl, array(
			CURLOPT_CUSTOMREQUEST => $method,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
			CURLOPT_TIMEOUT => self::TIMEOUT,
			// A redirect would send the key to another address.
			CURLOPT_FOLLOWLOCATION => false,
			CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
			// The backend is on a private network, so never through a proxy.
			CURLOPT_NOPROXY => '*',
			CURLOPT_HTTPHEADER => $headers,
		));
		$body = curl_exec($curl);
		$status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
		$curlError = curl_error($curl);

		// Only the path is logged: a query may hold an email address, and the key is never logged.
		$logLine = $method.' '.self::API_PATH.$path.' request '.$requestId.' -> '.($body === false ? $curlError : $status);
		if ($body === false) {
			$this->fail(OmCryfioBackendException::UNREACHABLE, $logLine);
		}
		if ($status === 403) {
			$this->fail(OmCryfioBackendException::REFUSED, $logLine);
		}

		$reply = json_decode($body, true);
		// Another server at this address could also answer 404 or 400, but not with the backend's envelope.
		$isRefusal = is_array($reply) && ($reply['success'] ?? null) === false;
		if ($status === 404 && $isRefusal) {
			$this->fail(OmCryfioBackendException::NOT_FOUND, $logLine);
		}
		if ($status === 400 && $isRefusal) {
			$this->fail(OmCryfioBackendException::REJECTED, $logLine, $this->explanation($reply));
		}

		// The reply must follow the backend's envelope: success, a status equal to the HTTP one, data.
		$isValid = $status >= 200 && $status < 300
			&& is_array($reply)
			&& ($reply['success'] ?? null) === true
			&& ($reply['status'] ?? null) === $status
			&& is_array($reply['data'] ?? array());
		if (!$isValid) {
			$this->fail(OmCryfioBackendException::UNEXPECTED, $logLine);
		}

		dol_syslog('OmCryfioBackend '.$logLine, LOG_DEBUG);

		return $reply['data'] ?? array();
	}

	/**
	 * What the backend says is wrong with the values sent: the errors of each
	 * field, or its general message when there are none.
	 *
	 * @param array $reply Decoded reply
	 */
	private function explanation(array $reply): string
	{
		$errors = array_filter((array) ($reply['errors'] ?? array()), 'is_string');
		if ($errors) {
			return implode(', ', $errors);
		}

		return is_string($reply['message'] ?? null) ? $reply['message'] : '';
	}

	/**
	 * Logs why a call failed, then stops it.
	 *
	 * @throws OmCryfioBackendException
	 */
	private function fail(string $reason, string $detail, string $explanation = ''): void
	{
		dol_syslog('OmCryfioBackend failed ('.$reason.'): '.$detail, LOG_WARNING);

		throw new OmCryfioBackendException($reason, $detail, $explanation);
	}
}
