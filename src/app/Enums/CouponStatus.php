<?php

namespace App\Enums;

/**
 * Situação do cupom (`coupons.status`). Não é status de pedido nem de pagamento.
 * Os valores espelham o CHECK `coupons_status_valid`.
 */
enum CouponStatus: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Rascunho',
            self::PUBLISHED => 'Publicado',
        };
    }

    /**
     * Cor Bootstrap (D8). Nunca `primary` nem `danger`.
     */
    public function variant(): string
    {
        return match ($this) {
            self::DRAFT => 'warning',
            self::PUBLISHED => 'success',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
