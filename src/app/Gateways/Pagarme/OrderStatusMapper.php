<?php

namespace App\Gateways\Pagarme;

use App\Enums\GatewayPaymentStatus;

/**
 * Order e charge do Pagar.me (Orders API v5) → {@see GatewayPaymentStatus}.
 *
 * Pago só se os dois dizem `paid`. Um lado `paid` e o outro recusado (`failed` ou
 * `canceled`) é contradição: `in_process`, `note = conflict`, não paga. Status fora
 * da tabela fica `in_process` com `note = unknown` e também não paga. `failed` da
 * charge é recusa, não erro de transporte.
 */
final class OrderStatusMapper
{
    public const NOTE_UNKNOWN = 'unknown';

    public const NOTE_CONFLICT = 'conflict';

    /**
     * @param  array<string, mixed>  $order
     * @return array{status: GatewayPaymentStatus, detail: ?string, note: ?string, raw: array{order_status: ?string, charge_status: ?string}}
     */
    public static function map(array $order): array
    {
        $charge = (array) data_get($order, 'charges.0', []);
        $orderStatus = self::str($order['status'] ?? null);
        $chargeStatus = self::str($charge['status'] ?? null);

        $raw = [
            'order_status' => $orderStatus,
            'charge_status' => $chargeStatus,
        ];

        $orderLevel = $orderStatus === null ? null : self::level($orderStatus);
        $chargeLevel = $chargeStatus === null ? null : self::level($chargeStatus);
        $detail = $chargeStatus ?? $orderStatus;

        $unknown = fn (): array => [
            'status' => GatewayPaymentStatus::IN_PROCESS,
            'detail' => $detail,
            'note' => self::NOTE_UNKNOWN,
            'raw' => $raw,
        ];
        $ok = fn (GatewayPaymentStatus $status, ?string $note = null): array => [
            'status' => $status,
            'detail' => $detail,
            'note' => $note,
            'raw' => $raw,
        ];

        if (($orderStatus !== null && $orderLevel === null) || ($chargeStatus !== null && $chargeLevel === null)) {
            return $unknown();
        }

        if ($orderLevel === null && $chargeLevel === null) {
            return $unknown();
        }

        if ($chargeLevel === null) {
            return $orderLevel === GatewayPaymentStatus::APPROVED
                ? $ok(GatewayPaymentStatus::IN_PROCESS)
                : $ok($orderLevel);
        }

        if ($orderLevel === null) {
            return $chargeLevel === GatewayPaymentStatus::APPROVED
                ? $ok(GatewayPaymentStatus::IN_PROCESS)
                : $ok($chargeLevel);
        }

        if ($orderLevel === GatewayPaymentStatus::APPROVED && $chargeLevel === GatewayPaymentStatus::APPROVED) {
            return $ok(GatewayPaymentStatus::APPROVED);
        }

        if (
            ($orderLevel === GatewayPaymentStatus::APPROVED && $chargeLevel->isDeclined())
            || ($chargeLevel === GatewayPaymentStatus::APPROVED && $orderLevel->isDeclined())
        ) {
            return $ok(GatewayPaymentStatus::IN_PROCESS, self::NOTE_CONFLICT);
        }

        if ($orderLevel === GatewayPaymentStatus::APPROVED || $chargeLevel === GatewayPaymentStatus::APPROVED) {
            return $ok(GatewayPaymentStatus::IN_PROCESS);
        }

        return $ok($chargeLevel);
    }

    private static function level(string $status): ?GatewayPaymentStatus
    {
        return match (strtolower($status)) {
            'paid' => GatewayPaymentStatus::APPROVED,
            'pending' => GatewayPaymentStatus::PENDING,
            'processing' => GatewayPaymentStatus::IN_PROCESS,
            'failed' => GatewayPaymentStatus::REJECTED,
            'canceled' => GatewayPaymentStatus::CANCELLED,
            default => null,
        };
    }

    private static function str(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
