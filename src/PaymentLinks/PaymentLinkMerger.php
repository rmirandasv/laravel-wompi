<?php

namespace Rmirandasv\Wompi\PaymentLinks;

use Rmirandasv\Wompi\Enums\FormaPagoEnlace;

/**
 * Builds the body of an update of a payment link.
 *
 * Wompi does not patch a payment link: it replaces it. A body that does not
 * carry every field erases the ones that are missing, so a partial update
 * would leave the link without amount, without webhook and with every form
 * of payment enabled.
 *
 * The current state of the link is read first and the changes of the caller
 * are laid over it, so that updating one field keeps the rest.
 */
final class PaymentLinkMerger
{
    /**
     * @param  array<string, mixed>  $current  The link as Wompi returns it.
     * @param  array<string, mixed>  $changes  What the caller wants to change.
     * @return array<string, mixed>
     */
    public static function merge(array $current, array $changes): array
    {
        $body = [
            'monto' => $current['monto'] ?? null,
            'identificadorEnlaceComercio' => $current['nombreEnlace']
                ?? ($current['identificadorEnlaceComercio'] ?? null),
            'nombreProducto' => $current['nombreProducto'] ?? null,
            'formaPago' => self::forms(
                is_array($current['formaPago'] ?? null) ? $current['formaPago'] : [],
                is_array($changes['formaPago'] ?? null) ? $changes['formaPago'] : [],
            ),
            'configuracion' => self::configuration(
                is_array($current['configuracion'] ?? null) ? $current['configuracion'] : [],
                is_array($changes['configuracion'] ?? null) ? $changes['configuracion'] : [],
            ),
            'datosAdicionales' => $current['datosAdicionales'] ?? null,
            'vigencia' => $current['vigencia'] ?? null,
            'limitesDeUso' => $current['limitesDeUso'] ?? null,
        ];

        foreach ($changes as $key => $value) {
            if (in_array($key, ['formaPago', 'configuracion'], true)) {
                continue;
            }

            $body[$key] = $value;
        }

        // Wompi reads the collections of a payload as an object and refuses an
        // empty one, so the fields the caller left empty travel as nothing.
        return array_filter(
            $body,
            static fn ($value) => $value !== null && $value !== []
        );
    }

    /**
     * The forms of payment, with the names the API reads.
     *
     * Wompi answers with the lowercase spelling of the names it created the
     * link with, so both spellings are understood.
     *
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $changes
     * @return array<string, bool>
     */
    private static function forms(array $current, array $changes): array
    {
        $forms = [];

        foreach (FormaPagoEnlace::cases() as $form) {
            $name = $form->apiName();

            $changed = self::readForm($changes, $name);

            if ($changed !== null) {
                $forms[$name] = $changed;

                continue;
            }

            $existing = self::readForm($current, $name);

            if ($existing !== null) {
                $forms[$name] = $existing;
            }
        }

        // The forms the package does not know are kept as they arrived.
        foreach ([$current, $changes] as $source) {
            foreach ($source as $key => $value) {
                if (! self::isKnownForm((string) $key)) {
                    $forms[(string) $key] = (bool) $value;
                }
            }
        }

        return $forms;
    }

    /**
     * The behavior of the link, with the changes of the caller on top.
     *
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private static function configuration(array $current, array $changes): array
    {
        $configuration = $current;

        foreach ($changes as $key => $value) {
            $configuration[$key] = $value;
        }

        return $configuration;
    }

    /**
     * Read a form of payment, no matter how Wompi spelled it.
     *
     * @param  array<string, mixed>  $source
     */
    private static function readForm(array $source, string $name): ?bool
    {
        foreach ($source as $key => $value) {
            if (strcasecmp((string) $key, $name) === 0) {
                return (bool) $value;
            }
        }

        return null;
    }

    /**
     * Whether the name is one of the forms of payment the package knows.
     */
    private static function isKnownForm(string $name): bool
    {
        foreach (FormaPagoEnlace::cases() as $form) {
            if (strcasecmp($name, $form->apiName()) === 0) {
                return true;
            }
        }

        return false;
    }
}
