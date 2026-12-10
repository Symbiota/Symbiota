<?php
include_once(__DIR__ . '/../../config/symbini.php');
include_once($SERVER_ROOT.'/classes/OccurrenceDataset.php');

$term = ($_REQUEST['term']);

if(!$SYMB_UID){
	echo 'null';
	exit;
}

if($IS_ADMIN || array_key_exists('CollAdmin', $USER_RIGHTS) || array_key_exists('ClCreate',$USER_RIGHTS)){

    $datasetManager = new OccurrenceDataset();
    $retArr = $datasetManager->getUserList($term);

    echo json_encode($retArr);

 }
 else echo 'null';

?>
