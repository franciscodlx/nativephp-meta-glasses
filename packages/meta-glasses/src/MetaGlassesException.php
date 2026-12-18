<?php

namespace Franciscodlxdev\MetaGlasses;

use RuntimeException;

/**
 * An error of the glasses, with the same codes as the rest of the family
 * (rn-meta-glasses, flutter_meta_glasses, capacitor-meta-glasses…).
 */
class MetaGlassesException extends RuntimeException
{
    public const CODES = [
        'NOT_SUPPORTED',
        'NOT_CONFIGURED',
        'BLUETOOTH_DENIED',
        'NOT_REGISTERED',
        'REGISTRATION_FAILED',
        'PERMISSION_DENIED',
        'NO_DEVICE',
        'UPDATE_REQUIRED',
        'SESSION_FAILED',
        'CAMERA_FAILED',
        'CAPTURE_FAILED',
        'BUSY',
        'TIMEOUT',
        'DEVICE_HEALTH',
        'NO_ACTIVITY',
        'MOCK_UNAVAILABLE',
        'UNKNOWN',
    ];

    public readonly string $glassesCode;

    public function __construct(string $code, string $message)
    {
        parent::__construct($message);
        $this->glassesCode = in_array($code, self::CODES, true) ? $code : 'UNKNOWN';
    }
}
