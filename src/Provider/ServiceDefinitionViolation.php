<?php

declare(strict_types=1);

namespace Arp\Container\Provider;

/**
 * One finding of the ServiceDefinitionValidator. The code is one of the constants.
 */
final readonly class ServiceDefinitionViolation
{
    public const UNKNOWN_SECTION = 'unknown_section';
    public const INVALID_SECTION = 'invalid_section';
    public const INVALID_ID = 'invalid_id';
    public const INVALID_FACTORY = 'invalid_factory';
    public const INVALID_ALIAS_TARGET = 'invalid_alias_target';
    public const SELF_ALIAS = 'self_alias';
    public const UNKNOWN_ALIAS_TARGET = 'unknown_alias_target';
    public const LATE_ALIAS_TARGET = 'late_alias_target';
    public const CIRCULAR_ALIAS = 'circular_alias';

    /**
     * @param string|null $section  Null when the section itself is unknown
     * @param int|null    $position Counted from 1: the place of the entry in its section, or of an unknown section in
     *                              the configuration. Null when a whole section is invalid
     */
    public function __construct(
        public string $code,
        public ?string $section,
        public ?int $position,
        public string $message,
    ) {
    }
}
