<?php
session_start();
require '../vendor/autoload.php';
include('../postfolder/connexion.php');

logActivity($bdd,$_SESSION['ID'], 'Create order invoice', 'User', 'Order', htmlspecialchars($_GET['sa_id']));


use Dompdf\Dompdf;
use Dompdf\Options;


$logoPath = realpath('../images/logo.png');
$logo = 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath));

$storedata = $bdd->query('SELECT * FROM options WHERE id = 1');
$data = $storedata->fetch();

$reqOrder = $bdd->prepare('SELECT 
        ref, 
        payment_method, 
        sa_id,
        sa_date, 
        sa_time,
        s_name, 
        sa_totalPrice, sa_itemQuantity,discountPercentage, 
        sa_delivery, 
        discount, 
        grandtotal,
        co_name,
        oc.name as channel
        FROM sales sa LEFT JOIN workers s ON s.ID = sa.sa_s_ID
        LEFT JOIN customers co ON co_id = sa.sa_customer
        LEFT JOIN order_channels oc ON oc.id = sa.sa_type
        WHERE sa_id = ?');
$reqOrder->execute(array(htmlspecialchars($_GET['sa_id'])));
$order = $reqOrder->fetch();

$reqAddress = $bdd->prepare('SELECT 
        *
    FROM order_address  WHERE oa_sale_id = ?');
$reqAddress->execute(array(htmlspecialchars($_GET['sa_id'])));
$address = $reqAddress->fetch();

$rq = $bdd->prepare('SELECT * FROM item i, salesitem saI WHERE saI.sa_item_id = i.item_id AND sa_id = ?');
$rq->execute(array($order['sa_id']));
$products = $rq->fetchAll();



/*
|--------------------------------------------------------------------------
| HTML
|--------------------------------------------------------------------------
*/

$discounthtml = $order['discount'] ? '<tr>
        <td class="label">Discount:</td>
        <td class="amount">GHS '.number_format($order['discount'], 2).'</td>
    </tr>' : '';
$deliveryhtml = $order['sa_delivery'] ? '<tr>
        <td class="label">Delivery:</td>
        <td class="amount">GHS '.number_format($order['sa_delivery'], 2).'</td>
    </tr>' : '';

$customerhtml = $order['co_name'] ? '<tr style=padding-top:5px">
        <td colspan="2">
            <strong>Customer:</strong> '.$order['co_name'].'
        </td>
    </tr>' : '';

$addressinfo = '';

// echo $reqOrder->rowCount();
if($reqAddress->rowCount()){ 

    $addressinfo = '
        <tr>
            <td><strong>Address:</strong> '.$address['oa_address1'].' '.$address['oa_address2'].'</td>
            <td class="right"><strong>Date:</strong> '.aDateU($order['sa_date']).' '.$order['sa_time'].'</td>
        </tr>
        <tr>
            <td><strong>Phone:</strong> '.$address['oa_phone'].'</td>
            <td class="right"><strong>Email:</strong> '.$address['oa_email'].'</td>
        </tr>
    ';
}

$storeemailhtml = $data['store_email'] ? '<p><strong>Email:</strong> '.$data['store_email'].'</p>' : '';

$html = '
<!DOCTYPE html>
<html>
<head>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            margin: 30px;
        }

        .company {
            text-align: center;
        }
        #logo{
            float:left;
        }

        .company h1 {
            clear: right;
            color: #8B0000;
            margin: 0;
            font-size: 28px;
            letter-spacing: 1px;
        }

        .company p {
            margin: 3px 0;
        }

        .invoice-title {
            text-align: center;
            font-size: 22px;
            font-weight: bold;
            margin: 25px 0;
        }

        .invoice-info {
            width: 100%;
            margin-bottom: 30px;
        }

        .invoice-info td {
            padding: 5px 0;
        }

        .right {
            text-align: right;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        table.items th {
            background-color: #8B0000;
            color: white;
            padding: 10px;
            text-align: left;
        }

        table.items td {
            border: 1px solid #ccc;
            padding: 8px;
        }

        table.items td.center {
            text-align: center;
        }

        table.items td.right {
            text-align: right;
        }

        .totals {
            width: 240px;
            float: right;
            margin-top: 30px;
            border-collapse: collapse;
        }

        .totals td {
            padding: 6px;
        }

        .totals .label {
            text-align: right;
        }

        .totals .amount {
            text-align: right;
            width: 140px;
        }

        .total-line {
            border-top: 3px solid #8B0000;
        }

        .grand-total {
            font-weight: bold;
            font-size: 14px;
            color: #8B0000;
        }

    </style>
</head>
<body>

<div class="company">
    <img id="logo" src="'.$logo.'" width="80px">
    <h1>'.$data['store_name'].'</h1>
    <p>'.$data['store_address'].'</p>
    <p><strong>Phone:</strong> '.$data['store_phone'].'</p>
    '.$storeemailhtml.'
</div>

<div class="invoice-title">INVOICE</div>

<table class="invoice-info">
    <tr>
        <td><strong>Invoice Number:</strong> '.$order['sa_id'].'</td>
        <td class="right"><strong>Date:</strong> '.aDateU($order['sa_date']).' '.$order['sa_time'].'</td>
    </tr>
    <tr>
        <td><strong>Cashier:</strong> '.$order['s_name'].'</td>
        <td class="right"><strong>Order channel:</strong> '.$order['channel'].'</td>
    </tr>

    '.$customerhtml.'
    '.$addressinfo.'
    
</table>

<table class="items">
    <thead>
        <tr>
            <th>Description</th>
            <th style="width:60px;">Qty</th>
            <th style="width:120px;">Unit Price</th>
            <th style="width:120px;">Total</th>
        </tr>
    </thead>
    <tbody>';

foreach ($products as $item) {
    $html .= '
        <tr>
            <td>'.$item['item_name'].'</td>
            <td class="center">'.$item['saI_quantity'].'</td>
            <td class="right">GHS '.number_format($item['unit_price'], 2).'</td>
            <td class="right">GHS '.number_format($item['total_price'], 2).'</td>
        </tr>';
}

$html .= '
    </tbody>
</table>

<table class="totals">
    <tr style="padding">
        <td class="label">Subtotal:</td>
        <td class="amount">GHS '.number_format($order['grandtotal'], 2).'</td>
    </tr>
    '.$discounthtml.'
    '.$deliveryhtml.'
    <tr class="total-line">
        <td class="label grand-total">Total:</td>
        <td class="amount grand-total">GHS '.number_format($order['sa_totalPrice'], 2).'</td>
    </tr>
</table>

</body>
</html>';
?>

<?php

// echo $html;

/*
|--------------------------------------------------------------------------
| Generate PDF
|--------------------------------------------------------------------------
*/

$options = new Options();
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$dompdf->stream("invoice_".$order['sa_id'].".pdf", [
    "Attachment" => false
]);
