<?php

declare(strict_types=1);

namespace App\Modules\Notification\Domain;

final readonly class Message
{
    /** @param array<string, string> $data machine readable, used by push to open the booking */
    public function __construct(
        public string $subject,
        public string $body,
        public array $data = [],
    ) {}

    /**
     * Replaces {placeholders}. Unknown ones are left as they are, so a typo stays visible.
     *
     * @param  array<string, string>  $values
     * @param  array<string, string>  $data
     */
    public static function render(string $subject, string $body, array $values, array $data = []): self
    {
        $pairs = [];

        foreach ($values as $key => $value) {
            $pairs['{'.$key.'}'] = $value;
        }

        return new self(strtr($subject, $pairs), strtr($body, $pairs), $data);
    }
}
