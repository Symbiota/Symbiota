<?php
include_once('../config/symbini.php');
include_once($SERVER_ROOT . '/classes/ReferenceManager.php');
include_once($SERVER_ROOT . '/classes/utilities/Language.php');
include_once($SERVER_ROOT . '/classes/utilities/Sanitize.php');

Language::load('references/index');
header('Content-Type: text/html; charset=' . $CHARSET);

$refid = array_key_exists('refid', $_REQUEST) ? Sanitize::int($_REQUEST['refid']) : 0;
$formSubmit = array_key_exists('formsubmit', $_POST) ? $_POST['formsubmit'] : '';

if(!$SYMB_UID) header('Location: ../profile/index.php?refurl=../references/refdetails.php?refid=' . $refid);

$refManager = new ReferenceManager();

$isEditor = false;
if($IS_ADMIN) $isEditor = true;

$statusStr = '';
if($isEditor && $formSubmit){

	switch($formSubmit){
		case 'createReference':
			if($refManager->createReference($_POST)){
				$refid = $refManager->getRefId();
				header('Location: publicref.php?refid=' . $refid);
			}
			else{
				$statusStr = '<div style="color:red">' . $LANG['EDIT_ERROR'] . ': ' . $refManager->getErrorMessage() . '</div>';
				error_log($refManager->getErrorMessage());
			}
			break;
		case 'editReference':
			if($refManager->editReference($_POST)){
				header('Location: publicref.php?status=EDIT_SUCCESS&refid=' . $refid);
			}
			else{
				$statusStr = '<div style="color:red">' . $LANG['EDIT_ERROR'] . ': ' . $refManager->getErrorMessage() . '</div>';
				error_log($refManager->getErrorMessage());
			}
			break;
		case 'batchAddOccurrences':
			$result = $refManager->batchAddLink($_POST);
			if($result['success']){
				$statusStr .= '<div style="color:green;">' . $result['success'] . ' ' . $LANG['BATCH_SUCCESS'] . '</div>';
			}
			if(!empty($result['missing'])){
				$statusStr .= '<div style="color:red;">' . $LANG['BATCH_MISSING'] . ': ' . Sanitize::outString(implode(', ', $result['missing'])) . '</div>';
			}
			if(!empty($result['duplicate'])){
				$statusStr .= '<div style="color:orange;">' . $LANG['BATCH_DUPLICATE'] . ': ' . Sanitize::outString(implode(', ', $result['duplicate'])) . '</div>';
			}
			if(!empty($result['multiple'])){
				$statusStr .= '<div style="color:orange;">' . $LANG['BATCH_MULTIPLE'] . ': ' . Sanitize::outString(implode(', ', $result['multiple'])) . '</div>';
			}
			if(!empty($result['errors'])){
				$statusStr .= '<div style="color:red;">' . $LANG['BATCH_ERROR'] . ': ' . Sanitize::outString(implode(', ', $result['errors'])) . '</div>';
			}
		case 'batchLinkOccurFromResource':
			$clid = Sanitize::int($_POST['clid']) ?? 0;
			$datasetID = Sanitize::int($_POST['datasetID']) ?? 0;
			if($refid){
				if($clid){
					$status = $refManager->linkOccurFromResource($refid, $clid, 'checklist');
					if(is_numeric($status)){
						$statusStr = '<div style="color:green">' . $status . ' ' . $LANG['EDIT_LINK_SUCCESS'] . '</div>';
					}
					else{
						'<div style="color:red">' . $statusStr = $LANG['EDIT_ERROR'] . '</div>';
						error_log($refManager->getErrorMessage());
					}
				}
				if($datasetID){
					$status = $refManager->linkOccurFromResource($refid, $datasetID, 'dataset');
					if(is_numeric($status)){
						$statusStr .= '<div style="color:green">' . $status . ' ' . $LANG['EDIT_LINK_SUCCESS'] . '</div>';
					}
					else{
						$statusStr = '<div style="color:red;">' . $LANG['EDIT_ERROR'] . '</div>';
						error_log($refManager->getErrorMessage());
					}
				}
			} else {
				error_log("MISSING targetid or type");
			}
			break;
		case 'addRefLink':
			$targetid = Sanitize::int($_POST['targetid'] ?? 0);
			$type = $_POST['type'] ?? '';
			//error_log("ADDREFLINK HIT: targetid=$targetid type=$type");
			if($targetid && $type && $refid){
				if(!$refManager->addRefLink($refid, $targetid, $type)){
					$statusStr = '<div style="color:green">' . Sanitize::outString($refManager->getErrorMessage()) . '</div>';
				}
			} else {
				error_log("MISSING targetid or type");
			}
			break;
		case 'deleteRefLink':
			$targetid = Sanitize::int($_POST['targetid'] ?? 0);
			$type = $_POST['type'] ?? '';

			if($refManager->deleteRefLink($refid, $targetid, $type)){
				$statusStr = '<div style="color:green">' . $LANG['EDIT_LINK_DELETE_SUCCESS'] . '</div>';
			}
			else{
				$statusStr = '<div style="color:red">' . $LANG['EDIT_ERROR'] . '</div>';
				error_log($refManager->getErrorMessage());
			}
			//error_log("DELETE REF LINK: targetid=$targetid type=$type");
			break;
		case 'deleteOccurrences':
			if(!empty($_POST['scbox']) && is_array($_POST['scbox'])){
				foreach($_POST['scbox'] as $occid){
					$occid = Sanitize::int($occid);
					if($occid){
						if($refManager->deleteRefLink($refid, $occid, 'occurrence')){
							$statusStr = '<div style="color:green">' . $LANG['EDIT_LINK_DELETE_SUCCESS'] . '</div>';
						}
						else{
							$statusStr = '<div style="color:red">' . $LANG['EDIT_ERROR'] . '</div>';
							error_log($refManager->getErrorMessage());
						}
					}
				}
				//error_log("STATUS: " . $statusStr);
			}
			break;
		case 'deleteAllOccurrences':
			if($refid){

				$status = $refManager->deleteAllOccurrences($refid);
				if(is_numeric($status)){
					$statusStr = '<div style="color:green">' . $status . ' ' . $LANG['EDIT_ALL_OCCUR_DELETED'] . '</div>';
				}
				else{
					$statusStr = '<div style="color:red">' . $LANG['EDIT_ERROR'] . '</div>';
					error_log($refManager->getErrorMessage());
				}
			}
			break;
		case 'batchLinkOccurFromColl':
			$status = $refManager->linkCollFromOccur($refid);
			if($status){
				$statusStr = '<div style="color:green">' . $status . ' ' . $LANG['EDIT_LINK_SUCCESS'] . '</div>';
			}
			else{
				$statusStr = '<div style="color:red">' . $LANG['EDIT_ERROR'] . '</div>';
				error_log($refManager->getErrorMessage());
			}
			//error_log("ADD REF LINK FROM COLL: " . $statusStr);
			break;
	}
}

?>
<!DOCTYPE HTML>
<html lang="<?= $LANG_TAG ?>">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=<?= $CHARSET;?>">
	<title><?= $DEFAULT_TITLE . ': ' . $LANG['REF'] . ' #' . $refid ?></title>
	<link href="<?= $CSS_BASE_PATH ?>/jquery-ui.css" type="text/css" rel="stylesheet">
	<?php
	include_once($SERVER_ROOT.'/includes/head.php');
	?>
	<link href="<?= $CLIENT_ROOT ?>/js/datatables/datatables.css" rel="stylesheet" >
	<script src="<?= $CLIENT_ROOT ?>/js/jquery-3.7.1.min.js" type="text/javascript"></script>
	<script src="<?= $CLIENT_ROOT ?>/js/jquery-ui.min.js" type="text/javascript"></script>
	<script src="<?= $CLIENT_ROOT ?>/js/datatables/datatables.js" type="text/javascript"></script>
	<script src="<?= $CLIENT_ROOT ?>/js/symb/references.index.js?v=1a" type="text/javascript"></script>
	<script type="text/javascript">

		//Need to rework once pushed into Development to incoorperate new homonym friendly lookup tools
		$(document).ready(function() {

			$("#taxa").autocomplete({
				source: function(request, response) {
					$.ajax({
						url: "../rpc/taxasuggest.php",
						dataType: "json",
						data: { term: request.term },
						success: function(data) {
							response(data);
						}
					});
				},
				minLength: 3,
				select: function(event, ui) {
					$("#taxa_targetid").val(ui.item.id);
					$("#taxa").val(ui.item.value);
					return false;
				},
				change: function(event, ui) {
					if (!ui.item) {
						$("#taxa_targetid").val("");
					}
				}
			});

		});

		function validateAddRefLink(f){
			if(f.searchterm.value != "" && f.targetid.value == ""){
				alert("<?= $LANG['SELECT_ITEM_FROM_LIST'] ?>");
				return false;
			}
			return true;
		}

		function validateBatchLinkForm(f){
			if(f.clid.value == "" && f.datasetID.value == ""){
				alert("<?= $LANG['SELECT_ITEM_FROM_LIST'] ?>");
				return false;
			}
			return true;
		}

	</script>
	<style type="text/css">
		#tabs a{
			outline-color: transparent;
			font-size: 0.9rem;
			font-weight: normal;
		}

		fieldset { padding: 20px; }
		fieldset legend { font-weight: bold; }
		label{ font-weight: bold; display: block; }
		input select textarea{ margin: 0px }

		.img-icon{ width: 1.1em }
		.btn-icon{ background-color: #F3F4F6 }
		.btn-icon:hovor{ background-color: #E7E5E4 }

		.fieldGroupDiv {
			clear:both;
			padding: 5px 0px;
		}

		.fieldGroupDiv input {
			width: 500px;
		}

		.fieldGroupDiv textarea {
			width: 100%;
			box-sizing: border-box;
		}

		#occurrenceSampleTable {
			font-size: 12px;
			width: 100%;
			table-layout: auto;
			border: 1.5px solid #c0c0c0a6;
		}

	</style>
</head>
<body>
	<?php
	include($SERVER_ROOT.'/includes/header.php');
	?>
	<div class='navpath'>
		<a href='../index.php'>Home</a> &gt;&gt;
		<a href='index.php'><b><?= $LANG['REF_LIST'] ?></b></a> &gt;&gt;
		<?php
		if($refid){
			?>
			<a href='publicref.php?refid=<?= $refid ?>'><b><?= $LANG['PUBLIC_DISPLAY'] ?></b></a> &gt;&gt;
			<b><?= $LANG['REF'] . ' #' . $refid ?></b>
			<?php
		}
		else{
			echo '<b>' . $LANG['CREATE_NEW_REF'] . '</b>';
		}
		?>
	</div>
	<div role="main" id="innertext">
		<?php
		$refArr = [];
		if($refid) $refArr = Sanitize::out($refManager->getRefArr($refid));
		$refTitle = $LANG['REF'] . ' #' . $refid . ': ' . $refArr['title'];
		?>
		<h1 class="page-heading screen-reader-only"><?= $refTitle ?></h1>
		<h2><?= $refTitle ?></h2>
		<?php
		if($isEditor){
			if($statusStr){
				echo '<div style="margin:20px">' . $statusStr . '</div>';
			}
			?>
			<div id="tabs" style="margin:0px;">
				<ul>
					<li><a href="#refdetail-div"><?= $LANG['REF_DETAILS'] ?></a></li>
					<?php
					if($refid) {
						?>
						<li><a href="#refocc-div"><?= $LANG['LINKED_OCC'] ?></a></li>
						<li><a href="#reftaxa-div"><?= $LANG['LINKED_TAXA'] ?></a></li>
						<li><a href="#reflinks-div"><?= $LANG['OTHER_LINKS'] ?></a></li>
						<li><a href="#refadmin-div"><?= $LANG['ADMIN'] ?></a></li>
						<?php
					}
					?>
				</ul>
				<div id="refdetail-div" style="overflow:auto; max-width: 1000px;">
					<form name="referenceeditform" id="referenceeditform" action="refdetails.php" method="post">
						<?php
						if(!$refid){
							?>
							<div>
								<label style="display:inline"><?= $LANG['IMPORT_DOI'] ?></label>:
								<input type="text" id="doiInput" placeholder="<?= $LANG['DOI_PLACEHOLDER'] ?>" style="width: 250px">
								<button type="button" onclick="fetchDOI()" style="display: inline;"><?= $LANG['FETCH'] ?></button>
								<div>
									<a href="https://rs.gbif.org/extension/gbif/1.0/references.xml" target="_blank">Literature References Extension Fields</a>
								</div>
							</div>
							<hr>
							<?php
						}
						?>
						<div class="fieldGroupDiv">
							<label><?= $LANG['BIB_CIT_REQ'] ?></label>
							<textarea name="bibliographicCitation" id="bibliographicCitation" required><?= $refArr['bibliographicCitation'] ?? '' ?></textarea>
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['IDENTIFIER'] ?></label>
							<input type="text" name="identifier" value="<?= $refArr['identifier'] ?? '' ?>">
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['URL'] ?></label>
							<input type="text" name="url" value="<?= $refArr['url'] ?? '' ?>">
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['TITLE'] ?></label>
							<textarea name="title" id="title"><?= $refArr['title'] ?? '' ?></textarea>
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['CREATOR'] ?></label>
							<textarea name="creator" id="creator"><?= $refArr['creator'] ?? '' ?></textarea>
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['DATE'] ?></label>
							<input type="text" name="date" value="<?= $refArr['date'] ?? '' ?>">
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['SOURCE'] ?></label>
							<input type="text" name="source" value="<?= $refArr['source'] ?? '' ?>">
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['DESCRIPTION'] ?></label>
							<textarea name="description"><?= $refArr['description'] ?? '' ?></textarea>
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['SUBJECT'] ?></label>
							<input type="text" name="subject" value="<?= $refArr['subject'] ?? '' ?>">
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['LANGUAGE'] ?></label>
							<select name="language">
								<?php $l = $refArr['language'] ?? '' ?>
								<option value="">---------------------</option>
								<option value="en" <?= $l=='en'?'selected':'' ?>>English</option>
								<option value="es" <?= $l=='es'?'selected':'' ?>>Spanish</option>
								<option value="fr" <?= $l=='fr'?'selected':'' ?>>French</option>
								<option value="de" <?= $l=='de'?'selected':'' ?>>German</option>
								<option value="ja" <?= $l=='ja'?'selected':'' ?>>Japanese</option>
								<option value="zh" <?= $l=='zh'?'selected':'' ?>>Chinese</option>
								<option value="ru" <?= $l=='ru'?'selected':'' ?>>Russian</option>
								<option value="pt" <?= $l=='pt'?'selected':'' ?>>Portuguese</option>
								<option value="ar" <?= $l=='ar'?'selected':'' ?>>Arabic</option>
							</select>
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['RIGHTS'] ?></label>
							<input type="text" name="rights" value="<?= $refArr['rights'] ?? '' ?>">
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['REF_TYPE'] ?></label>
							<select name="type" style="width:300px;">
								<?php $t = $refArr['type'] ?? '' ?>
								<option value="">-----------------------</option>
								<option value="journal-article" <?= $t=='journal-article'?'selected':'' ?>><?= $LANG['REF_TYPE_JOURNAL'] ?></option>
								<option value="book" <?= $t=='book'?'selected':'' ?>><?= $LANG['REF_TYPE_BOOK'] ?></option>
								<option value="book-chapter" <?= $t=='book-chapter'?'selected':'' ?>><?= $LANG['REF_TYPE_CHAPTER'] ?></option>
								<option value="proceedings-article" <?= $t=='proceedings-article'?'selected':'' ?>><?= $LANG['REF_TYPE_PROCEEDINGS'] ?></option>
								<option value="posted-content" <?= $t=='posted-content'?'selected':'' ?>><?= $LANG['REF_TYPE_POSTED'] ?></option>
								<option value="report" <?= $t=='report'?'selected':'' ?>><?= $LANG['REF_TYPE_REPORT'] ?></option>
								<option value="dataset" <?= $t=='dataset'?'selected':'' ?>><?= $LANG['REF_TYPE_DATASET'] ?></option>
								<option value="peer-review" <?= $t=='peer-review'?'selected':'' ?>><?= $LANG['REF_TYPE_PEER_REVIEW'] ?></option>
								<option value="grant" <?= $t=='grant'?'selected':'' ?>><?= $LANG['REF_TYPE_GRANT'] ?></option>
							</select>
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['TAXON_REMARKS'] ?></label>
							<textarea name="taxonRemarks"><?= $refArr['taxonRemarks'] ?? '' ?></textarea>
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['DATASET_ID'] ?></label>
							<input type="text" name="datasetID" value="<?= $refArr['datasetID'] ?? '' ?>">
						</div>
						<div style="margin-top:30px;">
							<input type="hidden" name="refid" value="<?= $refid ?>" />
							<button name="formsubmit" type="submit" value="<?= $refid ? 'editReference' : 'createReference' ?>">
								<?= $refid ? $LANG['SAVE_EDITS'] : $LANG['CREATE_REF'] ?>
							</button>
						</div>
					</form>
				</div>
				<?php
				if ($refid) {
					$refChecklistArr = $refManager->getRefChecklistArr($refid);
					$refDatasetArr = $refManager->getRefDatasetArr($refid);
					?>
					<div id='refocc-div'>
						<div>
							<fieldset>
								<legend><?= $LANG['BATCH_ADD_OCC'] ?></legend>
								<form name="batchaddform" action="refdetails.php" method="post">
									<div class="field-div">
										<div class="info-div"><?= $LANG['BATCH_ADD_DESC'] ?></div>
										<textarea name="catalogNumbers" cols="6" style="width:700px"></textarea>
									</div>
									<div class="field-div">
										<label>Target:</label>
										<span style="margin-left: 5px"><input name="targetidentifier" type="radio" value="allid" /> <?= $LANG['ALL_IDS'] ?></span>
										<span style="margin-left: 5px"><input name="targetidentifier" type="radio" value="catnum" checked /> <?= $LANG['CATALOG_NUMBER'] ?></span>
										<span style="margin-left: 5px"><input name="targetidentifier" type="radio" value="other" /> <?= $LANG['OTHER_CATNUMS'] ?></span>
									</div>
									<div class="field-div">
										<input name="refid" type="hidden" value="<?= $refid ?>" />
										<div style="float:left;margin-top:15px;margin-left:15px">
											<button name="formsubmit" type="submit" value="batchAddOccurrences"><?= $LANG['ADD_OCC'] ?></button>
										</div>
									</div>
								</form>
							</fieldset>
						</div>
						<div>
							<form name="sampleListingForm" method="post" action="refdetails.php">
								<fieldset id="samplePanel">
									<legend><?= $LANG['SAMPLE_LISTING'] ?></legend>
									<?php
									$refOccArr = Sanitize::out($refManager->getRefOccArr($refid));
									if($refOccArr){
										?>
										<div style="float:left"><?= $LANG['LINKED_OCC']. ': ' . count($refOccArr) ?></div>
										<div>
											<table id="occurrenceSampleTable" class="cell-border stripe hover">
												<thead>
													<tr>
														<th><input name="selectall" type="checkbox" onclick="selectAll(this)" /></th>
														<?php
														$headerOutArr = current($refOccArr);
														$headerArr = array('collectionCode' => 'Collection',
															'catalogNumber' =>'Catalog Number','sciname'=>'Scientific Name',
															'recordedBy'=>'Collector', 'eventDate'=>'Collection Date', 'occid'=> 'occid');
														$rowCnt = 1;
														foreach($headerArr as $fieldName => $headerTitle){
															if(array_key_exists($fieldName, $headerOutArr) || $fieldName == 'occid'){
																echo '<th>'.$headerTitle.'</th>';
																$rowCnt++;
															}
														}
														?>
													</tr>
												</thead>
												<tbody>
													<?php
													foreach($refOccArr as $id => $sampleArr){
														?>
														<tr>
															<td><input id="scbox-<?= $sampleArr['occid'] ?>" name="scbox[]" type="checkbox" value="<?= $sampleArr['occid'] ?>"></td>
															<td><?= $sampleArr['collectionCode'] ?></td>
															<td><?= $sampleArr['catalogNumber'] ?></td>
															<td><?= $sampleArr['sciname'] ?></td>
															<td><?= $sampleArr['recordedBy'] ?></td>
															<td><?= $sampleArr['eventDate'] ?></td>
															<td style="text-align:center">
																<a href="<?= $CLIENT_ROOT . '/collections/individual/index.php?occid=' . $sampleArr['occid'] ?>" target="_blank"><?= $sampleArr['occid'] ?></a>
															</td>
														</tr>
														<?php
													}
													?>
												</tbody>
											</table>
										</div>
										<div style="margin-top:10px;">
											<input type="hidden" name="refid" value="<?= $refid ?>">
											<button type='submit' name="formsubmit"  value="deleteOccurrences" onclick="return confirm('<?= $LANG['CONFIRM_DEL_OCC'] ?>')"><?= $LANG['DELETE_SELECTED_OCC'] ?></button>
										</div>
										<div style="margin-top:10px;">
											<button type='submit' name="formsubmit"  value="deleteAllOccurrences" onclick="return confirm('<?= $LANG['CONFIRM_DEL_ALL_OCC'] ?>')"><?= $LANG['DELETE_ALL_OCC'] ?></button>
										</div>
										<?php
									}
									else{
										echo $LANG['NO_OCC_LINKED'];
									}
									?>
								</fieldset>
							</form>
						</div>
						<?php
						if($refChecklistArr || $refDatasetArr){
							?>
							<div>
								<fieldset>
									<legend><?= $LANG['BATCH_LINK_OCCURRENCES'] ?></legend>
									<form name="batchLink-form" action="refdetails.php" method="post" onsubmit="return validateBatchLinkForm(this)">
										<?php
										if($refChecklistArr){
											?>
											<div class="fieldGroupDiv">
												<label><?= $LANG['CHECKLISTS'] ?>:</label>
												<select name="clid">
													<option value="">------------------------</option>
													<?php
													foreach($refChecklistArr as $clid => $clValue){
														echo '<option value="' . $clid . '">' . Sanitize::outString($clValue) . '</option>';
													}
													?>
												</select>
											</div>
											<?php
										}
										if($refDatasetArr){
											?>
											<div class="fieldGroupDiv">
												<label><?= $LANG['DATASETS'] ?>:</label>
												<select name="datasetID">
													<option value="">------------------------</option>
													<?php
													foreach($refDatasetArr as $datasetID => $datasetValue){
														echo '<option value="' . $datasetID . '">' . Sanitize::outString($datasetValue) . '</option>';
													}
													?>
												</select>
											</div>
											<?php
										}
										?>
										<input type="hidden" name="refid" value="<?= $refid ?>">
										<button type="submit" name="formsubmit" value="batchLinkOccurFromResource"><?= $LANG['SUBMIT'] ?></button>
									</form>
								</fieldset>
							</div>
							<?php
						}
						?>
					</div>
					<div id="reftaxa-div">
						<fieldset>
							<legend><?= $LANG['LINKED_TAXA'] ?></legend>
							<div id="referencetaxalink">
								<?php
								$refTaxaArr = $refManager->getRefTaxaArr($refid);
								if($refTaxaArr){
									?>
									<ul>
										<?php
										foreach($refTaxaArr as $k => $v){
											?>
											<li style="display:flex; align-items:center; gap:6px;">
												<a href="../taxa/index.php?taxon=<?= $k ?>" target="_blank"><?= Sanitize::outString($v) ?></a>
												<form method="post" action="refdetails.php" style="margin:0;">
													<input type="hidden" name="refid" value="<?= $refid ?>">
													<input type="hidden" name="targetid" value="<?= $k ?>">
													<input type="hidden" name="type" value="taxon">
													<button type="submit" name="formsubmit" value="deleteRefLink" onclick="return confirm('<?= $LANG['CONFIRM_DELETE_LINK'] ?>')" class="btn-icon">
														 <img src="../images/del.png" class="img-icon">
													</button>
												</form>
											</li>
											<?php
										}
										?>
									</ul>
									<?php
								}
								else{
									?>
									<div><b><?= $LANG['NO_TAXA'] ?></b></div>
									<?php
								}
								?>
							</div>
						</fieldset>
						<form method="post" action="refdetails.php" onsubmit="return validateAddRefLink(this)">
							<fieldset>
							<legend><?= $LANG['ADD_TAXON'] ?></legend>
								<div>
									<label><?= $LANG['SEARCH_TAXON'] ?>:</label>
									<input id="taxa" name="searchterm" type="text" placeholder="<?= $LANG['SEARCH_DB'] ?>..." style="width:350px;" required>
									<input id="taxa_targetid" name="targetid" type="hidden">
								</div>
								<div style="margin-top:12px;">
									<input type="hidden" name="refid" value="<?= $refid ?>">
									<input type="hidden" name="type" value="taxon">
									<button type="submit" name="formsubmit" value="addRefLink"><?= $LANG['SUBMIT'] ?></button>
								</div>
							</fieldset>
						</form>
					</div>
					<div id="reflinks-div">
						<div style="width:100%;">
							<fieldset>
								<legend><?= $LANG['CHECKLISTS'] ?></legend>
								<div style="width:100%;">
									<form name='checklistform' id='checklistform' action='refdetails.php' method='post' onsubmit="return validateAddRefLink(this)">
										<div>
											<label><?= $LANG['ADD_CHECKLIST'] ?></label>
											<input name="searchterm" type="text" id="checklist_search" placeholder="<?= $LANG['SEARCH_DB'] ?>..." style="width:300px;" required>
											<input id="checklist_targetid" name="targetid" type="hidden" >
										</div>
										<div>
											<input name="refid" value="<?= $refid ?>" type="hidden">
											<input name="type" value="checklist" type="hidden">
											<button name="formsubmit" value="addRefLink" type="submit"><?= $LANG['SUBMIT'] ?></button>
										</div>
									</form>
									<hr />
									<div id="checklistlistdiv">
										<?php
										if($refChecklistArr){
											?>
											<ul>
												<?php
												foreach($refChecklistArr as $k => $v){
													?>
													<li style="display:flex; align-items:center; gap:6px;">
														<a href="../checklists/checklist.php?clid=<?= $k ?>" target="_blank"><?= Sanitize::outString($v) ?></a>
														<form method="post" action="refdetails.php" style="margin:0;">
															<input type="hidden" name="refid" value="<?= $refid ?>">
															<input type="hidden" name="targetid" value="<?= $k ?>">
															<input type="hidden" name="type" value="checklist">
															<button type="submit" name="formsubmit" value="deleteRefLink" class="btn-icon"><img src="../images/del.png" class="img-icon"></button>
														</form>
													</li>
													<?php
												}
												?>
											</ul>
											<?php
										}
										else{
											echo '<div><b>' . $LANG['NO_CHECKLIST'] . '</b></div>';
										}
										?>
									</div>
								</div>
							</fieldset>
						</div>
						<div style="width:100%;">
							<fieldset>
								<legend><?= $LANG['DATASETS'] ?></legend>
								<form name='datasetform' id='datasetform' action='refdetails.php' method='post' onsubmit="return validateAddRefLink(this)">
									<div>
										<label><?= $LANG['ADD_DATASET'] ?> </label>
										<input id="dataset_search" name="searchterm" type="text" placeholder="<?= $LANG['SEARCH_DB'] ?>..." style="width:300px;" required>
										<input id="dataset_targetid" name="targetid" type="hidden">
									</div>
									<div>
										<input name="refid" value="<?= $refid ?>" type="hidden">
										<input name="type" value="dataset" type="hidden">
										<button name="formsubmit" value="addRefLink" type="submit"><?= $LANG['SUBMIT'] ?></button>
									</div>
								</form>
								<hr />
								<div id="datasetlistdiv">
									<?php
									if($refDatasetArr){
										?>
										<ul>
											<?php
											foreach($refDatasetArr as $k => $v){
												?>
												<li style="display:flex; align-items:center; gap:6px;">
													<a href="../collections/datasets/datasetmanager.php?datasetid=<?= $k ?>" target="_blank"><?= Sanitize::outString($v) ?></a>
													<form method="post" action="refdetails.php" style="margin:0;">
														<input type="hidden" name="refid" value="<?= $refid ?>">
														<input type="hidden" name="targetid" value="<?= $k ?>">
														<input type="hidden" name="type" value="dataset">
														<button type="submit" name="formsubmit" value="deleteRefLink" class="btn-icon"><img src="../images/del.png" class="img-icon"></button>
													</form>
												</li>
												<?php
											}
											?>
										</ul>
										<?php
									}
									else{
										echo '<div><b>' . $LANG['NO_DATASET'] . '</b></div>';
									}
									?>
								</div>
							</fieldset>
						</div>
						<div style="width:100%;">
							<fieldset>
								<legend><?=$LANG['COLLECTIONS'] ?? 'Collections'?></legend>
								<form name='collectionform' id='collectionform' action='refdetails.php' method='post' onsubmit="return validateAddRefLink(this)">
									<div>
										<label><?= $LANG['ADD_COLLECTION'] ?></label>
										<input id="collection_search" name="searchterm" type="text" placeholder="<?= $LANG['SEARCH_DB'] ?>..." style="width:300px;" required>
										<input name="targetid" id="collection_targetid" type="hidden">
									</div>
									<div>
										<input name="refid" value="<?= $refid ?>" type="hidden">
										<input name="type" value="collection" type="hidden">
										<button type="submit" name="formsubmit" value="addRefLink"><?= $LANG['SUBMIT'] ?></button>
									</div>
								</form>
								<hr />
								<div id="collectionlistdiv">
									<?php
									$refCollArr = Sanitize::out($refManager->getRefCollArr($refid));
									if($refCollArr){
										?>
										<ul>
											<?php
											foreach($refCollArr as $k => $v){
												?>
												<li style="display:flex; align-items:center; gap:6px;">
													<a href="../collections/misc/collprofiles.php?collid=<?= $k ?>" target="_blank"><?= Sanitize::outString($v) ?></a>
													<form method="post" action="refdetails.php" style="display:inline;margin:0;padding:0;">
														<input type="hidden" name="refid" value="<?= $refid ?>">
														<input type="hidden" name="targetid" value="<?= $k ?>">
														<input type="hidden" name="type" value="collection">
														<button type="submit" name="formsubmit" value="deleteRefLink" onclick="return confirm('<?= $LANG['CONFIRM_DELETE_LINK'] ?>')" class="btn-icon"><img src="../images/del.png" class="img-icon"></button>
													</form>
												</li>
												<?php
											}
											?>
										</ul>
										<?php
									}
									else{
										echo '<div><b>' . $LANG['NO_COLLECTION'] . '</b></div>';
									}
									?>
								</div>
								<!--
								<div id="collectionoccurlinkdiv">
									<form method="post" action="refdetails.php" style="margin:0;">
										<input type="hidden" name="refid" value="<?= $refid ?>">
										<button type="submit" name="formsubmit" value="batchLinkOccurFromColl" onclick="return confirm('<?= $LANG['CONFIRM_LINK_COLLECTION'] ?>')"><?= $LANG['LINK_COLLECTION_FROM_OCC'] ?></button>
									</form>
								</div>
								 -->
							</fieldset>
						</div>
					</div>
					<div id="refadmin-div">
						<form name="delrefform" action="index.php" method="post" onsubmit="return confirm($LANG['CONFIRM_DELETE_REF'])">
							<fieldset style="width:350px;margin:20px;padding:20px;">
								<legend><?= $LANG['DELETE_REF'] ?? 'Delete Reference' ?></legend>
								<?php
								$deleteIsBlocked = false;
								if($refChecklistArr || $refDatasetArr ||$refCollArr || $refOccArr || $refTaxaArr) $deleteIsBlocked = true;
								if($deleteIsBlocked){
									echo '<div style="font-weight:bold;margin-bottom:15px;">';
									echo $LANG['DELETE_BLOCKED'];
									echo '</div>';
								}
								?>
								<input name="formsubmit" type="submit" value="Delete Reference" <?php if($deleteIsBlocked) echo 'DISABLED' ?> />
								<input name="refid" type="hidden" value="<?= $refid ?>" />
							</fieldset>
						</form>
					</div>
					<?php
				}
				?>
			</div>
			<?php
		}
		else {
			echo 'You do not have permissions to view this page';
		}
		?>
	</div>
	<?php
	include($SERVER_ROOT.'/includes/footer.php');
	?>
</body>
</html>
