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

	$reqIncome = $bdd->query('SELECT * FROM workers ORDER BY ID');
	

    $data = [];
	
    while($reqq = $reqIncome->fetch()){
		$line = [
			'StaffName' => $reqq['s_name'],
			'StaffID' => $reqq['ID'],
			'Gender' => $reqq['s_gender'],
			'Department' => $reqq['s_category'],
		];
		array_push($data, $line);
	}

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet(0);

$sheet->setCellValue('A1', 'STAFF NAME');
$sheet->setCellValue('B1', 'STAFF ID');
$sheet->setCellValue('C1', 'GENDER');
$sheet->setCellValue('D1', 'DEPARTEMENT');


$rowNo = 2;

	foreach ($data as $row) {

		$sheet->setCellValue('A'.$rowNo, $row['StaffName']);
		$sheet->setCellValue('B'.$rowNo, $row['StaffID']);
		$sheet->setCellValue('C'.$rowNo, $row['Gender']);
		$sheet->setCellValue('D'.$rowNo, $row['Department']);

		$rowNo++;
	}

$fileName = 'Staff_list.xls';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="'. urlencode($fileName).'"');
$writer = new Xls($spreadsheet);
$writer->save('php://output');