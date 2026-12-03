<?php

namespace Rmirandasv\Wompi\PaymentLinks;

/**
 * Builds the body of an update of a recurring payment link.
 *
 * Wompi replaces the recurring link when it updates it, and it refuses a body
 * without amount and without name. The current state is read first so that
 * changing one field keeps the rest.
 */
final class RecurringPaymentLinkMerger
{
    /**
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    public static function merge(array $current, array $changes): array
    {
        $body = [
            'nombre' => $current['nombre'] ?? null,
            'monto' => $current['monto'] ?? null,
            'descripcionProducto' => $current['descripcionProducto'] ?? null,
            'diaDePago' => $current['diaDePago'] ?? null,
        ];

        foreach ($changes as $key => $value) {
            $body[$key] = $value;
        }

        return array_filter(
            $body,
            static fn ($value) => $value !== null && $value !== []
        );
    }
}
