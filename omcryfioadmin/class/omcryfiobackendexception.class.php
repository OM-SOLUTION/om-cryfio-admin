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

    /** The reply is not what the backend's contract says. */
    const UNEXPECTED = 'OmCryfioBackendUnexpected';

    /** The key that answered belongs to another role than the user's. */
    const WRONG_KEY = 'OmCryfioBackendWrongKey';

    const RATE_LIMITED = 'OmCryfioBackendRateLimited';


    /** @var string One of the constants above */
    public $reason;

    /** HTTP status, when the backend returned a response. */
    public ?int $httpStatus;

    /** Retry-After header as returned by the backend, when present. */
    public ?string $retryAfter;

    public function __construct(
        string  $reason,
        string  $detail = '',
        ?int    $httpStatus = null,
        ?string $retryAfter = null
    )
    {
        parent::__construct($detail !== '' ? $detail : $reason);
        $this->reason = $reason;
        $this->httpStatus = $httpStatus;
        $this->retryAfter = $retryAfter;
    }
}
