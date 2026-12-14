<?php
include_once($SERVER_ROOT . '/classes/RpcBase.php');

class RpcReference extends RpcBase{

	function __construct(){
		parent::__construct();
	}

	function __destruct(){
		parent::__destruct();
	}

	public function getReferenceSuggest($term, $type){
		$dataArr = array();
		switch($type){
			case 'checklist':
				$table = 'fmchecklists';
				$idCol = 'clid';
				$nameCol = 'name';
				break;

			case 'dataset':
				$table = 'omoccurdatasets';
				$idCol = 'datasetID';
				$nameCol = 'name';
				break;

			case 'collection':
				$table = 'omcollections';
				$idCol = 'collID';
				$nameCol = 'collectionName';
				break;

			default:
				echo json_encode([]);
				exit;
		}

		$sql = 'SELECT ' .$idCol . ', ' . $nameCol . ' FROM ' . $table . ' WHERE ' . $nameCol . ' LIKE ? ORDER BY ' . $nameCol . ' LIMIT 20';
		if($stmt = $this->conn->prepare($sql)){
			$queryTermv = "%{$term}%";
			$stmt->bind_param('s', $queryTermv);
			$stmt->execute();
			$res = $stmt->get_result();
			while($row = $res->fetch_assoc()){
				$dataArr[] = [
					'label' => $row[$nameCol],
					'value' => $row[$idCol]
				];
			}
			$stmt->close();
		}
		return $dataArr;
	}

	public function getReferenceObjectSuggest($term){
		$dataArr = [];
		$sql = 'SELECT refID, bibliographicCitation
	        FROM referenceObject
	        WHERE bibliographicCitation LIKE ?
	        ORDER BY bibliographicCitation
	        LIMIT 20';
		if($stmt = $this->conn->prepare($sql)){
			$queryTermv = "%{$term}%";
			$stmt->bind_param('s', $queryTermv);
			$stmt->execute();
			$res = $stmt->get_result();
			while ($row = $res->fetch_assoc()) {
				$dataArr[] = [
					'label' => $row['bibliographicCitation'],
					'value' => $row['bibliographicCitation'],
					'refid' => $row['refID']
				];
			}
			$stmt->close();
		}
		return $dataArr;
	}
}
?>