<?php

namespace Rmirandasv\Wompi\Enums;

/**
 * The forms of payment a payment link accepts.
 *
 * The link of Wompi carries a boolean for each form, and at least one of them
 * has to be enabled. The values of the enum are the names the application
 * uses; the name the API of Wompi reads is in {@see self::apiName()}.
 *
 * @see https://docs.wompi.sv/metodos-api/enlace-de-pago
 */
enum FormaPagoEnlace: string
{
    case TARJETA_CREDITO_DEBITO = 'tarjeta_credito_debito';

    case PUNTO_AGRICOLA = 'punto_agricola';

    case CUOTAS_AGRICOLA = 'cuotas_agricola';

    case BITCOIN = 'bitcoin';

    case QUICK_PAY = 'quick_pay';

    /**
     * The name the API of Wompi reads for this form.
     */
    public function apiName(): string
    {
        return match ($this) {
            self::TARJETA_CREDITO_DEBITO => 'PermitirTarjetaCreditoDebido',
            self::PUNTO_AGRICOLA => 'PermitirPagoConPuntoAgricola',
            self::CUOTAS_AGRICOLA => 'PermitirPagoEnCuotasAgricola',
            self::BITCOIN => 'PermitirPagoEnBitcoin',
            self::QUICK_PAY => 'PermitePagoQuickPay',
        };
    }

    /**
     * Every form, by the name the application uses.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return array_map(
            static fn (self $form): string => $form->value,
            self::cases(),
        );
    }
}
