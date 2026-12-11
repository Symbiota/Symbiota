<?php
include_once($SERVER_ROOT . '/classes/OccurrenceSearchSupport.php');
include_once($SERVER_ROOT . '/classes/ChecklistVoucherAdmin.php');
include_once($SERVER_ROOT . '/classes/OccurrenceTaxaManager.php');
include_once($SERVER_ROOT . '/classes/AssociationManager.php');
include_once($SERVER_ROOT . '/classes/utilities/OccurrenceUtil.php');
include_once($SERVER_ROOT . '/classes/utilities/Language.php');
include_once($SERVER_ROOT . '/classes/utilities/Sanitize.php');

Language::load('classes/OccurrenceManager');

class OccurrenceManager extends OccurrenceTaxaManager {

	protected $searchTermArr = Array();
	protected $sqlWhere;
	protected $paleoSqlWith;
	protected $displaySearchArr = Array();
	protected $reset = 0;
	protected $voucherManager;
	private $occurSearchProjectExists = 0;
	protected $searchSupportManager = null;
	protected $errorMessage;
	private $LANG;
	protected $associationManager=null;
	private $applyFullProtections = true;
	protected $fullTextMinTokenLength = 3; //default for MariaDB. TODO: make this configurable at runtime.

	public function __construct($type='readonly'){
		parent::__construct($type);
 		if(array_key_exists('reset',$_REQUEST) && $_REQUEST['reset'])  $this->reset();
		$this->associationManager = new AssociationManager();
		$this->readRequestVariables();

		$this->LANG = $GLOBALS['LANG'];
 	}

	public function __destruct(){
		parent::__destruct();
	}

	protected function getConnection($conType = 'readonly'){
		return MySQLiConnectionFactory::getCon($conType);
	}

	public function reset(){
 		$this->reset = 1;
		if(isset($this->searchTermArr['db']) || isset($this->searchTermArr['oic'])){
			//reset all other search terms except maintain the db terms
			$dbsTemp = '';
			if(isset($this->searchTermArr['db'])) $dbsTemp = $this->searchTermArr['db'];
			$clidTemp = '';
			if(isset($this->searchTermArr['clid'])) $clidTemp = $this->searchTermArr['clid'];
			unset($this->searchTermArr);
			if($dbsTemp) $this->searchTermArr['db'] = $dbsTemp;
			if($clidTemp) $this->searchTermArr['clid'] = $clidTemp;
		}
	}

	public function getSqlWhere(){
		if(!$this->sqlWhere) $this->setSqlWhere();
		return $this->sqlWhere;
	}

	public function getPaleoSqlWith(){
		if(!$this->paleoSqlWith) $this->setPaleoSqlWith();
		return $this->paleoSqlWith;
	}

	protected function setSqlWhere(){
		$sqlWhere = '';
		if(array_key_exists("targetclid",$this->searchTermArr) && is_numeric($this->searchTermArr["targetclid"])){
			if(!$this->voucherManager){
				$this->setChecklistVariables($this->searchTermArr['targetclid']);
			}
			$voucherVariableArr = $this->voucherManager->getQueryVariableArr();
			if($voucherVariableArr){
				if(isset($voucherVariableArr['association-type'])) $this->searchTermArr['association-type'] = $voucherVariableArr['association-type'];
				if(isset($voucherVariableArr['taxontype-association'])) $this->searchTermArr['taxontype-association'] = $voucherVariableArr['taxontype-association'];
				if(isset($voucherVariableArr['associated-taxa'])) $this->searchTermArr['associated-taxa'] = $voucherVariableArr['associated-taxa'];
				if(isset($voucherVariableArr['collid'])) $this->searchTermArr['db'] = $voucherVariableArr['collid'];
				if(isset($voucherVariableArr['country'])) $this->searchTermArr['country'] = $voucherVariableArr['country'];
				if(isset($voucherVariableArr['state'])) $this->searchTermArr['state'] = $voucherVariableArr['state'];
				if(isset($voucherVariableArr['county'])) $this->searchTermArr['county'] = $voucherVariableArr['county'];
				if(isset($voucherVariableArr['locality'])) $this->searchTermArr['local'] = $voucherVariableArr['locality'];
				if(isset($voucherVariableArr['recordedby'])) $this->searchTermArr['collector'] = $voucherVariableArr['recordedby'];
				if(isset($voucherVariableArr['taxon']) && !$this->taxaArr) $this->setTaxonRequestVariable(array('taxa'=>$voucherVariableArr['taxon'],'usethes'=>1));
				if(isset($voucherVariableArr['latsouth'])) $this->searchTermArr['llbound'] = $voucherVariableArr['latnorth'].';'.$voucherVariableArr['latsouth'].';'.$voucherVariableArr['lngwest'].';'.$voucherVariableArr['lngeast'];
				//if(isset($voucherVariableArr['includewkt'])) $this->searchTermArr['footprintwkt'] = $this->voucherManager->getClFootprintWkt();
				if(isset($voucherVariableArr['includewkt'])) $this->searchTermArr['footprintGeoJson'] = $this->voucherManager->getClFootprint();

				if(!isset($voucherVariableArr['excludecult'])) $this->searchTermArr['includecult'] = 1;
				if(isset($voucherVariableArr['onlycoord'])){
					//Include details to limit to coordinates
					$this->displaySearchArr[] = $this->LANG['OCCURRENCES_WITH_COORDS'];
					$sqlWhere .= 'AND (o.decimallatitude IS NOT NULL) ';
				}
			}
			if(array_key_exists('mode', $_REQUEST) && $_REQUEST['mode'] == 'voucher'){
				//Exclude vouchers already linked to target checklist
				$clOccidArr = array();
				if(isset($this->taxaArr['search']) && is_numeric($this->taxaArr['search'])){
					$sql = 'SELECT DISTINCT v.occid
						FROM fmvouchers v INNER JOIN fmchklsttaxalink ctl ON v.clTaxaID = ctl.clTaxaID
						INNER JOIN taxstatus ts ON ctl.tid = ts.tidaccepted
						INNER JOIN taxstatus ts2 ON ts.tidaccepted = ts2.tidaccepted
						WHERE (ctl.clid = '.$this->searchTermArr['targetclid'].') AND (ctl.tid IN('.$this->taxaArr['search'].'))';
					$rs = $this->conn->query($sql);
					while($r = $rs->fetch_object()){
						$clOccidArr[] = $r->occid;
					}
					$rs->free();
			}
				if($clOccidArr) $sqlWhere .= 'AND (o.occid NOT IN('.implode(',',$clOccidArr).')) ';
			}
			//$this->displaySearchArr[] = $this->voucherManager->getQueryVariableStr();
		}
		elseif(array_key_exists('clid',$this->searchTermArr) && preg_match('/^[0-9,]+$/', $this->searchTermArr['clid'])){
			$clidStr = $this->getClidStrWithChildren($this->searchTermArr['clid']);
			if(isset($this->searchTermArr['cltype']) && $this->searchTermArr['cltype'] == 'all'){
				$sqlWhere .= 'AND (cl.clid IN(' . $clidStr . ')) ';
			}
			else{
				$sqlWhere .= 'AND (ctl.clid IN(' . $clidStr . ')) ';
			}
			$this->displaySearchArr[] = $this->LANG['CHECKLIST_ID'] . ': ' . $this->searchTermArr['clid'];
		}
		elseif(array_key_exists('db',$this->searchTermArr)){
			$pattern1 = '/[^\d,]/';
			$pattern2 = '/^all(spec|obs)$/';
			if (preg_match($pattern1, $this->searchTermArr['db'])==0 || preg_match($pattern2, $this->searchTermArr['db'])==1) {
				$sqlWhere .= OccurrenceSearchSupport::getDbWhereFrag($this->cleanInStr($this->searchTermArr['db']));
			}
		}
		if(array_key_exists('datasetid',$this->searchTermArr)){

			$sqlWhere .= 'AND (ds.datasetid IN('.$this->searchTermArr['datasetid'].')) ';
			$this->displaySearchArr[] = $this->LANG['DATASETS'] . ': ' . $this->getDatasetTitle($this->searchTermArr['datasetid']);
		}
		if(array_key_exists('refid',$this->searchTermArr)){

			$sqlWhere .= 'AND (rl.refid IN('.$this->searchTermArr['refid'].')) ';
			$this->displaySearchArr[] = $this->LANG['REFERENCES'] . ': ' . $this->getReferenceTitle($this->searchTermArr['refid']);
		}
		$sqlWhere .= $this->getTaxonWhereFrag();
		$hasValidRelationship = isset($this->associationArr['relationship']) && $this->associationArr['relationship']!=='none';
		if($hasValidRelationship){
			$sqlWhere = substr_replace($sqlWhere,'',-1);
			$sqlWhere .= $this->associationManager->getAssociatedRecords($this->associationArr) . ')';
		}
		$hasValidRelationshipFromSearchTermArr = isset($this->searchTermArr['association-type']) && $this->searchTermArr['association-type']!=='none' && !$hasValidRelationship;
		if($hasValidRelationshipFromSearchTermArr){
			$sqlWhere = substr_replace($sqlWhere,'',-1);
			$sqlWhere .= $this->associationManager->getAssociatedRecords($this->searchTermArr, 'association-type') . ')';
		}


		//Country term
		//Note: $this->displaySearchArr is set within the readRequestVariables function
		$countryTermArr = array();
		if(!empty($this->searchTermArr['countryCode'])){
			$countryTermArr[] = '(o.countryCode IN("' . implode('","', $this->searchTermArr['countryCode']) . '"))';
		}
		if(array_key_exists('countryRaw', $this->searchTermArr)){
			$countryArr = explode(";", $this->searchTermArr['countryRaw']);
			foreach($countryArr as $k => $value){
				if($value == 'NULL'){
					$countryArr[$k] = 'country IS NULL';
					$countryTermArr[] = '(o.country IS NULL)';
				}
				else{
					$countryTermArr[] = '(o.country = "'.$this->cleanInStr($value).'")';
				}
			}
		}
		if($countryTermArr) $sqlWhere .= 'AND ('.implode(' OR ',$countryTermArr).') ';

		//State term
		if(array_key_exists("state",$this->searchTermArr)){
			$stateAr = explode(";",$this->searchTermArr["state"]);
			$tempArr = Array();
			foreach($stateAr as $k => $value){
				if($value == 'NULL'){
					$tempArr[] = '(o.StateProvince IS NULL)';
					$stateAr[$k] = 'State IS NULL';
				}
				else{
					$tempArr[] = '(o.StateProvince = "'.$this->cleanInStr($value).'")';
				}
			}
			$sqlWhere .= 'AND ('.implode(' OR ',$tempArr).') ';
			$this->displaySearchArr[] = implode(' ' .  $this->LANG['OR'] . ' ', $stateAr);
		}
		if(array_key_exists("county",$this->searchTermArr)){
			$countyArr = explode(";",$this->searchTermArr["county"]);
			$tempArr = Array();
			foreach($countyArr as $k => $value){
				if($value == 'NULL'){
					$tempArr[] = '(o.county IS NULL)';
					$countyArr[$k] = 'County IS NULL';
				}
				else{
					$term = $this->cleanInStr(trim(str_ireplace(' county',' ',$value),'%'));
					//if(strlen($term) < 4) $term .= ' ';

					$tempArr[] = '(o.county LIKE "'.$term.'%")';
				}
			}
			$sqlWhere .= 'AND ('.implode(' OR ',$tempArr).') ';
			$this->displaySearchArr[] = implode(' ' .  $this->LANG['OR'] . ' ', $countyArr);
		}
		if(array_key_exists('local',$this->searchTermArr)){
			$localArr = explode(';',$this->searchTermArr['local']);
			$tempSqlArr = Array();
			$tempTermArr = Array();
			$singleWords = array();
			foreach($localArr as $value){
				$value = $this->cleanInStr(str_replace(array('"', '+', '%'), '', $value));
				if($value == 'NULL'){
					$tempSqlArr[] = '(o.locality IS NULL)';
					$tempTermArr[] = 'Locality IS NULL';
				}
				else{
					//$tempSqlArr[] = '(o.municipality LIKE "'.$value.'%")';
					if(strpos($value, ' ')){
						//BUGFIX: MySQL fullltext index does not include strings shorter than a configurable length (likely < 3)  Need to remove these sub strings from the AGAINST clause
						$against_values  = preg_replace('/\b[\w]{1,' . ($this->fullTextMinTokenLength-1) . '}\b/u', ' ', $value);
						$against_values  = trim(preg_replace('/\s+/', ' ', $against_values));
						if($against_values){
							$tempSqlArr[] = '(MATCH(o.locality) AGAINST("+' . str_replace(' ', ' +', $against_values) . '" IN BOOLEAN MODE) AND o.locality LIKE "%' . $value . '%")';
						}
						else{
							$tempSqlArr[] = '(o.locality LIKE "%' . $value . '%")';
						}
					}
					else{
						$singleWords[] = $value;
					}
					$tempTermArr[] = $value;
				}
			}
			//TODO: should we handle single words that are 2 characters or less
			if($singleWords) $tempSqlArr[] = '(MATCH(o.locality) AGAINST("'.implode(' ', $singleWords).'"))';
			$sqlWhere .= 'AND ('.implode(' OR ', $tempSqlArr).') ';
			if($tempTermArr) $this->displaySearchArr[] = implode(' OR ', $tempTermArr);
		}
		if(array_key_exists("elevlow",$this->searchTermArr) || array_key_exists("elevhigh",$this->searchTermArr)){
			$elevlow = -200;
			$elevhigh = 9000;
			if(array_key_exists("elevlow",$this->searchTermArr)) $elevlow = $this->searchTermArr["elevlow"];
			if(array_key_exists("elevhigh",$this->searchTermArr)) $elevhigh = $this->searchTermArr["elevhigh"];
			$sqlWhere .= 'AND (( minimumElevationInMeters >= '.$elevlow.' AND maximumElevationInMeters <= '.$elevhigh.' ) OR ' .
				'( maximumElevationInMeters is null AND minimumElevationInMeters >= '.$elevlow.' AND minimumElevationInMeters <= '.$elevhigh.' )) ';
			$this->displaySearchArr[] = $this->LANG['ELEV'] . ': ' . $elevlow . ($elevhigh ? ' - ' . $elevhigh : '');
		}
		if(array_key_exists("llbound",$this->searchTermArr)){
			$llboundArr = explode(";",$this->searchTermArr["llbound"]);
			if(count($llboundArr) == 4){
				$uLat = $llboundArr[0];
				$bLat = $llboundArr[1];
				$lLng = $llboundArr[2];
				$rLng = $llboundArr[3];
				//$sqlWhere .= 'AND (o.DecimalLatitude BETWEEN '.$llboundArr[1].' AND '.$llboundArr[0].' AND o.DecimalLongitude BETWEEN '.$llboundArr[2].' AND '.$llboundArr[3].') ';
				$sqlWhere .= 'AND (ST_Within(p.lngLatPoint,GeomFromText("POLYGON(('.$rLng.' '.$uLat.','.$rLng.' '.$bLat.','.$lLng.' '.$bLat.','.$lLng.' '.$uLat.','.$rLng.' '.$uLat.'))"))) ';
				$this->displaySearchArr[] = $this->LANG['LAT'] . ': ' . $llboundArr[1] . ' - ' . $llboundArr[0] . ' ' . $this->LANG['LONG'] . ': '.$llboundArr[2].' - '.$llboundArr[3];
			}
		}
		elseif(array_key_exists("llpoint",$this->searchTermArr)){
			$pointArr = explode(";",$this->searchTermArr["llpoint"]);
			if(count($pointArr) == 4){
				$lat = $pointArr[0];
				$lng = $pointArr[1];
				$radius = $pointArr[2];
				if($pointArr[3] == 'km') $radius *= 0.6214;

				//Formulate bounding box to carete an approximate return
				$latRadius = $radius / 69.1;
				$longRadius = cos($pointArr[0]/57.3)*($radius/69.1);
				$lat1 = $pointArr[0] - $latRadius;
				$lat2 = $pointArr[0] + $latRadius;
				$long1 = $pointArr[1] - $longRadius;
				$long2 = $pointArr[1] + $longRadius;
				$sqlWhere .= 'AND o.occid IN(SELECT occid FROM omoccurrences WHERE (DecimalLatitude BETWEEN '.$lat1.' AND '.$lat2.') AND (DecimalLongitude BETWEEN '.$long1.' AND '.$long2.')) ';
				//Add a more percise circular definition that will run on bounding box points
				$sqlWhere .= 'AND (( 3959 * acos( cos( radians('.$lat.') ) * cos( radians( o.DecimalLatitude ) ) * cos( radians( o.DecimalLongitude )'.
						' - radians('.$lng.') ) + sin( radians('.$lat.') ) * sin(radians(o.DecimalLatitude)) ) ) < '.$radius.') ';
			}
			$this->displaySearchArr[] = $pointArr[0] . ' ' . $pointArr[1] . ' +- ' . $pointArr[2] . $pointArr[3];
		}
		elseif(!empty($this->searchTermArr['footprintGeoJson'])){
			$sqlWhere .= "AND (MBRCONTAINS(ST_GeomFromGeoJSON('" . $this->searchTermArr['footprintGeoJson'] . "'), p.lngLatPoint))
				AND (ST_Within(p.lngLatPoint,ST_GeomFromGeoJSON('" . $this->searchTermArr['footprintGeoJson'] . "'))) ";
			$this->displaySearchArr[] = $this->LANG['POLYGON_SEARCH'];
		}
		if(array_key_exists('collector',$this->searchTermArr)){
			$collectorArr = explode(';',$this->searchTermArr['collector']);
			$tempCollSqlArr = Array();
			$tempCollTextArr = Array();
			if(count($collectorArr) == 1 && $collectorArr[0] == 'NULL'){
				$tempCollSqlArr[] = '(o.recordedBy IS NULL)';
				$tempCollTextArr[] = $this->LANG['COLLECTOR_IS_NULL'];
			}
			else{
				$singleWordArr = array();
				foreach($collectorArr as $value){
					$value = $this->cleanInStr(str_replace(array('"', '+'), '', $value));
					if($value == 'NULL'){
						$tempCollSqlArr[] = '(o.recordedby IS NULL)';
						$tempCollTextArr[] = 'Collector IS NULL';
					}
					else{
						if(strpos($value, ' ')){
							$againstValueArr = explode(' ', $value);
							foreach($againstValueArr as $k => $v){
								if(!$v || strpos($v, '.') || strlen($v) < $this->fullTextMinTokenLength) unset($againstValueArr[$k]);
							}
							if($againstValueArr){
								$tempCollSqlArr[] = '(MATCH(o.recordedby) AGAINST("+' . implode(' +', $againstValueArr) . '" IN BOOLEAN MODE) AND o.recordedby LIKE "%' . $value . '%")';
							}
							else{
								$tempSqlArr[] = '(o.recordedby LIKE "%' . $value . '%")';
							}
						}
						else{
							if(strlen($value) < 3) $singleWordArr['sm'][] = $value;
							else $singleWordArr['lg'][] = $value;
						}
						$tempCollTextArr[] = $value;
					}
				}
				if($singleWordArr){
					if(isset($singleWordArr['sm'])){
						foreach($singleWordArr['sm'] as $word){
							$tempCollSqlArr[] = '(o.recordedby REGEXP "\\\b' . $word . '\\\b")';
						}
					}
					if(isset($singleWordArr['lg'])){
						$tempCollSqlArr[] = '(MATCH(o.recordedby) AGAINST("'.implode(' ', $singleWordArr['lg']).'"))';
					}
				}
			}
			if($tempCollSqlArr) $sqlWhere .= 'AND ('.implode(' OR ',$tempCollSqlArr).') ';
			if($tempCollTextArr) $this->displaySearchArr[] = implode(' OR ',$tempCollTextArr);
		}
		if(array_key_exists("collnum",$this->searchTermArr)){
			$collNumArr = explode(";",$this->cleanInStr($this->searchTermArr["collnum"]));
			$rnWhere = '';
			foreach($collNumArr as $v){
				$v = trim($v);
				if($p = strpos($v,' - ')){
					$term1 = trim(substr($v,0,$p));
					$term2 = trim(substr($v,$p+3));
					if(is_numeric($term1) && is_numeric($term2)){
						$rnWhere .= 'OR (o.recordnumber BETWEEN '.$term1.' AND '.$term2.')';
					}
					else{
						if(strlen($term2) > strlen($term1)) $term1 = str_pad($term1,strlen($term2),"0",STR_PAD_LEFT);
						$catTerm = '(o.recordnumber BETWEEN "'.$term1.'" AND "'.$term2.'")';
						$catTerm .= ' AND (length(o.recordnumber) <= '.strlen($term2).')';
						$rnWhere .= 'OR ('.$catTerm.')';
					}
				}
				else{
					$rnWhere .= 'OR (o.recordNumber = "'.$v.'") ';
				}
			}
			if($rnWhere){
				$sqlWhere .= "AND (".substr($rnWhere,3).") ";
				$this->displaySearchArr[] = implode(", ",$collNumArr);
			}
		}
		if(array_key_exists('eventdate1',$this->searchTermArr)){
			$dateArr = array();
			if(strpos($this->searchTermArr['eventdate1'],' to ')){
				$dateArr = explode(' to ',$this->searchTermArr['eventdate1']);
			}
			elseif(strpos($this->searchTermArr['eventdate1'],' - ')){
				$dateArr = explode(' - ',$this->searchTermArr['eventdate1']);
			}
			else{
				$dateArr[] = $this->searchTermArr['eventdate1'];
				if(isset($this->searchTermArr['eventdate2'])){
					$dateArr[] = $this->searchTermArr['eventdate2'];
				}
			}
			if($dateArr[0] == 'NULL'){
				$sqlWhere .= 'AND (o.eventdate IS NULL) ';
				$this->displaySearchArr[] = $this->LANG['DATE_IS_NULL'];
			}
			elseif($eDate1 = $this->cleanInStr($this->formatDate($dateArr[0]))){
				$eDate2 = (count($dateArr)>1?$this->cleanInStr($this->formatDate($dateArr[1])):'');
				if($eDate2){
					if(substr($eDate2,-6) == '-00-00') $eDate2 = str_replace('-00-00', '-12-31', $eDate2);
					elseif(preg_match('/-(\d{2})-00$/', $eDate2, $m)){
						$day = '00';
						$month = $m[1];
						if($month == 12) $day = '31';
						else $month++;
						if(strlen($month) == 1) $month = '0'.$month;
						$eDate2 = substr($eDate2,0,4).'-'.$month.'-'.$day;
					}
					$sqlWhere .= 'AND (o.eventdate BETWEEN "'.$eDate1.'" AND "'.$eDate2.'") ';
				}
				else{
					if(substr($eDate1,-5) == '00-00'){
						$sqlWhere .= 'AND (o.eventdate LIKE "'.substr($eDate1,0,5).'%") ';
					}
					elseif(substr($eDate1,-2) == '00'){
						$sqlWhere .= 'AND (o.eventdate LIKE "'.substr($eDate1,0,8).'%") ';
					}
					else{
						$sqlWhere .= 'AND (o.eventdate = "'.$eDate1.'") ';
					}
				}
				$this->displaySearchArr[] = $this->searchTermArr['eventdate1'].(isset($this->searchTermArr['eventdate2'])?' - '.$this->searchTermArr['eventdate2']:'');
			}
		}
		if(array_key_exists('recordenteredby', $this->searchTermArr)) {
			$enterBy = $this->cleanInStr($this->searchTermArr['recordenteredby']);
			if($enterBy) {
				$sqlWhere .= ' AND (o.recordEnteredBy LIKE "%' . $enterBy . '%") ';
			}
		}
		if(array_key_exists('dateentered', $this->searchTermArr)) {
			$dateEntered = $this->cleanInStr($this->searchTermArr['dateentered']);
			if($dateEntered) {
				$sqlWhere .= ' AND (DATE(o.dateentered) ="' . $dateEntered . '") ';
			}
		}
		if(array_key_exists('datelastmodified', $this->searchTermArr)) {
			$dateLastModified = $this->cleanInStr($this->searchTermArr['datelastmodified']);
			if($dateLastModified) {
				$sqlWhere .= ' AND (DATE(o.datelastmodified) ="' . $dateLastModified . '") ';
			}
		}
		if(array_key_exists('processingstatus', $this->searchTermArr)) {
			$processingstatus = $this->cleanInStr($this->searchTermArr['processingstatus']);
			if($processingstatus) {
				$sqlWhere .= ' AND (o.processingStatus = "' . $processingstatus . '") ';
			}
		}
		if(array_key_exists('exsiccatiid', $this->searchTermArr)) {
			$exsiccatiId = $this->cleanInStr($this->searchTermArr['exsiccatiid']);
			if($exsiccatiId) {
				$sqlWhere .= ' AND (o.occid IN( SELECT occid FROM omexsiccatiocclink exlink JOIN omexsiccatinumbers exnums ON exnums.omenid = exlink.omenid JOIN omexsiccatititles extitles ON extitles.ometid = exnums.ometid WHERE extitles.ometid = ' . $exsiccatiId . ')) ';
			}
		}

		if(array_key_exists('catnum',$this->searchTermArr)){
			$catStr = $this->cleanInStr($this->searchTermArr['catnum']);
			$includeOtherCatNum = array_key_exists('includeothercatnum',$this->searchTermArr)?true:false;

			$catArr = explode(',',str_replace(';',',',$catStr));
			$betweenFrag = array();
			$inFrag = array();
			$identFrag = array();
			foreach($catArr as $v){
				if($p = strpos($v,' - ')){
					$term1 = trim(substr($v,0,$p));
					$term2 = trim(substr($v,$p+3));
					if(is_numeric($term1) && is_numeric($term2)){
						$betweenFrag[] = '(o.catalogNumber BETWEEN '.$term1.' AND '.$term2.')';
						if($includeOtherCatNum){
							$betweenFrag[] = '(o.othercatalognumbers BETWEEN '.$term1.' AND '.$term2.')';
							//$betweenFrag[] = '(oi.identifiervalue BETWEEN '.$term1.' AND '.$term2.')';
							$identFrag[] = '(identifiervalue BETWEEN '.$term1.' AND '.$term2.')';
						}
					}
					else{
						$catTerm = 'o.catalogNumber BETWEEN "'.$term1.'" AND "'.$term2.'"';
						if(strlen($term1) == strlen($term2)) $catTerm .= ' AND length(o.catalogNumber) = '.strlen($term2);
						$betweenFrag[] = '('.$catTerm.')';
						if($includeOtherCatNum){
							$betweenFrag[] = '(o.othercatalognumbers BETWEEN "'.$term1.'" AND "'.$term2.'")';
							//$betweenFrag[] = '(oi.identifiervalue BETWEEN "'.$term1.'" AND "'.$term2.'")';
							$identFrag[] = '(identifiervalue BETWEEN "'.$term1.'" AND "'.$term2.'")';
						}
					}
				}
				else{
					$vStr = trim($v);
					$inFrag[] = $vStr;
					if(is_numeric($vStr) && substr($vStr,0,1) == '0'){
						$inFrag[] = ltrim($vStr,0);
					}
				}
			}
			$catWhere = '';
			if($betweenFrag){
				$catWhere .= 'OR '.implode(' OR ',$betweenFrag);
			}
			if($inFrag){
				$catWhere .= 'OR (o.catalogNumber IN("'.implode('","',$inFrag).'")) ';
				if($includeOtherCatNum){
					$catWhere .= 'OR (o.othercatalognumbers IN("'.implode('","',$inFrag).'")) ';
					$catWhere .= 'OR (o.occurrenceID IN("'.implode('","',$inFrag).'")) ';
					$catWhere .= 'OR (o.recordID IN("'.implode('","',$inFrag).'")) ';
					//$catWhere .= 'OR (oi.identifiervalue IN("'.implode('","',$inFrag).'")) ';
					$identFrag[] = '(identifiervalue IN("'.implode('","',$inFrag).'"))';
				}
			}
			if($identFrag){
				$occidList = $this->getAdditionIdentifiers($identFrag);
				if($occidList) $catWhere .= 'OR (o.occid IN('.implode(',',$occidList).')) ';
			}
			$sqlWhere .= 'AND ('.substr($catWhere,3).') ';
			$this->displaySearchArr[] = $this->searchTermArr['catnum'];
		}
		if(!empty($this->searchTermArr['materialsampletype'])){
			if($this->searchTermArr['materialsampletype'] == 'all-ms'){
				$sqlWhere .= 'AND (o.occid IN(SELECT occid FROM ommaterialsample)) ';
				$this->displaySearchArr[] = $this->LANG['HAS_MATERIAL_SAMPLE'];
			}
			else{
				$sqlWhere .= 'AND (o.occid IN(SELECT occid FROM ommaterialsample WHERE sampleType = "' . $this->cleanInStr($this->searchTermArr['materialsampletype']) . '")) ';
				$this->displaySearchArr[] = $this->LANG['MATERIAL_SAMPLE'] . ': ' . $this->searchTermArr['materialsampletype'];
			}
		}
		if(array_key_exists('typestatus', $this->searchTermArr)){
			$sqlWhere .= 'AND (o.typestatus IS NOT NULL) ';
			$this->displaySearchArr[] = $this->LANG['IS_TYPE'];
		}
		if(array_key_exists('hasimages', $this->searchTermArr)){
			if($this->searchTermArr['hasimages']) {
				$sqlWhere .= 'AND (o.occid IN(SELECT occid FROM media where mediaType = "image")) ';

			} else {
				$sqlWhere .= 'AND (o.occid NOT IN(SELECT occid FROM media where mediaType = "image" and occid IS NOT NULL)) ';
			}
			$this->displaySearchArr[] = $this->LANG['HAS_IMAGES'];
		}
		if(array_key_exists('hasaudio', $this->searchTermArr)){
			$sqlWhere .= 'AND (o.occid IN(SELECT occid FROM media where mediaType = "audio")) ';
			$this->displaySearchArr[] = $this->LANG['HAS_IMAGES'];
		}
		if(array_key_exists('hasgenetic', $this->searchTermArr)){
			$sqlWhere .= 'AND (o.occid IN(SELECT occid FROM omoccurgenetic)) ';
			$this->displaySearchArr[] = $this->LANG['HAS_GENETIC_DATA'];
		}
		if(array_key_exists('hascoords', $this->searchTermArr)){
			$sqlWhere .= 'AND (o.decimalLatitude IS NOT NULL) ';
			$this->displaySearchArr[] = $this->LANG['HAS_COORDINATES'];
		}
		// Geological Context
		if(array_key_exists('formation', $this->searchTermArr)){
			$sqlWhere .= 'AND paleo.formation LIKE "' . $this->cleanInStr($this->searchTermArr["formation"]) . '%" ';
			$this->displaySearchArr[] = $this->searchTermArr["formation"];
		}
		if(array_key_exists('member', $this->searchTermArr)){
			$sqlWhere .= 'AND paleo.member LIKE "' . $this->cleanInStr($this->searchTermArr["member"]) . '%" ';
			$this->displaySearchArr[] = $this->searchTermArr["member"];
		}
		if(array_key_exists('bed', $this->searchTermArr)){
			$sqlWhere .= 'AND paleo.bed LIKE "' . $this->cleanInStr($this->searchTermArr["bed"]) . '%" ';
			$this->displaySearchArr[] = $this->searchTermArr["bed"];
		}
		if(array_key_exists('lithogroup', $this->searchTermArr)){
			$sqlWhere .= 'AND paleo.lithogroup LIKE "' . $this->cleanInStr($this->searchTermArr["lithogroup"]) . '%" ';
			$this->displaySearchArr[] = $this->searchTermArr["lithogroup"];
		}
		if(array_key_exists('earlyInterval', $this->searchTermArr) || array_key_exists('lateInterval', $this->searchTermArr)) {
			$sqlWhere .= 'AND ((early.myaStart > search.searchEnd AND early.myaStart <= search.searchStart AND late.myaEnd >= search.searchEnd AND late.myaEnd < search.searchStart) ';
			$sqlWhere .= 'OR (early.myaStart > search.searchStart AND late.myaEnd >= search.searchEnd AND late.myaEnd < search.searchStart) ';
			$sqlWhere .= 'OR (early.myaStart <= search.searchStart AND early.myaStart > search.searchEnd AND late.myaEnd < search.searchEnd) OR (early.myaStart > search.searchStart AND late.myaEnd < search.searchEnd)) ';
		}

		if($sqlWhere){
			if(!array_key_exists('includecult', $this->searchTermArr)){
				$sqlWhere .= 'AND (o.cultivationStatus IS NULL OR o.cultivationStatus = 0) ';
				$this->displaySearchArr[] = $this->LANG['EXCLUDE_CULTIVATED'];
			}
			else{
				$this->displaySearchArr[] = $this->LANG['INCLUDE_CULTIVATED'];
			}
		}
		// var_dump('$sqlWhere after includecult: ' . $sqlWhere);
		if(array_key_exists('attr',$this->searchTermArr)){
			$traitNameSql = 'SELECT t.traitName, s.stateName FROM tmtraits t JOIN tmstates s ON s.traitid = t.traitid WHERE s.stateid IN(' . $this->searchTermArr['attr'] . ')';
			$rs = $this->conn->query($traitNameSql);
			if($rs){
				$traitArr = array();
				while($r = $rs->fetch_object()) {
					$traitArr[$r->traitName][] = $r->stateName;
				}
				$rs->free();
				$displayStr = '';
				foreach($traitArr as $traitName => $stateName){
					$displayStr .= $traitName . ': ' . implode(', ', $stateName) . '; ';
				}
				$this->displaySearchArr[] = trim($displayStr, '; ');
			}
			$sqlWhere .= 'AND (o.occid IN(SELECT occid FROM tmattributes WHERE stateid IN(' . $this->searchTermArr['attr'] . '))) ';
		}

		if(array_key_exists('characters',$this->searchTermArr)){
			$characters = $_REQUEST['characters'];
			$joins = [];
			$andClauses = [];
			$i = 1;

			$charPairs = [];

			foreach ($characters as $pair) {
				if (strpos($pair, ':') === false) continue;

				list($cid, $cs) = explode(':', $pair, 2);
				$cid = intval($cid);
				$cs = $this->conn->real_escape_string($cs);

				$charPairs[$cid][] = $cs;
			}

			foreach ($charPairs as $cid => $csArray) {
				if (empty($csArray)) continue;

				$alias = "d{$i}";
				$joins[] = "INNER JOIN kmdescr $alias ON t.tid = $alias.tid";

				$csList = "'" . implode("','", $csArray) . "'";
				$andClauses[] = "$alias.cid = $cid AND $alias.cs IN ($csList)";
				$i++;
			}

			if (!empty($joins)) {
				$subquery = "
					SELECT DISTINCT t.tid
					FROM taxa t
					" . implode(" ", $joins) . "
					WHERE t.rankid > 219
					AND " . implode(" AND ", $andClauses) . "
				";

				$subquery = preg_replace('/\s+/', ' ', $subquery);
				$sqlWhere .= 'AND o.tidinterpreted IN (' . $subquery . ') ';
			}
		}

		if(!empty($this->searchTermArr['polygons'])){
			$sqlWhere .= 'AND gth.isSearchable = 1 ';
			$sqlWhere .= 'AND MBRContains(gpoly.footprintPolygon, p.lngLatPoint) ';
			$sqlWhere .= 'AND ST_Contains(gpoly.footprintPolygon, p.lngLatPoint) ';
		}

		if($sqlWhere){
			if($this->applyFullProtections) $sqlWhere .= OccurrenceUtil::appendFullProtectionSQL();
			$this->sqlWhere = 'WHERE '.substr($sqlWhere,4);
		}
		else{
			//Make the sql valid, but return nothing
			//$this->sqlWhere = 'WHERE o.occid IS NULL ';
		}
	}

	protected function setPaleoSqlWith() {
		$paleoSqlWith = '';
		if (array_key_exists("earlyInterval",$this->searchTermArr) || array_key_exists("lateInterval",$this->searchTermArr)) {
			$paleoSqlWith .= "WITH searchRange AS (SELECT COALESCE((SELECT myaStart FROM omoccurpaleogts WHERE gtsterm = '"  . ($this->searchTermArr["earlyInterval"] ?? '') . "'), 5000) AS searchStart, ";
			$paleoSqlWith .= "COALESCE((SELECT myaEnd FROM omoccurpaleogts WHERE gtsterm = '" . ($this->searchTermArr["lateInterval"] ?? '') ."'), 0) AS searchEnd) ";
			$this->paleoSqlWith = $paleoSqlWith;
		}
	}

	public function getSearchablePolygons(){
        $sql = "SELECT geoThesID, geoterm
                FROM geographicthesaurus
                WHERE geoLevel = 110
                  AND isSearchable = 1
                ORDER BY geoterm";
        $rs = $this->conn->query($sql);

        $results = [];
        if($rs){
            while($row = $rs->fetch_assoc()){
                $results[] = $row;
            }
        }
        return $results;
    }

	private function getAdditionIdentifiers($identFrag){
		$retArr = array();
		if($identFrag){
			$sql = 'SELECT occid FROM omoccuridentifiers WHERE '.implode(' OR ',$identFrag);
			$rs = $this->conn->query($sql);
			if($rs){
				while($r = $rs->fetch_object()){
					$retArr[] = $r->occid;
				}
				$rs->free();
			}
		}
		return $retArr;
	}

	public function getClidStrWithChildren($clid){
		$retStr = $clid;
		if(is_numeric($clid)){
			$sqlBase = 'SELECT ch.clidchild
				FROM fmchecklists cl INNER JOIN fmchklstchildren ch ON cl.clid = ch.clid
				INNER JOIN fmchecklists cl2 ON ch.clidchild = cl2.clid
				WHERE (cl2.type != "excludespp") AND (ch.clid != ch.clidchild) AND cl.clid IN(';
			$sql = $sqlBase . $clid . ')';
			do{
				$childStr = '';
				$rsChild = $this->conn->query($sql);
				while($r = $rsChild->fetch_object()){
					$childStr .= ',' . $r->clidchild;
					$retStr .= ',' . $r->clidchild;
				}
				$sql = $sqlBase . substr($childStr, 1) . ')';
			}while($childStr);
		}
		return $retStr;
	}

	protected function formatDate($inDate){
		$retDate = OccurrenceUtil::formatDate($inDate);
		return $retDate;
	}

	protected function getTableJoins($sqlWhere, $forceSpatialIndex = false){
		$sqlJoin = '';
		if($sqlWhere){
			if(array_key_exists('clid',$this->searchTermArr) && $this->searchTermArr['clid']){
				if(strpos($sqlWhere,'ctl.clid')){
					$sqlJoin .= 'INNER JOIN fmvouchers v ON o.occid = v.occid INNER JOIN fmchklsttaxalink ctl ON v.clTaxaID = ctl.clTaxaID ';
				}
				else{
					$sqlJoin .= 'INNER JOIN fmchklsttaxalink cl ON o.tidinterpreted = cl.tid ';
				}
			}
			if(strpos($sqlWhere,'e.taxauthid')){
				$sqlJoin .= 'INNER JOIN taxaenumtree e ON o.tidinterpreted = e.tid ';
			}
			if(strpos($sqlWhere,'ts.')){
				$sqlJoin .= 'LEFT JOIN taxstatus ts ON o.tidinterpreted = ts.tid ';
			}
			if(strpos($sqlWhere,'ds.datasetid')){
				$sqlJoin .= 'INNER JOIN omoccurdatasetlink ds ON o.occid = ds.occid ';
			}
			if(strpos($sqlWhere,'rl.refid')){
				$sqlJoin .= 'INNER JOIN referenceoccurlink rl ON o.occid = rl.occid ';
			}
			if(array_key_exists('footprintGeoJson',$this->searchTermArr) || strpos($sqlWhere,'p.lngLatPoint') || array_key_exists('polygons',$this->searchTermArr)){
				if($forceSpatialIndex > 50){
					//Pagination with a high page number significantly beneftis from forcing polygon spatial index
					$sqlJoin .= 'INNER JOIN omoccurpoints p FORCE INDEX (IX_omoccurpoints_latLngPoint) ON o.occid = p.occid ';
				}
				else{
					$sqlJoin .= 'INNER JOIN omoccurpoints p ON o.occid = p.occid ';
				}
			}
			if(array_key_exists('polygons',$this->searchTermArr)){
				$polygonIDs = $this->searchTermArr['polygons'];
				if (is_string($polygonIDs))
					$polygonIDs = explode(',', $polygonIDs);
				$polygonIDs = array_map('intval', $polygonIDs);
				$sqlJoin .= 'INNER JOIN geographicpolygon gpoly ON gpoly.geothesid IN (' . implode(',', $polygonIDs) . ') ';
				$sqlJoin .= 'INNER JOIN geographicthesaurus gth ON gpoly.geothesid = gth.geothesid ';
			}
			if (!empty($GLOBALS['ACTIVATE_PALEO'])) {
				$sqlJoin .= 'LEFT JOIN omoccurpaleo paleo ON o.occid = paleo.occid ';
				if (!empty($this->searchTermArr['earlyInterval']) || !empty($this->searchTermArr['lateInterval'])) {
					$sqlJoin .= 'JOIN omoccurpaleogts early ON paleo.earlyInterval = early.gtsterm ';
					$sqlJoin .= 'JOIN omoccurpaleogts late ON paleo.lateInterval = late.gtsterm ';
					$sqlJoin .= 'CROSS JOIN searchRange search ';
				}
			}
			/*
			if(array_key_exists('includeothercatnum',$this->searchTermArr)){
				$sqlJoin .= 'LEFT JOIN omoccuridentifiers oi ON o.occid = oi.occid ';
			}
			*/
		}
		return $sqlJoin;
	}

	public function getPaleoGtsTerms(){
		$retArr = array();
		if(!empty($GLOBALS['ACTIVATE_PALEO'])){
			$sql = 'SELECT gtsterm, rankid FROM omoccurpaleogts ';
			$rs = $this->conn->query($sql);
			while($r = $rs->fetch_object()){
				$retArr[$r->gtsterm] = $r->rankid;
			}
			$rs->free();
			ksort($retArr);
		}
		return $retArr;
	}

	public function getPaleoTimes(){
		$paleoTimes = [];
		if (!empty($GLOBALS['ACTIVATE_PALEO'])) {
			$sql = "SELECT gtsterm, myaStart, myaEnd FROM omoccurpaleogts";
			$rs = $this->conn->query($sql);
			while ($r = $rs->fetch_object()) {
				$paleoTimes[$r->gtsterm] = [
					'myaStart' => floatval($r->myaStart),
					'myaEnd' => floatval($r->myaEnd)
				];
			}
		}
		return $paleoTimes;
	}

	public function getFullCollectionList($catId = ''){
		if(!$this->searchSupportManager) $this->searchSupportManager = new OccurrenceSearchSupport($this->conn);
		if(isset($this->searchTermArr['db'])) $this->searchSupportManager->setCollidStr($this->searchTermArr['db']);
		return $this->searchSupportManager->getFullCollectionList($catId);
	}

	public function getOccurVoucherProjects(){
		$retArr = Array();
		$titleArr = Array();
		$sql = 'SELECT p2.pid AS parentpid, p2.projname as catname, p1.pid, p1.projname, c.clid, c.name as clname '.
			'FROM fmprojects p1 INNER JOIN fmprojects p2 ON p1.parentpid = p2.pid '.
			'INNER JOIN fmchklstprojlink cl ON p1.pid = cl.pid '.
			'INNER JOIN fmchecklists c ON cl.clid = c.clid '.
			'WHERE p2.occurrencesearch = 1 AND p1.ispublic = 1 ';
		//echo "<div>$sql</div>";
		$rs = $this->conn->query($sql);
		while($r = $rs->fetch_object()){
			if(!isset($titleArr['cat'][$r->parentpid])) $titleArr['cat'][$r->parentpid] = $r->catname;
			if(!isset($titleArr['proj'][$r->pid])) $titleArr[$r->parentpid]['proj'][$r->pid] = $r->projname;
			$retArr[$r->pid][$r->clid] = $r->clname;
		}
		$rs->free();
		if($titleArr) $retArr['titles'] = $titleArr;
		return $retArr;
	}

	public function getCollectionSearchStr(){
		$retStr = 'ALL_COLLECTIONS';	//Defaults to all collections if db variable is not set or db variable contains "all" or other non-numeric variables
		if(array_key_exists('db', $this->searchTermArr)){
			if($this->searchTermArr['db'] == 'allspec'){
				$retStr = 'ALL_SPECIMEN_COLLECTIONS';
			}
			elseif($this->searchTermArr['db'] == 'allobs'){
				$retStr = 'ALL_OBSERVATION_COLLECTIONS';
			}
			elseif(preg_match('/^[0-9;,]+$/', $this->searchTermArr['db'])){
				$cArr = explode(';', $this->cleanInStr($this->searchTermArr['db']));
				if($cArr[0]){
					$retStr = '';
					$sql = 'SELECT collid, institutionCode, collectionCode FROM omcollections WHERE collid IN(' . $cArr[0] . ') ORDER BY institutioncode,collectioncode';
					$rs = $this->conn->query($sql);
					while($r = $rs->fetch_object()){
						$code = $r->institutionCode;
						if($r->collectionCode) $code .= '-' . $r->collectionCode;
						$retStr .= '; ' . $code;
					}
					$rs->free();
				}
				$retStr = trim($retStr, '; ');
			}
		}
		return $retStr;
	}

	public function getLocalSearchStr(){
		return implode("; ", $this->displaySearchArr);
	}

	protected function setSearchTerm($termKey, $termValue){
		if(!$termValue) return false;
		$this->searchTermArr[$this->cleanInputStr($termKey)] = $this->cleanInputStr($termValue);
	}

	public function getSearchTerm($k){
		if($k){
			if(isset($this->searchTermArr[$k])){
				if(is_array($this->searchTermArr[$k])) {
					return $this->cleanOutArray($this->searchTermArr[$k]);
				} else {
					return $this->cleanOutStr(trim($this->searchTermArr[$k],' ;'));
				}
			}
			else{
				if($k === 'db'){
					$queryTerm = 'all';
					$sessionKey = 'query' . Sanitize::outString($_SERVER['REQUEST_URI']) . '/db';
					if(!empty($_SESSION[$sessionKey])) $queryTerm = $_SESSION[$sessionKey];
					return $this->cleanOutStr($queryTerm);
				}
			}
		}
		return '';
	}

	public function getQueryTermArr(){
		$queryTermArr = $this->searchTermArr;

		unset($queryTermArr['countryCode']);
		unset($queryTermArr['countryCodeRaw']);

		if(isset($this->taxaArr['search'])){
			$patternTaxonChars = '/^[a-zA-Z0-9\s\-\,\.×†]*$/';
			if (preg_match($patternTaxonChars, $this->getTaxaSearchTerm())==1) {
				$queryTermArr['taxa'] = $this->getTaxaSearchTerm();
			}
			if($this->taxaArr['usethes']) $queryTermArr['usethes'] = 1;
			if(is_numeric($this->taxaArr['taxontype'])) {
				$queryTermArr['taxontype'] = intval($this->taxaArr['taxontype']);
			} else {
				$queryTermArr['taxontype'] = 1;
			}
		}
		$patternOfOnlyLettersDigitsAndSpaces = '/^[a-zA-Z0-9\s\-]*$/'; // TOOD accommodate symbols associated with extinct taxa, hybrid crosses, and abbreviations with periods, e.g. "var."?
		if(isset($this->associationArr['search'])){
			if (preg_match($patternOfOnlyLettersDigitsAndSpaces, $this->associationArr['search'])==1) {
				$queryTermArr['associated-taxa'] = $this->associationArr['search'];
			}
		}

		if(isset($this->associationArr['relationship'])){
			if (preg_match($patternOfOnlyLettersDigitsAndSpaces, $this->associationArr['relationship'])==1) {
				$queryTermArr['association-type'] = $this->associationArr['relationship'];
			}
		}

		if(isset($this->associationArr['associated-taxa'])){
			$queryTermArr['associated-taxon-type'] = $this->associationArr['associated-taxa'];
		}
		if(isset($this->associationArr['usethes-associations'])){
			$queryTermArr['usethes-associations'] = $this->associationArr['usethes-associations'];
		}

		return $queryTermArr;
	}

	public function getQueryTermStr(){
		//Returns a search variable string
		$retStr = '';
		foreach($this->searchTermArr as $k => $v){
			if($k == 'countryCode') continue;
			if($k == 'countryRaw') continue;
			if(is_array($v)) $v = implode(',', $v);
			if($v) $retStr .= '&'. $this->cleanOutStr($k) . '=' . $this->cleanOutStr($v);
		}
		if(isset($this->taxaArr['search'])){
			$retStr .= '&taxa=' . $this->getTaxaSearchTerm();
			if($this->taxaArr['usethes']) $retStr .= '&usethes=1';
			if(is_numeric($this->taxaArr['taxontype'])) {
				$retStr .= '&taxontype=' . intval($this->taxaArr['taxontype']);
			} else {
				$retStr .= '&taxontype=1';
			}
		}
		$patternOfOnlyLettersDigitsAndSpaces = '/^[a-zA-Z0-9\s\-]*$/'; // TOOD accommodate symbols associated with extinct taxa, hybrid crosses, and abbreviations with periods, e.g. "var."?
		if(isset($this->associationArr['search'])){
			if (preg_match($patternOfOnlyLettersDigitsAndSpaces, $this->associationArr['search'])==1) {
				$retStr .= '&associated-taxa=' . $this->associationArr['search'];
			}
		}

		if(isset($this->associationArr['relationship'])){
			if (preg_match($patternOfOnlyLettersDigitsAndSpaces, $this->associationArr['relationship'])==1) {
				$retStr .= '&association-type=' . $this->associationArr['relationship'];
			}
		}

		if(isset($this->associationArr['associated-taxa'])){
			$retStr .= '&associated-taxon-type=' . intval($this->associationArr['associated-taxa']);
		}
		if(isset($this->associationArr['usethes-associations'])){
			$retStr .= '&usethes-associations=' . intval($this->associationArr['usethes-associations']);
		}

		return substr($retStr, 1);
	}

	public function addOccurrencesToDataset($datasetID){
		if(!is_numeric($datasetID)) return false;
		$this->setSqlWhere();
		$sql = 'INSERT IGNORE INTO omoccurdatasetlink(occid,datasetid) SELECT DISTINCT o.occid, '.$datasetID.' as dsID FROM omoccurrences o '.$this->getTableJoins($this->sqlWhere).$this->sqlWhere;
		if(!$this->conn->query($sql)){
			$this->errorMessage = 'ERROR adding records to dataset(#'.$datasetID.'): '.$this->conn->error;
			return false;
		}
		return true;
	}

	private function getDatasetTitle($dsIdStr){
		$retStr = '';
		$sql = 'SELECT IFNULL(datasetName, name) as datasetName FROM omoccurdatasets WHERE datasetid IN('.$dsIdStr.')';
		$rs = $this->conn->query($sql);
		while($r = $rs->fetch_object()){
			$retStr .= ', '.$r->datasetName;
		}
		$rs->free();
		return trim($retStr,', ');
	}

	private function getReferenceTitle($refIdStr){
		$retStr = '';
		$sql = 'SELECT title FROM referenceobject WHERE refid IN('.$refIdStr.')';
		$rs = $this->conn->query($sql);
		while($r = $rs->fetch_object()){
			$retStr .= ', '.$r->title;
		}
		$rs->free();
		return trim($retStr,', ');
	}

	protected function readRequestVariables(){
		if(array_key_exists('searchvar',$_REQUEST)){
			$parsedArr = array();
			$taxaArr = array();
			$searchVar = str_replace('&amp;', '&', $_REQUEST['searchvar']);

			parse_str($searchVar, $parsedArr);

			if(isset($parsedArr['taxa'])){
				$taxaArr['taxa'] = $this->cleanInputStr($parsedArr['taxa']);
				unset($parsedArr['taxa']);
				if(isset($parsedArr['usethes']) && is_numeric($parsedArr['usethes'])){
					$taxaArr['usethes'] = $parsedArr['usethes'];
					unset($parsedArr['usethes']);
				}
				if(isset($parsedArr['taxontype']) && is_numeric($parsedArr['taxontype'])){
					$taxaArr['taxontype'] = $parsedArr['taxontype'];
					unset($parsedArr['taxontype']);
				}
				$this->setTaxonRequestVariable($taxaArr);
			}
			foreach($parsedArr as $k => $v){
				$k = $this->cleanInputStr($k);
				$v = is_array($v)? array_map(fn($av) => $this->cleanInputStr($av), $v): $this->cleanInputStr($v);
				if($k) $this->searchTermArr[$k] = $v;
			}
		}

		//Search will be confinded to a clid vouchers, collid, catid, or will remain open to all collection
		if(array_key_exists('targetclid',$_REQUEST) && is_numeric($_REQUEST['targetclid'])){
			$this->searchTermArr['targetclid'] = $_REQUEST['targetclid'];
			$this->setChecklistVariables($_REQUEST['targetclid']);
			if ($this->voucherManager)
				$voucherVariableArr = $this->voucherManager->getQueryVariableArr() ?? [];
		}
		elseif(array_key_exists('clid',$_REQUEST)){
			//Limit by checklist voucher links
			$clidIn = $_REQUEST['clid'];
			$clidStr = '';
			if(is_string($clidIn)) $clidStr = $clidIn;
			else $clidStr = implode(',',array_unique($clidIn));
			if(!preg_match('/^[0-9,]+$/', $clidStr)) $clidStr = '';
			$this->setChecklistVariables($clidStr);
			$this->searchTermArr['clid'] = $clidStr;
		}
		elseif(array_key_exists('clid', $this->searchTermArr)){
			$this->setChecklistVariables($this->searchTermArr['clid']);
		}
		elseif(array_key_exists('db',$_REQUEST) && $_REQUEST['db']){
			$dbStr = $this->cleanInputStr(OccurrenceSearchSupport::getDbRequestVariable());
			if(preg_match('/^[a-zA-Z0-9,;]+$/', $dbStr)) $this->searchTermArr['db'] = $dbStr;
		}
		if(array_key_exists('datasetid',$_REQUEST) && $_REQUEST['datasetid']){
			if(is_array($_REQUEST['datasetid'])){
				$dsStr = implode(',',$_REQUEST['datasetid']);
				if(preg_match('/^[\d,]+$/',$dsStr)) $this->searchTermArr['datasetid'] = $dsStr;
			}
			elseif(preg_match('/^[\d,]+$/',$_REQUEST['datasetid'])) $this->searchTermArr['datasetid'] = $_REQUEST['datasetid'];
		}
		if(array_key_exists('refid',$_REQUEST) && $_REQUEST['refid']){
			if(is_array($_REQUEST['refid'])){
				$refStr = implode(',',$_REQUEST['refid']);
				if(preg_match('/^[\d,]+$/',$refStr)) $this->searchTermArr['refid'] = $refStr;
			}
			elseif(preg_match('/^[\d,]+$/',$_REQUEST['refid'])) $this->searchTermArr['refid'] = $_REQUEST['refid'];
		}
		if(array_key_exists('taxa',$_REQUEST) && $_REQUEST['taxa']){
			$this->setTaxonRequestVariable();
		}

		$this->setAssociationRequestVariable($this->searchTermArr ?? null);
		$country = '';
		if (!empty($_REQUEST['country']))
			$country = $this->cleanInputStr($_REQUEST['country']);
		elseif (!empty($parsedArr['country']))
			$country = $this->cleanInputStr($parsedArr['country']);
		elseif (isset($voucherVariableArr) && !empty($voucherVariableArr["country"]))
			$country = $voucherVariableArr["country"];
		if($country){
			$str = str_replace(',', ';', $country);
			$countryRaw = '';					//Terms that were not found within geo thesaurus
			$countryCodeArr = array();			//Terms convered to valid Country Codes
			$countryInputArr = array();			//Verbatim terms with duplicates removed
			foreach(explode(';', $str) as $term){
				$term = trim($term);
				if(!$term) continue;
				if(isset($countryInputArr[strtolower($term)])) continue;
				$countryInputArr[strtolower($term)] = $term;
				$code = '';
				$sql = 'SELECT iso2 FROM geographicthesaurus WHERE geoTerm = ? AND iso2 IS NOT NULL';
				if($stmt = $this->conn->prepare($sql)){
					$stmt->bind_param('s', $term);
					$stmt->execute();
					$stmt->bind_result($code);
					$stmt->fetch();
					$stmt->close();
				}
				if($code){
					$countryCodeArr[$code] = $code;
					$this->displaySearchArr[] = $term . ' (' . $code . ')';
				}
				else{
					$countryRaw .= ';' . $term;
					$this->displaySearchArr[] = $term;
				}
			}
			if(!$countryRaw && !$countryCodeArr) $countryRaw = $str;
			if($countryCodeArr) $this->searchTermArr['countryCode'] = $countryCodeArr;
			if($countryRaw) $this->searchTermArr['countryRaw'] = trim($countryRaw, '; ');
			if($countryInputArr) $this->searchTermArr['country'] = implode('; ', $countryInputArr);
		}
		else{
			unset($this->searchTermArr['countryCode']);
			unset($this->searchTermArr['countryRaw']);
			unset($this->searchTermArr['country']);
		}
		if(array_key_exists('state',$_REQUEST)){
			$state = $this->cleanInputStr($_REQUEST['state']);
			if($state){
				if(strlen($state) == 2 && (!isset($this->searchTermArr['country']) || stripos($this->searchTermArr['country'],'USA') !== false)){
					$sql = 'SELECT s.geoTerm AS statename
						FROM geographicthesaurus s INNER JOIN geographicthesaurus c ON s.parentID = c.geoThesID
						WHERE c.geoTerm IN("USA","United States") AND (s.abbreviation = ?)';
					if($stmt = $this->conn->prepare($sql)){
						$stmt->bind_param('s', $state);
						$stmt->execute();
						$stmt->bind_result($state);
						$stmt->fetch();
						$stmt->close();
					}
				}
				$str = str_replace(',',';',$state);
				$this->searchTermArr['state'] = $str;
			}
			else{
				unset($this->searchTermArr['state']);
			}
		}
		if(array_key_exists('county',$_REQUEST)){
			$county = $this->cleanInputStr($_REQUEST['county']);
			$county = str_ireplace(' Co.','',$county);
			$county = str_ireplace(' County','',$county);
			if($county){
				$str = str_replace(',',';',$county);
				$this->searchTermArr['county'] = $str;
			}
			else{
				unset($this->searchTermArr['county']);
			}
		}
		if(array_key_exists('local',$_REQUEST)){
			$local = $this->cleanInputStr($_REQUEST['local']);
			if($local){
				$str = str_replace(',',';',$local);
				$this->searchTermArr['local'] = $str;
			}
			else{
				unset($this->searchTermArr['local']);
			}
		}
		if(array_key_exists('elevlow',$_REQUEST)){
			$elevLow = filter_var(trim($_REQUEST['elevlow']), FILTER_SANITIZE_NUMBER_INT);
			if(is_numeric($elevLow)) $this->searchTermArr['elevlow'] = $elevLow;
			else unset($this->searchTermArr['elevlow']);
		}
		if(array_key_exists('elevhigh',$_REQUEST)){
			$elevHigh = filter_var(trim($_REQUEST['elevhigh']), FILTER_SANITIZE_NUMBER_INT);
			if(is_numeric($elevHigh)) $this->searchTermArr['elevhigh'] = $elevHigh;
			else unset($this->searchTermArr['elevhigh']);
		}
		if(array_key_exists('collector',$_REQUEST)){
			$collector = $this->cleanInputStr($_REQUEST['collector']);
			//$collector = str_replace('%', '', $collector);
			if($collector){
				$str = str_replace(',',';',$collector);
				$this->searchTermArr['collector'] = $str;
			}
			else{
				unset($this->searchTermArr['collector']);
			}
		}
		if(array_key_exists('collnum',$_REQUEST)){
			$collNum = $this->cleanInputStr($_REQUEST['collnum']);
			if($collNum){
				$str = str_replace(',',';',$collNum);
				$this->searchTermArr['collnum'] = $str;
			}
			else{
				unset($this->searchTermArr['collnum']);
			}
		}
		if(array_key_exists('eventdate1',$_REQUEST)){
			if($eventDate = $this->cleanInputStr($_REQUEST['eventdate1'])){
				$this->searchTermArr['eventdate1'] = $eventDate;
				if(array_key_exists('eventdate2',$_REQUEST)){
					if($eventDate2 = $this->cleanInputStr($_REQUEST['eventdate2'])){
						if($eventDate2 != $eventDate){
							$this->searchTermArr['eventdate2'] = $eventDate2;
						}
					}
					else{
						unset($this->searchTermArr['eventdate2']);
					}
				}
			}
			else{
				unset($this->searchTermArr['eventdate1']);
			}
		}
		if(array_key_exists('catnum',$_REQUEST)){
			$catNum = $this->cleanInputStr(str_replace(',', ';', $_REQUEST['catnum']));
			if($catNum){
				$this->searchTermArr['catnum'] = $catNum;
				if(array_key_exists('includeothercatnum',$_REQUEST)) $this->searchTermArr['includeothercatnum'] = '1';
			}
			else{
				unset($this->searchTermArr['catnum']);
			}
		}
		if(array_key_exists('materialsampletype',$_REQUEST)){
			if($matSample = $this->cleanInputStr($_REQUEST['materialsampletype'])){
				$this->searchTermArr['materialsampletype'] = $matSample;

			}
			else{
				unset($this->searchTermArr['materialsampletype']);
			}
		}
		if(array_key_exists('typestatus',$_REQUEST)){
			if($_REQUEST['typestatus']) $this->searchTermArr['typestatus'] = true;
			else unset($this->searchTermArr['typestatus']);
		}
		if(array_key_exists('hasimages',$_REQUEST)){
			if($_REQUEST['hasimages']) $this->searchTermArr['hasimages'] = true;
			else unset($this->searchTermArr['hasimages']);
		}
		if(array_key_exists('hasaudio',$_REQUEST)){
			if($_REQUEST['hasaudio']) $this->searchTermArr['hasaudio'] = true;
			else unset($this->searchTermArr['hasaudio']);
		}
		if(array_key_exists('hasgenetic',$_REQUEST)){
			if($_REQUEST['hasgenetic']) $this->searchTermArr['hasgenetic'] = true;
			else unset($this->searchTermArr['hasgenetic']);
		}
		if(array_key_exists('hascoords',$_REQUEST)){
			if($_REQUEST['hascoords']) $this->searchTermArr['hascoords'] = true;
			else unset($this->searchTermArr['hascoords']);
		}
		if(array_key_exists('includecult',$_REQUEST)){
			if($_REQUEST['includecult']) $this->searchTermArr['includecult'] = true;
			else unset($this->searchTermArr['includecult']);
		}
		if(array_key_exists('attr',$_REQUEST)){
			//Occurrence trait attributed passed as stateIDs
			$stateIdStr = $_REQUEST['attr'];
			if(is_array($_REQUEST['attr'])) $stateIdStr = implode(',',array_unique($_REQUEST['attr']));
			if(preg_match('/^[0-9,]+$/', $stateIdStr)) $this->searchTermArr['attr'] = $stateIdStr;
		}
		$llPattern = '-?\d+\.{0,1}\d*';
		if(array_key_exists('upperlat',$_REQUEST)){
			$upperLat = ''; $bottomlat = ''; $leftLong = ''; $rightlong = '';
			if(array_key_exists('upperlat',$_REQUEST) && preg_match('/('.$llPattern.')/', trim($_REQUEST['upperlat']), $m1)){
				$upperLat = round($m1[1],5);
				$uLatDir = (isset($_REQUEST['upperlat_NS'])?strtoupper($_REQUEST['upperlat_NS']):'');
				if(($uLatDir == 'N' && $upperLat < 0) || ($uLatDir == 'S' && $upperLat > 0)) $upperLat *= -1;
			}

			if(array_key_exists('bottomlat',$_REQUEST) && preg_match('/('.$llPattern.')/', trim($_REQUEST['bottomlat']), $m2)){
				$bottomlat = round($m2[1],5);
				$bLatDir = (array_key_exists('bottomlat_NS', $_REQUEST) && isset($_REQUEST['bottomlat_NS']) ? strtoupper($_REQUEST['bottomlat_NS']) : '');
				if(($bLatDir == 'N' && $bottomlat < 0) || ($bLatDir == 'S' && $bottomlat > 0)) $bottomlat *= -1;
			}

			if(array_key_exists('leftlong',$_REQUEST) && preg_match('/('.$llPattern.')/', trim($_REQUEST['leftlong']), $m3)){
				$leftLong = round($m3[1],5);
				$lLngDir = (array_key_exists('leftlong_EW', $_REQUEST) && isset($_REQUEST['leftlong_EW']) ? strtoupper($_REQUEST['leftlong_EW']) : '');
				if(($lLngDir == 'E' && $leftLong < 0) || ($lLngDir == 'W' && $leftLong > 0)) $leftLong *= -1;
			}

			if(array_key_exists('rightlong',$_REQUEST) && preg_match('/('.$llPattern.')/', trim($_REQUEST['rightlong']), $m4)){
				$rightlong = round($m4[1],5);
				$rLngDir = ((array_key_exists('rightlong_EW', $_REQUEST) && isset($_REQUEST['rightlong_EW'])) ? strtoupper($_REQUEST['rightlong_EW']) : '');
				if(($rLngDir == 'E' && $rightlong < 0) || ($rLngDir == 'W' && $rightlong > 0)) $rightlong *= -1;
			}

			if(is_numeric($upperLat) && is_numeric($bottomlat) && is_numeric($leftLong) && is_numeric($rightlong)){
				$latLongStr = $upperLat.';'.$bottomlat.';'.$leftLong.';'.$rightlong;
				$this->searchTermArr['llbound'] = $latLongStr;
			}
			else{
				unset($this->searchTermArr['llbound']);
			}
		}
		if(array_key_exists('llbound',$_REQUEST) && $_REQUEST['llbound']){
			$this->searchTermArr['llbound'] = $this->cleanInputStr($_REQUEST['llbound']);
		}
		if(array_key_exists('pointlat',$_REQUEST)){
			$pointLat = '';
			$pointLong = '';
			$radius = '';
			if(preg_match('/('.$llPattern.')/', trim($_REQUEST['pointlat']), $m1)){
				$pointLat = $m1[1];
				if(isset($_REQUEST['pointlat_NS'])){
					if($_REQUEST['pointlat_NS'] == 'S' && $pointLat > 0) $pointLat *= -1;
					elseif($_REQUEST['pointlat_NS'] == 'N' && $pointLat < 0) $pointLat *= -1;
				}
			}
			if(preg_match('/('.$llPattern.')/', trim($_REQUEST['pointlong']), $m2)){
				$pointLong = $m2[1];
				if(isset($_REQUEST['pointlong_EW'])){
					if($_REQUEST['pointlong_EW'] == 'W' && $pointLong > 0) $pointLong *= -1;
					elseif($_REQUEST['pointlong_EW'] == 'E' && $pointLong < 0) $pointLong *= -1;
				}
			}
			if(preg_match('/(\d+)/', $_REQUEST['radius'], $m3)){
				$radius = $m3[1];
			}
			if($pointLat && $pointLong && is_numeric($radius)){
				$radiusUnits = (isset($_REQUEST['radiusunits'])?$this->cleanInputStr($_REQUEST['radiusunits']):'mi');
				$pointRadiusStr = $pointLat.';'.$pointLong.';'.$radius.';'.$radiusUnits;
				$this->searchTermArr['llpoint'] = $pointRadiusStr;
			}
			else{
				unset($this->searchTermArr['llpoint']);
			}
		}
		if(array_key_exists('llpoint',$_REQUEST) && $_REQUEST['llpoint']){
			$this->searchTermArr['llpoint'] = $this->cleanInputStr($_REQUEST['llpoint']);
		}
		if(array_key_exists('footprintGeoJson',$_REQUEST) && $_REQUEST['footprintGeoJson']){
			//$this->searchTermArr['footprintwkt'] = $this->cleanInputStr($_REQUEST['footprintwkt']);
			$this->searchTermArr['footprintGeoJson'] = $this->cleanInputStr($_REQUEST['footprintGeoJson']);
		}
		if(array_key_exists('characters',$_REQUEST)){
			if($_REQUEST['characters']) $this->searchTermArr['characters'] = $_REQUEST['characters'];
			else unset($this->searchTermArr['characters']);
		}
		if(array_key_exists('polygons',$_REQUEST)){
			$polygons = $_REQUEST['polygons'];
			if (!is_array($polygons))
				$polygons = [$polygons];
			$polygons = array_filter($polygons, function($val) {
				return trim($val) !== '';
			});
			if (!empty($polygons))
				$this->searchTermArr['polygons'] = $polygons;
			else
				unset($this->searchTermArr['polygons']);
		}
		if(!empty($_REQUEST['earlyInterval'])){
			$this->searchTermArr['earlyInterval'] =  $this->cleanInputStr($_REQUEST['earlyInterval']);
		}
		if(!empty($_REQUEST['lateInterval'])){
			$this->searchTermArr['lateInterval'] =  $this->cleanInputStr($_REQUEST['lateInterval']);
		}
		if(!empty($_REQUEST['lithogroup'])){
			$this->searchTermArr['lithogroup'] =  $this->cleanInputStr($_REQUEST['lithogroup']);
		}
		if(!empty($_REQUEST['formation'])){
			$this->searchTermArr['formation'] =  $this->cleanInputStr($_REQUEST['formation']);
		}
		if(!empty($_REQUEST['member'])){
			$this->searchTermArr['member'] =  $this->cleanInputStr($_REQUEST['member']);
		}
		if(!empty($_REQUEST['bed'])){
			$this->searchTermArr['bed'] =  $this->cleanInputStr($_REQUEST['bed']);
		}
	}

	private function setChecklistVariables($clid){
		$this->voucherManager = new ChecklistVoucherAdmin();
		$this->voucherManager->setClid($clid);
		$this->voucherManager->setCollectionVariables();
	}

	//Misc support functions
	public function getMaterialSampleTypeArr(){
		$retArr = array();
		$sql = 'SELECT DISTINCT sampleType FROM ommaterialsample ORDER BY sampleType';
		if($rs = $this->conn->query($sql)){
			while($r = $rs->fetch_object()){
				$retArr[] = $r->sampleType;
			}
			$rs->close();
		}
		return $retArr;
	}

	public function getCharacters(){
		$characters = [];
		$searchableCharacters = isset($GLOBALS['SEARCHABLE_CHARACTERS']) ? $GLOBALS['SEARCHABLE_CHARACTERS'] : '';

		//convert string to array
		if (!empty($searchableCharacters)) {
			$searchableCharacters = array_filter(
				array_map('intval', array_map('trim', explode(',', $searchableCharacters)))
			);
		} else
			$searchableCharacters = [];

		$sql = "SELECT h.hid, h.headingName, c.cid, c.charName, c.charType, c.sortSequence, cs.cs, cs.charStateName, cs.stateID
				FROM kmcharacters c
				INNER JOIN kmcs cs ON c.cid = cs.cid
				LEFT JOIN kmcharheading h ON c.hid = h.hid
				WHERE (h.langID = 1 OR h.langID IS NULL)
				ORDER BY c.sortSequence, cs.charStateName";
		$rs = $this->conn->query($sql);

		while ($row = $rs->fetch_assoc()) {
			$charName = $row['charName'];
			$charStateName = $row['charStateName'];
			$cid = $row['cid'];

			//check if the character is allowed
			if (empty($searchableCharacters) || !in_array($cid, $searchableCharacters))
				continue;

			$cid = $row['cid'];
			if (!isset($characters[$cid])) {
				$characters[$cid] = [
					'charName' => $charName,
					'charType' => $row['charType'],
					'states' => [],
					'heading' => $row['headingName'] ?? ''
				];
			}
			$characters[$cid]['states'][] = [
				'cs' => $row['cs'],
				'charStateName' => $charStateName
			];
		}
		return $characters;
	}

	//Setters and getters
	public function getClName(){
		if(!$this->voucherManager) return false;
		return $this->voucherManager->getClName();
	}

	public function getTaxaArr(){
		return $this->taxaArr;
	}

	public function getErrorMessage(){
		return $this->errorMessage;
	}

	public function setApplyFullProtections($bool){
		if($bool) $this->applyFullProtections = true;
		else $this->applyFullProtections = false;
	}
}
?>
