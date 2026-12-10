<?php
include_once(__DIR__ . '/../../config/symbini.php');
include_once($SERVER_ROOT . '/classes/OccurrenceLoans.php');
include_once($SERVER_ROOT . '/classes/utilities/Language.php');
include_once($SERVER_ROOT . '/classes/utilities/Sanitize.php');

Language::load('collections/loans/loan_langs');

header("Content-Type: text/html; charset=".$CHARSET);
if(!$SYMB_UID) header('Location: '.$CLIENT_ROOT.'/profile/index.php?refurl=../collections/loans/exchange.php?' . htmlspecialchars($_SERVER['QUERY_STRING'], ENT_QUOTES));

$collid = array_key_exists('collid', $_REQUEST) ? Sanitize::int($_REQUEST['collid']) : 0;
$exchangeId = array_key_exists('exchangeid', $_REQUEST) ? Sanitize::int($_REQUEST['exchangeid']) : 0;
$identifier = array_key_exists('identifier', $_REQUEST) ? Sanitize::int($_REQUEST['identifier']) : 0;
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
		if($formSubmit == 'createExchange'){
			$exchangeId = $loanManager->createNewExchange($_POST);
			if(!$exchangeId) $statusStr = $loanManager->getErrorMessage();
		}
		elseif($formSubmit == 'Save Exchange'){
			$statusStr = $loanManager->editExchange($_POST);
		}
		elseif ($formSubmit == 'delAttachment') {
			// Delete correspondence attachment
			$attachID = Sanitize::int($_REQUEST['attachid']);
			if($attachID) $loanManager->deleteAttachment($attachID);
			$statusStr = $loanManager->getErrorMessage();
		}
		elseif ($formSubmit == 'saveAttachment') {
			// Save correspondence attachment
			if (array_key_exists('uploadfile',$_FILES)) $loanManager->uploadAttachment($collid, 'exch', $exchangeId, $identifier, $_POST['uploadtitle'], $_FILES['uploadfile']);
			$statusStr = $loanManager->getErrorMessage();
		}
	}
}
?>
<!DOCTYPE html>
<html lang="<?= $LANG_TAG ?>">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=<?= $CHARSET;?>">
	<title><?= $DEFAULT_TITLE . ': ' . $LANG['EXCHANGE_MNG'] ?></title>
	<link href="<?= $CSS_BASE_PATH ?>/jquery-ui.css" type="text/css" rel="stylesheet">
	<?php
	include_once($SERVER_ROOT.'/includes/head.php');
	?>
	<script src="<?= $CLIENT_ROOT ?>/js/jquery-3.7.1.min.js" type="text/javascript"></script>
	<script src="<?= $CLIENT_ROOT ?>/js/jquery-ui.min.js" type="text/javascript"></script>
	<script type="text/javascript">
		var tabIndex = <?= $tabIndex ?>;
	</script>
	<script src="<?= $CLIENT_ROOT ?>/js/symb/collections.loans.js?v=1" type="text/javascript"></script>
	<style>
		fieldset{ padding:15px; margin:15px }
		fieldset legend{ font-weight:bold }
	</style>
</head>
<body>
	<?php
	$displayLeftMenu = false;
	include($SERVER_ROOT.'/includes/header.php');
	?>
	<div class="navpath">
		<a href='../../index.php'>Home</a> &gt;&gt;
		<a href="../misc/collprofiles.php?collid=<?= $collid ?>&emode=1"><?= $LANG['COL_MNG_MENU'] ?></a> &gt;&gt;
		<a href="index.php?tabindex=2&collid=<?= $collid ?>"><?= $LANG['LOAN_INDEX'] ?></a> &gt;&gt;
		<a href="exchange.php?exchangeid=<?= $exchangeId ?>&collid=<?= $collid ?>"><b><?= $LANG['EXCHANGE_MNG'] ?></b></a>
	</div>
	<!-- This is inner text! -->
	<div role="main" id="innertext">
		<h1 class="page-heading"><?= $LANG['EXCHANGE_MNG'] ?></h1>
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
					<li><a href="#exchangedetaildiv"><span><?= $LANG['EXCHANGE_DETS'] ?></span></a></li>
					<li><a href="#exchangedeldiv"><span><?= $LANG['ADMIN'] ?></span></a></li>
				</ul>
				<div id="exchangedetaildiv" style="">
					<?php
					$exchangeArr = $loanManager->getExchangeDetails($exchangeId);
					Sanitize::out($exchangeArr);
					?>
					<form name="editexchangegiftform" action="exchange.php" method="post">
						<fieldset>
							<?php
							if($exchangeArr['transactiontype']=='Adjustment'){ ?>
								<legend><?= $LANG['EDIT_ADJ'] ?></legend>
								<div style="padding-top:4px;float:left;">
									<div style="padding-top:12px;float:left;">
										<span>
											<b><?= $LANG['TRANS_NO'] ?>:</b> <input type="text" autocomplete="off" name="identifier" maxlength="255" style="width:120px;border:2px solid black;text-align:center;font-weight:bold;color:black;" value="<?= $exchangeArr['identifier'] ?>" disabled />
										</span>
									</div>
									<div style="margin-left:40px;float:left;">
										<span>
											<?= $LANG['TRANS_TYPE'] ?>:
										</span><br />
										<span>
												<?php if($exchangeArr['transactiontype']=='Shipment'){ ?>
													<option value="Shipment" <?= ($exchangeArr['transactiontype']=='Shipment'?'SELECTED':'');?>><?= $LANG['SHIPMENT'] ?></option>
												<?php }
												if($exchangeArr['transactiontype']=='Adjustment'){ ?>
													<option value="Adjustment" <?= ($exchangeArr['transactiontype']=='Adjustment'?'SELECTED':'');?>><?= $LANG['ADJUSTMENT'] ?></option>
												<?php } ?>
											</select>
										</span>
									</div>
									<div style="margin-left:40px;float:left;">
										<span>
											<?= $LANG['ENTERED_BY'] ?>:
										</span><br />
										<span>
											<input type="text" autocomplete="off" name="createdby" maxlength="32" style="width:100px;" value="<?= $exchangeArr['createdby'] ?>" disabled />
										</span>
									</div>
								</div>
								<div style="padding-top:8px;float:left;">
									<div style="float:left;">
										<span>
											<?= $LANG['INSTITUTION'] ?>:
										</span>
										<span>
											<select name="iid" style="width:400px;" >
												<?php
												$instArr = $loanManager->getInstitutionArr();
												foreach($instArr as $k => $v){
													echo '<option value="' . $k.'" ' . ($k==$exchangeArr['iid']?'SELECTED':'') . '>' . Sanitize::outString($v) . '</option>';
												}
												?>
											</select>
										</span>
									</div>
									<div style="float:left;">
										<span style="margin-left:40px;">
											<b><?= $LANG['ADJ_AMOUNT'] ?>:</b> <input type="text" autocomplete="off" name="adjustment" maxlength="32" style="width:80px;" value="<?= $exchangeArr['adjustment'] ?>" />
										</span>
									</div>
								</div>
								<?php
							}
							else{
								?>
								<legend><?= $LANG['EDIT_GIFT_EX'] ?></legend>
								<div style="padding-top:4px;float:left;">
									<div style="padding-top:12px;float:left;">
										<span>
											<b><?= $LANG['TRANS_NO'] ?>:</b> <input type="text" autocomplete="off" name="identifier" maxlength="255" style="width:120px;border:2px solid black;text-align:center;font-weight:bold;color:black;" value="<?= $exchangeArr['identifier'] ?>" disabled />
										</span>
									</div>
									<div style="margin-left:40px;float:left;">
										<span>
											<?= $LANG['ENTERED_BY'] ?>:
										</span><br />
										<span>
											<input type="text" autocomplete="off" name="createdby" maxlength="32" style="width:100px;" value="<?= $exchangeArr['createdby'] ?>" disabled />
										</span>
									</div>
									<div style="margin-left:40px;float:left;">
										<span>
											<?= $LANG['DATE_SHIPPED'] ?>:
										</span><br />
										<span>
											<input type="date" name="datesent" value="<?= $exchangeArr['datesent'] ?>" />
										</span>
									</div>
									<div style="margin-left:40px;float:left;">
										<span>
											<?= $LANG['DATE_RECEIVED'] ?>:
										</span><br />
										<span>
											<input type="date" name="datereceived" value="<?= $exchangeArr['datereceived'] ?>" />
										</span>
									</div>
								</div>
								<div style="padding-top:8px;padding-bottom:8px;float:left;">
									<div style="float:left;">
										<span>
											<?= $LANG['INSTITUTION'] ?>:
										</span><br />
										<span>
											<select name="iid" style="width:400px;" >
												<?php
												$instArr = $loanManager->getInstitutionArr();
												foreach($instArr as $k => $v){
													echo '<option value="' . $k . '" ' . ($k==$exchangeArr['iid']?'SELECTED':'') . '>' . Sanitize::outString($v) . '</option>';
												}
												?>
											</select>
										</span>
									</div>
									<div style="margin-left:40px;float:left;">
										<span>
											<?= $LANG['TRANS_TYPE'] ?>:
										</span><br />
										<span>
											<select name="transactiontype" style="width:150px;">
												<?php if($exchangeArr['transactiontype']=='Shipment'){ ?>
													<option value="Shipment" <?= ($exchangeArr['transactiontype']=='Shipment'?'SELECTED':'');?>><?= $LANG['SHIPMENT'] ?></option>
												<?php }
												if($exchangeArr['transactiontype']=='Adjustment'){ ?>
													<option value="Adjustment" <?= ($exchangeArr['transactiontype']=='Adjustment'?'SELECTED':'');?>><?= $LANG['ADJUSTMENT'] ?></option>
												<?php } ?>
											</select>
										</span>
									</div>
									<div style="margin-left:40px;float:left;">
										<span>
											<?= $LANG['IN_OUT'] ?>:
										</span><br />
										<span>
											<select name="in_out" style="width:100px;">
												<?php if($exchangeArr['transactiontype']=='Adjustment'){ ?>
													<option value="" <?= (!$exchangeArr['in_out']?'SELECTED':'');?>>   </option>
												<?php }
												if($exchangeArr['transactiontype']=='Shipment'){ ?>
													<option value="Out" <?= ('Out'==$exchangeArr['in_out']?'SELECTED':'');?>><?= $LANG['OUT'] ?></option>
													<option value="In" <?= ('In'==$exchangeArr['in_out']?'SELECTED':'');?>><?= $LANG['IN'] ?></option>
												<?php } ?>
											</select>
										</span>
									</div>
								</div>
								<div style="padding-top:8px;padding-bottom:8px;">
									<table class="styledtable" style="font-size:12px;">
										<tr>
											<th style="width:220px;text-align:center;"><?= $LANG['GIFT_SPECIMENS'] ?></th>
											<th style="width:220px;text-align:center;"><?= $LANG['EXCH_SPECIMENS'] ?></th>
											<th style="width:220px;text-align:center;"><?= $LANG['TRANS_TOTALS'] ?></th>
										</tr>
										<tr style="text-align:right;">
											<td><b><?= $LANG['TOTAL_GIFTS'] ?>:</b> <input type="text" autocomplete="off" name="totalgift"  maxlength="32" style="width:80px;" value="<?= $exchangeArr['totalgift'] ?>" <?= ($exchangeArr['transactiontype']=='Adjustment'?'disabled':'');?> /></td>
											<td><b><?= $LANG['TOTAL_UNMOUNTED'] ?>:</b> <input type="text" autocomplete="off" name="totalexunmounted" maxlength="32" style="width:80px;" value="<?= $exchangeArr['totalexunmounted'] ?>" <?= ($exchangeArr['transactiontype']=='Adjustment'?'disabled':'');?> /></td>
											<td><b><?= $LANG['EXCHANGE_VALUE'] ?>:</b> <input type="text" name="exchangevalue" maxlength="32" style="width:80px;border:1px solid black;text-align:center;font-weight:bold;color:black;" value="<?= $loanManager->getExchangeValue($exchangeId) ?>" disabled="disabled" /></td>
										</tr>
										<tr style="text-align:right;">
											<td><b><?= $LANG['TOTAL_GIFTS_DET'] ?>:</b> <input type="text" autocomplete="off" name="totalgiftdet" maxlength="32" style="width:80px;" value="<?= $exchangeArr['totalgiftdet'] ?>" <?= ($exchangeArr['transactiontype']=='Adjustment'?'disabled':'');?> /></td>
											<td><b><?= $LANG['TOTAL_MOUNTED'] ?>:</b> <input type="text" autocomplete="off" name="totalexmounted" maxlength="32" style="width:80px;" value="<?= $exchangeArr['totalexmounted'] ?>" <?= ($exchangeArr['transactiontype']=='Adjustment'?'disabled':'');?> /></td>
											<td><b><?= $LANG['TOTAL_SPECIMENS'] ?>:</b> <input type="text" name="totalspecimens" maxlength="32" style="width:80px;border:1px solid black;text-align:center;font-weight:bold;color:black;" value="<?= $loanManager->getExchangeTotal($exchangeId) ?>" disabled="disabled" /></td>
										</tr>
									</table>
								</div>
								<div style="padding-top:8px;float:left;">
									<div style="padding-top:15px;float:left;">
										<span style="margin-left:25px;">
											<b><?= $LANG['CURRENT_BALANCE'] ?>:</b> <input type="text" name="invoicebalance" maxlength="32" style="width:120px;border:2px solid black;text-align:center;font-weight:bold;color:black;" value="<?= $exchangeArr['invoicebalance'] ?>" disabled />
										</span>
									</div>
									<div style="margin-left:100px;float:left;">
										<span>
											<?= $LANG['NO_BOXES'] ?>:
										</span><br />
										<span>
											<input type="text" autocomplete="off" name="totalboxes" maxlength="32" style="width:50px;" value="<?= $exchangeArr['totalboxes'] ?>" />
										</span>
									</div>
									<div style="margin-left:60px;float:left;">
										<span>
											<?= $LANG['SHIPPING_SERVICE'] ?>:
										</span><br />
										<span>
											<input type="text" autocomplete="off" name="shippingmethod" maxlength="32" style="width:180px;" value="<?= $exchangeArr['shippingmethod'] ?>" />
										</span>
									</div>
								</div>
								<div style="padding-top:8px;float:left;">
									<div style="float:left;">
										<span>
											<?= $LANG['DESCRIPTION'] ?>:
										</span><br />
										<span>
											<textarea name="description" rows="10" style="width:320px;resize:vertical;"><?= $exchangeArr['description'] ?></textarea>
										</span>
									</div>
									<div style="margin-left:40px;float:left;">
										<span>
											<?= $LANG['NOTES'] ?>:
										</span><br />
										<span>
											<textarea name="notes" rows="10" style="width:320px;resize:vertical;"><?= $exchangeArr['notes'] ?></textarea>
										</span>
									</div>
								</div>
								<div style="width:100%;padding-top:8px;float:left;">
									<hr />
								</div>
								<div style="padding-top:8px;float:left;">
									<span>
										<?= $LANG['ADDITIONAL_MESSAGE'] ?>:
									</span><br />
									<span>
										<textarea name="invoicemessage" rows="5" style="width:700px;resize:vertical;"><?= $exchangeArr['invoicemessage'] ?></textarea>
									</span>
								</div>
								<?php
							}
							?>
							<div style="clear:both;padding-top:8px;">
								<input name="collid" type="hidden" value="<?= $collid ?>" />
								<input name="exchangeid" type="hidden" value="<?= $exchangeId ?>" />
								<input name="tabindex" type="hidden" value="2" />
								<button name="formsubmit" type="submit" value="Save Exchange"><?= $LANG['SAVE'] ?></button>
							</div>
						</fieldset>
					</form>
					<?php
					if($exchangeArr['transactiontype']=='Shipment'){
						//Following variables are used within reportsinclude.php, with different values when used on different pages
						$loanType = 'exchange';
						$identifier = $exchangeId;
						include('reportsinclude.php');
					}

					//Following variables are used within attachmentinclude.php
					$attachmentAction = 'exchange.php';
					$pathVariable = '&exchangeid=' . $exchangeId;
					include('attachmentinclude.php');
					?>
					<div style="margin:20px"><b>&lt;&lt; <a href="index.php?collid=<?= $collid ?>"><?= $LANG['RETURN_LOAN_INDEX'] ?></a></b></div>
				</div>
				<div id="exchangedeldiv">
					<form name="delexchangeform" action="index.php" method="post" onsubmit="return confirm('<?= $LANG['SURE_DELETE_EX'] ?>')">
						<fieldset>
							<legend><?= $LANG['DELETE_EXCHANGE'] ?></legend>
							<input name="collid" type="hidden" value="<?= $collid ?>" />
							<input name="tabindex" type="hidden" value="2" />
							<input name="exchangeid" type="hidden" value="<?= $exchangeId ?>" />
							<button class="button-danger" name="formsubmit" type="submit" value="Delete Exchange"><?= $LANG['DELETE_EXCHANGE'] ?></button>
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
	include($SERVER_ROOT.'/includes/footer.php');
	?>
</body>
</html>
