<?php

function order_pdf_bytes($order, $items) {
    if (!is_file(ORDER_PDF_LIBRARY)) return false;
    require_once ORDER_PDF_LIBRARY;
    $document = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    $document->SetCreator('Econsave');
    $document->SetAuthor('Econsave');
    $document->SetTitle('Order confirmation ' . $order['order_no']);
    $document->setPrintHeader(false);
    $document->setPrintFooter(true);
    $document->SetMargins(18, 18, 18);
    $document->SetAutoPageBreak(true, 20);
    $document->SetFont('dejavusans', '', 10);
    $document->AddPage();
    $html = '<h1>Econsave</h1><h2>Order confirmation ' . e($order['order_no']) . '</h2>'
        . '<p><strong>Payment not recorded — not a paid receipt.</strong><br>Payments in this coursework application are simulated. No real payment has been recorded.</p>'
        . '<p>Placed: ' . e($order['created_at']) . '<br>Status: ' . e(status_label($order['status']))
        . '<br>Payment method: ' . e(payment_methods()[$order['payment_method']] ?? $order['payment_method']) . '</p>'
        . '<h3>Delivery details</h3><p>' . e($order['ship_name']) . '<br>' . e($order['ship_phone'])
        . '<br>' . e($order['ship_address']) . '<br>' . e($order['ship_postcode'] . ' ' . $order['ship_city'])
        . '<br>Requested delivery: ' . e($order['delivery_slot']) . '</p>'
        . '<h3>Items ordered</h3><table cellpadding="6" border="1"><thead><tr>'
        . '<th width="49%"><strong>Item</strong></th><th width="19%"><strong>Unit price</strong></th><th width="12%"><strong>Qty</strong></th><th width="20%"><strong>Line total</strong></th></tr></thead><tbody>';
    foreach ($items as $item) {
        $html .= '<tr><td width="49%">' . e($item['name']) . '</td><td width="19%">RM ' . number_format((float)$item['price'], 2)
            . '</td><td width="12%">' . (int)$item['qty'] . '</td><td width="20%">RM ' . number_format((float)$item['price'] * (int)$item['qty'], 2) . '</td></tr>';
    }
    $html .= '</tbody></table><p>Subtotal: RM ' . number_format((float)$order['subtotal'], 2)
        . '<br>Delivery: RM ' . number_format((float)$order['delivery_fee'], 2)
        . '<br><strong>Order total: RM ' . number_format((float)$order['total'], 2) . '</strong></p>'
        . '<p>Amounts and item descriptions reflect the saved order. Keep this confirmation for your records.</p>';
    $document->writeHTML($html, true, false, true, false, '');
    return $document->Output('confirmation.pdf', 'S');
}
