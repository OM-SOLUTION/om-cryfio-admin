<?php

use RobThree\Auth\TwoFactorAuth;

require_once __DIR__.'/omcryfioqrcodeprovider.class.php';

/**
 * All the two-factor rules: linking an authenticator app, checking codes,
 * recovery codes and the lockout. Pages call this class and never touch the tables.
 */
class OmCryfioTwoFactor
{
	/** Name the authenticator app shows next to the code. */
	const ISSUER = 'OM-Cryfio';

	const MAX_FAILED_ATTEMPTS = 5;
	const LOCK_SECONDS = 900;
	const RECOVERY_CODE_COUNT = 10;
	const QR_CODE_SIZE = 220;

	/** @var DoliDB */
	private $db;

	/** @var TwoFactorAuth */
	private $authenticator;

	/** @var string Table with one row per user: secret and sign-in state */
	private $totpTable;

	/** @var string Table with one row per recovery code */
	private $recoveryTable;

	public function __construct(DoliDB $db)
	{
		$this->db = $db;
		$this->authenticator = new TwoFactorAuth(new OmCryfioQrCodeProvider(), self::ISSUER);
		$this->totpTable = MAIN_DB_PREFIX.'omcryfioadmin_totp';
		$this->recoveryTable = MAIN_DB_PREFIX.'omcryfioadmin_recovery_code';
	}

	/**
	 * Whether the user has proved, with a first code, that their app is linked.
	 */
	public function isActivated(int $userId): bool
	{
		return $this->activationDate($userId) !== null;
	}

	/**
	 * When the app was linked, as a timestamp, or null if it is not.
	 */
	public function activationDate(int $userId): ?int
	{
		$row = $this->fetch($userId);

		return $row !== null && $row->date_activation !== null ? (int) $this->db->jdate($row->date_activation) : null;
	}

	/**
	 * How many recovery codes can still be used.
	 */
	public function countRecoveryCodes(int $userId): int
	{
		$sql = "SELECT COUNT(*) AS total FROM {$this->recoveryTable}"
			." WHERE date_used IS NULL AND fk_user = $userId";

		return (int) $this->db->fetch_object($this->query($sql))->total;
	}

	/**
	 * Whether too many wrong codes are currently blocking the user.
	 */
	public function isLocked(int $userId): bool
	{
		$row = $this->fetch($userId);

		return $row !== null && $this->isRowLocked($row);
	}

	/**
	 * Records that the user asks for a reset. Without this nobody can reset them.
	 */
	public function requestReset(int $userId): void
	{
		$requestedAt = $this->sqlDate(dol_now());

		$sql = "UPDATE {$this->totpTable} SET date_reset_request = $requestedAt"
			." WHERE date_activation IS NOT NULL AND fk_user = $userId";
		$this->query($sql);
	}

	/**
	 * When the user asked for a reset, as a timestamp, or null if they have not.
	 */
	public function resetRequestDate(int $userId): ?int
	{
		$row = $this->fetch($userId);

		return $row !== null && $row->date_reset_request !== null ? (int) $this->db->jdate($row->date_reset_request) : null;
	}

	/**
	 * Returns what the setup page needs to link an app. The secret is created on
	 * the first visit only, so reloading the page keeps a scanned QR code valid.
	 *
	 * @return array{secret: string, qr_code: string}
	 * @throws LogicException If an app is already linked: its secret is never shown again
	 */
	public function startEnrolment(User $user): array
	{
		$userId = (int) $user->id;
		$row = $this->fetch($userId);

		if ($row !== null && $row->date_activation !== null) {
			throw new LogicException('Two-factor authentication is already activated');
		}

		if ($row === null) {
			$secret = $this->authenticator->createSecret();
			// Stored encrypted: reading the database alone does not give the codes.
			$encryptedSecret = $this->db->escape(dolEncrypt($secret));
			$createdAt = $this->sqlDate(dol_now());

			$sql = "INSERT INTO {$this->totpTable} (fk_user, secret, date_creation)"
				." VALUES ($userId, '$encryptedSecret', $createdAt)";
			$this->query($sql);
		} else {
			$secret = dolDecrypt($row->secret);
		}

		return array(
			'secret' => $secret,
			'qr_code' => $this->authenticator->getQRCodeImageAsDataUri($user->login, $secret, self::QR_CODE_SIZE),
		);
	}

	/**
	 * Finishes the setup with the first code from the app.
	 *
	 * @return string[]|null The recovery codes in clear text, the only time they exist, or null if refused
	 */
	public function activate(int $userId, string $code): ?array
	{
		// An empty form is not a guess, so it is not counted.
		if ($this->normalize($code) === '') {
			return null;
		}

		$this->db->begin();

		$row = $this->fetch($userId, true);
		if ($row === null || $row->date_activation !== null || $this->isRowLocked($row)) {
			$this->db->rollback();
			return null;
		}

		if (!$this->acceptTotp($userId, $row, $this->normalize($code))) {
			$this->recordFailure($userId, $row);
			$this->db->commit();
			return null;
		}

		$activatedAt = $this->sqlDate(dol_now());
		$this->updateTotp($userId, "date_activation = $activatedAt, failed_attempts = 0, locked_until = NULL");
		$recoveryCodes = $this->createRecoveryCodes($userId);

		$this->db->commit();

		return $recoveryCodes;
	}

	/**
	 * Checks a code of an activated user. Wrong codes count towards the lockout.
	 *
	 * @param bool $allowRecoveryCode False where only the code from the app will do
	 */
	public function verify(int $userId, string $code, bool $allowRecoveryCode = true): bool
	{
		if ($this->normalize($code) === '') {
			return false;
		}

		$this->db->begin();

		$row = $this->fetch($userId, true);
		if ($row === null || $row->date_activation === null || $this->isRowLocked($row)) {
			$this->db->rollback();
			return false;
		}

		$code = $this->normalize($code);

		// Six digits come from the app; anything else is tried as a recovery code.
		if (preg_match('/^\d{6}$/', $code)) {
			$accepted = $this->acceptTotp($userId, $row, $code);
		} else {
			$accepted = $allowRecoveryCode && $this->consumeRecoveryCode($userId, $code);
		}

		if ($accepted) {
			// Someone who has a code needs no reset: a pending request is dropped.
			$this->updateTotp($userId, 'failed_attempts = 0, locked_until = NULL, date_reset_request = NULL');
		} else {
			$this->recordFailure($userId, $row);
		}

		$this->db->commit();

		return $accepted;
	}

	/**
	 * Replaces the recovery codes, confirmed by a code from the app: one leftover
	 * recovery code must not be enough to create ten more.
	 *
	 * @return string[]|null The new codes, or null if the code was refused
	 */
	public function regenerateRecoveryCodes(int $userId, string $code): ?array
	{
		if (!$this->verify($userId, $code, false)) {
			return null;
		}

		$this->db->begin();
		$recoveryCodes = $this->createRecoveryCodes($userId);
		$this->db->commit();

		return $recoveryCodes;
	}

	/**
	 * Removes the user's app and recovery codes and signs them out everywhere:
	 * their next step is a new sign-in and setup. The caller checks who may ask
	 * for this.
	 */
	public function reset(int $userId): void
	{
		$this->db->begin();
		$this->query('DELETE FROM '.$this->recoveryTable.' WHERE fk_user = '.$userId);
		$this->query('DELETE FROM '.$this->totpTable.' WHERE fk_user = '.$userId);
		$this->endSessions($userId);
		$this->db->commit();
	}

	/**
	 * Ends the user's open sessions, so one left on a lost phone or laptop does not
	 * outlive a reset. Dolibarr drops, on their next page, the sessions started
	 * before this date, which it reads as GMT.
	 */
	private function endSessions(int $userId): void
	{
		$now = $this->db->idate(dol_now(), 'gmt');

		$this->query('UPDATE '.MAIN_DB_PREFIX."user SET flagdelsessionsbefore = '$now' WHERE rowid = $userId");
	}

	/**
	 * @param bool $forUpdate Lock the row until the transaction ends, so that
	 *                        guesses sent at the same time are counted one by one
	 */
	private function fetch(int $userId, bool $forUpdate = false): ?object
	{
		$sql = "SELECT secret, date_activation, last_timestep, failed_attempts, locked_until, date_reset_request"
			." FROM {$this->totpTable} WHERE fk_user = $userId";

		if ($forUpdate) {
			$sql .= ' FOR UPDATE';
		}

		return $this->db->fetch_object($this->query($sql)) ?: null;
	}

	private function isRowLocked(object $row): bool
	{
		return $row->locked_until !== null && $this->db->jdate($row->locked_until) > dol_now();
	}

	/**
	 * Accepts a code from the app and remembers its time step.
	 */
	private function acceptTotp(int $userId, object $row, string $code): bool
	{
		$timestep = 0;
		// The 1 also accepts the previous and next 30 seconds, for phones whose clock drifts.
		$matches = $this->authenticator->verifyCode(dolDecrypt($row->secret), $code, 1, null, $timestep);

		// A time step is accepted once, so a code someone saw cannot be used again.
		if (!$matches || $timestep <= (int) $row->last_timestep) {
			return false;
		}

		$this->updateTotp($userId, 'last_timestep = '.((int) $timestep));

		return true;
	}

	/**
	 * Counts a wrong code and locks the user when the limit is reached.
	 */
	private function recordFailure(int $userId, object $row): void
	{
		$failedAttempts = (int) $row->failed_attempts + 1;
		$lockedUntil = 'NULL';

		if ($failedAttempts >= self::MAX_FAILED_ATTEMPTS) {
			$failedAttempts = 0;
			$lockedUntil = $this->sqlDate(dol_now() + self::LOCK_SECONDS);
		}

		$this->updateTotp($userId, "failed_attempts = $failedAttempts, locked_until = $lockedUntil");
	}

	/**
	 * Replaces the user's recovery codes. Only their hashes are stored, like passwords.
	 *
	 * @return string[] The codes as shown to the user, for example 1a2b3-c4d5e
	 */
	private function createRecoveryCodes(int $userId): array
	{
		$this->query('DELETE FROM '.$this->recoveryTable.' WHERE fk_user = '.$userId);

		$codes = array();
		for ($i = 0; $i < self::RECOVERY_CODE_COUNT; $i++) {
			$code = bin2hex(random_bytes(5));
			$escapedHash = $this->db->escape(password_hash($code, PASSWORD_DEFAULT));
			$createdAt = $this->sqlDate(dol_now());

			$sql = "INSERT INTO {$this->recoveryTable} (fk_user, code_hash, date_creation)"
				." VALUES ($userId, '$escapedHash', $createdAt)";
			$this->query($sql);

			$codes[] = substr($code, 0, 5).'-'.substr($code, 5);
		}

		return $codes;
	}

	/**
	 * Accepts an unused recovery code and marks it used.
	 */
	private function consumeRecoveryCode(int $userId, string $code): bool
	{
		$sql = "SELECT rowid, code_hash FROM {$this->recoveryTable}"
			." WHERE date_used IS NULL AND fk_user = $userId";
		$result = $this->query($sql);

		// Hashes are salted, so the code is compared with each one instead of searched in SQL.
		while ($row = $this->db->fetch_object($result)) {
			if (password_verify($code, $row->code_hash)) {
				$usedAt = $this->sqlDate(dol_now());
				$rowId = (int) $row->rowid;

				$sql = "UPDATE {$this->recoveryTable} SET date_used = $usedAt"
					." WHERE rowid = $rowId";
				$this->query($sql);
				return true;
			}
		}

		return false;
	}

	/**
	 * Ignores the spaces, dashes and capitals people type in codes.
	 */
	private function normalize(string $code): string
	{
		return strtolower(preg_replace('/[\s-]+/', '', $code));
	}

	private function updateTotp(int $userId, string $assignments): void
	{
		$this->query('UPDATE '.$this->totpTable.' SET '.$assignments.' WHERE fk_user = '.$userId);
	}

	/**
	 * A timestamp as a quoted date for SQL.
	 */
	private function sqlDate(int $timestamp): string
	{
		return "'".$this->db->idate($timestamp)."'";
	}

	/**
	 * Runs a query and stops the page if it fails, so an error never lets anyone through.
	 */
	private function query(string $sql)
	{
		$result = $this->db->query($sql);
		if (!$result) {
			dol_print_error($this->db);
			exit;
		}

		return $result;
	}
}
