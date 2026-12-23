<?php

declare(strict_types=1);

namespace App\Modules\Customers\Domain\ValueObjects;

use App\Modules\Shared\Domain\Exceptions\ValidationFailed;

/**
 * What the customer types about an address. The delivery zone may be left open;
 * then it is chosen at the checkout.
 */
final readonly class AddressDetails
{
    public const LABEL_MAX_LENGTH = 50;

    /** The same as the address of an order. */
    public const ADDRESS_MAX_LENGTH = 500;

    public const AREA_MAX_LENGTH = 100;

    /**
     * @param  string  $label  for example "Home"
     * @param  string  $area  may be empty
     */
    private function __construct(
        public string $label,
        public string $address,
        public string $area,
        public ?int $zoneId,
    ) {}

    public static function fromInput(string $label, string $address, string $area, ?int $zoneId): self
    {
        $label = self::line($label);
        $address = mb_check_encoding($address, 'UTF-8') ? trim(str_replace(["\r\n", "\r"], "\n", $address)) : '';
        $area = self::line($area);
        $errors = [];

        foreach (['label' => $label, 'address' => $address] as $field => $text) {
            if ($text === '') {
                $errors[$field][] = 'This field is required.';
            }
        }

        $limits = ['label' => [$label, self::LABEL_MAX_LENGTH], 'address' => [$address, self::ADDRESS_MAX_LENGTH], 'area' => [$area, self::AREA_MAX_LENGTH]];

        foreach ($limits as $field => [$text, $maxLength]) {
            if (mb_strlen($text) > $maxLength) {
                $errors[$field][] = "Use at most {$maxLength} characters.";
            }
        }

        if ($errors !== []) {
            throw ValidationFailed::withErrors($errors);
        }

        return new self($label, $address, $area, $zoneId);
    }

    /** Rebuilds saved details. Only the repository and tests call this. */
    public static function reconstitute(string $label, string $address, string $area, ?int $zoneId): self
    {
        return new self($label, $address, $area, $zoneId);
    }

    /** One text for the address field of an order. The area is left out when it would not fit any more. */
    public function forOrder(): string
    {
        $text = $this->area === '' ? $this->address : "{$this->address}\n{$this->area}";

        return mb_strlen($text) > self::ADDRESS_MAX_LENGTH ? $this->address : $text;
    }

    /** One line; several spaces become one. */
    private static function line(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
