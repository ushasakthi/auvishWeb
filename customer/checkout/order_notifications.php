<?php
require_once __DIR__ . '/../auth/mailhog_mailer.php';

function order_notification_full_name(array $row): string
{
    $fullName = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
    return $fullName !== '' ? $fullName : 'Customer';
}

function order_notification_shipping_address(array $row): string
{
    $parts = [
        trim((string) ($row['shipping_address_line1'] ?? '')),
        trim((string) ($row['shipping_address_line2'] ?? '')),
        trim((string) ($row['shipping_city'] ?? '')),
        trim((string) ($row['shipping_postal_code'] ?? '')),
        trim((string) ($row['shipping_country'] ?? '')),
    ];

    $parts = array_values(array_filter($parts, static fn ($part) => $part !== ''));
    return implode(', ', $parts);
}

function fetch_order_notification_bundle(mysqli $conn, string $orderCode): ?array
{
    $stmt = $conn->prepare(
        'SELECT
            o.order_id,
            o.order_code,
            o.order_status,
            o.subtotal,
            o.discount_amount,
            o.total_amount,
            o.created_at,
            o.shipping_address_line1,
            o.shipping_address_line2,
            o.shipping_city,
            o.shipping_postal_code,
            o.shipping_country,
            c.first_name,
            c.last_name,
            c.email,
            c.phone,
            p.txn_code,
            p.method,
            p.gateway_ref,
            p.payment_status,
            p.paid_amount,
            p.paid_at
         FROM orders o
         INNER JOIN customer c ON c.id = o.customer_id
         LEFT JOIN payment p ON p.order_id = o.order_id
            AND p.return_request_id IS NULL
         WHERE o.order_code = ?
         LIMIT 1'
    );
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('s', $orderCode);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$order) {
        return null;
    }

    $stmt = $conn->prepare(
        'SELECT
            oi.order_item_id,
            oi.quantity,
            oi.unit_price,
            oi.discount,
            oi.line_total,
            oi.size,
            oi.color,
            pr.product_name
         FROM order_item oi
         INNER JOIN products pr ON pr.id = oi.product_id
         WHERE oi.order_id = ?
         ORDER BY oi.order_item_id ASC'
    );
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $order['order_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $order['items'] = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    return $order;
}

function fetch_return_request_notification_bundle(mysqli $conn, int $returnRequestId): ?array
{
    $stmt = $conn->prepare(
        'SELECT
            rr.id,
            rr.type,
            rr.reason,
            rr.status,
            rr.requested_at,
            rr.resolved_at,
            o.order_id,
            o.order_code,
            o.order_status,
            o.shipping_address_line1,
            o.shipping_address_line2,
            o.shipping_city,
            o.shipping_postal_code,
            o.shipping_country,
            oi.order_item_id,
            oi.quantity,
            oi.unit_price,
            oi.discount,
            oi.line_total,
            oi.size,
            oi.color,
            p.product_name,
            c.first_name,
            c.last_name,
            c.email
         FROM return_request rr
         INNER JOIN order_item oi ON oi.order_item_id = rr.order_item_id
         INNER JOIN orders o ON o.order_id = oi.order_id
         INNER JOIN products p ON p.id = oi.product_id
         INNER JOIN customer c ON c.id = rr.customer_id
         WHERE rr.id = ?
         LIMIT 1'
    );
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $returnRequestId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $row ?: null;
}

function fetch_support_inquiry_notification_bundle(mysqli $conn, int $inquiryId): ?array
{
    $stmt = $conn->prepare(
        'SELECT
            si.id,
            si.subject,
            si.category,
            si.status,
            si.priority,
            si.message_text,
            si.admin_reply_text,
            si.created_at,
            si.replied_at,
            si.closed_at,
            c.first_name,
            c.last_name,
            c.email
         FROM support_inquiry si
         INNER JOIN customer c ON c.id = si.customer_id
         WHERE si.id = ?
         LIMIT 1'
    );
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $inquiryId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $row ?: null;
}

function send_order_placed_notification(mysqli $conn, string $orderCode): bool
{
    $order = fetch_order_notification_bundle($conn, $orderCode);
    if (!$order) {
        return false;
    }

    $email = trim((string) ($order['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $lines = [
        'Hello ' . order_notification_full_name($order) . ',',
        '',
        'Your order has been placed successfully.',
        'Order Code: ' . (string) $order['order_code'],
        'Order Status: ' . (string) ($order['order_status'] ?? 'PROCESSING'),
        'Total Amount: LKR ' . number_format((float) ($order['total_amount'] ?? 0), 2),
        'Placed At: ' . (string) ($order['created_at'] ?? ''),
        'Shipping Address: ' . order_notification_shipping_address($order),
        '',
        'Items:',
    ];

    foreach (($order['items'] ?? []) as $item) {
        $itemLine = '- ' . (string) ($item['product_name'] ?? 'Item') . ' x ' . (int) ($item['quantity'] ?? 1);
        $attributes = [];
        if (!empty($item['size'])) {
            $attributes[] = 'Size: ' . $item['size'];
        }
        if (!empty($item['color'])) {
            $attributes[] = 'Color: ' . $item['color'];
        }
        if ($attributes) {
            $itemLine .= ' (' . implode(', ', $attributes) . ')';
        }
        $itemLine .= ' - LKR ' . number_format((float) ($item['line_total'] ?? 0), 2);
        $lines[] = $itemLine;
    }

    $lines[] = '';
    $lines[] = 'We will notify you when your order is delivered.';
    $lines[] = '';
    $lines[] = 'Regards,';
    $lines[] = 'Auvish Closet';

    $subject = 'Order Placed - ' . (string) $order['order_code'];
    return mailhog_send_email($email, $subject, implode("\r\n", $lines));
}

function send_order_payment_notification(mysqli $conn, string $orderCode): bool
{
    $order = fetch_order_notification_bundle($conn, $orderCode);
    if (!$order) {
        return false;
    }

    $email = trim((string) ($order['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $lines = [
        'Hello ' . order_notification_full_name($order) . ',',
        '',
        'Your payment has been received successfully.',
        'Order Code: ' . (string) $order['order_code'],
        'Transaction Code: ' . ((string) ($order['txn_code'] ?? '') !== '' ? (string) $order['txn_code'] : 'Pending'),
        'Paid Amount: LKR ' . number_format((float) ($order['total_amount'] ?? 0), 2),
        'Paid At: ' . ((string) ($order['paid_at'] ?? '') !== '' ? (string) $order['paid_at'] : date('Y-m-d H:i:s')),
        'Shipping Address: ' . order_notification_shipping_address($order),
        '',
        'Items:',
    ];

    foreach (($order['items'] ?? []) as $item) {
        $itemLine = '- ' . (string) ($item['product_name'] ?? 'Item') . ' x ' . (int) ($item['quantity'] ?? 1);
        $attributes = [];
        if (!empty($item['size'])) {
            $attributes[] = 'Size: ' . $item['size'];
        }
        if (!empty($item['color'])) {
            $attributes[] = 'Color: ' . $item['color'];
        }
        if ($attributes) {
            $itemLine .= ' (' . implode(', ', $attributes) . ')';
        }
        $itemLine .= ' - LKR ' . number_format((float) ($item['line_total'] ?? 0), 2);
        $lines[] = $itemLine;
    }

    $lines[] = '';
    $lines[] = 'Thank you for shopping with Auvish Closet.';
    $lines[] = '';
    $lines[] = 'Regards,';
    $lines[] = 'Auvish Closet';

    $subject = 'Payment Confirmation - ' . (string) $order['order_code'];
    return mailhog_send_email($email, $subject, implode("\r\n", $lines));
}

function send_order_delivered_notification(mysqli $conn, string $orderCode): bool
{
    $order = fetch_order_notification_bundle($conn, $orderCode);
    if (!$order) {
        return false;
    }

    $email = trim((string) ($order['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $lines = [
        'Hello ' . order_notification_full_name($order) . ',',
        '',
        'Your order has been marked as delivered.',
        'Order Code: ' . (string) $order['order_code'],
        'Delivered At: ' . date('Y-m-d H:i:s'),
        'Total Amount: LKR ' . number_format((float) ($order['total_amount'] ?? 0), 2),
        '',
        'If there is any issue with an item, you can now raise a return request from your order details page.',
        '',
        'Regards,',
        'Auvish Closet',
    ];

    $subject = 'Order Delivered - ' . (string) $order['order_code'];
    return mailhog_send_email($email, $subject, implode("\r\n", $lines));
}

function send_return_request_raised_notification(mysqli $conn, int $returnRequestId): bool
{
    $request = fetch_return_request_notification_bundle($conn, $returnRequestId);
    if (!$request) {
        return false;
    }

    $email = trim((string) ($request['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $lines = [
        'Hello ' . order_notification_full_name($request) . ',',
        '',
        'Your return request has been received.',
        'Return Request ID: ' . (string) $request['id'],
        'Order Code: ' . (string) $request['order_code'],
        'Product: ' . (string) ($request['product_name'] ?? 'Item'),
        'Quantity: ' . (int) ($request['quantity'] ?? 1),
        'Request Type: ' . (string) ($request['type'] ?? 'RETURN'),
        'Request Status: ' . (string) ($request['status'] ?? 'REQUESTED'),
        'Requested At: ' . (string) ($request['requested_at'] ?? ''),
    ];

    if (trim((string) ($request['reason'] ?? '')) !== '') {
        $lines[] = 'Reason: ' . trim((string) $request['reason']);
    }

    $lines[] = '';
    $lines[] = 'We will review your request and notify you about the next update.';
    $lines[] = '';
    $lines[] = 'Regards,';
    $lines[] = 'Auvish Closet';

    $subject = 'Return Request Received - ' . (string) $request['order_code'];
    return mailhog_send_email($email, $subject, implode("\r\n", $lines));
}

function send_return_rejected_notification(mysqli $conn, int $returnRequestId): bool
{
    $request = fetch_return_request_notification_bundle($conn, $returnRequestId);
    if (!$request) {
        return false;
    }

    $email = trim((string) ($request['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $lines = [
        'Hello ' . order_notification_full_name($request) . ',',
        '',
        'Your return request has been rejected.',
        'Return Request ID: ' . (string) $request['id'],
        'Order Code: ' . (string) $request['order_code'],
        'Product: ' . (string) ($request['product_name'] ?? 'Item'),
        'Quantity: ' . (int) ($request['quantity'] ?? 1),
        'Request Type: ' . (string) ($request['type'] ?? 'RETURN'),
        'Request Status: ' . (string) ($request['status'] ?? 'REJECTED'),
        'Resolved At: ' . ((string) ($request['resolved_at'] ?? '') !== '' ? (string) $request['resolved_at'] : date('Y-m-d H:i:s')),
    ];

    if (trim((string) ($request['reason'] ?? '')) !== '') {
        $lines[] = 'Original Reason: ' . trim((string) $request['reason']);
    }

    $lines[] = '';
    $lines[] = 'Please contact Auvish Closet support if you need more details about this decision.';
    $lines[] = '';
    $lines[] = 'Regards,';
    $lines[] = 'Auvish Closet';

    $subject = 'Return Request Rejected - ' . (string) $request['order_code'];
    return mailhog_send_email($email, $subject, implode("\r\n", $lines));
}

function send_return_refunded_notification(mysqli $conn, int $returnRequestId): bool
{
    $request = fetch_return_request_notification_bundle($conn, $returnRequestId);
    if (!$request) {
        return false;
    }

    $email = trim((string) ($request['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $refundPayment = null;
    $stmt = $conn->prepare(
        'SELECT txn_code, gateway_ref, paid_amount, paid_at
         FROM payment
         WHERE return_request_id = ?
         LIMIT 1'
    );
    if ($stmt) {
        $stmt->bind_param('i', $returnRequestId);
        $stmt->execute();
        $result = $stmt->get_result();
        $refundPayment = $result ? $result->fetch_assoc() : null;
        $stmt->close();
    }

    $lines = [
        'Hello ' . order_notification_full_name($request) . ',',
        '',
        'Your return request has been refunded successfully.',
        'Return Request ID: ' . (string) $request['id'],
        'Order Code: ' . (string) $request['order_code'],
        'Product: ' . (string) ($request['product_name'] ?? 'Item'),
        'Refund Amount: LKR ' . number_format((float) (($refundPayment['paid_amount'] ?? null) !== null ? $refundPayment['paid_amount'] : ($request['line_total'] ?? 0)), 2),
        'Refunded At: ' . ((string) ($refundPayment['paid_at'] ?? '') !== '' ? (string) $refundPayment['paid_at'] : (string) ($request['resolved_at'] ?? date('Y-m-d H:i:s'))),
    ];

    if (!empty($refundPayment['txn_code'])) {
        $lines[] = 'Refund Transaction Code: ' . $refundPayment['txn_code'];
    }
    if (!empty($refundPayment['gateway_ref'])) {
        $lines[] = 'Gateway Reference: ' . $refundPayment['gateway_ref'];
    }

    $lines[] = '';
    $lines[] = 'Regards,';
    $lines[] = 'Auvish Closet';

    $subject = 'Refund Completed - ' . (string) $request['order_code'];
    return mailhog_send_email($email, $subject, implode("\r\n", $lines));
}

function send_support_inquiry_created_notification(mysqli $conn, int $inquiryId): bool
{
    $inquiry = fetch_support_inquiry_notification_bundle($conn, $inquiryId);
    if (!$inquiry) {
        return false;
    }

    $email = trim((string) ($inquiry['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $lines = [
        'Hello ' . order_notification_full_name($inquiry) . ',',
        '',
        'Your support inquiry has been received.',
        'Inquiry ID: ' . (string) $inquiry['id'],
        'Subject: ' . (string) ($inquiry['subject'] ?? ''),
        'Category: ' . str_replace('_', ' ', (string) ($inquiry['category'] ?? 'INQUIRY')),
        'Status: ' . (string) ($inquiry['status'] ?? 'OPEN'),
        'Submitted At: ' . (string) ($inquiry['created_at'] ?? ''),
        '',
        'Message:',
        (string) ($inquiry['message_text'] ?? ''),
        '',
        'We will notify you when there is an update.',
        '',
        'Regards,',
        'Auvish Closet',
    ];

    $subject = 'Support Inquiry Received - #' . (string) $inquiry['id'];
    return mailhog_send_email($email, $subject, implode("\r\n", $lines));
}

function send_support_inquiry_updated_notification(mysqli $conn, int $inquiryId, bool $statusChanged, bool $replyChanged): bool
{
    if (!$statusChanged && !$replyChanged) {
        return true;
    }

    $inquiry = fetch_support_inquiry_notification_bundle($conn, $inquiryId);
    if (!$inquiry) {
        return false;
    }

    $email = trim((string) ($inquiry['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $lines = [
        'Hello ' . order_notification_full_name($inquiry) . ',',
        '',
        'There is an update to your support inquiry.',
        'Inquiry ID: ' . (string) $inquiry['id'],
        'Subject: ' . (string) ($inquiry['subject'] ?? ''),
        'Current Status: ' . str_replace('_', ' ', (string) ($inquiry['status'] ?? 'OPEN')),
    ];

    if ($statusChanged) {
        $lines[] = 'Status Updated At: ' . (($inquiry['closed_at'] ?? '') !== '' ? (string) $inquiry['closed_at'] : date('Y-m-d H:i:s'));
    }

    if ($replyChanged && trim((string) ($inquiry['admin_reply_text'] ?? '')) !== '') {
        $lines[] = '';
        $lines[] = 'Support Reply:';
        $lines[] = (string) $inquiry['admin_reply_text'];
        if (!empty($inquiry['replied_at'])) {
            $lines[] = 'Replied At: ' . (string) $inquiry['replied_at'];
        }
    }

    $lines[] = '';
    $lines[] = 'You can view your inquiry anytime from your My Requests page.';
    $lines[] = '';
    $lines[] = 'Regards,';
    $lines[] = 'Auvish Closet';

    $subject = 'Support Inquiry Update - #' . (string) $inquiry['id'];
    return mailhog_send_email($email, $subject, implode("\r\n", $lines));
}
