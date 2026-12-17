<?php
include_once('../../config/symbini.php');
include_once($SERVER_ROOT . '/classes/RpcReference.php');

header('Content-Type: application/json');

$term = trim($_GET['term'] ?? '');
$type = $_GET['type'] ?? '';

if(!$SYMB_UID || strlen($term) < 2){
    echo json_encode([]);
    exit;
}

$refManager = new RpcReference();
$outArr = $refManager->getReferenceSuggest($term, $type);

echo json_encode($outArr);
?>