<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Rmirandasv\Wompi\Facades\Wompi;

/**
 * Wompi replaces a payment link when it updates it, so the package reads the
 * current state first and lays the changes of the caller over it.
 */
describe('Payment link updates', function () {
    it('keeps the amount, the webhook and the forms of payment of the link', function () {
        Http::fake([
            'https://id.wompi.sv/connect/token' => Http::response([
                'access_token' => 'test_token',
                'expires_in' => 3600,
            ], 200),
            'https://api.wompi.sv/EnlacePago/123' => Http::response([
                'idEnlace' => 123,
                'nombreEnlace' => 'ORDER-1',
                'nombreProducto' => 'Camisa',
                'monto' => 100.00,
                'formaPago' => [
                    'permitirTarjetaCreditoDebido' => true,
                    'permitirPagoConPuntoAgricola' => false,
                    'permitirPagoEnCuotasAgricola' => false,
                    'permitirPagoEnBitcoin' => false,
                    'permitePagoQuickPay' => false,
                ],
                'configuracion' => [
                    'urlRedirect' => 'https://shop.test/return',
                    'urlWebhook' => 'https://shop.test/webhooks/wompi',
                ],
                'datosAdicionales' => ['order_uuid' => 'abc'],
            ], 200),
        ]);

        Wompi::updatePaymentLink(123, ['nombreProducto' => 'Camisa azul']);

        $put = null;

        foreach (Http::recorded() as [$request, $response]) {
            if ($request->method() === 'PUT') {
                $put = $request;
            }
        }

        expect($put)->not->toBeNull();

        $body = $put->data();

        // The field the caller changed.
        expect($body['nombreProducto'])->toBe('Camisa azul');

        // The fields the caller did not mention survive.
        expect($body['monto'])->toEqual(100.00)
            ->and($body['identificadorEnlaceComercio'])->toBe('ORDER-1')
            ->and($body['configuracion']['urlRedirect'])->toBe('https://shop.test/return')
            ->and($body['configuracion']['urlWebhook'])->toBe('https://shop.test/webhooks/wompi')
            ->and($body['datosAdicionales'])->toBe(['order_uuid' => 'abc']);

        // The forms of payment keep the names the API reads.
        expect($body['formaPago'])->toHaveKey('PermitirTarjetaCreditoDebido')
            ->and($body['formaPago']['PermitirTarjetaCreditoDebido'])->toBeTrue()
            ->and($body['formaPago']['PermitirPagoConPuntoAgricola'])->toBeFalse();
    });

    it('lets the caller turn a form of payment off', function () {
        Http::fake([
            'https://id.wompi.sv/connect/token' => Http::response([
                'access_token' => 'test_token',
                'expires_in' => 3600,
            ], 200),
            'https://api.wompi.sv/EnlacePago/123' => Http::response([
                'idEnlace' => 123,
                'nombreEnlace' => 'ORDER-1',
                'monto' => 100.00,
                'formaPago' => [
                    'permitirTarjetaCreditoDebido' => true,
                    'permitirPagoConPuntoAgricola' => true,
                ],
            ], 200),
        ]);

        Wompi::updatePaymentLink(123, [
            'formaPago' => ['PermitirPagoConPuntoAgricola' => false],
        ]);

        $put = null;

        foreach (Http::recorded() as [$request, $response]) {
            if ($request->method() === 'PUT') {
                $put = $request;
            }
        }

        expect($put->data()['formaPago']['PermitirPagoConPuntoAgricola'])->toBeFalse()
            ->and($put->data()['formaPago']['PermitirTarjetaCreditoDebido'])->toBeTrue();
    });

    it('keeps the amount and the name of a recurring payment link', function () {
        Http::fake([
            'https://id.wompi.sv/connect/token' => Http::response([
                'access_token' => 'test_token',
                'expires_in' => 3600,
            ], 200),
            'https://api.wompi.sv/EnlacePagoRecurrente/rec-1' => Http::response([
                'id' => 'rec-1',
                'nombre' => 'Suscripcion mensual',
                'monto' => 29.99,
                'descripcionProducto' => 'Plan mensual',
                'diaDePago' => 5,
            ], 200),
        ]);

        Wompi::updateRecurringPaymentLink('rec-1', ['descripcionProducto' => 'Plan mensual nuevo']);

        $put = null;

        foreach (Http::recorded() as [$request, $response]) {
            if ($request->method() === 'PUT') {
                $put = $request;
            }
        }

        expect($put)->not->toBeNull()
            ->and($put->data()['descripcionProducto'])->toBe('Plan mensual nuevo')
            ->and($put->data()['nombre'])->toBe('Suscripcion mensual')
            ->and($put->data()['monto'])->toEqual(29.99)
            ->and($put->data()['diaDePago'])->toBe(5);
    });

    it('reads the recurring link from the list when the single read is not allowed', function () {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'connect/token')) {
                return Http::response(['access_token' => 'test_token', 'expires_in' => 3600]);
            }

            if (str_contains($request->url(), '/EnlacePagoRecurrente/rec-1')) {
                return $request->method() === 'GET'
                    ? Http::response(['mensajes' => ['No autorizado']], 403)
                    : Http::response(['id' => 'rec-1', 'nombre' => 'Suscripcion mensual', 'monto' => 29.99]);
            }

            return Http::response([
                'resultado' => [
                    [
                        'id' => 'rec-1',
                        'nombre' => 'Suscripcion mensual',
                        'monto' => 29.99,
                        'diaDePago' => 5,
                    ],
                ],
            ]);
        });

        Wompi::updateRecurringPaymentLink('rec-1', ['descripcionProducto' => 'Nuevo']);

        $put = null;

        foreach (Http::recorded() as [$request, $response]) {
            if ($request->method() === 'PUT') {
                $put = $request;
            }
        }

        expect($put)->not->toBeNull()
            ->and($put->data()['monto'])->toEqual(29.99)
            ->and($put->data()['nombre'])->toBe('Suscripcion mensual');
    });
});
