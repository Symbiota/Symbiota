<?php
if($isEditor){
	$attachmentArr = null;
	if($attachmentAction == 'exchange.php'){
		$attachmentArr = $loanManager->getAttachments('exch', $exchangeId);
	}
	else{
		$attachmentArr = $loanManager->getAttachments('loan', $loanId);
	}
	if($attachmentArr !== false){
		?>
		<div>
			<form id="attachmentform" name="attachmentform" action="<?= $attachmentAction ?>" method="post" enctype="multipart/form-data" onsubmit="return verifyFileUploadForm(this)">
				<fieldset>
					<legend><?= $LANG['CORRESPONDENCE_ATTACH'] ?></legend>
					<?php
					// Add any correspondence attachments
					if ($attachmentArr) {
						echo '<ul>';
						foreach($attachmentArr as $attachId => $attachArr){
							$title = $attachArr['title'];
							if(!$title) $title = $attachArr['filename'];
							?>
							<li>
								<div style="float: left;"><?= $attachArr['timestamp'] ?> -</div>
								<div style="float: left; margin-left: 5px;">
									<a href="../../<?= Sanitize::outString($attachArr['path'] . $attachArr['filename']) ?>" target="_blank"><?= Sanitize::outString($title) ?></a>
								</div>
								<a href="<?= $attachmentAction . '?collid=' . $collid . $pathVariable . '&attachid=' . $attachId ?>&formsubmit=delAttachment">
									<img src="../../images/del.png" class="img-icon" style="margin-left: 5px;">
								</a>
							</li>
							<?php
						}
						echo '</ul>';
					}
					?>
					<input name="collid" type="hidden" value="<?= $collid ?>" />
					<?php
					if($attachmentAction == 'exchange.php'){
						?>
						<input name="exchangeid" type="hidden" value="<?= $exchangeId ?>" />
						<input name="identifier" type="hidden" value="<?= $exchangeArr['identifier'] ?>" />
						<?php
					}
					else{
						echo '<input name="loanid" type="hidden" value="' . $loanId . '" />';
						if($attachmentAction == 'outgoing.php'){
							?>
							<input name="loanidentifierown" type="hidden" value="<?= $loanArr['loanidentifierown'] ?>" />
							<?php
						}
						else{
							?>
							<input name="loanidentifierborr" type="hidden" value="<?= ($loanArr['loanidentifierborr'] ? $loanArr['loanidentifierborr'] : $loanArr['loanidentifierown']); ?>" />
							<?php
						}
					}
					?>
					<div>
						<label for="uploadtitle-input" style="display:inline"><?= $LANG['ATTACH_TITLE'] ?>: </label>
						<input id="uploadtitle-input" name="uploadtitle" type="text" placeholder="optional, replaces filename" maxlength="80" size="30" />
					</div>
					<div style="margin-top: 5px">
						<input id="uploadfile" name="uploadfile" type="file" size="30" onchange="verifyFileSize(this)">
					</div>
					<div style="margin-top: 10px">
						<button name="formsubmit" type="submit" value="saveAttachment"><?= $LANG['SAVE_ATTACH'] ?></button>
					</div>
					<div style="margin: 10px">
						<sup>*</sup><?= $LANG['ATTACH_DESCRIPTION'] ?>
					</div>
				</fieldset>
			</form>
		</div>
		<?php
	}
}
?>
