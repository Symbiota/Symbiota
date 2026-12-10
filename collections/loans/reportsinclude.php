<form name="reportsform" onsubmit="return ProcessReport();" method="post" target="_blank">
	<fieldset>
		<legend><?= $LANG['GENERATE_LOAN_PAPERWORK'] ?></legend>
		<div class="formRow-div">
			<label><?= $LANG['MAILING_ACCT_NO'] ?>:</label>
			<input type="text" autocomplete="off" name="mailaccnum" maxlength="32" style="width:100px;" >
		</div>
		<div class="formRow-div">
			<label><?= $LANG['PRINT_METHOD'] ?>:</label>
			<span>
				<input type="radio" name="outputmode" id="printbrowser" value="browser" checked /> <?= $LANG['PRINT_BROWSER'] ?>
			</span>
			<span style="margin-left: 10px">
				<input type="radio" name="outputmode" id="printdoc" value="doc" /> <?= $LANG['EXPORT_TO_DOC'] ?>
			</span>
		</div>
		<div class="formRow-div">
			<label>Invoice Language:</label>
			<span>
				<input type="radio" name="languagedef" value="0" checked /> <?= $LANG['ENGLISH'] ?>
			</span>
			<span style="margin-left: 10px">
				<input type="radio" name="languagedef" value="1" /> <?= $LANG['ENG_SPN'] ?>
			</span>
			<span style="margin-left: 10px">
				<input type="radio" name="languagedef" value="2" /> <?= $LANG['SPANISH'] ?>
			</span>
		</div>
		<div>
			<input name="loantype" type="hidden" value="<?= $loanType ?>" />
			<input name="collid" type="hidden" value="<?= $collid ?>" />
			<input name="identifier" type="hidden" value="<?= $identifier ?>" />
		</div>
		<div style="display: flex; flex-direction: row; flex-wrap: nowrap; gap: 20px; ">
			<button name="formsubmit" type="submit" onclick="this.form.action ='reports/defaultinvoice.php'" value="invoice"><?= $LANG['INVOICE'] ?></button>
			<?php
			if(isset($specimenTotal) && $specimenTotal){
				?>
				<button name="formsubmit" type="submit" onclick="this.form.action ='reports/defaultspecimenlist.php'" value="spec"><?= $LANG['SPEC_LIST'] ?></button>
				<?php
			}
			?>
			<button name="formsubmit" type="submit" onclick="this.form.action ='reports/defaultmailinglabel.php'" value="label"><?= $LANG['MAILING_LABEL'] ?></button>
			<button name="formsubmit" type="submit" onclick="this.form.action ='reports/defaultenvelope.php'" value="envelope"><?= $LANG['ENVELOPE'] ?></button>
		</div>
	</fieldset>
</form>
