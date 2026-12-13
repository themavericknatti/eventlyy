<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Ticket Purchase - <?= e($event_name ?? 'Your Event') ?></title>
</head>
<body style="margin:0;padding:24px;background:#f1f5f9;color:#1e293b;font-family:Arial,sans-serif;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:600px;margin:0 auto;background:#fff;border-radius:12px;border:1px solid #e2e8f0;">
        <tr>
            <td style="padding:28px;">
                <h1 style="margin:0 0 12px;color:#047857;font-size:22px;">New ticket purchase</h1>
                <p style="margin:0 0 20px;line-height:1.5;">
                    Hi <?= e($host_name ?? 'Event host') ?>, a ticket order was completed for
                    <strong><?= e($event_name ?? 'your event') ?></strong>.
                </p>
                <table role="presentation" cellpadding="5" cellspacing="0" width="100%" style="border-collapse:collapse;font-size:14px;">
                    <tr><td><strong>Event date</strong></td><td><?= e($event_date ?? 'TBA') ?></td></tr>
                    <tr><td><strong>Buyer</strong></td><td><?= e($buyer_name ?? 'Attendee') ?></td></tr>
                    <tr><td><strong>Buyer email</strong></td><td><?= e($buyer_email ?? '') ?></td></tr>
                    <tr><td><strong>Order total</strong></td><td><?= format_price($total_amount ?? 0) ?></td></tr>
                    <tr><td><strong>Payment method</strong></td><td><?= e($payment_method ?? 'Online') ?></td></tr>
                    <tr><td><strong>Reference</strong></td><td><?= e($reference ?? '') ?></td></tr>
                </table>
                <h2 style="margin:24px 0 8px;font-size:16px;">Tickets (<?= count($tickets ?? []) ?>)</h2>
                <table role="presentation" cellpadding="7" cellspacing="0" width="100%" style="border-collapse:collapse;font-size:13px;border:1px solid #e2e8f0;">
                    <thead>
                        <tr style="background:#f8fafc;text-align:left;">
                            <th>Ticket</th><th>Attendee</th><th>Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($tickets ?? []) as $ticket): ?>
                            <tr>
                                <td style="border-top:1px solid #e2e8f0;"><?= e($ticket['ticket_type'] ?? $ticket['base_ticket_type'] ?? 'Ticket') ?></td>
                                <td style="border-top:1px solid #e2e8f0;"><?= e($ticket['attendee_name'] ?? $buyer_name ?? 'Attendee') ?></td>
                                <td style="border-top:1px solid #e2e8f0;"><?= format_price($ticket['price'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p style="margin:24px 0 0;color:#64748b;font-size:12px;">
                    This message was sent by <?= e(site_setting('site_title', 'Eventlyy')) ?>.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
