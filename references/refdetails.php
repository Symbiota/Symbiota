<?php
include_once('../config/symbini.php');
include_once($SERVER_ROOT . '/classes/ReferenceManager.php');
include_once($SERVER_ROOT . '/classes/utilities/Language.php');
include_once($SERVER_ROOT . '/classes/utilities/Sanitize.php');

Language::load('references/index');
header('Content-Type: text/html; charset=' . $CHARSET);

$isEditor = false;
if($IS_ADMIN) $isEditor = true;

$refId = array_key_exists('refid', $_REQUEST) ? Sanitize::int($_REQUEST['refid']) : 0;
$formSubmit = array_key_exists('formsubmit', $_POST) ? $_POST['formsubmit'] : '';

$refManager = new ReferenceManager();

$statusStr = '';
if($isEditor && $formSubmit){
	switch($formSubmit){
		case 'batchAddOccurrences':
			$result = $refManager->batchAddLink($_POST);
			if($result['success']){
				$statusStr .= '<div style="color:green;">'.$result['success'].' specimens processed successfully</div>';
			}
			if(!empty($result['missing'])){
				$statusStr .= '<div style="color:red;">Unable to locate following catalog numbers:<br/>' . implode('<br/>', $result['missing']) . '</div>';
			}
			if(!empty($result['duplicate'])){
				$statusStr .= '<div style="color:orange;">Duplicates skipped:<br/>' . implode('<br/>', $result['duplicate']) . '</div>';
			}
			if(!empty($result['multiple'])){
				$statusStr .= '<div style="color:orange;">Multiple matches found:<br/>' . implode('<br/>', $result['multiple']) . '</div>';
			}
			if(!empty($result['errors'])){
				$statusStr .= '<div style="color:red;">Errors:<br/>' . implode('<br/>', $result['errors']) . '</div>';
			}
		case 'addreflink':
			$targetid = Sanitize::int($_POST['targetid'] ?? 0);
			$type = $_POST['type'] ?? '';
			//error_log("ADDREFLINK HIT: targetid=$targetid type=$type");
			if($targetid && $type && $refId){
				if(!$refManager->addRefLink($refId, $targetid, $type)){
					$statusStr = $refManager->getErrorMessage();
				}
			} else {
				error_log("MISSING targetid or type");
			}
			break;
		case 'linkoccur':
			$targetid = Sanitize::int($_POST['targetid'] ?? 0);
			$type = $_POST['type'] ?? '';

			error_log("LINKOCCUR HIT: targetid=$targetid type=$type");

			if($targetid && $type){
				$statusStr = $refManager->linkOccurFromResource($refId,$targetid,$type);
				error_log("RESULT: " . $statusStr);
			} else {
				error_log("MISSING targetid or type");
			}
			break;
		case 'deletereflink':
			$targetid = Sanitize::int($_POST['targetid'] ?? 0);
			$type = $_POST['type'] ?? '';

			$statusStr = $refManager->deleteRefLink($refId, $targetid, $type);
			error_log("DELETE REF LINK: targetid=$targetid type=$type");
			break;
		case 'collocclink':
			$statusStr = $refManager->linkCollFromOccur($refId);
			error_log("ADD REF LINK FROM COLL: " . $statusStr);
			break;
		case 'deleteoccurrences':
			if(!empty($_POST['scbox']) && is_array($_POST['scbox'])){
				foreach($_POST['scbox'] as $occid){
					$occid = Sanitize::int($occid);
					if($occid){
						$statusStr = $refManager->deleteRefLink($refId, $occid, 'occurrence');
					}
				}
				error_log("STATUS: " . $statusStr);
			}
			break;
	}
}

?>
<!DOCTYPE HTML>
<html lang="<?= $LANG_TAG ?>">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=<?= $CHARSET;?>">
	<title><?= $DEFAULT_TITLE . ': ' . $LANG['REF'] . ' #' . $refId ?></title>
	<link href="<?= $CSS_BASE_PATH ?>/jquery-ui.css" type="text/css" rel="stylesheet">
	<?php
	include_once($SERVER_ROOT.'/includes/head.php');
	?>
	<link href="../js/datatables/datatables.css" rel="stylesheet" >
	<script src="<?= $CLIENT_ROOT ?>/js/datatables/datatables.js" type="text/javascript"></script>
	<script src="<?= $CLIENT_ROOT ?>/js/jquery-3.7.1.min.js" type="text/javascript"></script>
	<script src="<?= $CLIENT_ROOT ?>/js/jquery-ui.min.js" type="text/javascript"></script>
	<script src="<?= $CLIENT_ROOT ?>/js/symb/references.index.js?v=1a" type="text/javascript"></script>
	<script src="<?= $CLIENT_ROOT ?>/js/symb/api.taxonomy.taxasuggest.js" type="text/javascript"></script>
	<script type="text/javascript">

		//Need to rework once pushed into Development to incoorperate new homonym friendly lookup tools
		$("#taxa").on("autocompleteselect", function(event, ui) {
            $("#taxa_targetid").val(ui.item.id);
	    });

	    function validateAddRefLink(f){
	    	if(f.search-term.value != "" && f.targetid.value == ""){
	    		alert("Please select a item from the pick list");
	    		return false;
	    	}
	    }

	</script>
	<style type="text/css">
		#tabs a{
			outline-color: transparent;
			font-size: 0.9rem;
			font-weight: normal;
		}

		#occurrenceSampleTable {
			font-size: 12px;
			width: 100%;
			table-layout: auto;
			border: 1.5px solid #c0c0c0a6;
		}

		#innertext{ max-width: 1400px; }
		.fieldGroupDiv { clear:both; margin-top:2px; }
		.fieldDiv { float:left; margin-left: 10px}
		.displayFieldDiv { margin-bottom: 3px }
		fieldset { padding: 20px; }
		fieldset legend { font-weight: bold; }
		.sample-row td { white-space: break-spaces; }
		.sorting_1 {
		  background-color: #c0c0c0a6 !important;
		}

		.input-group {
		  display: flex;
		  align-items: stretch;
		  width: fit-content;
		}

		.input-addon {
		  padding-left: 0.5em;
		  padding-right: 0.5em;
		  background-color: #eee;
		  border: 1px solid #ccc;
		  border-right: none;
		  display: flex;
		  align-items: center;
		}

		.input-addon.suffix {
		  border-left: none;
		  border-right: 1px solid #ccc;
		}

		#prefix {
			width: 120px;
		}

		#suffix {
			width: 60px;
		}

		.input-addon input {
		  border: none;
		  background: transparent;
		  padding: 0;
		  margin: 0;
		  outline: none;
		  font-family: inherit;
		}

		.main-input {
		  border: 1px solid #ccc;
		  width: 350px;
		  outline: none;
		  margin-top: 0;
		}

		.input-group input:focus {
		  outline: 2px solid #88f;
		}

		#refdetail-div { max-width: 1000px; }

		.fieldGroupDiv input {
			width: 500px;
		}

		.fieldGroupDiv textarea {
			width: 100%;
			box-sizing: border-box;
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
		if($refId){
			?>
			<a href='publicref.php?refid=<?= $refId ?>'><b><?= $LANG['PUBLIC_DISPLAY'] ?></b></a> &gt;&gt;
			<b><?= $LANG['REF'] . ' #' . $refId ?></b>
			<?php
		}
		else{
			echo '<b>' . $LANG['CREATE_NEW_REF'] . '</b>';
		}
		?>
	</div>
	<div role="main" id="innertext">
		<h1 class="page-heading screen-reader-only"><?= $LANG['REF'] . ' #' . $refId ?></h1>
		<?php
		if($isEditor){
			if($statusStr){
				?>
				<div style="margin:15px;color:red;">
					<?= $statusStr ?>
				</div>
				<?php
			}
			$refArr = [];
			if($refId) $refArr = Sanitize::out($refManager->getRefArr($refId));
			?>
			<div id="tabs" style="margin:0px;">
				<ul>
					<li><a href="#refdetail-div"><?= $LANG['REF_DETAILS'] ?></a></li>
					<?php
					if($refId) {
						?>
						<li><a href="#refocc-div"><?= $LANG['LINKED_OCC'] ?></a></li>
						<li><a href="#reftaxa-div"><?= $LANG['LINKED_TAXA'] ?></a></li>
						<li><a href="#reflinks-div"><?= $LANG['OTHER_LINKS'] ?></a></li>
						<li><a href="#refadmin-div"><?= $LANG['ADMIN'] ?></a></li>
						<?php
					}
					?>
				</ul>
				<div id="refdetail-div" style="overflow:auto;">
					<form name="referenceeditform" id="referenceeditform" action="publicref.php" method="post">
						<?php
						if(!$refId){
							?>
							<div style="margin-bottom:15px;">
								<label><?= $LANG['IMPORT_DOI'] ?></label>:<br>
								<input type="text" id="doiInput" placeholder="<?= $LANG['DOI_PLACEHOLDER'] ?>" style="width: 250px">
								<button type="button" onclick="fetchDOI()" style="display: inline;"><?= $LANG['FETCH'] ?></button>
							</div>
							<a href="https://rs.gbif.org/extension/gbif/1.0/references.xml" target="_blank">Literature References Extension Fields</a>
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
							<label><?= $LANG['TITLE'] ?></label><br>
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
								<option value="">-- Select Language --</option>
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
								<option value="">-- Select Type --</option>
								<option value="journal-article" <?= $t=='journal-article'?'selected':'' ?>>Journal Article</option>
								<option value="book" <?= $t=='book'?'selected':'' ?>>Book</option>
								<option value="book-chapter" <?= $t=='book-chapter'?'selected':'' ?>>Book Chapter</option>
								<option value="proceedings-article" <?= $t=='proceedings-article'?'selected':'' ?>>Proceedings Article</option>
								<option value="posted-content" <?= $t=='posted-content'?'selected':'' ?>>Posted Content (Preprint, etc.)</option>
								<option value="report" <?= $t=='report'?'selected':'' ?>>Report</option>
								<option value="dataset" <?= $t=='dataset'?'selected':'' ?>>Dataset</option>
								<option value="peer-review" <?= $t=='peer-review'?'selected':'' ?>>Peer Review</option>
								<option value="grant" <?= $t=='grant'?'selected':'' ?>>Grant</option>
							</select>
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['TAXON_REMARKS'] ?></label><br>
							<textarea name="taxonRemarks"><?= $refArr['taxonRemarks'] ?? '' ?></textarea>
						</div>
						<div class="fieldGroupDiv">
							<label><?= $LANG['DATASET_ID'] ?></label><br>
							<input type="text" name="datasetID" value="<?= $refArr['datasetID'] ?? '' ?>">
						</div>
						<div style="margin-top:30px;">
							<input type="hidden" name="refid" value="<?= $refId ?>" />
							<button name="formsubmit" type="submit" value="<?= $refId ? 'editReference' : 'createReference' ?>">
								<?= $refId ? $LANG['SAVE_EDITS'] : $LANG['CREATE_REF'] ?>
							</button>
						</div>
					</form>
				</div>
				<?php
				if ($refId) {
					?>
					<div id='refocc-div'>
						<div>
							<form name="sampleListingForm" method="post" action="refdetails.php">
								<fieldset id="samplePanel">
									<legend><?= $LANG['SAMPLE_LISTING'] ?></legend>
									<?php
									$refOccArr = Sanitize::out($refManager->getRefOccArr($refId));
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
																<a href="<?= $CLIENT_ROOT . '/collections/editor/occurrenceeditor.php?occid=' . $sampleArr['occid'] ?>" target="_blank"><img src="../images/edit.png" class="img-icon" /></a>
															</td>
														</tr>
														<?php
													}
													?>
												</tbody>
											</table>
										</div>
										<div style="margin-top:10px;">
											<input type="hidden" name="refid" value="<?= $refId ?>">
											<button type='submit' name="formsubmit"  value="deleteoccurrences" onclick="return confirm('<?= $LANG['CONFIRM_DEL_OCC'] ?>')"><?= $LANG['DELETE_SELECTED_OCC'] ?></button>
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
										<input name="refid" type="hidden" value="<?= $refId ?>" />
										<div style="float:left;margin-top:15px;margin-left:15px">
											<button name="formsubmit" type="submit" value="batchAddOccurrences"><?= $LANG['ADD_OCC'] ?></button>
										</div>
									</div>
								</form>
							</fieldset>
						</div>
					</div>
					<div id="reftaxa-div">
						<fieldset>
							<legend><?= $LANG['LINKED_TAXA'] ?></legend>
							<div id="referencetaxalink">
								<?php
								$refTaxaArr = $refManager->getRefTaxaArr($refId);
								if($refTaxaArr){
									?>
									<ul>
										<?php
										foreach($refTaxaArr as $k => $v){
											?>
											<li style="display:flex; align-items:center; gap:6px;">
												<a href="../taxa/index.php?taxon=<?= $k?>" target="_blank"><?= Sanitize::outString($v) ?></a>
												<form method="post" action="refdetails.php" style="margin:0;">
													<input type="hidden" name="refid" value="<?= $refId ?>">
													<input type="hidden" name="targetid" value="<?= $k ?>">
													<input type="hidden" name="type" value="taxon">
													<button type="submit" name="formsubmit" value="deletereflink" onclick="return confirm('<?= $LANG['CONFIRM_DELETE_LINK'] ?>')">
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
									<label><?= $LANG['SEARCH_TAXON'] ?></label>
									<input id="taxa" name="search-term" type="text" style="width:350px;" required>
									<input id="taxa_targetid" name="targetid" type="hidden">
								</div>
								<div style="margin-top:12px;">
									<input type="hidden" name="refid" value="<?= $refId ?>">
									<input type="hidden" name="type" value="taxon">
									<button type="submit" name="formsubmit" value="addreflink"><?= $LANG['ADD'] ?></button>
								</div>
							</fieldset>
						</form>
					</div>
					<div id="reflinks-div">
						<div style="width:100%;">
							<fieldset>
								<legend><?= $LANG['CHECKLISTS'] ?></legend>
								<div style="width:100%;">
									<form name='checklistform' id='checklistform' action='refdetails.php' method='post' onsubmit="validateAddRefLink(this)">
										<div>
											<label><?= $LANG['ADD_CHECKLIST'] ?></label>
											<input name="search-term" type="text" id="checklist_search" placeholder="Search checklist..." style="width:300px;" required>
											<input id="checklist_targetid" name="targetid" type="hidden" >
										</div>
										<div>
											<input name="refid" value="<?= $refId ?>" type="hidden">
											<input name="type" value="checklist" type="hidden">
											<button name="formsubmit" value="addreflink" type="submit">Add</button>
										</div>
									</form>
									<hr />
									<div id="checklistlistdiv">
										<?php
										$refChecklistArr = $refManager->getRefChecklistArr($refId);
										if($refChecklistArr){
											?>
											<ul>
												<?php
												foreach($refChecklistArr as $k => $v){
													?>
													<li style="display:flex; align-items:center; gap:6px;">
														<a href="../checklists/checklist.php?clid=<?= $k ?>"><?= Sanitize::outString($v) ?></a>
														<form method="post" action="refdetails.php" style="margin:0;">
															<input type="hidden" name="refid" value="<?= $refId ?>">
															<input type="hidden" name="targetid" value="<?= $k ?>">
															<input type="hidden" name="type" value="checklist">
															<button type="submit" name="formsubmit" value="deletereflink"><img src="../images/del.png" class="img-icon"></button>
														</form>
														<form method="post" action="refdetails.php" style="margin:0;">
															<input type="hidden" name="refid" value="<?= $refId ?>">
															<input type="hidden" name="targetid" value="<?= $k ?>">
															<input type="hidden" name="type" value="checklist">
															<button type="submit" name="formsubmit" value="linkoccur" onclick="return confirm('<?= $LANG['CONFIRM_LINK_CHECKLIST'] ?>')"><?= $LANG['LINK_OCC_FROM_CHECKLIST'] ?></button>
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
										<input id="dataset_search" name="search-term" type="text" placeholder="Search dataset..." style="width:300px;" required>
										<input id="dataset_targetid" name="targetid" type="hidden">
									</div>
									<div>
										<input name="refid" value="<?= $refId ?>" type="hidden">
										<input name="type" value="dataset" type="hidden">
										<button name="formsubmit" value="addreflink" type="submit">Add</button>
									</div>
								</form>
								<hr />
								<div id="datasetlistdiv">
									<?php
									$refDatasetArr = $refManager->getRefDatasetArr($refId);
									if($refDatasetArr){
										?>
										<ul>
											<?php
											foreach($refDatasetArr as $k => $v){
												?>
												<li style="display:flex; align-items:center; gap:6px;">
													<a href="../collections/datasets/datasetmanager.php?datasetid=<?= $k ?>"><?= Sanitize::outString($v) ?></a>
													<form method="post" action="refdetails.php" style="margin:0;">
														<input type="hidden" name="refid" value="<?= $refId ?>">
														<input type="hidden" name="targetid" value="<?= $k ?>">
														<input type="hidden" name="type" value="dataset">
														<button type="submit" name="formsubmit" value="deletereflink"><img src="../images/del.png" class="img-icon"></button>
													</form>
													<form method="post" action="refdetails.php" style="margin:0;">
														<input type="hidden" name="refid" value="<?= $refId ?>">
														<input type="hidden" name="targetid" value="<?= $k ?>">
														<input type="hidden" name="type" value="dataset">
														<button type="submit" name="formsubmit" value="linkoccur" onclick="return confirm('<?= $LANG['CONFIRM_LINK_DATASET'] ?>')"><?= $LANG['LINK_OCC_FROM_DATASET'] ?></button>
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
										<input id="collection_search" name="search-term" type="text" placeholder="Search collections..." style="width:300px;" required>
										<input name="targetid" id="collection_targetid" type="hidden">
									</div>
									<div>
										<input name="refid" value="<?= $refId ?>" type="hidden">
										<input name="type" value="collection" type="hidden">
										<button type="submit" name="formsubmit" value="addreflink">Add</button>
									</div>
								</form>
								<hr />
								<div id="collectionlistdiv">
									<?php
									$refCollArr = Sanitize::out($refManager->getRefCollArr($refId));
									if($refCollArr){
										?>
										<ul>
											<?php
											foreach($refCollArr as $k => $v){
												?>
												<li style="display:flex; align-items:center; gap:6px;">
													<a href="../collections/misc/collprofiles.php?collid=<?= $k ?>"><?= Sanitize::outString($v) ?></a>
													<form method="post" action="refdetails.php" style="display:inline;margin:0;padding:0;">
														<input type="hidden" name="refid" value="<?= $refId ?>">
														<input type="hidden" name="targetid" value="<?= $k ?>">
														<input type="hidden" name="type" value="collection">
														<button type="submit" name="formsubmit" value="deletereflink" onclick="return confirm('<?= $LANG['CONFIRM_DELETE_LINK'] ?>')"><img src="../images/del.png" class="img-icon"></button>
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
								<div id="collectionoccurlinkdiv">
									<form method="post" action="refdetails.php" style="margin:0;">
										<input type="hidden" name="refid" value="<?= $refId ?>">
										<button type="submit" name="formsubmit" value="collocclink" onclick="return confirm('<?= $LANG['CONFIRM_LINK_COLLECTION'] ?>')"><?= $LANG['LINK_COLLECTION_FROM_OCC'] ?></button>
									</form>
								</div>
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
								<input name="refid" type="hidden" value="<?= $refId ?>" />
							</fieldset>
						</form>
					</div>
					<?php
				}
				?>
			</div>
			<?php
		}
		elseif(!$SYMB_UID){
			echo 'Please <a href="../profile/index.php?refurl=../references/index.php">login</a>';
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
