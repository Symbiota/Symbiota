<?php
include_once(__DIR__ . '/../../config/symbini.php');
include_once($SERVER_ROOT . '/classes/OccurrenceLoans.php');
include_once($SERVER_ROOT . '/classes/utilities/Language.php');
include_once($SERVER_ROOT . '/classes/utilities/Sanitize.php');

Language::load('collections/loans/loan_langs');
header('Content-Type: text/html; charset=' . $CHARSET);

$collid = isset($_REQUEST['collid']) ? Sanitize::int($_REQUEST['collid']) : 0;
$searchTerm = array_key_exists('searchterm',$_POST)?$_POST['searchterm']:'';
$displayAll = array_key_exists('displayall', $_POST) ? Sanitize::int($_POST['displayall']) : 0;
$tabIndex = array_key_exists('tabindex', $_REQUEST) ? Sanitize::int($_REQUEST['tabindex']) : 0;
$formSubmit = array_key_exists('formsubmit',$_POST)?$_POST['formsubmit']:'';

if(!$SYMB_UID) header('Location: ' . $CLIENT_ROOT . '/profile/index.php?refurl=../collections/loans/index.php?collid=' . $collid);

$loanManager = new OccurrenceLoans();
$loanManager->setCollId($collid);
$isEditor = $loanManager->isEditor();

$statusStr = '';
if($isEditor){
	if($formSubmit){
		if($formSubmit == 'Delete Loan'){
			if($loanManager->deleteLoan($_POST['loanid'])){
				$statusStr = 'Loan deleted successfully!';
			}
		}
		elseif($formSubmit == 'Delete Exchange'){
			if($loanManager->deleteExchange($_POST['exchangeid'])){
				$statusStr = 'Exchange deleted successfully!';
			}
		}
		elseif($formSubmit == 'Save Incoming'){
			$statusStr = $loanManager->editLoanIn($_POST);
		}
	}
}
?>
<!DOCTYPE html>
<html lang="<?= $LANG_TAG ?>">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=<?= $CHARSET;?>">
	<title><?= $DEFAULT_TITLE . ' ' . $LANG['LOAN_MANAGE'] ?></title>
	<link href="<?= $CSS_BASE_PATH ?>/jquery-ui.css" type="text/css" rel="stylesheet">
	<?php
	include_once($SERVER_ROOT . '/includes/head.php');
	?>
	<script src="<?= $CLIENT_ROOT ?>/js/jquery-3.7.1.min.js" type="text/javascript"></script>
	<script src="<?= $CLIENT_ROOT ?>/js/jquery-ui.min.js" type="text/javascript"></script>
	<script type="text/javascript">
		var tabIndex = <?= $tabIndex ?>;

		function verifyLoanInAddForm(f){
			if(f.iidowner.options[f.iidowner.selectedIndex].value == 0){
				alert("<?= $LANG['SEL_INSTITUTION'] ?>");
				return false;
			}
			if(f.loanidentifierborr.value == ""){
				alert("<?= $LANG['ENTER_LOAN_ID'] ?>");
				return false;
			}
			$.ajax({
				method: "POST",
				data: { ident: f.loanidentifierborr.value, collid: f.collid.value, type: "in" },
				dataType: "text",
				url: "rpc/identifierCheck.php"
			})
			.done(function(retCode) {
				if(retCode == 1) alert("<?= $LANG['ID_EXISTS'] ?>");
				else f.submit();
			});
			return false;
		}

		function verfifyLoanOutAddForm(f){
			if(f.reqinstitution.options[f.reqinstitution.selectedIndex].value == 0){
				alert("<?= $LANG['SEL_INSTITUTION'] ?>");
				return false;
			}
			if(f.loanidentifierown.value == ""){
				alert("<?= $LANG['ENTER_LOAN_ID'] ?>");
				return false;
			}
			$.ajax({
				method: "POST",
				data: { ident: f.loanidentifierown.value, collid: f.collid.value, type: "out" },
				dataType: "text",
				url: "rpc/identifierCheck.php"
			})
			.done(function(retCode) {
				if(retCode == 1) alert("<?= $LANG['ID_EXISTS'] ?>");
				else f.submit();
			});
			return false;
		}

		function verfifyExchangeAddForm(f){
			if(f.iid.options[f.iid.selectedIndex].value == 0){
				alert("<?= $LANG['SEL_INSTITUTION'] ?>");
				return false;
			}
			if(f.identifier.value == ""){
				alert("<?= $LANG['ENTER_EX_ID'] ?>");
				return false;
			}
			$.ajax({
				method: "POST",
				data: { ident: f.identifier.value, collid: f.collid.value, type: "ex" },
				dataType: "text",
				url: "rpc/identifierCheck.php"
			})
			.done(function(retCode) {
				if(retCode == 1) alert("<?= $LANG['ID_EXISTS'] ?>");
				else f.submit();
			});
			return false;
		}

		function displayNewLoanOut(){
			if(document.getElementById("loanoutToggle")){
				toggle('newloanoutdiv');
			}
			var f = document.newloanoutform;
			if(f.loanidentifierown.value == ""){
				generateNewId(f.collid.value,f.loanidentifierown,"out");
			}
		}

		function displayNewLoanIn(){
			if(document.getElementById("loaninToggle")){
				toggle('newloanindiv');
			}
			var f = document.newloaninform;
			if(f.loanidentifierborr.value == ""){
				generateNewId(f.collid.value,f.loanidentifierborr,"in");
			}
		}

		function displayNewExchange(){
			if(document.getElementById("exchangeToggle")){
				toggle('newexchangediv');
			}
			var f = document.newexchangegiftform;
			if(f.identifier.value == ""){
				generateNewId(f.collid.value,f.identifier,"ex");
			}
		}

		function generateNewId(collId,targetObj,idType){
			$.ajax({
				method: "POST",
				data: { idtype: idType, collid: collId },
				dataType: "text",
				url: "rpc/generateNextID.php"
			})
			.done(function(retID) {
				targetObj.value = retID;
			})
			.fail(function() {
				alert("<?= $LANG['GENERATION_ID_FAILED'] ?>");
			});
		}
	</script>
	<script type="text/javascript" src="../../js/symb/collections.loans.js?ver=2"></script>
	<style>
		fieldset{ padding:10px; }
		fieldset legend{ font-weight:bold }
		.important{ color: red; }
	</style>
</head>
<body>
	<?php
	$displayLeftMenu = false;
	include($SERVER_ROOT . '/includes/header.php');
	?>
	<div class='navpath'>
		<a href='../../index.php'><?= $LANG['HOME'] ?></a> &gt;&gt;
		<a href="../misc/collprofiles.php?collid=<?= $collid ?>&emode=1"><?= $LANG['COL_MNG_MENU'] ?></a> &gt;&gt;
		<a href="index.php?collid=<?= $collid ?>"><b><?= $LANG['LOAN_INDEX'] ?></b></a>
	</div>
	<!-- This is inner text! -->
	<div role="main" id="innertext">
		<h1 class="page-heading"><?= $LANG['LOAN_MANAGE'] ?></h1>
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
			?>
			<div id="tabs" style="margin:0px;">
			    <ul>
					<li><a href="#loanoutdiv"><span><?= $LANG['OUTGOING_LOANS'] ?></span></a></li>
					<li><a href="#loanindiv"><span><?= $LANG['INCOMING_LOANS'] ?></span></a></li>
					<li><a href="exchangetab.php?collid=<?= $collid ?>"><span><?= $LANG['GIFTS_EX'] ?></span></a></li>
				</ul>
				<div id="loanoutdiv" style="">
					<div style="float:right;">
						<form name='optionform' action='index.php' method='post'>
							<fieldset>
								<legend><?= $LANG['OPTIONS'] ?></legend>
								<div>
									<b><label for="search-loanout"><?= $LANG['SEARCH'] ?></label> </b>
									<input type="text" id="search-loanout" autocomplete="off" name="searchterm" value="<? Sanitize::outString($searchTerm) ?>" size="20" />
								</div>
								<div>
									<input type="radio" name="displayall" value="0"<?= ($displayAll==0?'checked':'');?> aria-label="<?= $LANG['DISP_OUTSTANDING'] ?>" />
									<?= $LANG['DISP_OUTSTANDING'] ?>
								</div>
								<div>
									<input type="radio" name="displayall" value="1"<?= ($displayAll?'checked':'');?> aria-label="<?= $LANG['DISP_ALL'] ?>" />
									<?= $LANG['DISP_ALL'] ?>
								</div>
								<div style="float:right;">
									<input type="hidden" name="collid" value="<?= $collid ?>" />
									<button type="submit" name="formsubmit" value="Refresh List"><?= $LANG['REFRESH_LIST'] ?></button>
								</div>
							</fieldset>
						</form>
					</div>
					<?php
					$loanOutList = $loanManager->getLoanOutList($searchTerm,$displayAll);
					Sanitize::out($loanOutList);
					if($loanOutList){
						?>
						<div id="loanoutToggle" style="float:right;margin:10px;">
							<a href="#" onclick="displayNewLoanOut();">
								<img src="../../images/add.png" style="width:1.5em;" title="<?= $LANG['CREATE_NEW_LOAN'] ?>" alt="<?= $LANG['CREATE_NEW_LOAN'] ?>" aria-label="<?= $LANG['CREATE_A_NEW_LOAN'] ?>"  />
							</a>
						</div>
						<?php
					}
					?>
					<div id="newloanoutdiv" style="display:<?= ($loanOutList || $searchTerm?'none':'block') ?>;">
						<form name="newloanoutform" action="outgoing.php" method="post" onsubmit="return verfifyLoanOutAddForm(this);">
							<fieldset>
								<legend><?= $LANG['CREATE_OUTGOING'] ?></legend>
								<div style="padding-top:4px;float:left;">
									<span>
										<?= $LANG['ENTERED_BY'] ?>:
									</span><br />
									<span>
										<input type="text" autocomplete="off" name="createdbyown" maxlength="32" style="width:100px;" value="<?= $PARAMS_ARR['un'] ?>" title="<?= $LANG['ENTERED_BY'] ?>" aria-label="<?= $LANG['SUBMITTED_BY'] ?>" />
									</span>
								</div>
								<div style="padding-top:15px;float:right;">
									<span>
										<b><label for="loanidentifierown"><?= $LANG['LOAN_ID'] ?></label> </b>
										<input type="text" id="loanidentifierown" autocomplete="off" name="loanidentifierown" maxlength="255" style="width:120px;border:2px solid black;text-align:center;font-weight:bold;color:black;" value="" />
									</span>
								</div>
								<div style="clear:both;padding-top:6px;float:left;">
									<span>
										<?= $LANG['SEND_INSTITUTION'] ?>:
									</span><br />
									<span>
										<select name="reqinstitution" style="width:400px;" aria-label="<?= $LANG['SEND_INSTITUTION'] ?>" >
											<option value=""><?= $LANG['SEL_INST'] ?></option>
											<option value="">------------------------------------------</option>
											<?php
											$instArr = $loanManager->getInstitutionArr();
											foreach($instArr as $k => $v){
												echo '<option value="' . $k . '">' . Sanitize::outString($v) . '</option>';
											}
											?>
										</select>
									</span>
									<span>
										<a href="../misc/institutioneditor.php?emode=1" target="_blank" title="<?= $LANG['ADD_NEW_INST'] ?>" aria-label="<?= $LANG['ADD_A_NEW_INST'] ?>">
											<img src="../../images/add.png" style="width:1.2em;" alt="<?= $LANG['ADD_NEW_INST'] ?>" />
										</a>
									</span>
								</div>
								<div style="clear:both;padding-top:8px;float:right;">
									<input name="collid" type="hidden" value="<?= $collid ?>" />
									<input name="formsubmit" type="hidden" value="createLoanOut" />
									<button name="submitButton" type="submit"><?= $LANG['CREATE_LOAN'] ?></button>
								</div>
							</fieldset>
						</form>
					</div>
					<?php
					if(!$loanOutList) echo '<script type="text/javascript">displayNewLoanOut();</script>';
					?>
					<div>
						<?php
						if($loanOutList){
							echo '<ul>';
							foreach($loanOutList as $k => $loanArr){
								$targetCollid = $collid;
								if(isset($loanArr['isexternal'])) $targetCollid = $loanArr['isexternal'];

								// Loan has a due date and is not closed
								$due = '';
								if ($loanArr['datedue'] && !$loanArr['dateclosed']) {
									// Test whether the loan is overdue
									$overdue = strtotime($loanArr['datedue']) - time() < 0;

									// construct due date string
									$due = ' (<span class="' . ($overdue?'important':'') . '">' . $LANG['DUE'] . ': ' . $loanArr['datedue'] . '</span>)';
								}

								echo '<li>';
								echo '<a href="outgoing.php?collid=' . $targetCollid . '&loanid=' . $k . '">' . $loanArr['loanidentifierown'] . ' <img src="../../images/edit.png" style="width:1.2em"  /></a> ';
								if(isset($loanArr['isexternal'])) echo '<span style="color:orange">' . $LANG['EXTERNAL_COLL'] . '</span>';
								echo ': ' . ($loanArr['institutioncode'] ? $loanArr['institutioncode'] : ($loanArr['institutionname'] ? $loanArr['institutionname'] : '[no name]'));
								echo ' (' . $loanArr['forwhom'] . ') - ' . ($loanArr['dateclosed']? $LANG['CLOSED'] . ': ' . $loanArr['dateclosed']:'<b>' . $LANG['OPEN'] . '</b>');
								echo ($loanArr['dateclosed'] ? '' : ($loanArr['datedue'] ? $due : ''));
								echo '</li>';
							}
							echo '</ul>';
						}
						else{
							echo '<div style="font-size:120%;margin:20px;">';
							if($searchTerm) echo $LANG['NO_OUTGOING_LOANS'];
							else echo $LANG['NO_OUTGOING_LOANS_REG'];
							echo '</div>';
						}
						?>
					</div>
					<div style="clear:both;">&nbsp;</div>
				</div>
				<div id="loanindiv" style="">
					<div style="float:right;">
						<form name='optionform' action='index.php' method='post'>
							<fieldset>
								<legend><?= $LANG['OPTIONS'] ?></legend>
								<div>
									<b><label for="search-loanin"><?= $LANG['SEARCH'] ?></label> </b>
									<input type="text" id="search-loanin" autocomplete="off" name="searchterm" value="<?= Sanitize::outString($searchTerm) ?>" size="20" />
								</div>
								<div>
									<input type="radio" name="displayall" value="0"<?= ($displayAll==0 ? 'checked' : '') ?> aria-label="<?= $LANG['DISP_OUTSTANDING'] ?>" />
									<?= $LANG['DISP_OUTSTANDING'] ?>
								</div>
								<div>
									<input type="radio" name="displayall" value="1"<?= ($displayAll ? 'checked' : '') ?> aria-label="<?= $LANG['DISP_ALL'] ?>" />
									<?= $LANG['DISP_ALL'] ?>
								</div>
								<div style="float:right;">
									<input type="hidden" name="collid" value="<?= $collid ?>" />
									<input type="hidden" name="tabindex" value="1" />
									<button type="submit" name="formsubmit" value="Refresh List"><?= $LANG['REFRESH_LIST'] ?></button>
								</div>
							</fieldset>
						</form>
					</div>
					<?php
					$loansOnWay = $loanManager->getLoanOnWayList();
					Sanitize::out($loansOnWay);
					$loanInList = $loanManager->getLoanInList($searchTerm, $displayAll);
					Sanitize::out($loanInList);
					?>
					<div id="loaninToggle" style="float:right;margin:10px;">
						<a href="#" onclick="displayNewLoanIn();">
							<img src="../../images/add.png" style="width:1.5em;"  title="<?= $LANG['CREATE_NEW_LOAN'] ?>" alt="<?= $LANG['CREATE_NEW_LOAN'] ?>" aria-label="<?= $LANG['CREATE_A_NEW_LOAN'] ?>" />
						</a>
					</div>
					<div id="newloanindiv" style="display:<?= (($loanInList || $loansOnWay || $searchTerm)?'none':'block') ?>;">
						<form name="newloaninform" action="incoming.php" method="post" onsubmit="return verifyLoanInAddForm(this);">
							<fieldset>
								<legend><?= $LANG['NEW_INCOMING_LOAN'] ?></legend>
								<div style="padding-top:4px;float:left;">
									<span>
										<?= $LANG['ENTERED_BY'] ?>:
									</span><br />
									<span>
										<input type="text" autocomplete="off" name="createdbyborr" maxlength="32" style="width:100px;" value="<?= $PARAMS_ARR['un'] ?>" aria-label="<?= $LANG['ENTERED_BY'] ?>" />
									</span>
								</div>
								<div style="padding-top:15px;float:right;">
									<span>
										<b><label for="loanidentifierborr"><?= $LANG['LOAN_ID'] ?></label>: </b>
										<input type="text" id="loanidentifierborr" autocomplete="off" name="loanidentifierborr" maxlength="255" style="width:120px;border:2px solid black;text-align:center;font-weight:bold;color:black;" value="" />
									</span>
								</div>
								<div style="clear:both;padding-top:6px;float:left;">
									<span>
										<?= $LANG['SENT_FROM'] ?>:
									</span><br />
									<span>
										<select name="iidowner" style="width:400px;" aria-label="<?= $LANG['SENT_FROM'] ?>">
											<option value="0"><?= $LANG['SEL_INST'] ?></option>
											<option value="0">------------------------------------------</option>
											<?php
											$instArr = $loanManager->getInstitutionArr();
											foreach($instArr as $k => $v){
												echo '<option value="' . $k . '">' . Sanitize::outString($v) . '</option>';
											}
											?>
										</select>
									</span>
									<span>
										<a href="../misc/institutioneditor.php?emode=1" target="_blank" title="<?= $LANG['ADD_NEW_INST'] ?>" aria-label="<?= $LANG['ADD_A_NEW_INST'] ?>">
											<img src="../../images/add.png" style="width:1.2em;" alt="<?= $LANG['ADD_NEW_INST'] ?>" />
										</a>
									</span>
								</div>
								<div style="clear:both;padding-top:8px;float:right;">
									<input name="collid" type="hidden" value="<?= $collid ?>" />
									<input type="hidden" name="tabindex" value="1" />
									<input name="formsubmit" type="hidden" value="createLoanIn" />
									<button name="submitbutton" type="submit" value="Create Loan In"><?= $LANG['CREATE_LOAN'] ?></button>
								</div>
							</fieldset>
						</form>
					</div>
					<div>
						<?php
						if($loanInList){
							echo '<ul>';
							foreach($loanInList as $k => $loanArr){

								// Loan has a due date and is not closed
								$due = '';
								if ($loanArr['datedue'] && !$loanArr['dateclosed']) {
									// Test whether the loan is overdue
									$overdue = strtotime($loanArr['datedue']) - time() < 0;

									// construct due date string
									$due = ' (<span class="' . ($overdue?'important':'') . '">' . $LANG['DUE'] . ': ' . $loanArr['datedue'] . '</span>)';
								}
								echo '<li>';
								echo '<a href="incoming.php?collid=' . $collid . '&loanid=' . $k . '">' . $loanArr['loanidentifierborr'] . ' <img src="../../images/edit.png" style="width:1.2em" /></a>: ';
								echo ($loanArr['institutioncode'] ? $loanArr['institutioncode'] : ($loanArr['institutionname'] ? $loanArr['institutionname'] : '[' . $LANG['NO_NAME'] . ']'));
								echo ' (' . $loanArr['forwhom'] . ') - ' . ($loanArr['dateclosed'] ? $LANG['CLOSED'] . ': ' . $loanArr['dateclosed'] : '<b>' . $LANG['OPEN'] . '</b>');
								echo ($loanArr['dateclosed'] ? '' : ($loanArr['datedue'] ? $due : ''));
								echo '</li>';
							}
							echo '</ul>';
						}
						else{
							echo '<div style="font-size:120%;margin:20px;">';
							if($searchTerm) echo $LANG['NO_LOANS'];
							else echo $LANG['NO_LOANS_RECD'];
							echo '</div>';
						}
						?>
					</div>
					<div style="margin-top:50px">
						<?php
						if($loansOnWay){
							echo '<h3>' . $LANG['LOANS_TO_CHECK_IN'] . '</h3>';
							echo '<ul>';
							foreach($loansOnWay as $k => $loanArr){
								echo '<li>';
								echo '<a href="incoming.php?collid=' . $collid . '&loanid=' . $k . '">';
								echo $loanArr['loanidentifierown'];
								echo ' from ' . $loanArr['collectionname'] . '</a>';
								echo '</li>';
							}
							echo '</ul>';
						}
						?>
					</div>
					<div style="clear:both;">&nbsp;</div>
				</div>
			</div>
			<?php
		}
		else{
			if(!$isEditor) echo '<h2>' . $LANG['NOT_AUTH_LOANS'] . '</h2>';
			else echo '<h2>' . $LANG['UNKNOWN_ERROR'] . '</h2>';
		}
		?>
	</div>
	<?php
	include($SERVER_ROOT . '/includes/footer.php');
	?>
</body>
</html>
