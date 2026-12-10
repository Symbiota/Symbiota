<?php
include_once(__DIR__ . '/../../config/symbini.php');
include_once($SERVER_ROOT . '/classes/OccurrenceLoans.php');
include_once($SERVER_ROOT . '/classes/utilities/Language.php');
include_once($SERVER_ROOT . '/classes/utilities/Sanitize.php');

Language::load('collections/loans/loan_langs');

header("Content-Type: text/html; charset=".$CHARSET);
if(!$SYMB_UID) header('Location: ' . $CLIENT_ROOT . '/profile/index.php?refurl=../collections/loans/outgoing.php?' . htmlspecialchars($_SERVER['QUERY_STRING'], ENT_QUOTES));

$collid = Sanitize::int($_REQUEST['collid']);
$loanId = array_key_exists('loanid', $_REQUEST) ? Sanitize::int($_REQUEST['loanid']) : 0;
$loanIdOwn = array_key_exists('loanidentifierown', $_REQUEST) ? Sanitize::int($_REQUEST['loanidentifierown']) : 0;
$tabIndex = array_key_exists('tabindex', $_REQUEST) ? Sanitize::int($_REQUEST['tabindex']) : 0;
$sortTag = (isset($_REQUEST['sortTag']) ? $_REQUEST['sortTag'] : '');
$formSubmit = array_key_exists('formsubmit', $_REQUEST) ? $_REQUEST['formsubmit'] : '';

$loanManager = new OccurrenceLoans();

$isEditor = 0;
if($SYMB_UID && $collid){
	if($IS_ADMIN || (array_key_exists('CollAdmin',$USER_RIGHTS) && in_array($collid,$USER_RIGHTS['CollAdmin']))
		|| (array_key_exists('CollEditor',$USER_RIGHTS) && in_array($collid,$USER_RIGHTS['CollEditor']))){
		$isEditor = 1;
	}
}

if($collid) $loanManager->setCollId($collid);

$statusStr = '';
if($isEditor){
	if($formSubmit == 'createLoanOut'){
		$loanId = $loanManager->createNewLoanOut($_POST);
		if(!$loanId) $statusStr = $loanManager->getErrorMessage();
	}
	elseif($formSubmit == 'Save Outgoing'){
		$statusStr = $loanManager->editLoanOut($_POST);
	}
	elseif($formSubmit == 'deleteSpecimens'){
		if(!$loanManager->deleteSpecimens($_POST['occid'], $_POST['loanid'])) $statusStr = $loanManager->getErrorMessage();
	}
	elseif($formSubmit == 'checkinSpecimens'){
		if(!$loanManager->batchCheckinSpecimens($_POST['occid'], $_POST['loanid'])) $statusStr = $loanManager->getErrorMessage();
	}
	elseif($formSubmit == 'addDeterminations'){
		include_once($SERVER_ROOT . '/classes/OccurrenceEditorDeterminations.php');
		$occManager = new OccurrenceEditorDeterminations();
		$occidArr = $_REQUEST['occid'];
		foreach($occidArr as $k){
			$occManager->setOccId($k);
			$occManager->addDetermination($_REQUEST,$isEditor);
		}
	}
	elseif($formSubmit == 'batchProcessSpecimens'){
		$cnt = $loanManager->batchProcessSpecimens($_POST);
		$statusStr = '<ul>';
		$statusStr .= '<li><b>' . $cnt . '</b> ' . $LANG['PROC_SUCCESS'] . '</li>';
		if($warnArr = $loanManager->getWarningArr()){
			if(isset($warnArr['missing'])){
				$statusStr .= '<li style="color:red;"><b>' . $LANG['CATNUMS_NOT_LOCATED'] . '</b></li>';
				foreach($warnArr['missing'] as $catNum){
					$statusStr .= '<li style="margin-left:10px;color:black;">' . $catNum . '</li>';
				}
			}
			if(isset($warnArr['multiple'])){
				$statusStr .= '<li style="color:orange;"><b>' . $LANG['CATNUM_MULTIPLE_MATCHES'] . '</b></li>';
				foreach($warnArr['multiple'] as $catNum){
					$statusStr .= '<li style="margin-left:10px;color:black;">' . $catNum . '</li>';
				}
			}
			if(isset($warnArr['dupe'])){
				$statusStr .= '<li style="color:orange"><b>' . $LANG['SPECS_ALREADY_LINKED'] . '</b></li>';
				foreach($warnArr['dupe'] as $catNum){
					$statusStr .= '<li style="margin-left:10px;color:black;">' . $catNum . '</li>';
				}
			}
			if(isset($warnArr['zeroMatch'])){
				$statusStr .= '<li style="color:orange;"><b>' . $LANG['ALREADY_CHECKED_IN'] . '</b></li>';
				foreach($warnArr['zeroMatch'] as $catNum){
					$statusStr .= '<li style="margin-left:10px;color:black;">' . $catNum . '</li>';
				}
			}
			if(isset($warnArr['error'])){
				$statusStr .= '<li style="color:red;"><b>' . $LANG['MISC_ERROR'] . '</b></li>';
				foreach($warnArr['error'] as $errStr){
					$statusStr .= '<li style="margin-left:10px;color:black;">' . $errStr . '</li>';
				}
			}
		}
		$statusStr .= '</ul>';
		$tabIndex = 1;
	}
	elseif($formSubmit == 'saveSpecimenDetails'){
		if($loanManager->editSpecimenDetails($loanId,$_POST['occid'],$_POST['returndate'],$_POST['notes'])) $statusStr = true;
		echo $statusStr = $loanManager->getErrorMessage();
	}
	elseif($formSubmit == 'exportSpecimenList'){
		$loanManager->exportSpecimenList($loanId);
		exit;
	}
	elseif ($formSubmit == "delAttachment") {
		// Delete correspondence attachment
		$attachID = Sanitize::int($_REQUEST['attachid']);
		if($attachID) $loanManager->deleteAttachment($attachID);
		$statusStr = $loanManager->getErrorMessage();
	}
	elseif ($formSubmit == "saveAttachment") {
		// Save correspondence attachment
		if (array_key_exists('uploadfile',$_FILES)) $loanManager->uploadAttachment($collid, 'loan', $loanId, $loanIdOwn, $_POST['uploadtitle'], $_FILES['uploadfile']);
		$statusStr = $loanManager->getErrorMessage();
	}
}
$specimenTotal = $loanManager->getSpecimenTotal($loanId);
?>
<!DOCTYPE html>
<html lang="<?= $LANG_TAG ?>">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=<?= $CHARSET ?>">
	<title><?= $DEFAULT_TITLE . ': ' . $LANG['OUTGOING_LOAN_MANAGE'] ?></title>
	<link href="<?= $CSS_BASE_PATH ?>/jquery-ui.css" type="text/css" rel="stylesheet">
	<?php
	include_once($SERVER_ROOT . '/includes/head.php');
	?>
	<script src="<?= $CLIENT_ROOT ?>/js/jquery-3.7.1.min.js" type="text/javascript"></script>
	<script src="<?= $CLIENT_ROOT ?>/js/jquery-ui.min.js" type="text/javascript"></script>
	<script type="text/javascript">
		var tabIndex = <?= $tabIndex ?>;

		function verifyLoanOutEditForm(){
			var submitStatus = true;
			$("#editLoanOutForm input[type=date]").each(function() {
				//Need for Safari browser which doesn't support date input types
				if(this.value != ""){
					var validFormat = /^\s*\d{4}-\d{2}-\d{2}\s*$/ //Format: yyyy-mm-dd
					if(!validFormat.test(this.value)){
						alert("<?= $LANG['DATE_EXAMPLE'] ?>"+this.name+"<?= $LANG['VALUES_FORMAT'] ?>");
						submitStatus = false;
					}
				}
			});
			return submitStatus;
		}
	</script>
	<script type="text/javascript" src="../../js/symb/collections.loans.js?ver=2"></script>
	<style>
		fieldset{ padding:15px; margin:15px }
		fieldset legend{ font-weight:bold }
		.formRow-div{ display: flex; flex-direction: row; flex-wrap: nowrap; gap: 20px; margin: 10px 0px; }
		label{ display: block; font-weight: bold; }
		.img-icon{ width: 1.1em; }
	</style>
</head>
<body>
	<?php
	$displayLeftMenu = false;
	include($SERVER_ROOT . '/includes/header.php');
	?>
	<div class='navpath'>
		<a href='../../index.php'>Home</a> &gt;&gt;
		<a href="../misc/collprofiles.php?collid=<?= $collid ?>&emode=1"><?= $LANG['COL_MNG_MENU'] ?></a> &gt;&gt;
		<a href="index.php?collid=<?= $collid ?>"><?= $LANG['LOAN_INDEX'] ?></a> &gt;&gt;
		<a href="outgoing.php?collid=<?= $collid . '&loanid=' . $loanId ?>"><b><?= $LANG['OUTGOING_LOAN_MANAGE'] ?></b></a>
	</div>
	<div role="main" id="innertext">
		<h1 class="page-heading screen-reader-only"><?= $LANG['OUTGOING_LOAN_MANAGE'] ?></h1>
		<?php
		if($isEditor && $collid){
			//Collection is defined and User is logged-in and have permissions
			if($statusStr){
				$colorStr = 'red';
				if(stripos($statusStr,'SUCCESS') !== false) $colorStr = 'green';
				?>
				<hr/>
				<div style="margin:15px;color:<?= $colorStr ?>;">
					<?= Sanitize::outString($statusStr) ?>
				</div>
				<hr/>
				<?php
			}
			$loanArr = $loanManager->getLoanOutDetails($loanId);
			Sanitize::out($loanArr);
			?>
			<div id="tabs" style="margin:0px;">
				<ul>
					<li><a href="#outloandetaildiv"><span><?= $LANG['LOAN_DETAILS'] ?></span></a></li>
					<li><a href="specimentab.php?collid=<?= $collid . '&loanid=' . $loanId . '&sortTag=' . Sanitize::outString($sortTag) ?>"><span><?= $LANG['CAP_SPECIMENS'] ?></span></a></li>
					<li><a href="#outloandeldiv"><span><?= $LANG['ADMIN'] ?></span></a></li>
				</ul>
				<div id="outloandetaildiv">
					<form id="editLoanOutForm" name="editLoanOutForm" action="outgoing.php" method="post" onsubmit="return verifyLoanOutEditForm(this)">
						<fieldset>
							<legend><?= $LANG['LOAN_OUT_DETAILS'] ?></legend>
							<div class="formRow-div">
								<div>
									<label for="loanidentifierown-input"><?= $LANG['LOAN_NUMBER'] ?>:</label>
									<input id="loanidentifierown-input" name="loanidentifierown" type="text" autocomplete="off" maxlength="255" style="width:120px;border:2px solid black;text-align:center;font-weight:bold;color:black;" value="<?= $loanArr['loanidentifierown'] ?>" />
								</div>
								<div>
									<label for="createdbyown-input"><?= $LANG['ENTERED_BY'] ?>:</label>
									<input id="createdbyown-input" name="createdbyown" type="text" autocomplete="off" maxlength="32" style="width:100px;" value="<?= $loanArr['createdbyown'] ?>" disabled />
								</div>
								<div>
									<label for="processedbyown-input"><?= $LANG['PROCESSED_BY'] ?>:</label>
									<input id="processedbyown-input" name="processedbyown" type="text" autocomplete="off" maxlength="32" style="width:100px;" value="<?= $loanArr['processedbyown'] ?>" />
								</div>
								<div>
									<label for="datesent-input"><?= $LANG['DATE_SENT'] ?>:</label>
									<input id="datesent-input" name="datesent" type="date" value="<?= $loanArr['datesent'] ?>" />
								</div>
								<div>
									<label><?= $LANG['DATE_DUE'] ?>:</label>
									<input id="datedue-input" name="datedue" type="date" value="<?= $loanArr['datedue'] ?>" />
								</div>
							</div>
							<div class="formRow-div">
								<div>
									<label for="iidborrower-select"><?= $LANG['SENT_TO'] ?>:</label>
									<select id="iidborrower-select" name="iidborrower" style="width: 95%">
										<option value="">-------------------------------------------</option>
										<?php
										$instArr = $loanManager->getInstitutionArr();
										foreach($instArr as $k => $v){
											echo '<option value="' . $k . '" ' . ($loanArr['iidborrower']==$k?'SELECTED':'') . '>' . Sanitize::outString($v) . '</option>';
										}
										?>
									</select>
									<?php
									if($IS_ADMIN){
										?>
										<a href="../misc/institutioneditor.php?iid=<?= $loanArr['iidborrower'] ?>" target="_blank" title="<?= $LANG['EDIT_INST_DETAILS'] ?>">
											<img src="../../images/edit.png" class="img-icon" />
										</a>
										<?php
									}
									?>
								</div>
							</div>
							<div class="formRow-div">
								<div>
									<label for="forwhom-input"><?= $LANG['REQUESTED_FOR'] ?>:</label>
									<input id="forwhom-input" name="forwhom" type="text" autocomplete="off" maxlength="32" style="width:180px;" value="<?= $loanArr['forwhom'] ?>" />
								</div>
								<div>
									<label for="totalspecimens-input"><?= $LANG['TOTAL_SPECIMENS'] ?>:</label>
									<input id="totalspecimens-input" name="totalspecimens" type="text" maxlength="32" style="width:150px;border:2px solid black;text-align:center;font-weight:bold;color:black;" value="<?= $specimenTotal ?>" disabled />
								</div>
								<div>
									<label for="totalboxes-input"><?= $LANG['NO_BOXES'] ?>:</label>
									<input id="totalboxes-input" name="totalboxes" type="text" autocomplete="off" maxlength="32" style="width:50px;" value="<?= $loanArr['totalboxes'] ?>" />
								</div>
								<div>
									<label for="shippingmethod-input"><?= $LANG['SHIPPING_SERVICE'] ?>:</label>
									<input id="shippingmethod-input" name="shippingmethod" type="text" autocomplete="off" maxlength="32" style="width:180px;" value="<?= $loanArr['shippingmethod'] ?>" />
								</div>
							</div>
							<div class="formRow-div">
								<div style="flex: 1; min-width: 0;">
									<label for="description-textarea"><?= $LANG['LOAN_DESCRIPTION'] ?>:</label>
									<textarea id="description-textarea" name="description" rows="10" style="width: 100%;"><?= $loanArr['description'] ?></textarea>
								</div>
								<div style="flex: 1; min-width: 0;">
									<label for="notes-textarea"><?= $LANG['NOTES'] ?>:</label>
									<textarea id="notes-textarea" name="notes" rows="10" style="width: 100%;"><?= $loanArr['notes'] ?></textarea>
								</div>
							</div>
							<div style="width:100%;margin:10px 0px;">
								<hr />
							</div>
							<div class="formRow-div">
								<div>
									<label for="datereceivedown-input"><?= $LANG['DATE_RECEIVED'] ?>:</label>
									<input id="datereceivedown-input" name="datereceivedown" type="date" value="<?= $loanArr['datereceivedown'] ?>">
								</div>
								<div>
									<label for="processedbyreturnown-input"><?= $LANG['RET_PROCESSED_BY'] ?>:</label>
									<input id="processedbyreturnown-input" name="processedbyreturnown" type="text" autocomplete="off" maxlength="32" value="<?= $loanArr['processedbyreturnown'] ?>">
								</div>
								<div>
									<label for="dateclosed-input"><?= $LANG['DATE_CLOSED'] ?>:</label>
									<input id="dateclosed-input" name="dateclosed" type="date" value="<?= $loanArr['dateclosed'] ?>">
								</div>
							</div>
							<div class="formRow-div">
								<div style="width:100%;">
									<label for="invoicemessageown-text"><?= $LANG['ADD_INV_MESSAGE'] ?>:</label>
									<textarea id="invoicemessageown-text" name="invoicemessageown" rows="5" style="width:100%;resize:vertical;"><?= $loanArr['invoicemessageown'] ?></textarea>
								</div>
							</div>
							<div class="formRow-div">
								<input name="collid" type="hidden" value="<?= $collid ?>" />
								<input name="loanid" type="hidden" value="<?= $loanId ?>" />
								<button name="formsubmit" type="submit" value="Save Outgoing"><?= $LANG['SAVE'] ?></button>
							</div>
						</fieldset>
					</form>
					<?php

					//Following variables are used within reportsinclude.php, with different values when used on different pages
					$loanType = 'out';
					$identifier = $loanId;
					include('reportsinclude.php');

					//Following variables are used within attachmentinclude.php
					$attachmentAction = 'outgoing.php';
					$pathVariable = '&loanid=' . $loanId;
					include('attachmentinclude.php');
					?>
					<div style="margin:20px"><b>&lt;&lt; <a href="index.php?collid=<?= $collid ?>">Return to Loan Index Page</a></b></div>
				</div>
				<div id="outloandeldiv">
					<form name="deloutloanform" action="index.php" method="post" onsubmit="return confirm('Are you sure you want to permanently delete this loan?')">
						<fieldset>
							<legend><?= $LANG['DEL_OUTGOING_LOAN'] ?></legend>
							<?php
							if($specimenTotal){
								?>
								<div style=";margin-bottom:15px;">
									<?= $LANG['CANNOT_DEL_LOAN'] ?>
								</div>
								<?php
							}
							?>
							<button class="button-danger" name="formsubmit" type="submit" value="Delete Loan" <?php if($specimenTotal) echo 'DISABLED' ?>><?= $LANG['DELETE_LOAN'] ?></button>
							<input name="collid" type="hidden" value="<?= $collid ?>" />
							<input name="loanid" type="hidden" value="<?= $loanId ?>" />
						</fieldset>
					</form>
				</div>
			</div>
			<?php
		}
		else{
			if(!$isEditor) echo '<h2>' . $LANG['NOT_AUTHORIZED'] . '</h2>';
			else echo '<h2>' . $LANG['UNKNOWN_ERROR'] . '</h2>';
		}
		?>
	</div>
	<?php
	include($SERVER_ROOT . '/includes/footer.php');
	?>
</body>
</html>
