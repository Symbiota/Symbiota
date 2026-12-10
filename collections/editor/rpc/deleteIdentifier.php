<?php
include_once(__DIR__ . '/../../../config/symbini.php');
include_once($SERVER_ROOT.'/classes/RpcOccurrenceEditor.php');

header('Content-Type: json/application');

$identifierID = Sanitize::int($_POST['identifierID']);
$occid = Sanitize::int($_POST['occid']);

$retArr = array('statusCode' => 400);
if($identifierID && is_numeric($occid)){
	$editorManager = new RpcOccurrenceEditor('write');
	if($editorManager->deleteIdentifier($identifierID, $occid)){
		$retArr['statusCode'] = 204;
	}
	else{
		$statusCode = $editorManager->getStatusCode();
		$retArr['statusCode'] = $statusCode;
		$retArr['error'] = $editorManager->getErrorMessage();
	}
}
echo json_encode($retArr);
?>
