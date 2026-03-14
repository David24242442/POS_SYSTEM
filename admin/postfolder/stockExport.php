<?php
session_start();
if(!isset($_SESSION['username'])){
	header('location:login.php');
	exit;
}
include('../../postfolder/connexion.php');

require '../../vendor/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
	
	

	$req = $bdd->query('SELECT * FROM item ');

	

    $data = [];

    
    
	
    while($reqq = $req->fetch()){
		$line = [
			'id' => $reqq['item_id'],
			'name' => $reqq['item_name'],
			'qty' => $reqq['item_quantity'],
			'buyprice' => $reqq['item_buy_price'],
			'price' => $reqq['item_price'],
			'category' => $reqq['item_icId'],
			'barcode' => $reqq['item_barcode'],
			'status' => $reqq['item_disabled'],
		];
		array_push($data, $line);
	}

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet(0);

$sheet->setCellValue('A1', 'Item id');
$sheet->setCellValue('B1', 'Item name');
$sheet->setCellValue('C1', 'Item quantity');
$sheet->setCellValue('D1', 'Item buying price');
$sheet->setCellValue('E1', 'Item selling price');
$sheet->setCellValue('F1', 'Item category');
$sheet->setCellValue('G1', 'Item barcode');
$sheet->setCellValue('H1', 'Status');


$rowNo = 2;

	foreach ($data as $row) {
		$sheet->setCellValue('A'.$rowNo, $row['id']);
		$sheet->setCellValue('B'.$rowNo, $row['name']);
		$sheet->setCellValue('C'.$rowNo, $row['qty']);
		$sheet->setCellValue('D'.$rowNo, $row['buyprice']);
		$sheet->setCellValue('E'.$rowNo, $row['price']);
		$sheet->setCellValue('F'.$rowNo, $row['category']);
		$sheet->setCellValue('G'.$rowNo, $row['barcode']);
		$sheet->setCellValue('H'.$rowNo, $row['status']);
		$rowNo++;
	}

$fileName = 'stock_export.xls';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="'. urlencode($fileName).'"');
$writer = new Xls($spreadsheet);
$writer->save('php://output');
	