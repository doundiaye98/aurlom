<?php
require_once __DIR__ . '/includes/init.php';
require_login();
require_once __DIR__ . '/includes/simple-pdf.php';

$orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = db()->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute(array($orderId));
$order = $stmt->fetch();
$user = current_user();

if (!$order) {
    flash_set('error', 'Facture introuvable.');
    redirect('account.php');
}

if (!is_admin() && (int) $order['user_id'] !== (int) $user['id']) {
    http_response_code(403);
    exit('Accès interdit.');
}

$itemStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
$itemStmt->execute(array($orderId));
$items = $itemStmt->fetchAll();

function invoice_money($amount)
{
    return number_format((float) $amount, 2, ',', ' ') . ' €';
}

function invoice_right_text(SimplePdf $pdf, $right, $top, $text, $size = 10, $bold = false, $color = array(0.08, 0.13, 0.2))
{
    $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', (string) $text);
    $length = strlen($encoded !== false ? $encoded : (string) $text);
    $estimatedWidth = $length * $size * 0.5;
    $pdf->text(max(36, $right - $estimatedWidth), $top, $text, $size, $bold, $color);
}

$pdf = new SimplePdf();
$blue = array(0.03, 0.35, 0.52);
$dark = array(0.05, 0.12, 0.2);
$muted = array(0.39, 0.46, 0.54);
$line = array(0.84, 0.89, 0.93);
$pale = array(0.95, 0.98, 0.99);
$white = array(1, 1, 1);
$invoiceNumber = 'FAC-' . date('Y', strtotime($order['created_at'])) . '-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
$orderDate = date('d/m/Y', strtotime($order['created_at']));
$pageNumber = 1;

$drawFooter = function ($number) use ($pdf, $muted, $line) {
    $pdf->line(38, 790, 557, 790, $line);
    $pdf->text(38, 802, SHOP_NAME . ' — Document généré depuis l’espace client', 8, false, $muted);
    invoice_right_text($pdf, 557, 802, 'Page ' . $number, 8, false, $muted);
};

$drawTableHeader = function ($top) use ($pdf, $blue, $white) {
    $pdf->rect(38, $top, 519, 28, $blue);
    $pdf->text(49, $top + 8, 'Désignation', 9, true, $white);
    $pdf->text(355, $top + 8, 'Qté', 9, true, $white);
    $pdf->text(404, $top + 8, 'Prix unitaire', 9, true, $white);
    $pdf->text(498, $top + 8, 'Total', 9, true, $white);
};

$pdf->addPage();
$pdf->rect(0, 0, 595, 116, $dark);
$pdf->rect(38, 30, 44, 44, $blue);
$pdf->text(53, 39, 'T', 22, true, $white);
$pdf->text(96, 30, SHOP_NAME, 20, true, $white);
$pdf->text(96, 55, 'Informatique neuf et reconditionné', 9, false, array(0.78, 0.88, 0.94));
$pdf->text(420, 27, 'FACTURE', 22, true, $white);
$pdf->text(420, 55, $invoiceNumber, 9, false, array(0.78, 0.88, 0.94));

$pdf->text(38, 143, 'ÉMETTEUR', 8, true, $blue);
$pdf->text(38, 161, SHOP_NAME, 12, true, $dark);
$pdf->text(38, 181, SHOP_TAGLINE, 9, false, $muted);
$pdf->text(38, 198, 'Paiement à la réception', 9, false, $muted);

$pdf->text(325, 143, 'FACTURÉ À', 8, true, $blue);
$pdf->text(325, 161, $order['customer_name'], 12, true, $dark);
$pdf->text(325, 181, $order['address'], 9, false, $muted);
$pdf->text(325, 198, $order['city'], 9, false, $muted);
$pdf->text(325, 215, $order['email'] . ' · ' . $order['phone'], 9, false, $muted);

$pdf->text(38, 236, 'Date : ' . $orderDate, 9, false, $muted);
$pdf->text(180, 236, 'Commande n°' . $orderId, 9, false, $muted);
$pdf->text(340, 236, 'Statut : ' . ucfirst($order['status']), 9, false, $muted);

$tableTop = 260;
$drawTableHeader($tableTop);
$y = $tableTop + 28;
$rowIndex = 0;

foreach ($items as $item) {
    $nameLines = pdf_wrap_text($item['product_name'], 48);
    $rowHeight = max(32, 14 + (count($nameLines) * 12));

    if ($y + $rowHeight > 755) {
        $drawFooter($pageNumber);
        $pageNumber++;
        $pdf->addPage();
        $pdf->text(38, 32, SHOP_NAME, 15, true, $dark);
        invoice_right_text($pdf, 557, 32, $invoiceNumber . ' — suite', 10, true, $blue);
        $pdf->line(38, 58, 557, 58, $line);
        $tableTop = 78;
        $drawTableHeader($tableTop);
        $y = $tableTop + 28;
    }

    if ($rowIndex % 2 === 0) {
        $pdf->rect(38, $y, 519, $rowHeight, $pale);
    }
    foreach ($nameLines as $lineIndex => $nameLine) {
        $pdf->text(49, $y + 9 + ($lineIndex * 12), $nameLine, 9, $lineIndex === 0, $dark);
    }
    $pdf->text(361, $y + 9, (string) (int) $item['quantity'], 9, false, $dark);
    invoice_right_text($pdf, 474, $y + 9, invoice_money($item['price']), 9, false, $dark);
    invoice_right_text($pdf, 547, $y + 9, invoice_money($item['price'] * $item['quantity']), 9, true, $dark);
    $pdf->line(38, $y + $rowHeight, 557, $y + $rowHeight, $line);
    $y += $rowHeight;
    $rowIndex++;
}

if ($y + 115 > 770) {
    $drawFooter($pageNumber);
    $pageNumber++;
    $pdf->addPage();
    $pdf->text(38, 32, SHOP_NAME, 15, true, $dark);
    invoice_right_text($pdf, 557, 32, $invoiceNumber, 10, true, $blue);
    $pdf->line(38, 58, 557, 58, $line);
    $y = 88;
}

$totalTop = $y + 22;
$pdf->rect(350, $totalTop, 207, 65, $pale);
$pdf->text(365, $totalTop + 13, 'TOTAL TTC', 10, true, $muted);
invoice_right_text($pdf, 542, $totalTop + 32, invoice_money($order['total']), 18, true, $blue);
$pdf->text(38, $totalTop + 10, 'Merci pour votre confiance.', 12, true, $dark);
$pdf->text(38, $totalTop + 32, 'Cette facture est disponible dans votre espace client.', 9, false, $muted);
$drawFooter($pageNumber);

$content = $pdf->output();
$filename = 'facture-' . strtolower($invoiceNumber) . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($content));
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
echo $content;
