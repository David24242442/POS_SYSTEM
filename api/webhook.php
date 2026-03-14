<?php

$headers = getallheaders();
if(!isset($headers['x-api-key'])){
	http_response_code(401);
	exit();
}
if($headers['x-api-key'] != "cc51b9198044e1a3fd40638955de8bbc4e77fc90a1042"){
    http_response_code(401);
    echo json_encode(array("error" => "Unauthorized"));
	exit();
}

$data = file_get_contents('php://input');
file_put_contents("log.txt", date('c') . " - " . $data . PHP_EOL, FILE_APPEND);

echo json_encode(array("result" => true, "message" => "Data saved successfully"));