<?php

namespace Rmirandasv\Wompi\PaymentLinks;

/**
 * A payment link of Wompi, ready to be paid.
 *
 * The builder answers with the fields the application needs, so the caller
 * never reads the names that the API of Wompi uses.
 */
final readonly class PaymentLink
{
    /**
     * @param  string  $id  The identifier of the link in Wompi.
     * @param  string|null  $url  The address the shopper pays at.
     * @param  string|null  $qrUrl  The address of the QR code of the link.
     * @param  bool  $isProductive  Whether the link can be paid right now.
     * @param  array<string, mixed>  $raw  The whole answer of Wompi.
     */
    public function __construct(
        public string $id,
        public ?string $url,
        public ?string $qrUrl,
        public bool $isProductive,
        public array $raw = [],
    ) {
        //
    }
}
