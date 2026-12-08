<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/payment_functions.php';
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$st = db()->prepare("SELECT p.*, b.booking_ref, b.total_amount, b.downpayment_required, b.amount_paid, b.payment_status AS booking_payment_status, b.status AS booking_status,
        b.check_in, b.check_out, b.nights, b.guests, COALESCE(b.guest_name,u.full_name) AS full_name,
        COALESCE(b.guest_email,u.email) AS email, COALESCE(b.guest_phone,u.phone) AS phone,
        (SELECT GROUP_CONCAT(r.name ORDER BY r.id SEPARATOR ', ') FROM booking_items bi JOIN rooms r ON r.id = bi.room_id WHERE bi.booking_id = b.id) AS room_names
    FROM payments p JOIN bookings b ON b.id = p.booking_id LEFT JOIN `User` u ON u.id = p.user_id
    WHERE p.id = ? AND p.status IN ('verified','refunded')");
$st->execute([$id]);
$p = $st->fetch();
if (!$p || ($authUser['role'] !== 'admin' && (int)$p['user_id'] !== (int)$authUser['id'])) {
    http_response_code(404);
    exit('Receipt not found.');
}

try {
    $receipt = pay_ensure_receipt(db(), $id);
} catch (Throwable $t) {
    error_log('Receipt generation failed: ' . $t->getMessage());
    http_response_code(503);
    exit('The receipt could not be generated. Please try again later or contact the hotel.');
}
$p['receipt_number'] = $receipt['receipt_number'];
$p['receipt_qr_svg'] = $receipt['receipt_qr_svg'];
$balance = max(0, (float)$p['total_amount'] - (float)$p['amount_paid']);
$paymentDate = $p['verified_at'] ?: $p['created_at'];
$qrData = 'data:image/svg+xml;base64,' . base64_encode($p['receipt_qr_svg']);
$logoPath = ROOT_PATH . '/assets/images/logo/hotel-logo.jpg';
$logoData = is_file($logoPath) ? 'data:image/jpeg;base64,' . base64_encode((string)file_get_contents($logoPath)) : '';
$hotelName = get_setting('hotel_name', 'Bella Vista Hotel & Events Place');
$statusLabel = payment_status_text($p['status']);
$amountLabel = $p['status'] === 'refunded' ? 'Original verified amount' : 'Amount paid';
$methodLabel = ucwords(str_replace('_', ' ', $p['method']));
$referenceLabel = $p['transaction_ref'] ?: ($p['reference_number'] ?: 'Not provided');
$providerReference = $p['transaction_ref'] && $p['reference_number'] ? $p['reference_number'] : '';

if (($_GET['format'] ?? '') === 'pdf') {
    $pdfOptions = new \Dompdf\Options();
    $pdfOptions->set('isRemoteEnabled', false);
    $dompdf = new \Dompdf\Dompdf($pdfOptions);
    $html = '<!doctype html><html><head><meta charset="utf-8"><style>
        @page{margin:34px 42px}
        body{font-family:DejaVu Sans,sans-serif;color:#35251d;font-size:11px}
        .receipt{border:1px solid #d6c39b;padding:25px 29px}
        .head{border-bottom:3px solid #c5a15b;padding-bottom:15px;margin-bottom:16px}
        .logo{width:55px;height:55px;object-fit:contain;vertical-align:middle;margin-right:12px}
        .brand{display:inline-block;vertical-align:middle}
        h1{font-size:20px;margin:0;color:#35251d}
        .sub{color:#796c5b;font-size:9px;margin:5px 0}
        .title{font-size:15px;color:#8f6e2d;text-transform:uppercase;letter-spacing:2px;margin:17px 0}
        .row{padding:8px 0;border-bottom:1px solid #eee6d7}
        .label{display:inline-block;width:43%;color:#756859}
        .value{font-weight:bold}
        .total{font-size:14px;color:#35251d}
        .status{color:#1b6c42;font-weight:bold}
        .qr{float:right;width:115px;height:115px;margin:16px 0 8px 16px}
        .foot{clear:both;border-top:1px solid #d6c39b;padding-top:12px;margin-top:18px;color:#756859;font-size:9px}
    </style></head><body><main class="receipt"><header class="head">' .
        ($logoData !== '' ? '<img class="logo" src="' . $logoData . '" alt="">' : '') .
        '<div class="brand"><h1>' . e($hotelName) . '</h1><p class="sub">' . e(get_setting('address')) . '</p><p class="sub">' .
        e(get_setting('phone')) . ' &middot; ' . e(get_setting('email')) . '</p></div></header>' .
        '<div class="title">Official Payment Receipt</div>' .
        '<div class="row"><span class="label">Receipt number</span><span class="value">' . e($p['receipt_number']) . '</span></div>' .
        '<div class="row"><span class="label">Payment date</span><span class="value">' . e(fmt_datetime($paymentDate)) . '</span></div>' .
        '<div class="row"><span class="label">Guest</span><span class="value">' . e($p['full_name']) . '</span></div>' .
        '<div class="row"><span class="label">Guest email / contact</span><span class="value">' . e($p['email'] ?: '-') . ' / ' . e($p['phone'] ?: '-') . '</span></div>' .
        '<div class="row"><span class="label">Booking reference</span><span class="value">' . e($p['booking_ref']) . '</span></div>' .
        '<div class="row"><span class="label">Room / event space</span><span class="value">' . e($p['room_names'] ?: '-') . '</span></div>' .
        '<div class="row"><span class="label">Stay</span><span class="value">' . e(fmt_date($p['check_in'])) . ' to ' . e(fmt_date($p['check_out'])) . ' (' . (int)$p['nights'] . ' night(s), ' . (int)$p['guests'] . ' guest(s))</span></div>' .
        '<div class="row"><span class="label">Transaction reference</span><span class="value">' . e($referenceLabel) . '</span></div>' .
        ($providerReference !== '' ? '<div class="row"><span class="label">Provider reference</span><span class="value">' . e($providerReference) . '</span></div>' : '') .
        '<div class="row"><span class="label">Payment type</span><span class="value">' . e(pay_type_text($p['payment_type'])) . '</span></div>' .
        '<div class="row"><span class="label">Payment method</span><span class="value">' . e($methodLabel) . '</span></div>' .
        '<div class="row total"><span class="label">' . e($amountLabel) . '</span><span class="value">' . e(peso($p['amount'])) . '</span></div>' .
        ($p['amount_received'] !== null ? '<div class="row"><span class="label">Amount received</span><span class="value">' . e(peso($p['amount_received'])) . '</span></div>' : '') .
        ((float)$p['change_given'] > 0 ? '<div class="row"><span class="label">Change given</span><span class="value">' . e(peso($p['change_given'])) . '</span></div>' : '') .
        '<div class="row"><span class="label">Total booking amount</span><span class="value">' . e(peso($p['total_amount'])) . '</span></div>' .
        '<div class="row"><span class="label">Initial payment required</span><span class="value">' . e(peso($p['downpayment_required'])) . '</span></div>' .
        '<div class="row"><span class="label">Remaining balance</span><span class="value">' . e(peso($balance)) . '</span></div>' .
        '<div class="row"><span class="label">Reservation payment status</span><span class="value">' . e(payment_status_text($p['booking_payment_status'])) . '</span></div>' .
        '<div class="row"><span class="label">Current payment status</span><span class="value status">' . e($statusLabel) . '</span></div>' .
        ((float)$p['refund_amount'] > 0 ? '<div class="row"><span class="label">Refund recorded</span><span class="value">' . e(peso($p['refund_amount'])) . ($p['refund_reference_number'] ? ' · ' . e($p['refund_reference_number']) : '') . '</span></div>' : '') .
        '<img class="qr" src="' . $qrData . '" alt="Secure receipt verification QR code">' .
        '<p class="foot">Scan this code through the Bella Vista staff portal to verify this receipt. It contains a random verification token only. ' .
        e($hotelName) . ' &middot; ' . e(get_setting('phone')) . ' &middot; ' . e(get_setting('email')) . '</p>' .
        '</main></body></html>';
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream($p['receipt_number'] . '.pdf', ['Attachment' => true]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Receipt <?= e($p['receipt_number']) ?></title>
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
<style>
body{background:#e9dfce;padding:1.5rem}
.receipt{max-width:680px;margin:0 auto;background:#fff;padding:2rem;border-top:6px solid var(--gold);box-shadow:0 10px 30px rgba(0,0,0,.15)}
.receipt-head{display:flex;align-items:center;gap:1rem;border-bottom:1px solid #e8ddc8;padding-bottom:1rem;margin-bottom:1rem}
.receipt-logo{width:64px;height:64px;object-fit:contain}
.receipt h1{margin:0;font-size:1.5rem}.receipt .sub{color:#7a6a5c;margin:.2rem 0;font-size:.88rem}
.row{display:flex;justify-content:space-between;padding:.5rem 0;border-bottom:1px dashed #E9DFCE;gap:1rem}
.row.total{font-weight:700;font-size:1.15rem;border-bottom:0;color:var(--brown)}
.qr-wrap{display:flex;align-items:center;gap:1.2rem;margin-top:1rem;padding:1rem;background:#fbf8f2;border:1px solid #e8ddc8}
.qr-wrap img{width:132px;height:132px}.actions{display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap;margin-top:1.4rem}
@media(max-width:520px){body{padding:.5rem}.receipt{padding:1.1rem}.row{font-size:.9rem}.receipt-logo{width:48px;height:48px}}
@media print{body{background:#fff;padding:0}.receipt{box-shadow:none}.actions{display:none}}
</style></head><body>
<main class="receipt">
  <header class="receipt-head"><?php if ($logoData !== ''): ?><img class="receipt-logo" src="<?= e($logoData) ?>" alt="Hotel logo"><?php endif; ?>
    <div><h1><?= e($hotelName) ?></h1><p class="sub"><?= e(get_setting('address')) ?></p>
      <p class="sub"><?= e(get_setting('phone')) ?> &middot; <?= e(get_setting('email')) ?></p></div></header>
  <h2>Official Payment Receipt</h2>
  <div class="row"><span>Receipt number</span><strong><?= e($p['receipt_number']) ?></strong></div>
  <div class="row"><span>Payment date</span><span><?= e(fmt_datetime($paymentDate)) ?></span></div>
  <div class="row"><span>Guest</span><span><?= e($p['full_name']) ?></span></div>
  <div class="row"><span>Guest email / contact</span><span><?= e($p['email'] ?: '-') ?> / <?= e($p['phone'] ?: '-') ?></span></div>
  <div class="row"><span>Booking reference</span><span><?= e($p['booking_ref']) ?></span></div>
  <div class="row"><span>Room / event space</span><span><?= e($p['room_names'] ?: '-') ?></span></div>
  <div class="row"><span>Stay</span><span><?= e(fmt_date($p['check_in'])) ?> to <?= e(fmt_date($p['check_out'])) ?> (<?= (int)$p['nights'] ?> night(s), <?= (int)$p['guests'] ?> guest(s))</span></div>
  <div class="row"><span>Transaction reference</span><span><?= e($referenceLabel) ?></span></div>
  <?php if ($providerReference !== ''): ?><div class="row"><span>Provider reference</span><span><?= e($providerReference) ?></span></div><?php endif; ?>
  <div class="row"><span>Payment type</span><span><?= e(pay_type_text($p['payment_type'])) ?></span></div>
  <div class="row"><span>Payment method</span><span><?= e($methodLabel) ?></span></div>
  <div class="row total"><span><?= e($amountLabel) ?></span><span><?= e(peso($p['amount'])) ?></span></div>
  <?php if ($p['amount_received'] !== null): ?><div class="row"><span>Amount received</span><span><?= e(peso($p['amount_received'])) ?></span></div><?php endif; ?>
  <?php if ((float)$p['change_given'] > 0): ?><div class="row"><span>Change given</span><span><?= e(peso($p['change_given'])) ?></span></div><?php endif; ?>
  <div class="row"><span>Total booking amount</span><span><?= e(peso($p['total_amount'])) ?></span></div>
  <div class="row"><span>Initial payment required</span><span><?= e(peso($p['downpayment_required'])) ?></span></div>
  <div class="row"><span>Remaining balance</span><span><?= e(peso($balance)) ?></span></div>
  <div class="row"><span>Reservation payment status</span><span><?= e(payment_status_text($p['booking_payment_status'])) ?></span></div>
  <div class="row"><span>Current payment status</span><strong><?= e($statusLabel) ?></strong></div>
  <?php if ((float)$p['refund_amount'] > 0): ?><div class="row"><span>Refund recorded</span><span><?= e(peso($p['refund_amount'])) ?><?= $p['refund_reference_number'] ? ' · ' . e($p['refund_reference_number']) : '' ?></span></div><?php endif; ?>
  <div class="qr-wrap"><img src="<?= e($qrData) ?>" alt="Secure receipt verification QR code">
    <p>Staff can scan this QR through the Bella Vista staff portal to verify the receipt. The QR contains a random token only.</p></div>
  <div class="actions">
    <a class="btn btn-gold" href="<?= e(url('receipt.php?id=' . (int)$p['id'] . '&format=pdf')) ?>">Download PDF</a>
    <button class="btn btn-outline" type="button" onclick="window.print()">Print receipt</button>
  </div>
</main></body></html>
