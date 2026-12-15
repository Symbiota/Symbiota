<?php
include_once('../config/symbini.php');
include_once($SERVER_ROOT.'/classes/OccurrenceDataset.php');
include_once($SERVER_ROOT.'/classes/ReferenceManager.php');
include_once($SERVER_ROOT . '/classes/utilities/Language.php');
include_once($SERVER_ROOT . '/classes/utilities/Sanitize.php');

Language::load('references/index');

header('Content-Type: text/html; charset=' . $CHARSET);

// References
$refid = array_key_exists('refid', $_REQUEST) ? Sanitize::int($_REQUEST['refid']) : 0;
$formSubmit = array_key_exists('formsubmit', $_POST) ? $_POST['formsubmit'] : '';

$refManager = new ReferenceManager();
$rArr = Sanitize::out($refManager->getReferenceMetadata($refid));

$isEditor = false;
if($IS_ADMIN) $isEditor = true;

$statusStr = '';
if($isEditor && $formSubmit){
	if($formSubmit == 'createReference'){
		$statusStr = $refManager->createReference($_POST);
		$refid = $refManager->getRefId();
	}
	elseif($formSubmit == 'editReference'){
		$statusStr = $refManager->editReference($_POST);
	}
}

?>
<!DOCTYPE html>
<html lang="<?= $LANG_TAG ?>">
	<head>
		<title><?= $LANG['REF'] ?>: <?= $rArr['name'] ?></title>
		<?php
		include_once($SERVER_ROOT.'/includes/head.php');
		?>
		<link rel="stylesheet" href="<?= $CSS_BASE_PATH ?>/jquery-ui.css">
		<link href="<?= $CSS_BASE_PATH ?>/symbiota/checklists/checklist.css" type="text/css" rel="stylesheet" />
		<script src="<?= $CLIENT_ROOT ?>/js/jquery-3.7.1.min.js"></script>
		<script src="<?= $CLIENT_ROOT ?>/js/jquery-ui.min.js"></script>
		<style>
			.img-icon{ width:1.1em }
		</style>
	</head>
	<body>
		<?php
		$displayLeftMenu = true;
		include($SERVER_ROOT.'/includes/header.php');
		?>
		<div class="navpath">
			<a href="<?= $CLIENT_ROOT ?>/index.php"><?= $LANG['HOME'] ?></a> &gt;&gt;
			<a href='index.php'><b><?= $LANG['REF_LIST'] ?></b></a> &gt;&gt;
			<b><?= $LANG['REF'] . ': ' . $refid ?></b>
		</div>
		<?php
		if($statusStr){
			?>
			<div class="status-msg">
				<?= Sanitize::outString($statusStr) ?>
			</div>
			<?php
		}
		?>

		<div role="main" id="innertext">
			<?php $refTitle = 'Reference #' . $refid . ': ' . $rArr['title'];  ?>
			<h1 class="page-heading screen-reader-only"><?= $refTitle ?></h1>
			<h2><?= $refTitle ?></h2>
			<?php
			if ($isEditor){
				?>
				<div style="float:right;">
					<a href="../references/refdetails.php?refid=<?= $refid ?>" title="Edit Reference"><img src="../images/edit.png" class="img-icon"></a>
				</div>
				<?php
			}
			?>
			<div>
				<!-- Metadata -->
			 	<div><?= $rArr['description'] ?></div>

				<!-- Citation Summary -->
				<?php
				if ($rArr['bibliographicCitation']) {
					?>
					<h2><?= $LANG['CITATION'] ?>:</h2>
					<div>
						<a href="<?= $rArr['url'] ?>" target="_blank"><?= $rArr['bibliographicCitation'] ?></a>
					</div>
					<?php
				}
				$occArr = $refManager->getOccurrences($refid);
				$collArr = $refManager->getRefCollArr($refid);
				$checklistArr = $refManager->getRefChecklistArr($refid);
				$datasetArr = $refManager->getPublicRefDatasetArr($refid);
				$taxArr = $refManager->getRefTaxaArr($refid);
				if ($occArr || $collArr || $checklistArr || $datasetArr || $taxArr) {
					?>
					<h2><?= $LANG['ASSOC_REC_RES'] ?>:</h2>
					<?php
				}
				?>
				<div class="accordions">
					<?php
					//Occurrences
					if ($occArr) {
					 	?>
						<input type="checkbox" id="acc-occurrences" class="accordion-selector" />
						<label for="acc-occurrences" class="accordion-header">
							<?= $LANG['OCCUR'] ?>
						</label>
						<div class="content">
							<p>
								<?= $LANG['INCLUDES'] ?>
								<?= count($occArr) ?>
								<?= $LANG['RECORDS'] ?>
							</p>

							<a class="btn" href="<?= '../collections/list.php?refid=' . $refid ?>">
								<?= $LANG['VIEW_AND_DOWNLOAD'] ?>
							</a>
							<br>
							<a class="btn" href="<?= '../collections/listtabledisplay.php?refid=' . $refid ?>">
								<?= $LANG['VIEW_SAMPLE'] ?>
							</a>
						</div>
						<?php
					}

					//Datasets
					if ($datasetArr) {
						?>
						<input type="checkbox" id="acc-datasets" class="accordion-selector" />
						<label for="acc-datasets" class="accordion-header"><?= $LANG['DATASETS'] ?></label>
						<div class="content">
							<?php
							foreach ($datasetArr as $datasetid => $datasetName) {
								?>
								<div>
									<a href="../collections/datasets/public.php?datasetid=<?= $datasetid ?>">
										<?= Sanitize::outString($datasetName) ?>
									</a>
								</div>
								<?php
							}
							?>
						</div>
						<?php
					}

					// Taxa
					if ($taxArr) {
						?>
						<input type="checkbox" id="acc-taxa" class="accordion-selector" />
						<label for="acc-taxa" class="accordion-header">
							<?= $LANG['TAXA'] ?>
						</label>
						<div class="content">
							<?php
							foreach ($taxArr as $tid => $taxon) {
								?>
								<div>
									<a href="../taxa/index.php?taxon=<?= $tid ?>">
										<?= Sanitize::outString($taxon) ?>
									</a>
								</div>
								<?php
							}
							?>
						</div>
						<?php
					}

					//Checklists
					if ($checklistArr) {
						?>
						<input type="checkbox" id="acc-checklists" class="accordion-selector" />
						<label for="acc-checklists" class="accordion-header">
							<?= $LANG['CHECKLISTS'] ?>
						</label>
						<div class="content">
							<?php
							foreach ($checklistArr as $clid => $checklist) {
								?>
								<div>
									<a href="../checklists/checklist.php?clid=<?= $clid ?>">
										<?= Sanitize::outString($checklist) ?>
									</a>
								</div>
								<?php
							}
							?>
						</div>
						<?php
					}

					// Collections
					if ($collArr) {
						?>
						<input type="checkbox" id="acc-collections" class="accordion-selector" />
						<label for="acc-collections" class="accordion-header">
							<?= $LANG['COLLECTIONS'] ?>
						</label>
						<div class="content">
							<?php
							foreach ($collArr as $collid => $collection) {
								?>
								<div>
									<a href="../collections/misc/collprofiles.php?collid=<?= $collid ?>">
										<?= Sanitize::outString($collection) ?>
									</a>
								</div>
								<?php
							}
							?>
						</div>
						<?php
					}
					?>
				</div>
			</div>
		</div>
		<?php
		include($SERVER_ROOT.'/includes/footer.php');
		?>
	</body>
</html>
