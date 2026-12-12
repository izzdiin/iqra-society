<?php
require_once __DIR__ . '/../html/includes/payment_integrity.php';
function expect_same($expected, $actual): void {
    if ($expected !== $actual) throw new RuntimeException('Unexpected result');
}
expect_same('10000000', iqra_payment_minor('100000.00'));
expect_same('10000000', iqra_payment_minor(100000));
expect_same('100000.00', iqra_tripay_order_amount(['total_amount'=>102500,'fee_customer'=>2500]));
foreach (['1e5', '-1', '1.001', null, 1.2] as $bad) {
    try { iqra_payment_minor($bad); } catch (DomainException $e) { continue; }
    throw new RuntimeException('Invalid amount accepted');
}
echo "PASS\n";
