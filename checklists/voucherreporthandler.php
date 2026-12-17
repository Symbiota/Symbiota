<?php
include_once('../config/symbini.php');
include_once($SERVER_ROOT . '/classes/utilities/Sanitize.php');

$clid = Sanitize::int($_REQUEST['clid']);
$rType = $_REQUEST['rtype'];

$vManager = new ChecklistVoucherReport();
$vManager->setClid($clid);
$vManager->setCollectionVariables();
if($rType == 'fullcsv'){
	$vManager->downloadChecklistCsv();
}
elseif($rType == 'fullvoucherscsv'){
	$vManager->downloadVoucherCsv();
}
elseif($rType == 'missingoccurcsv'){
	$vManager->exportMissingOccurCsv();
}
elseif($rType == 'problemtaxacsv'){
	$vManager->exportProblemTaxaCsv();
}
?>