<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Cupom recusado ao fechar o pedido. `errors` mapeia campo => mensagem.
 * Sobe da transação e desfaz o que ela escreveu. Nada do pedido fica gravado.
 */
class CouponException extends RuntimeException
{
    /**
     * @param  array<string, string>  $errors
     */
    public function __construct(
        string $message,
        public readonly array $errors = [],
        public readonly ?string $couponCode = null,
    ) {
        parent::__construct($message);
    }

    public static function field(string $field, string $message, ?string $couponCode = null): self
    {
        return new self($message, [$field => $message], $couponCode);
    }
}
