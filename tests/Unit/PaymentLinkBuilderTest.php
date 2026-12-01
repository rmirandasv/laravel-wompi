<?php

use Illuminate\Support\Facades\Http;
use Rmirandasv\Wompi\Enums\FormaPagoEnlace;
use Rmirandasv\Wompi\Exceptions\WompiValidationException;
use Rmirandasv\Wompi\Facades\Wompi;

describe('Payment link builder', function () {
    beforeEach(function () {
        config([
            'wompi.client_id' => 'client-de-prueba',
            'wompi.client_secret' => 'secreto-de-prueba',
            'wompi.token_cache.store' => 'array',
        ]);

        Http::fake([
            'id.wompi.sv/connect/token' => Http::response([
                'access_token' => 'token-de-prueba',
                'expires_in' => 3600,
            ]),
            'api.wompi.sv/EnlacePago' => Http::response([
                'idEnlace' => '4712120',
                'urlEnlace' => 'https://s.wompi.sv/2546900pGU',
                'urlQrCodeEnlace' => 'https://wompistorage.example/qr.jpg',
                'estaProductivo' => true,
            ], 201),
        ]);
    });

    it('sends the names the API of Wompi reads', function () {
        Wompi::paymentLink()
            ->amount(99.00)
            ->reference('PAY-2026-00001')
            ->productName('Orden SIV-2026-00001')
            ->redirectsTo('https://tienda.test/payments/wompi/return')
            ->notifiesTo('https://tienda.test/webhooks/wompi')
            ->withData('order_number', 'SIV-2026-00001')
            ->create();

        Http::assertSent(function ($request): bool {
            if (! str_contains($request->url(), 'EnlacePago')) {
                return false;
            }

            $payload = $request->data();

            expect($payload['formaPago'])->toBe([
                'PermitirTarjetaCreditoDebido' => true,
                'PermitirPagoConPuntoAgricola' => true,
                'PermitirPagoEnCuotasAgricola' => false,
                'PermitirPagoEnBitcoin' => false,
                'PermitePagoQuickPay' => false,
            ]);

            expect($payload['configuracion'])->toBe([
                'urlRedirect' => 'https://tienda.test/payments/wompi/return',
                'urlWebhook' => 'https://tienda.test/webhooks/wompi',
            ]);

            expect($payload['datosAdicionales'])->toBe(['order_number' => 'SIV-2026-00001']);

            return true;
        });
    });

    it('reads the forms of the configuration when the caller names none', function () {
        config(['wompi.payment_link.forms' => ['tarjeta_credito_debito', 'cuotas_agricola']]);

        Wompi::paymentLink()
            ->amount(99.00)
            ->reference('PAY-2026-00001')
            ->productName('Orden SIV-2026-00001')
            ->notifiesTo('https://tienda.test/webhooks/wompi')
            ->create();

        Http::assertSent(function ($request): bool {
            if (! str_contains($request->url(), 'EnlacePago')) {
                return false;
            }

            expect($request->data()['formaPago'])->toBe([
                'PermitirTarjetaCreditoDebido' => true,
                'PermitirPagoConPuntoAgricola' => false,
                'PermitirPagoEnCuotasAgricola' => true,
                'PermitirPagoEnBitcoin' => false,
                'PermitePagoQuickPay' => false,
            ]);

            return true;
        });
    });

    it('answers with the fields the application needs', function () {
        $link = Wompi::paymentLink()
            ->amount(99.00)
            ->reference('PAY-2026-00001')
            ->productName('Orden SIV-2026-00001')
            ->notifiesTo('https://tienda.test/webhooks/wompi')
            ->create();

        expect($link->id)->toBe('4712120')
            ->and($link->url)->toBe('https://s.wompi.sv/2546900pGU')
            ->and($link->qrUrl)->toBe('https://wompistorage.example/qr.jpg')
            ->and($link->isProductive)->toBeTrue()
            ->and($link->raw)->toHaveKey('idEnlace');
    });

    it('refuses a link without a form of payment', function () {
        config(['wompi.payment_link.forms' => []]);

        expect(fn () => Wompi::paymentLink()
            ->amount(99.00)
            ->reference('PAY-2026-00001')
            ->productName('Orden SIV-2026-00001')
            ->notifiesTo('https://tienda.test/webhooks/wompi')
            ->create()
        )->toThrow(WompiValidationException::class);
    });

    it('refuses a link with a form of payment that Wompi does not know', function () {
        expect(fn () => Wompi::paymentLink()
            ->amount(99.00)
            ->reference('PAY-2026-00001')
            ->productName('Orden SIV-2026-00001')
            ->acceptsForms('tarjeta_credito_debito', 'bitcoin_en_efectivo')
            ->notifiesTo('https://tienda.test/webhooks/wompi')
            ->create()
        )->toThrow(WompiValidationException::class);
    });

    it('refuses a link that configures the behavior without a way to notify', function () {
        expect(fn () => Wompi::paymentLink()
            ->amount(99.00)
            ->reference('PAY-2026-00001')
            ->productName('Orden SIV-2026-00001')
            ->redirectsTo('https://tienda.test/payments/wompi/return')
            ->create()
        )->toThrow(WompiValidationException::class);
    });

    it('accepts a link that notifies by email instead of by webhook', function () {
        Wompi::paymentLink()
            ->amount(99.00)
            ->reference('PAY-2026-00001')
            ->productName('Orden SIV-2026-00001')
            ->redirectsTo('https://tienda.test/payments/wompi/return')
            ->notifiesByEmailTo('tienda@example.test')
            ->create();

        Http::assertSent(function ($request): bool {
            if (! str_contains($request->url(), 'EnlacePago')) {
                return false;
            }

            expect($request->data()['configuracion']['emailsNotificacion'])->toBe('tienda@example.test');

            return true;
        });
    });

    it('knows the name the API reads for every form of payment', function () {
        expect(FormaPagoEnlace::TARJETA_CREDITO_DEBITO->apiName())->toBe('PermitirTarjetaCreditoDebido')
            ->and(FormaPagoEnlace::PUNTO_AGRICOLA->apiName())->toBe('PermitirPagoConPuntoAgricola')
            ->and(FormaPagoEnlace::CUOTAS_AGRICOLA->apiName())->toBe('PermitirPagoEnCuotasAgricola')
            ->and(FormaPagoEnlace::BITCOIN->apiName())->toBe('PermitirPagoEnBitcoin')
            ->and(FormaPagoEnlace::QUICK_PAY->apiName())->toBe('PermitePagoQuickPay');
    });
});

describe('Client with other credentials', function () {
    it('builds a client with the credentials it is given', function () {
        $client = Wompi::withCredentials('otro-client', 'otro-secreto');

        expect($client)->toBeInstanceOf(\Rmirandasv\Wompi\Contracts\WompiClientInterface::class);
    });

    it('keeps the credentials of the application when none is given', function () {
        $client = Wompi::withCredentials(null, null);

        expect($client)->toBeInstanceOf(\Rmirandasv\Wompi\Contracts\WompiClientInterface::class);
    });
});

describe('Client with the credentials of a store', function () {
    it('builds a client with the credentials of the array', function () {
        $client = Wompi::withCredentialsFrom([
            'client_id' => 'client-de-la-tienda',
            'client_secret' => 'secreto-de-la-tienda',
        ]);

        expect($client)->toBeInstanceOf(\Rmirandasv\Wompi\Contracts\WompiClientInterface::class);
    });

    it('falls back to the credentials of the application', function () {
        $client = Wompi::withCredentialsFrom(null);

        expect($client)->toBeInstanceOf(\Rmirandasv\Wompi\Contracts\WompiClientInterface::class);
    });
});
