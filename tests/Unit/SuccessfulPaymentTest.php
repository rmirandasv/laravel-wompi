<?php

use Rmirandasv\Wompi\Support\PayloadNormalizer;

/**
 * Wompi marks every transaction with "EsProductiva: false" when the business
 * is in development mode, because no money was really charged.
 */
describe('Successful payments', function () {
    it('does not report a test transaction as a successful payment', function () {
        config(['wompi.payment.require_productive_transaction' => true]);

        $webhook = PayloadNormalizer::normalize([
            'IdTransaccion' => 'txn-1',
            'EsAprobada' => true,
            'EsProductiva' => false,
        ]);

        expect($webhook->isApproved())->toBeTrue()
            ->and($webhook->isProduction())->toBeFalse()
            ->and($webhook->isSuccessful())->toBeFalse();
    });

    it('reports an approved test transaction as successful when the store asks for it', function () {
        config(['wompi.payment.require_productive_transaction' => false]);

        $webhook = PayloadNormalizer::normalize([
            'IdTransaccion' => 'txn-1',
            'EsAprobada' => true,
            'EsProductiva' => false,
        ]);

        expect($webhook->isSuccessful())->toBeTrue();
    });

    it('never reports a rejected transaction as successful', function () {
        config(['wompi.payment.require_productive_transaction' => false]);

        $webhook = PayloadNormalizer::normalize([
            'IdTransaccion' => 'txn-1',
            'EsAprobada' => false,
            'EsProductiva' => true,
        ]);

        expect($webhook->isSuccessful())->toBeFalse();
    });

    it('reports a productive and approved transaction as successful', function () {
        config(['wompi.payment.require_productive_transaction' => true]);

        $webhook = PayloadNormalizer::normalize([
            'IdTransaccion' => 'txn-1',
            'EsAprobada' => true,
            'EsProductiva' => true,
        ]);

        expect($webhook->isSuccessful())->toBeTrue();
    });
});
