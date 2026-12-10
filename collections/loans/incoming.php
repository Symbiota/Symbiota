<?php
include_once(__DIR__ . '/../../config/symbini.php');
include_once($SERVER_ROOT . '/classes/OccurrenceLoans.php');
include_once($SERVER_ROOT . '/classes/utilities/Language.php');
include_once($SERVER_ROOT . '/classes/utilities/Sanitize.php');

Language::load('collections/loans/loan_langs');

header("Content-Type: text/html; charset=".$CHARSET);
if(!$SYMB_UID) header('Location: ' . $CLIENT_ROOT . '/profile/index.php?refurl=../collections/loans/incoming.php?' . htmlspecialchars($_SERVER['QUERY_STRING'], ENT_QUOTES));

$collid = array_key_exists('collid', $_REQUEST) ? Sanitize::int($_REQUEST['collid']) : 0;
$loanId = array_key_exists('loanid', $_REQUEST) ? Sanitize::int($_REQUEST['loanid']) : 0;
$loanIdborr = array_key_exists('loanidentifierborr', $_REQUEST) ? Sanitize::int($_REQUEST['loanidentifierborr']) : 0;
$tabIndex = array_key_exists('tabindex', $_REQUEST) ? Sanitize::int($_REQUEST['tabindex']) : 0;
$formSubmit = array_key_exists('formsubmit', $_REQUEST) ? $_REQUEST['formsubmit'] : '';

$isEditor = 0;
if($SYMB_UID && $collid){
	if($IS_ADMIN || (array_key_exists('CollAdmin', $USER_RIGHTS) && in_array($collid, $USER_RIGHTS['CollAdmin']))
		|| (array_key_exists('CollEditor', $USER_RIGHTS) && in_array($collid, $USER_RIGHTS['CollEditor']))){
		$isEditor = 1;
	}
}

$loanManager = new OccurrenceLoans();
if($collid) $loanManager->setCollId($collid);

$statusStr = '';
if($isEditor){
	if($formSubmit){
		if($formSubmit == 'createLoanIn'){
			$loanId = $loanManager->createNewLoanIn($_POST);
			if(!$loanId) $statusStr = $loanManager->getErrorMessage();
		}
		elseif($formSubmit == 'Save Incoming'){
			$statusStr = $loanManager->editLoanIn($_POST);
		}
		elseif ($formSubmit == "delAttachment") {
			// Delete correspondence attachment
			$attachID = Sanitize::int($_REQUEST['attachid']);
			if($attachID) $loanManager->deleteAttachment($attachID);
			$statusStr = $loanManager->getErrorMessage();
		}
		elseif ($formSubmit == "saveAttachment") {
			// Save correspondence attachment
			if (array_key_exists('uploadfile',$_FILES)) $loanManager->uploadAttachment($collid, 'loan', $loanId, $loanIdborr, $_POST['uploadtitle'], $_FILES['uploadfile']);
			$statusStr = $loanManager->getErrorMessage();
		}
	}
}
?>
<!DOCTYPE html>
<html lang="<?= $LANG_TAG ?>">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=<?= $CHARSET;?>">
	<title><?= $DEFAULT_TITLE . ': ' . $LANG['INCOMING_LOAN_MANAGE'] ?></title>
	<link href="<?= $CSS_BASE_PATH ?>/jquery-ui.css" type="text/css" rel="stylesheet">
	<?php
	include_once($SERVER_ROOT . '/includes/head.php');
	?>
	<script src="<?= $CLIENT_ROOT ?>/js/jquery-3.7.1.min.js" type="text/javascript"></script>
	<script src="<?= $CLIENT_ROOT ?>/js/jquery-ui.min.js" type="text/javascript"></script>
	<script type="text/javascript">
		var tabIndex = <?= $tabIndex ?>;

		function verifyLoanInEditForm(f){
			var submitStatus = true;
			$("#editLoanInForm input[type=date]").each(function() {
				//Need for Safari browser which doesn't support date input types
				if(this.value != ""){
					var validFormat = /^\s*\d{4}-\d{2}-\d{2}\s*$/ //Format: yyyy-mm-dd
					if(!validFormat.test(this.value)){
						alert("<?= $LANG['DATE_EXAMPLE'] ?>"+this.name+"<?= $LANG['VALUES_FORMAT'] ?>");
						submitStatus = false;
					}
				}
			});
			if(f.iidowner.options[f.iidowner.selectedIndex].value == 0){
				alert("<?= $LANG['SEL_INSTITUTION'] ?>");
				submitStatus = false;
			}
			if(f.loanidentifierown.value == ""){
				alert("<?= $LANG['ENTER_LOAN_NO'] ?>");
				submitStatus = false;
			}
			return submitStatus;
		}
	</script>
	<script type="text/javascript" src="../../js/symb/collections.loans.js?ver=2"></script>
	<style>
		fieldset{ padding:15px; margin:15px }
		fieldset legend{ font-weight:bold }
	</style>
</head>
<body>
	<?php
	$displayLeftMenu = false;
	include($SERVER_ROOT . '/includes/header.php');
	?>
	<div class="navpath">
		<a href='../../index.php'>Home</a> &gt;&gt;
		<a href="../misc/collprofiles.php?collid=<?= $collid ?>&emode=1"><?= $LANG['COL_MNG_MENU'] ?></a> &gt;&gt;
		<a href="index.php?tabindex=1&collid=<?= $collid ?>"><?= $LANG['LOAN_INDEX'] ?></a> &gt;&gt;
		<a href="incoming.php?collid=<?= $collid . '&loanid=' . $loanId ?>"><b><?= $LANG['INCOMING_LOAN_MANAGE'] ?></b></a>
	</div>
	<!-- This is inner text! -->
	<div role="main" id="innertext">
		<h1 class="page-heading"><?= $LANG['INCOMING_LOAN_MANAGE'] ?></h1>
		<?php
		if($isEditor && $collid){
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
			$specList = $loanManager->getSpecimenList($loanId);
			Sanitize::out($specList);
			?>
			<div id="tabs" style="margin:0px;">
			    <ul>
					<li><a href="#loandiv"><span><?= $LANG['LOAN_DETAILS'] ?></span></a></li>
					<?php
					if($specList){
						?>
						<li><a href="#specdiv"><span><?= $LANG['SPECIMENS'] ?></span></a></li>
						<?php
					}
					?>
					<li><a href="#inloandeldiv"><span><?= $LANG['ADMIN'] ?></span></a></li>
				</ul>
				<div id="loandiv">
					<?php
					$loanArr = $loanManager->getLoanInDetails($loanId);
					Sanitize::out($loanArr);
					?>
					<form id="editLoanInForm" name="editloanform" action="incoming.php" method="post" onsubmit="return verifyLoanInEditForm(this)">
						<fieldset>
							<legend><?= $LANG['LOAN_IN_DETAILS'] ?></legend>
							<div style="padding-top:18px;float:left;">
								<span>
									<b><?= $LANG['LOAN_NUMBER'] ?>:</b> <input type="text" autocomplete="off" name="loanidentifierborr" maxlength="255" style="width:120px;border:2px solid black;text-align:center;font-weight:bold;color:black;" value="<?= ($loanArr['loanidentifierborr']?$loanArr['loanidentifierborr']:$loanArr['loanidentifierown']) ?>" />
								</span>
							</div>
							<div style="margin-left:20px;padding-top:4px;float:left;">
								<span>
									<?= $LANG['ENTERED_BY'] ?>:
								</span><br />
								<span>
									<?php
									$enteredBy = '';
									if($loanArr){
										if(!empty($loanArr['createdbyown'])) $enteredBy = $loanArr['createdbyown'];
										elseif(!empty($loanArr['createdbyborr'])) $enteredBy = $loanArr['createdbyborr'];
									}
									else $enteredBy = $PARAMS_ARR['un'];
									?>
									<input type="text" autocomplete="off" name="createdbyborr" maxlength="32" style="width:100px;" value="<?= $enteredBy ?>" disabled />
								</span>
							</div>
							<div style="margin-left:20px;padding-top:4px;float:left;">
								<span>
									<?= $LANG['PROCESSED_BY'] ?>:
								</span><br />
								<span>
									<input type="text" autocomplete="off" name="processedbyborr" maxlength="32" style="width:100px;" value="<?= $loanArr['processedbyborr'] ?>" onchange=" " />
								</span>
							</div>
							<div style="margin-left:20px;padding-top:4px;float:left;">
								<span>
									<?= $LANG['DATE_RECEIVED'] ?>:
								</span><br />
								<span>
									<input type="date" name="datereceivedborr" value="<?= $loanArr['datereceivedborr'] ?>" onchange="checkDate(this)" />
								</span>
							</div>
							<div style="margin-left:20px;padding-top:4px;float:left;">
								<span>
									<?= $LANG['DATE_DUE'] ?>:
								</span><br />
								<span>
									<input type="date" name="datedue" value="<?= $loanArr['datedue'] ?>" <?= ($loanArr['collidown']?'disabled':'') ?> onchange="checkDate(this)" />
								</span>
							</div>
							<div style="padding-top:8px;float:left;">
								<div style="float:left;">
									<span>
										<?= $LANG['SENT_FROM'] ?>:
									</span><br />
									<span>
										<select name="iidowner">
											<option value="">-------------------------------------------</option>
											<?php
											$instArr = $loanManager->getInstitutionArr();
											foreach($instArr as $k => $v){
												echo '<option value="' . $k . '" ' . ($loanArr['iidowner']==$k?'SELECTED':'') . '>' . Sanitize::outString($v) . '</option>';
											}
											?>
										</select>
									</span>
								</div>
							</div>
							<div style="padding-top:8px;float:left;">
								<div style="float:left;margin-right:40px;">
									<span>
										<?= $LANG['SENDERS_LOAN_NUMBER'] ?>:
									</span><br />
									<span>
										<input type="text" autocomplete="off" name="loanidentifierown" maxlength="255" style="width:160px;border:2px solid black;text-align:center;font-weight:bold;color:black;" value="<?= $loanArr['loanidentifierown'] ?>" <?= ($loanArr['collidown']?'disabled':'') ?> />
									</span>
								</div>
								<div style="float:left;margin-right:40px;">
									<span>
										<?= $LANG['REQUESTED_FOR'] ?>:
									</span><br />
									<span>
										<input type="text" autocomplete="off" name="forwhom" maxlength="32" style="width:180px;" value="<?= $loanArr['forwhom'] ?>" onchange=" " />
									</span>
								</div>
								<div style="float:left;">
									<span>
										<b><?= $LANG['TOTAL_SPECIMENS'] ?>:</b><br />
										<input type="text" autocomplete="off" name="numspecimens" maxlength="32" style="width:150px;border:2px solid black;text-align:center;font-weight:bold;color:black;" value="<?= ($loanArr['collidown']?count($specList):$loanArr['numspecimens']) ?>" <?= ($loanArr['collidown']?'disabled':'') ?> />
									</span>
								</div>
							</div>
							<div style="padding-top:8px;clear:both;">
								<div style="float:left;">
									<span>
										<?= $LANG['LOAN_DESCRIPTION'] ?>:
									</span><br />
									<span>
										<textarea name="description" rows="10" style="width:320px;resize:vertical;" <?= ($loanArr['collidown']?'disabled="disabled"':'') ?> ><?= $loanArr['description'] ?></textarea>
									</span>
								</div>
								<div style="margin-left:20px;float:left;">
									<span>
										<?= $LANG['NOTES'] ?>:
									</span><br />
									<span>
										<textarea name="notes" rows="10" style="width:320px;resize:vertical;" <?= ($loanArr['collidown']?'disabled="disabled"':'') ?> ><?= $loanArr['notes'] ?></textarea>
									</span>
								</div>
							</div>
							<div style="width:100%;padding-top:8px;float:left;">
								<hr />
							</div>
							<div style="padding-top:8px;float:left;">
								<div style="float:left;">
									<span>
										<?= $LANG['DATE_RETURNED'] ?>:
									</span><br />
									<span>
										<input type="date" name="datesentreturn" value="<?= $loanArr['datesentreturn'] ?>" onchange="checkDate(this)" />
									</span>
								</div>
								<div style="margin-left:40px;float:left;">
									<span>
										<?= $LANG['RET_PROCESSED_BY'] ?>:
									</span><br />
									<span>
										<input type="text" autocomplete="off" name="processedbyreturnborr" maxlength="32" style="width:100px;" value="<?= $loanArr['processedbyreturnborr'] ?>" />
									</span>
								</div>
								<div style="margin-left:40px;float:left;">
									<span>
										<?= $LANG['NO_BOXES'] ?>:
									</span><br />
									<span>
										<input type="text" autocomplete="off" name="totalboxesreturned" maxlength="32" style="width:50px;" value="<?= $loanArr['totalboxesreturned'] ?>" />
									</span>
								</div>
								<div style="margin-left:40px;float:left;">
									<span>
										<?= $LANG['SHIPPING_SERVICE'] ?>:
									</span><br />
									<span>
										<input type="text" autocomplete="off" name="shippingmethodreturn" maxlength="32" style="width:180px;" value="<?= $loanArr['shippingmethodreturn'] ?>" />
									</span>
								</div>
								<div style="margin-left:40px;float:left;">
									<span>
										<?= $LANG['DATE_CLOSED'] ?>:
									</span><br />
									<span>
										<input type="date" name="dateclosed" value="<?= $loanArr['dateclosed'] ?>" <?= ($loanArr['collidown']?'disabled':'') ?> onchange="checkDate(this)" />
									</span>
								</div>
							</div>
							<div style="padding-top:8px;float:left;">
								<div>
									<?= $LANG['ADD_INV_MESSAGE'] ?>:
								</div>
								<div>
									<textarea name="invoicemessageborr" rows="5" style="width:700px;resize:vertical;" onchange=" "><?= $loanArr['invoicemessageborr'] ?></textarea>
								</div>
							</div>
							<div style="clear:both;padding-top:8px;">
								<input name="collid" type="hidden" value="<?= $collid ?>" />
								<input name="collidborr" type="hidden" value="<?= $collid ?>" />
								<input name="loanid" type="hidden" value="<?= $loanId ?>" />
								<button name="formsubmit" type="submit" value="Save Incoming"><?= $LANG['SAVE'] ?></button>
							</div>
						</fieldset>
					</form>
					<?php
					//Following variables are used within reportsinclude.php, with different values when used on different pages
					$specimenTotal = count($specList);
					$loanType = 'in';
					$identifier = $loanId;
					include('reportsinclude.php');

					//Following variables are used within attachmentinclude.php
					$attachmentAction = 'incoming.php';
					$pathVariable = '&loanid=' . $loanId;
					include('attachmentinclude.php');
					?>
					<div style="margin:20px"><b>&lt;&lt; <a href="index.php?collid=<?= $collid ?>"><?= $LANG['RETURN_LOAN_INDEX'] ?></a></b></div>
				</div>
				<?php
				if($specList){
					?>
					<div id="specdiv">
						<table class="styledtable" style="font-size:12px;">
							<tr>
								<th style="width:100px;text-align:center;"><?= $LANG['CATNO'] ?></th>
								<th style="width:375px;text-align:center;"><?= $LANG['DETAILS'] ?></th>
								<th style="width:75px;text-align:center;"><?= $LANG['DATE_RETURNED'] ?></th>
							</tr>
							<?php
							foreach($specList as $occid => $specArr){
								?>
								<tr>
									<td>
										<div style="float:right">
											<a href="#" onclick="openIndPopup(<?= $occid ?>); return false;"><img src="../../images/list.png" style="width:1.3em" title="<?= $LANG['OPEN_SPECIMEN_DETAILS'] ?>" /></a><br/>
										</div>
										<div style="float:right">
											<a href="#" onclick="openEditorPopup(<?= $occid ?>); return false;"><img src="../../images/edit.png" style="width:1.3em" title="<?= $LANG['OPEN_OCC_EDITOR'] ?>" /></a>
										</div>
										<?php
										if($specArr['catalognumber']) echo '<div>' . $specArr['catalognumber'] . '</div>';
										if(isset($specArr['othercatalognumbers'])) echo '<div>' . implode('; ',$specArr['othercatalognumbers']) . '</a></div>';
										?>
									</td>
									<td>
										<?php
										$loc = $specArr['locality'];
										if(strlen($loc) > 500) $loc = substr($loc,400);
										echo '<i>' . $specArr['sciname'] . '</i>; ';
										echo  $specArr['collector'] . '; ' . $loc;
										if($specArr['notes']) echo '<div class="notesDiv"><b>Notes:</b> ' . $specArr['notes'],'</div>';
										?>
									</td>
									<td><?= $specArr['returndate'] ?></td>
								</tr>
								<?php
							}
							?>
						</table>
					</div>
					<?php
				}
				?>
				<div id="inloandeldiv">
					<form name="delinloanform" action="index.php" method="post" onsubmit="return confirm('<?= $LANG['SURE_DEL_LOAN'] ?>')">
						<fieldset>
							<legend><?= $LANG['DEL_INC_LOAN'] ?></legend>
							<?php
							if($specList){
								?>
								<div style=";margin-bottom:15px;">
									<?= $LANG['REMOVE_SPECIMENS_TO_DEL'] ?>
								</div>
								<?php
							}
							?>
							<button class="button-danger" name="formsubmit" type="submit" value="Delete Loan" <?php if($specList) echo 'DISABLED' ?>><?= $LANG['DELETE_LOAN'] ?></button>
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
