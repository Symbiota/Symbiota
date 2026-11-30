<?php
/*
 * For Future page:
 * php geothesaurus/polygonindexhandler.php <TARGET_ID> <BATCH_SIZE> <PENDING_LIMIT>
 * IN:  <TARGET_ID> - List of GeoThesIDs delimited by comma, or "pending" to index all pending geo units
 * 		<BATCH_SIZE> - (default: 50000) Number of points processed per batch
 * 		<PENDING_LIMIT> - (default: 10) Limit of number of pending polygons to process
 * php geothesaurus/polygonindexhandler.php pending <BATCH_SIZE>
 * Batch run all pending/failed: php geothesaurus/polygonindexhandler.php pending 10 10000
 * Targeting specific polygons: php geothesaurus/polygonindexhandler.php 123,456 10000
 */

$_SERVER['SERVER_PORT'] = $_SERVER['SERVER_PORT'] ?? 80;
$_SERVER['HTTPS'] = $_SERVER['HTTPS'] ?? 'off';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SERVER_NAME'] = $_SERVER['SERVER_NAME'] ?? $_SERVER['HTTP_HOST'];
$_SERVER['PHP_SELF'] = $_SERVER['PHP_SELF'] ?? '/geothesaurus/polygonindexhandler.php';
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? $_SERVER['PHP_SELF'];
$_SERVER['QUERY_STRING'] = $_SERVER['QUERY_STRING'] ?? '';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

include_once(__DIR__ . '/../config/symbini.php');

if(PHP_SAPI !== 'cli'){
	global $LANG;
	include_once($SERVER_ROOT.'/content/lang/prohibit.en.php');
	header('Content-Type: text/html; charset='.$CHARSET);
	echo '<div">'.$LANG['NO_PERMISSION'].'</div>';
	exit;
}

include_once($SERVER_ROOT . '/classes/GeographicPolygonIndex.php');
include_once($SERVER_ROOT . '/classes/utilities/Sanitize.php');

$startTime = microtime(true);

$mode = $argv[1] ?? 'pending';
$batchSize = Sanitize::int($argv[2] ?? 50000);
$batchSize = (is_numeric($batchSize) && $batchSize > 0 ? (int)$batchSize : 50000);

$indexManager = new GeographicPolygonIndex(MySQLiConnectionFactory::getCon('write'));

if($mode === 'pending'){
	$pendingLimit = Sanitize::int($argv[3] ?? 10);
	$pendingLimit = (is_numeric($pendingLimit) && $pendingLimit > 0 ? (int)$pendingLimit : 10);
	$count = $indexManager->rebuildPendingPolygons($pendingLimit, $batchSize);
	echo 'Rebuilt '.$count.' pending polygon indexes'."\n";
}
else{
	$geoThesIDs = array();
	foreach(explode(',', $mode) as $geoThesID){
		$geoThesID = Sanitize::int($geoThesID);
		if(is_numeric($geoThesID) && $geoThesID > 0) $geoThesIDs[] = (int)$geoThesID;
	}
	$geoThesIDs = array_values(array_unique($geoThesIDs));
	if(!$geoThesIDs){
		echo 'No valid geoThesID values supplied'."\n";
		exit(1);
	}
	foreach($geoThesIDs as $geoThesID){
		if($indexManager->rebuildPolygons($geoThesID, $batchSize)){
			echo 'Rebuilt polygon index for geoThesID: '.$geoThesID."\n";
		}
		else{
			echo 'ERROR rebuilding geoThesID: '.$geoThesID.': '.$indexManager->getErrorMessage()."\n";
		}
	}
}

printf('Execution time: %.2f seconds'."\n", microtime(true) - $startTime);
?>
