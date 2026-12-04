<?php
$version='2026-10-08';

// Loaded through Modules/Sets/SE/menu.php: IANSEO only includes menus one folder below Modules/Sets.
// Only a competition created under the federation's own rule set reports to it: see Federation.php.
$SweModuleUrl = $CFG->ROOT_DIR.'Modules/Sets/SE/SweFunctions/';
require_once(dirname(__FILE__).'/Federation.php');
$SweFederation = swe_federation_code();

if(!empty($on) && $SweFederation == 'SE') {
	$ret['COMP']['EXPT'][] = '* Exportera svenska resultat|'.$SweModuleUrl;
}
if(!empty($on) && $SweFederation == 'NO') {
	$ret['COMP']['EXPT'][] = '* Exportere norske resultat|'.$SweModuleUrl;
}
if(!empty($on) && $SweFederation == 'IS') {
	$ret['COMP']['EXPT'][] = '* Senda íslensk úrslit|'.$SweModuleUrl;
}
?>
