<?php

/**
 * A call to the backend failed. $reason is the language key of the message to
 * show, so a page can tell the user what went wrong without knowing how.
 */
class OmCryfioBackendException extends RuntimeException
{
	/** The address or the key of the user's role is not set. */
	const NOT_CONFIGURED = 'OmCryfioBackendNotConfigured';

	/** The user has neither role, so no key applies. */
	const NO_ROLE = 'OmCryfioBackendNoRole';

	/** Nothing answered in time. */
	const UNREACHABLE = 'OmCryfioBackendUnreachable';

	/** The backend answered 403: wrong key, or the key lacks the permission. */
	const REFUSED = 'OmCryfioBackendRefused';

	/** What was asked for does not exist, for example an account. */
	const NOT_FOUND = 'OmCryfioBackendNotFound';

	/** The backend refused the values sent; $explanation says why. */
	const REJECTED = 'OmCryfioBackendRejected';

	/** The reply is not what the backend's contract says. */
	const UNEXPECTED = 'OmCryfioBackendUnexpected';

	/** The key that answered belongs to another role than the user's. */
	const WRONG_KEY = 'OmCryfioBackendWrongKey';

	/** @var string One of the constants above */
	public $reason;

	/** @var string The backend's own words, in English and to be escaped; empty except for REJECTED */
	public $explanation;

	public function __construct(string $reason, string $detail = '', string $explanation = '')
	{
		parent::__construct($detail !== '' ? $detail : $reason);
		$this->reason = $reason;
		$this->explanation = $explanation;
	}
}
