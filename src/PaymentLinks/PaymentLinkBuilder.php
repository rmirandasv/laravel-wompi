<?php

namespace Rmirandasv\Wompi\PaymentLinks;

use Rmirandasv\Wompi\Contracts\WompiClientInterface;
use Rmirandasv\Wompi\DTOs\Requests\PaymentLinkRequestDTO;
use Rmirandasv\Wompi\Enums\FormaPagoEnlace;
use Rmirandasv\Wompi\Exceptions\WompiValidationException;

/**
 * Builds a payment link of Wompi.
 *
 * The builder owns the shape of the request: the names that the API of Wompi
 * reads, the rules that the API enforces and the payload that travels. The
 * caller only says what the link is about: how much it is, which reference
 * carries it, where the shopper comes back and where the store hears about
 * the transaction.
 *
 * @see https://docs.wompi.sv/metodos-api/enlace-de-pago
 */
class PaymentLinkBuilder
{
    private ?float $amount = null;

    private string $reference = '';

    private string $productName = '';

    private ?string $redirectUrl = null;

    private ?string $webhookUrl = null;

    private ?string $notificationEmails = null;

    /**
     * @var list<string>
     */
    private array $forms = [];

    /**
     * @var array<string, string>
     */
    private array $data = [];

    public function __construct(private readonly WompiClientInterface $client)
    {
        //
    }

    /**
     * The amount the shopper pays.
     */
    public function amount(float $amount): self
    {
        $this->amount = $amount;

        return $this;
    }

    /**
     * The reference the merchant knows the payment by.
     *
     * It is the reference that the webhook and the redirect carry, so the
     * store finds the payment without guessing.
     */
    public function reference(string $reference): self
    {
        $this->reference = $reference;

        return $this;
    }

    /**
     * The name the shopper reads on the payment screen.
     */
    public function productName(string $name): self
    {
        $this->productName = $name;

        return $this;
    }

    /**
     * Where Wompi sends the shopper once the payment is done.
     */
    public function redirectsTo(string $url): self
    {
        $this->redirectUrl = $url;

        return $this;
    }

    /**
     * Where Wompi notifies the store that the transaction was made.
     */
    public function notifiesTo(string $url): self
    {
        $this->webhookUrl = $url;

        return $this;
    }

    /**
     * The emails Wompi notifies that the transaction was made.
     *
     * They are the alternative to the webhook, and they are separated by
     * commas.
     */
    public function notifiesByEmailTo(string $emails): self
    {
        $this->notificationEmails = $emails;

        return $this;
    }

    /**
     * The forms of payment the link accepts.
     *
     * The names are the ones of {@see FormaPagoEnlace}. When the caller does
     * not name any, the ones of the configuration of the package are used.
     */
    public function acceptsForms(string ...$forms): self
    {
        $this->forms = array_values($forms);

        return $this;
    }

    /**
     * A piece of data the store carries in the link.
     */
    public function withData(string $key, string $value): self
    {
        $this->data[$key] = $value;

        return $this;
    }

    /**
     * Create the link.
     */
    public function create(): PaymentLink
    {
        $this->validate();

        $response = $this->client->createPaymentLink($this->toDto());

        $url = $response->get('urlEnlace') ?? $response->get('urlEnlaceLargo');

        return new PaymentLink(
            id: (string) ($response->get('idEnlace') ?? ''),
            url: is_string($url) ? $url : null,
            qrUrl: $response->get('urlQrCodeEnlace'),
            isProductive: (bool) $response->get('estaProductivo'),
            raw: $response->toArray(),
        );
    }

    /**
     * The request that travels.
     */
    private function toDto(): PaymentLinkRequestDTO
    {
        return new PaymentLinkRequestDTO(
            monto: $this->amount,
            identificadorEnlaceComercio: $this->reference,
            nombreProducto: $this->productName,
            formaPago: $this->formaPago(),
            configuracion: $this->configuracion(),
            datosAdicionales: $this->data,
        );
    }

    /**
     * The forms of payment, with the names the API reads.
     *
     * The API wants every form, and at least one of them enabled.
     *
     * @return array<string, bool>
     */
    private function formaPago(): array
    {
        $formaPago = [];

        foreach (FormaPagoEnlace::cases() as $form) {
            $formaPago[$form->apiName()] = in_array($form->value, $this->forms(), true);
        }

        return $formaPago;
    }

    /**
     * The behavior of the link.
     *
     * @return array<string, string>
     */
    private function configuracion(): array
    {
        $configuracion = [];

        if ($this->redirectUrl !== null) {
            $configuracion['urlRedirect'] = $this->redirectUrl;
        }

        if ($this->webhookUrl !== null) {
            $configuracion['urlWebhook'] = $this->webhookUrl;
        }

        if ($this->notificationEmails !== null) {
            $configuracion['emailsNotificacion'] = $this->notificationEmails;
        }

        return $configuracion;
    }

    /**
     * The forms of payment the link accepts.
     *
     * @return list<string>
     */
    private function forms(): array
    {
        if ($this->forms !== []) {
            return $this->forms;
        }

        $configured = config('wompi.payment_link.forms', []);

        return is_array($configured) ? array_values(array_filter($configured, 'is_string')) : [];
    }

    /**
     * Check what the API of Wompi refuses.
     */
    private function validate(): void
    {
        foreach ($this->forms() as $form) {
            if (FormaPagoEnlace::tryFrom($form) === null) {
                throw new WompiValidationException(
                    'The payment link has a form of payment that Wompi does not know.',
                    ['formaPago' => ["The form of payment [{$form}] does not exist."]],
                );
            }
        }

        if ($this->forms() === []) {
            throw new WompiValidationException(
                'The payment link needs at least one form of payment.',
                ['formaPago' => ['Enable at least one form of payment.']],
            );
        }

        $configuracion = $this->configuracion();

        if ($configuracion === []) {
            return;
        }

        if (! isset($configuracion['urlWebhook']) && ! isset($configuracion['emailsNotificacion'])) {
            throw new WompiValidationException(
                'The payment link needs a way to notify the transaction.',
                ['configuracion' => ['Give a webhook address or the emails to notify.']],
            );
        }
    }
}
