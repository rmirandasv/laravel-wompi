<?php

use Illuminate\Support\Facades\Http;
use Rmirandasv\Wompi\Facades\Wompi;

/**
 * A file that travels in a multipart request has to carry its name.
 */
describe('Payment link image', function () {
    it('sends the file with its name', function () {
        Http::fake([
            'https://id.wompi.sv/connect/token' => Http::response([
                'access_token' => 'test_token',
                'expires_in' => 3600,
            ], 200),
            'https://api.wompi.sv/EnlacePago/123/imagen*' => Http::response([
                'idEnlace' => 123,
                'imagenes' => [['url' => 'https://wompi.test/boton.png', 'esPrincipal' => true]],
            ], 200),
        ]);

        $path = sys_get_temp_dir().'/wompi-boton-'.uniqid().'.png';

        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));

        try {
            Wompi::addPaymentLinkImage(123, $path, true);
        } finally {
            @unlink($path);
        }

        $sent = null;

        foreach (Http::recorded() as [$request, $response]) {
            if (str_contains($request->url(), '/EnlacePago/123/imagen')) {
                $sent = $request;
            }
        }

        expect($sent)->not->toBeNull();

        $body = (string) $sent->body();

        expect($body)->toContain('filename="'.basename($path).'"')
            ->and($body)->toContain('name="imagen"');
    });
});
