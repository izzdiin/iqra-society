<?php
function iqra_claim_gateway_attempt(mysqli $conn, string $ref, string $gateway, string $kind): bool {
    $st = $conn->prepare("INSERT INTO gateway_creation_attempts (order_ref,gateway,order_kind) VALUES (?,?,?) ON DUPLICATE KEY UPDATE order_ref=order_ref");
    $st->bind_param('sss', $ref, $gateway, $kind);
    $st->execute();
    $claimed = $st->affected_rows === 1;
    $st->close();
    return $claimed;
}
function iqra_finish_gateway_attempt(mysqli $conn, string $ref, string $state, ?string $reference): void {
    if (!in_array($state, ['created','uncertain'], true)) throw new InvalidArgumentException('Invalid attempt state');
    $st = $conn->prepare("UPDATE gateway_creation_attempts SET state=?, gateway_reference=? WHERE order_ref=? AND state='creating'");
    $st->bind_param('sss', $state, $reference, $ref);
    $st->execute();
    if ($st->affected_rows !== 1) throw new RuntimeException('Attempt state changed');
    $st->close();
}
