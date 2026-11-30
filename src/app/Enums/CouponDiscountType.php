<?php

namespace App\Enums;

/**
 * Tipo de desconto do cupom (`coupons.discount_type`). Não é status de pedido nem de pagamento.
 * Os valores espelham o CHECK `coupons_discount_type_valid`.
 */
enum CouponDiscountType: string
{
    case PERCENT = 'percent';
    case FIXED = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::PERCENT => 'Porcentagem',
            self::FIXED => 'Fixo',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
