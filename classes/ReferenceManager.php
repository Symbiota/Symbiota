<?php
include_once($SERVER_ROOT.'/config/dbconnection.php');

class ReferenceManager{

	private $conn;
	private $refid = 0;
	private $refAuthId = 0;
	private $errorMessage = '';
    private $warningArr = [];

	function __construct() {
		$this->conn = MySQLiConnectionFactory::getCon("write");
	}

	function __destruct(){
 		if($this->conn) $this->conn->close();
	}

	public function getRefList($keyword){
		$retArr = array();

		$sql = 'SELECT r.refid, r.bibliographicCitation
			FROM referenceobject AS r';

		$params = [];
		$types = '';

		if($keyword){
			$sql .= ' WHERE r.bibliographicCitation LIKE ?';
			$types = 's';
			$params[] = '%' . $keyword . '%';
		}

		$sql .= ' ORDER BY r.bibliographicCitation';

		$stmt = $this->conn->prepare($sql);

		if(!$stmt){
			$this->errorMessage = $this->conn->error;
			return $retArr;
		}

		if($params){
			$stmt->bind_param($types, ...$params);
		}

		$stmt->execute();

		$result = $stmt->get_result();

		while($r = $result->fetch_assoc()){
			$retArr[$r['refid']] = $r;
		}

		$stmt->close();

		return $retArr;
	}

	public function createReference($pArr){
		global $SYMB_UID;
		$status = false;

		$sql = 'INSERT INTO referenceobject (
			bibliographicCitation,
			identifier,
			title,
			creator,
			date,
			source,
			description,
			subject,
			language,
			rights,
			`type`,
			taxonRemarks,
			datasetID,
			url,
			modifiedByUid,
			modifiedtimestamp
		) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())';

		try{
			if($stmt = $this->conn->prepare($sql)){

				$stmt->bind_param(
					"ssssssssssssssi",
					$pArr['bibliographicCitation'],
					$pArr['identifier'],
					$pArr['title'],
					$pArr['creator'],
					$pArr['date'],
					$pArr['source'],
					$pArr['description'],
					$pArr['subject'],
					$pArr['language'],
					$pArr['rights'],
					$pArr['type'],
					$pArr['taxonRemarks'],
					$pArr['datasetID'],
					$pArr['url'],
					$SYMB_UID
				);

				if($stmt->execute()){
					$this->refid = $stmt->insert_id;
					$status = true;
				}
				else{
					$this->errorMessage = $stmt->error;
				}

				$stmt->close();
			}
			else{
				$this->errorMessage = $this->conn->error;
			}
		}
		catch(Exception $e){
			$this->errorMessage = $e->getMessage();
			return false;
		}

		return $status;
	}

	public function getRefArr($refid){
		$retArr = array();

		$sql = "SELECT o.refid, o.identifier, o.bibliographicCitation, o.title, o.creator,
				o.date, o.source, o.description, o.subject, o.language, o.rights, o.taxonRemarks,
				o.type, o.datasetID, o.url
				FROM referenceobject AS o
				WHERE o.refid = ?";

		$stmt = $this->conn->prepare($sql);

		if(!$stmt){
			return $retArr;
		}

		$stmt->bind_param("i", $refid);
		$stmt->execute();

		$result = $stmt->get_result();

		if($result && $row = $result->fetch_assoc()){
			$retArr = [
				'refid' => $row['refid'],
				'identifier' => $row['identifier'],
				'bibliographicCitation' => $row['bibliographicCitation'],
				'title' => $row['title'],
				'creator' => $row['creator'],
				'date' => $row['date'],
				'source' => $row['source'],
				'description' => $row['description'],
				'subject' => $row['subject'],
				'language' => $row['language'],
				'rights' => $row['rights'],
				'taxonRemarks' => $row['taxonRemarks'],
				'type' => $row['type'],
				'datasetID' => $row['datasetID'],
				'url' => $row['url']

			];
		}

		$stmt->close();

		return $retArr;
	}

	public function getRefChecklistArr($refid){
		$retArr = array();

		$sql = 'SELECT a.clid, a.Name
			FROM referencechecklistlink l INNER JOIN fmchecklists a ON l.clid = a.clid
			WHERE l.refid = ?
			ORDER BY a.Name';

		if($stmt = $this->conn->prepare($sql)){
			$stmt->bind_param('i', $refid);

			if($stmt->execute()){
				$rs = $stmt->get_result();

				while($r = $rs->fetch_object()){
					$retArr[$r->clid] = $r->Name;
				}

				$rs->close();
			}

			$stmt->close();
		}

		return $retArr;
	}

	public function getPublicRefChecklistArr($refid){
		$retArr = array();

		$sql = 'SELECT a.clid, a.Name
			FROM referencechecklistlink l INNER JOIN fmchecklists a ON l.clid = a.clid
			WHERE a.access = ? AND l.refid = ?
			ORDER BY a.Name';

		if($stmt = $this->conn->prepare($sql)){
			$access = 'public';

			$stmt->bind_param('si', $access, $refid);

			if($stmt->execute()){
				$rs = $stmt->get_result();

				while($r = $rs->fetch_object()){
					$retArr[$r->clid] = $r->Name;
				}

				$rs->close();
			}

			$stmt->close();
		}

		return $retArr;
	}

	public function getRefDatasetArr($refid){
		$retArr = array();

		$sql = 'SELECT l.datasetid, a.name
			FROM referencedatasetlink l INNER JOIN omoccurdatasets a ON l.datasetid = a.datasetID
			WHERE l.refid = ?
			ORDER BY a.name';

		if($stmt = $this->conn->prepare($sql)){
			$stmt->bind_param('i', $refid);

			if($stmt->execute()){
				$rs = $stmt->get_result();

				while($r = $rs->fetch_object()){
					$retArr[$r->datasetid] = $r->name;
				}

				$rs->close();
			}

			$stmt->close();
		}

		return $retArr;
	}

	public function getPublicRefDatasetArr($refid){
		$retArr = array();

		$sql = 'SELECT l.datasetid, a.name
			FROM referencedatasetlink l INNER JOIN omoccurdatasets a ON l.datasetid = a.datasetID
			WHERE a.isPublic = ? AND l.refid = ?
			ORDER BY a.name';

		if($stmt = $this->conn->prepare($sql)){
			$isPublic = 1;

			$stmt->bind_param('ii', $isPublic, $refid);

			if($stmt->execute()){
				$rs = $stmt->get_result();

				while($r = $rs->fetch_object()){
					$retArr[$r->datasetid] = $r->name;
				}

				$rs->close();
			}

			$stmt->close();
		}
		return $retArr;
	}

	public function getRefCollArr($refid){
		$retArr = array();
		$sql = 'SELECT a.collid, a.collectionName
			FROM referencecollectionlink l INNER JOIN omcollections a ON l.collid = a.collid
			WHERE l.refid = ?
			ORDER BY a.collectionName';

		$stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            $this->errorMessage = "Database error: " . $this->conn->error;
            return $retArr;
        }
        $stmt->bind_param("i", $refid);
        $stmt->execute();
        $result = $stmt->get_result();

		while($r = $result->fetch_object()){
			$retArr[$r->collid] = $r->collectionName;
		}

        $stmt->close();

        return $retArr;
	}

	public function getRefOccArr($refid){
		$retArr = array();
		$sql = 'SELECT c.collectionCode, a.catalogNumber, a.sciname, a.recordedBy, a.eventDate, l.occid
			FROM referenceoccurlink l INNER JOIN omoccurrences a ON l.occid = a.occid
			INNER JOIN omcollections c ON a.collid = c.collid
			WHERE l.refid = ?';

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            $this->errorMessage = "Database error: " . $this->conn->error;
            return $retArr;
        }

        $stmt->bind_param("i", $refid);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $retArr[] = $row;
        }

        $stmt->close();

        return $retArr;
	}

	public function getRefTaxaArr($refid){
		$retArr = array();
		$sql = 'SELECT a.tid, a.SciName
			FROM referencetaxalink l INNER JOIN taxa a ON l.tid = a.TID
			WHERE l.refid = ?
			ORDER BY a.SciName';
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            $this->errorMessage = "Database error: " . $this->conn->error;
            return $retArr;
        }

        $stmt->bind_param("i", $refid);
        $stmt->execute();
        $result = $stmt->get_result();

		while($row = $result->fetch_assoc()) {
			$retArr[$row['tid']] = $row['SciName'];
		}

        $stmt->close();

        return $retArr;
	}

	public function addRefLink($refid, $targetid, $type){
		$status = false;
		$sql = '';

		switch($type){
			case 'checklist':
				$sql = 'INSERT IGNORE INTO referencechecklistlink(refid,clid) VALUES (?,?)';
				break;

			case 'collection':
				$sql = 'INSERT IGNORE INTO referencecollectionlink(refid,collid) VALUES (?,?)';
				break;

			case 'dataset':
				$sql = 'INSERT IGNORE INTO referencedatasetlink(refid,datasetid) VALUES (?,?)';
				break;

			case 'taxon':
				$sql = 'INSERT IGNORE INTO referencetaxalink(refid,tid) VALUES (?,?)';
				break;

			default:
				return 'ERROR: Invalid link type';
		}

		if($stmt = $this->conn->prepare($sql)){
			$stmt->bind_param('ii', $refid, $targetid);

			if($stmt->execute()){
				$status = true;
			} else {
				$this->errorMessage = $stmt->error;
			}
			$stmt->close();
		}

		return $status;
	}

	public function deleteReference($refid){
		$statusStr = '';
		$sql = 'DELETE FROM referenceauthorlink '.
				'WHERE (refid = '.$refid.')';
		//echo $sql;
		if($this->conn->query($sql)){
			$sql = 'DELETE FROM referenceobject '.
					'WHERE (refid = '.$refid.')';
			//echo $sql;
			if($this->conn->query($sql)){
				$statusStr = 'Reference deleted.';
			}
		}
		else{
			$statusStr = 'ERROR: Deletion of reference failed: '.$this->conn->error.'<br/>';
			$statusStr .= 'SQL: '.$sql;
		}
		return $statusStr;
	}

	public function deleteRefLink($refid, $targetid, $type){
		$status = false;
		$sql = '';
		switch($type){
			case 'checklist':
				$sql = 'DELETE FROM referencechecklistlink WHERE refid=? AND clid=?';
				break;

			case 'collection':
				$sql = 'DELETE FROM referencecollectionlink WHERE refid=? AND collid=?';
				break;

			case 'dataset':
				$sql = 'DELETE FROM referencedatasetlink WHERE refid=? AND datasetid=?';
				break;

			case 'taxon':
				$sql = 'DELETE FROM referencetaxalink WHERE refid=? AND tid=?';
				break;

			case 'occurrence':
				$sql = 'DELETE FROM referenceoccurlink WHERE refid=? AND occid=?';
				break;

			default:
				return 'ERROR: Invalid link type';
		}

		if($stmt = $this->conn->prepare($sql)){
			$stmt->bind_param('ii', $refid, $targetid);

			if($stmt->execute()){
				$status = true;
			} else {
				$this->errorMessage = $stmt->error;
			}
			$stmt->close();
		}

		return $status;
	}

	public function deleteAllOccurrences($refid){
		$status = false;
		if($refid){
			$sql = 'DELETE FROM referenceoccurlink WHERE refid = ?';
			if($stmt = $this->conn->prepare($sql)){
				$stmt->bind_param('i', $refid);
				$stmt->execute();
				if($stmt->affected_rows){
					$status = $stmt->affected_rows;
				}
				elseif($stmt->error){
					$this->errorMessage = $stmt->error;
				}
				$stmt->close();
			}
		}
		return $status;
	}

	public function editReference($pArr){
		global $SYMB_UID;
		$status = false;

		$refid = isset($pArr['refid']) ? (int)$pArr['refid'] : 0;

		if(!$refid){
			return 'ERROR: Invalid reference ID';
		}

		$bibliographicCitation = $pArr['bibliographicCitation'] ?? '';
		$identifier = $pArr['identifier'] ?? '';
		$title = $pArr['title'] ?? '';
		$creator = $pArr['creator'] ?? '';
		$date = $pArr['date'] ?? '';
		$source = $pArr['source'] ?? '';
		$description = $pArr['description'] ?? '';
		$subject = $pArr['subject'] ?? '';
		$language = $pArr['language'] ?? '';
		$rights = $pArr['rights'] ?? '';
		$type = $pArr['type'] ?? '';
		$taxonRemarks = $pArr['taxonRemarks'] ?? '';
		$datasetID = $pArr['datasetID'] ?? '';
		$url = $pArr['url'] ?? '';

		$sql = 'UPDATE referenceobject SET
			bibliographicCitation = ?,
			identifier = ?,
			title = ?,
			creator = ?,
			date = ?,
			source = ?,
			description = ?,
			subject = ?,
			language = ?,
			rights = ?,
			`type` = ?,
			taxonRemarks = ?,
			datasetID = ?,
			url = ?,
			modifiedByUid = ?,
			modifiedtimestamp = NOW()
			WHERE refid = ?';

		try{
			if($stmt = $this->conn->prepare($sql)){

				$stmt->bind_param(
					"ssssssssssssssii",
					$bibliographicCitation,
					$identifier,
					$title,
					$creator,
					$date,
					$source,
					$description,
					$subject,
					$language,
					$rights,
					$type,
					$taxonRemarks,
					$datasetID,
					$url,
					$SYMB_UID,
					$refid
				);

				if($stmt->execute()){
					$status = true;
				}
				else{
					$this->errorMessage = $stmt->error;
				}

				$stmt->close();
			}
			else{
				$this->errorMessage = $this->conn->error;
			}
		}
		catch(Exception $e){
			$this->errorMessage = $e->getMessage();
			return false;
		}

		return $status;
	}

	public function getReferenceMetadata($refid) {
		$retArr = array();

		if($refid) {

			$sql = 'SELECT
						refid,
						bibliographicCitation,
						creator,
						date,
						title,
						source,
						rights,
						subject,
						description,
						datasetID,
						taxonRemarks,
						url
					FROM referenceobject
					WHERE refid = ?';

			if($stmt = $this->conn->prepare($sql)) {

				$stmt->bind_param('i', $refid);

				if($stmt->execute()) {

					$result = $stmt->get_result();

					while($r = $result->fetch_object()) {

						$retArr['bibliographicCitation'] = $r->bibliographicCitation;
						$retArr['creator'] = $r->creator;
						$retArr['date'] = $r->date;
						$retArr['title'] = $r->title;
						$retArr['source'] = $r->source;
						$retArr['rights'] = $r->rights;
						$retArr['subject'] = $r->subject;
						$retArr['description'] = $r->description;
						$retArr['datasetID'] = $r->datasetID;
						$retArr['taxonRemarks'] = $r->taxonRemarks;
						$retArr['url'] = $r->url;
					}

					$result->free();
				}

				$stmt->close();
			}
		}

		return $retArr;
	}

	public function batchAddLink($postArr){
		$cnt = 0;
		if($postArr['catalogNumbers']){
			$catNumStr = str_replace(array("\n", "\r\n", ";"), ",", $postArr['catalogNumbers']);
			$catArr = array_unique(explode(',',$catNumStr));
			foreach($catArr as $catStr){
				$catStr = trim($catStr);

				if(!$catStr) continue;

				$occArr = $this->getOccid($catStr, $postArr['targetidentifier']);

				if($occArr && count($occArr)){
					if(count($occArr) > 1){
						$this->warningArr['multiple'][] = $catStr;
					}

					foreach($occArr as $occid){
						if($this->addOccurrence($postArr['refid'], $occid)){
							$cnt++;
						}
						else{
							if(strpos($this->errorMessage,'Duplicate entry') === 0){
								$this->warningArr['dupe'][] = $catStr;
							}
							else{
								$this->warningArr['error'][] = $this->errorMessage;
							}
						}
					}
				}
				else{
					$this->warningArr['missing'][] = $catStr;
				}
			}
		}
		return [
			'success' => $cnt,
			'missing' => $this->warningArr['missing'] ?? [],
			'duplicate' => $this->warningArr['dupe'] ?? [],
			'multiple' => $this->warningArr['multiple'] ?? [],
			'errors' => $this->warningArr['error'] ?? []
		];
	}

	public function linkOccurFromResource($refid, $targetID, $type){
		$status = false;

		switch($type){
			case 'checklist':
				$sql = 'INSERT IGNORE INTO referenceoccurlink (refid, occid)
					SELECT ?, v.occid
					FROM fmvouchers v INNER JOIN fmchklsttaxalink l ON v.clTaxaID = l.clTaxaID
					WHERE l.clid = ?';
				break;

			case 'dataset':
				$sql = 'INSERT IGNORE INTO referenceoccurlink (refid, occid)
					SELECT ?, occid
					FROM omoccurdatasetlink
					WHERE datasetid = ?';
				break;

			default:
				return 'INVALID_LINK_TYPE';
		}

		if($stmt = $this->conn->prepare($sql)){
			$stmt->bind_param('ii', $refid, $targetID);

			if($stmt->execute()){
				$status = $stmt->affected_rows;
			} else {
				$this->errorMessage = $stmt->error;
			}

			$stmt->close();
		}

		return $status;
	}

	private function getOccid($catNum, $method){
		$occArr = array();

		if(!$method || !in_array($method, array('allid','catnum','other'))){
			$method = 'allid';
		}

		if($method == 'allid' || $method == 'catnum'){
			//Query omoccurrences table
			$sql = 'SELECT occid FROM omoccurrences WHERE catalogNumber = ? ';
			$params = array($catNum);
			$types = 's';
			if($method == 'allid'){
				$sql .= 'OR occurrenceID = ? OR recordID = ?';
				$params[] = $catNum;
				$params[] = $catNum;
				$types .= 'ss';
			}
			if($stmt = $this->conn->prepare($sql)){
				$stmt->bind_param($types, ...$params);
				$stmt->execute();
				$result = $stmt->get_result();
				while($r = $result->fetch_object()){
					$occArr[] = $r->occid;
				}
				$stmt->close();
			}
		}

		if($method == 'allid' || $method == 'other'){
			//Query omoccuridentifiers table
			$sql = 'SELECT occid FROM omoccuridentifiers WHERE identifierValue = ? ';
			$params = array($catNum);
			$types = 's';
			if($stmt = $this->conn->prepare($sql)){
				$stmt->bind_param($types, ...$params);
				$stmt->execute();
				$result = $stmt->get_result();
				while($r = $result->fetch_object()){
					$occArr[] = $r->occid;
				}
				$stmt->close();
			}
		}

		return $occArr;
	}

	private function addOccurrence($refid,$occid){
		$status = false;
		$sql = 'INSERT INTO referenceoccurlink(refid,occid) VALUES (?,?) ';
		if($stmt = $this->conn->prepare($sql)){
			$stmt->bind_param('ii', $refid, $occid);
			try{
				if($stmt->execute()){
					$status = true;
				}
			} catch (mysqli_sql_exception $e){
				$this->errorMessage = $stmt->error;
			} catch (Exception $e){
				$this->errorMessage = 'unknown error';
			}
			$stmt->close();
		}
		return $status;
	}

	public function linkCollFromOccur($refid){
		$status = false;
		$sql = 'INSERT IGNORE INTO referencecollectionlink (refid, collid)
			SELECT DISTINCT ?, o.collid
			FROM referenceoccurlink r
			JOIN omoccurrences o ON r.occid = o.occid
			WHERE r.refid = ?';

		if($stmt = $this->conn->prepare($sql)){
			$stmt->bind_param('ii', $refid, $refid);

			if($stmt->execute()){
				$status = $stmt->affected_rows;
			} else {
				$this->errorMessage = $stmt->error;
			}

			$stmt->close();
		} else {
			$statusStr = $this->conn->error;
		}

		return $status;
	}

	public function getOccurrences($refid) {
		$retArr = array();
		if ($refid) {
			$sql = 'SELECT o.occid, o.catalognumber, o.occurrenceid ,o.othercatalognumbers,
				o.sciname, o.family, o.recordedby, o.recordnumber, o.eventdate,
				o.country, o.stateprovince, o.county, o.locality, o.decimallatitude, o.decimallongitude
				FROM omoccurrences o INNER JOIN referenceoccurlink rl ON o.occid = rl.occid
				WHERE rl.refid = ? ';
			$sql .= OccurrenceUtil::appendFullProtectionSQL();
			$params[] = $refid;
			try {
				$result = QueryUtil::executeQuery($this->conn, $sql, $params);
			} catch (\Throwable  $e) {
				error_log('ERROR fetching count for dataset: ' . $refid);
			}
			while ($r = $result->fetch_object()) {
				if ($r->catalognumber) $retArr[$r->occid]['catnum'] = $r->catalognumber;
				elseif ($r->occurrenceid) $retArr[$r->occid]['catnum'] = $r->occurrenceid;
				elseif ($r->othercatalognumbers) $retArr[$r->occid]['catnum'] = $r->othercatalognumbers;
				else $retArr[$r->occid]['catnum'] = '';
				$sciname = $r->sciname;
				if ($r->family) $sciname .= ' (' . $r->family . ')';
				$retArr[$r->occid]['sciname'] = $sciname;
				$collStr = $r->recordedby . ' ' . $r->recordnumber;
				if ($r->eventdate) $collStr .= ' [' . $r->eventdate . ']';
				$retArr[$r->occid]['coll'] = $collStr;
				$retArr[$r->occid]['loc'] = trim($r->country . ', ' . $r->stateprovince . ', ' . $r->county . ', ' . $r->locality, ', ');
			}
			$result->free();
		}
		return $retArr;
	}

	//Get and set functions
	public function getrefid(){
		return $this->refid;
	}

	public function getErrorMessage(){
		return $this->errorMessage;
	}

	public function getWarningArr(){
		return $this->warningArr;
	}
}
?>