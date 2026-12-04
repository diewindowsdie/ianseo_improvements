<?php

/**
 *
 * I codici dei file sono:
 * IMG --> le immagini della gara
 * ENS --> Start list per piazzola
 * ENC --> Start list per società
 * ENA --> Start list per ordine alfabetico
 * IC --> Classifica di classe individuale
 * TC --> Classifica di classe a squadre
 * IQ(evento) --> Qualificazione individuale dell'evento (evento)
 * TQ(evento) --> Qualificazione a squadre dell'evento (evento)
 * IE(evento) --> Eliminatorie individuali dell'evento (evento)
 * IF(evento) --> Finale individuale dell'evento (evento) (Rank)
 * TF(evento) --> Finale a squadre dell'evento	(Rank)
 * IB(evento) --> Finale individuale dell'evento (evento) (Bracket)
 * TB(evento) --> Finale a squadre dell'evento	(evento) (Bracket)
 *
 * MEDSTD --> Medal standing
 * MEDLST --> Medal list
 */
require_once(dirname(dirname(__FILE__)) . '/config.php');
require_once('Qualification/Fun_Qualification.local.inc.php');
require_once('Common/Lib/Fun_Phases.inc.php');
CheckTourSession(true);
checkFullACL(array(AclIndividuals, AclTeams), '', AclReadOnly);

$MSG='';
$ORIS=true;
$q=safe_r_SQL("SELECT * FROM `TourRecords` WHERE `TrTournament` = " . StrSafe_DB($_SESSION['TourId']));
$RECORDS = (safe_num_rows($q) > 0);
$IsRunArchery=($_SESSION['TourType']==48);

if($_POST) {
	define('CompleteBook', true);
	require_once('Common/pdf/OrisPDF.inc.php');
	require_once('Common/pdf/OrisBracketPDF.inc.php');
	require_once('Common/Fun_FormatText.inc.php');
	require_once('Common/OrisFunctions.php');
	require_once('Common/pdf/PdfChunkLoader.php');

	$ORIS=true;
	$ShowRecords=!empty($_POST['showRecords']);

	$isCompleteResultBook = true;

	$pdf = new OrisBracketPDF('', 'Complete Result Book');
	$pdf->SetAutoPageBreak(true,OrisPDF::bottomMargin+$pdf->extraBottomMargin);

	// Medallists
	if(!empty($_POST['MEDLST'])) {
		$pdf->SetAutoPageBreak(true,OrisPDF::bottomMargin+$pdf->extraBottomMargin);
		include 'OrisMedalList.php';
		$pdf->endPage();
	}

	// Medal standing
	if(!empty($_POST['MEDSTD'])) {
		include 'OrisMedalStanding.php';
		$pdf->endPage();
	}

	// Stats by Entries
	if(!empty($_POST['STE'])) {
		include 'Partecipants/OrisStatEvents.php';
		$pdf->endPage();
	}

	// Stats by Countries
	if(!empty($_POST['STC'])) {
		include 'Partecipants/OrisStatCountry.php';
		$pdf->endPage();
	}

	// List by Countries
	if(!empty($_POST['ENC'])) {
		if($IsRunArchery) {
			include 'RunArchery/OrisCountry.php';
		} else {
			include 'Partecipants/OrisCountry.php';
		}
		$pdf->endPage();
	}

	// List by targets
	if(!empty($_POST['ENS'])) {
		if($IsRunArchery) {
			include 'RunArchery/OrisSession.php';
		} else {
			include 'Partecipants/OrisStartList.php';
		}
		$pdf->endPage();
	}

	// List by category / event
	if(!empty($_POST['ENE'])) {
		if($IsRunArchery) {
			include 'RunArchery/PDFEvent.php';
		} else {
			include 'Partecipants/OrisTeamList.php';
		}
		$pdf->endPage();
	}

	// List by Entries (Alphabetical)
	if(!empty($_POST['ENA'])) {
		if($IsRunArchery) {
			include 'RunArchery/PDFAlpha.php';
		} else {
			include 'Partecipants/OrisAlphabetical.php';
		}
		$pdf->endPage();
	}

	// Final Rank, Individual
	if(!empty($_POST['FinalInd'])) {
		if($IsRunArchery) {
			$EventRequested=array();
			foreach($_POST['FinalInd'] as $Event) $EventRequested[]=substr($Event,2);
			$isTeam=0;
			include 'RunArchery/PDFResult.php';
		} else {
			$EventRequested=array();
			foreach($_POST['FinalInd'] as $Event) $EventRequested[]=substr($Event,2);
			include 'Final/Individual/OrisRanking.php';
		}
		$pdf->endPage();
	}

	// Brackets, Individual
	if(!empty($_POST['BracketsInd'])) {
		$EventRequested=array();
		foreach($_POST['BracketsInd'] as $Event) $EventRequested[]=substr($Event,2);
		include 'Final/Individual/OrisBracket.php';
		$pdf->SetAutoPageBreak(true,OrisPDF::bottomMargin+$pdf->extraBottomMargin);
		$pdf->endPage();
	}

	// Elimination Startlist
	if(!empty($_POST['EliminationStartlist'])) {
		foreach($_POST['EliminationStartlist'] as $Elim) {
			$IsPool = substr($Elim, -1);
			$PdfData = getStartList($ORIS, $IsPool > 2 ? '' : substr($Elim, -1), true, false, $IsPool > 2 ? $IsPool : false, true);
			if(!empty($PdfData)) {
				$pdf->setOrisCode($PdfData->Code, $PdfData->Description);
				if ($IsPool > 2) {
					include(PdfChunkLoader('OrisPoolStartlist.inc.php'));
				} else {
					include(PdfChunkLoader('OrisElimStartList.inc.php'));
				}
				$pdf->endPage();
			}
		}
	}

	// Elimination, Individual
	if(!empty($_POST['EliminationInd'])) {
		$EventRequested=array();
		$PoolRequested=array();
		foreach($_POST['EliminationInd'] as $Event) {
			if(substr($Event, 0, 2)=='IP') {
				$PoolRequested[]=array('event'=>substr($Event, 2, -1), 'pool'=>substr($Event, -1));
			} else {
				$EventRequested[]=substr($Event, 2);
			}
		}
		if(!empty($EventRequested)) {
			include 'Elimination/OrisIndividual.php';
			$pdf->endPage();
		}
		if(!empty($PoolRequested)) {
			foreach($PoolRequested as $pReq) {
				$PdfData = getEliminationPoolIndividual(array($pReq['event']), true, $pReq['pool']);
				if(!empty($PdfData->Data['Items'])) {
					$pdf->setOrisCode($PdfData->Code, $PdfData->Description);
					include(PdfChunkLoader('OrisPoolIndividual.inc.php'));
					$pdf->endPage();
				}
			}
		}
	}

	// Robin, Individual
	if(!empty($_POST['RobinInd'])) {
		foreach($_POST['RobinInd'] as $Event) {
			$options=[
				'team'=>substr($Event,1,1),
				'events'=>[substr($Event,2)],
			];
			$PdfData = getRobin($options, $ORIS, 1, 1, 1);
			$rankData = $PdfData->rankData;
			include(PdfChunkLoader('RobinResults.inc.php'));
			$pdf->endPage();
		}
	}

	// Robin, Team
	if(!empty($_POST['RobinTeam'])) {
		foreach($_POST['RobinTeam'] as $Event) {
			$options=[
				'team'=>substr($Event,1,1),
				'events'=>[substr($Event,2)],
				'includeTeamRank' => ($_SESSION['TourLocSubRule']=='SetFRD12023' or $_SESSION['TourLocSubRule']=='SetFRD12026'),
			];
			$PdfData = getRobin($options, $ORIS, 1, 1, 1);
			$rankData = $PdfData->rankData;
			include(PdfChunkLoader('RobinResults.inc.php'));
			$pdf->endPage();
		}
	}

	// Qualification, Individual
	if(!empty($_POST['QualificationInd'])) {
		$EventRequested=array();
		foreach($_POST['QualificationInd'] as $Event) $EventRequested[]=substr($Event,2);
		include 'Qualification/OrisIndividual.php';
		$pdf->endPage();
	}

	// Ranking, Team
	if(!empty($_POST['FinalTeam'])) {
		if($IsRunArchery) {
			$EventRequested=array();
			foreach($_POST['FinalTeam'] as $Event) $EventRequested[]=substr($Event,2);
			$isTeam=1;
			include 'RunArchery/PDFResult.php';
		} else {
			$EventRequested=array();
			foreach($_POST['FinalTeam'] as $Event) $EventRequested[]=substr($Event,2);
			include 'Final/Team/OrisRanking.php';
		}
		$pdf->endPage();
	}

	// Brackets, Team
	if(!empty($_POST['BracketsTeam'])) {
		$EventRequested=array();
		foreach($_POST['BracketsTeam'] as $Event) $EventRequested[]=substr($Event,2);
		include 'Final/Team/OrisBracket.php';
		$pdf->SetAutoPageBreak(true,OrisPDF::bottomMargin+$pdf->extraBottomMargin);
		$pdf->endPage();
	}

	// Qualification, Team
	if(!empty($_POST['QualificationTeam'])) {
		$EventRequested=array();
		foreach($_POST['QualificationTeam'] as $Event) $EventRequested[]=substr($Event,2);
		include 'Qualification/OrisTeam.php';
		$pdf->endPage();
	}

	if(!empty($_POST['FinalInd']) && !$IsRunArchery) {
		$EventRequested=array();
		foreach($_POST['FinalInd'] as $Event) $EventRequested[]=substr($Event,2);
		$PdfData = getBracketsIndividual($EventRequested, true, false, false, true, false, null, false, false);
		include(PdfChunkLoader('OrisScoreIndividual.inc.php'));
		$pdf->endPage();
	}

	if(!empty($_POST['FinalTeam']) && !$IsRunArchery) {
		$EventRequested=array();
		foreach($_POST['FinalTeam'] as $Event) $EventRequested[]=substr($Event,2);
		$PdfData = getBracketsTeams($EventRequested, true, false, false, true, false, null, true);
		include(PdfChunkLoader('OrisScoreTeam.inc.php'));
		$pdf->endPage();

		$PdfData=getTeamsComponentsLog($EventRequested);
		include(PdfChunkLoader('OrisComponentLogTeam.inc.php'));
		$pdf->endPage();
	}

	// Standing and broken records
	if(!empty($_POST['RECSTD'])) {
		$q = safe_r_sql("SELECT count(*) as Involved FROM TourRecords WHERE TrTournament={$_SESSION['TourId']}");
		if ($r = safe_fetch($q) and $r->Involved) {
			include('Partecipants/OrisStatRecStanding.php');
			$pdf->endPage();
		}
	}
	if(!empty($_POST['RECBRK'])) {
		$q = safe_r_sql("SELECT count(*) as Involved FROM RecBroken WHERE RecBroTournament={$_SESSION['TourId']}");
		if ($r = safe_fetch($q) and $r->Involved) {
			include('Partecipants/OrisStatRecBroken.php');
			$pdf->endPage();
		}
	}
	if(!empty($_POST['STF'])) {
		$q = safe_r_sql("SELECT count(*) as Involved FROM TournamentInvolved WHERE TiTournament={$_SESSION['TourId']}");
		if ($r = safe_fetch($q) and $r->Involved) {
			include('Tournament/OrisStaffField.php');
			$pdf->endPage();
		}
	}

	// Ranking by Category, Teams (local rules apply)

	$pdf->endPage();
	$pdf->startPageGroup();
	// add a new page for TOC

	$pdf->setPrintFooter(false);
	$pdf->SetDataHeader(array(), array());
	$pdf->setEvent('Complete Results Booklet');
	$pdf->setComment('');
	$pdf->setOrisCode('SUMMARY', 'Complete Results Booklet');
	$pdf->setPhase('');
	$pdf->SetTopMargin(OrisPDF::topStart);

	$pdf->addTOCPage();

	// write the TOC title
	$pdf->SetFont('times', 'B', 16);

	// disable existing columns
	$pdf->resetColumns();
	// set columns
	$pdf->setEqualColumns(2, ($pdf->getPageWidth()-25)/2);

	$pdf->SetFont('freesans', '', 9.5);

	// add a simple Table Of Content at first page
	// (check the example n. 59 for the HTML version)
	$pdf->addTOC(1, 'courier', '.', 'INDEX', 'B');

	// end of TOC page
	$pdf->endTOCPage();

	if(isset($_REQUEST['ToFitarco']))
	{
		$Dest='D';
		if (isset($_REQUEST['Dest']))
			$Dest=$_REQUEST['Dest'];
		$pdf->Output($_REQUEST['ToFitarco'],$Dest);
	}
	else
		$pdf->Output();
	die();
}

require_once('Common/Fun_FormatText.inc.php');
require_once('Common/Fun_Various.inc.php');

$outputIndAbs='';
$outputTeamAbs='';
$outputElim='';
$outputRobin='';
$outputRobinTeam='';
$outputIndFin='';
$outputTeamFin='';
$outputIndBra='';
$outputTeamBra='';
$Elim1=0;
$Elim2=0;
$Elim3=0;
$Elim4=0;
$Robin=0;
$ShowMedals=false;
$ShowFinalBook=false;

if(!$IsRunArchery) {
	// Regular Archery
	// select the ACTUAL Individual Events
	$Select = "SELECT max(i1.IndTimestamp) as LastUpdate, max(QuHits) as Arrows, min(QuHits) as MinArrows, EvCode, EvEventName, EvTeamEvent, EvElim1, EvElim2, EvFinalFirstPhase, EvElimType, EvMedals, ifnull(i2.IndId,i3.IndId) as HasMedal, (i2.IndId is NOT NULL) as HasGoldMedal, EvShootOff, EvE1ShootOff
    FROM Events
    inner join Individuals i1 on i1.IndTournament=EvTournament and i1.IndEvent=EvCode
    inner join Qualifications on QuId=IndId
    left join Individuals i2 on i2.IndTournament=EvTournament and i2.IndEvent=EvCode and i2.IndRankFinal=EvWinnerFinalRank
    left join Individuals i3 on i3.IndTournament=EvTournament and i3.IndEvent=EvCode and i3.IndRankFinal=(EvWinnerFinalRank+2)
    WHERE EvTournament=" . StrSafe_DB($_SESSION['TourId']) . " AND EvTeamEvent=0 and EvCodeParentWinnerBranch=0
    group by EvCode, EvProgr
    ORDER BY EvProgr ";

	$Rs=safe_r_sql($Select);

	$ShowFinalBook=($_SESSION['ISORIS'] and safe_num_rows($Rs));

	while ($MyRow=safe_fetch($Rs)) {
		if($MyRow->EvMedals and $MyRow->HasMedal) {
			$ShowMedals=true;
		}
		if($MyRow->EvFinalFirstPhase and !$MyRow->HasGoldMedal) {
			$ShowFinalBook=false;
		}

		$QualCode='IQ' . $MyRow->EvCode;
		// qualifications is for all...
		$outputIndAbs .='<div style="display:flex;margin-bottom:0.5em;align-items:center;"><div><input type="checkbox" name="QualificationInd[]" value="'.$QualCode.'"></div><div>' . $MyRow->EvCode . '&nbsp;-&nbsp;' . $MyRow->EvEventName . '<br/>'.($MyRow->MinArrows==$MyRow->Arrows ? $MyRow->MinArrows : $MyRow->MinArrows.'-'.$MyRow->Arrows).' / '.substr($MyRow->LastUpdate,0,-3).'</div></div>';

		// Field/3D eliminations and Pools...
		switch($MyRow->EvElimType) {
			case 0:
				// do nothing
				break;
			case 3:
			case 4:
				// Pools
				if($MyRow->EvShootOff) {
					${'Elim'.$MyRow->EvElimType}=1;
					$ElimCode='IP' . $MyRow->EvCode.$MyRow->EvElimType;
					$outputElim .='<input type="checkbox" name="EliminationInd[]" value="'.$ElimCode.'">' . $MyRow->EvCode . '&nbsp;-&nbsp;' . $MyRow->EvEventName . '<br/>';
				}
				break;
			case 5:
				// RoundRobin
				if($MyRow->EvE1ShootOff) {
					$Robin=1;
					$ElimCode='R' .$MyRow->EvTeamEvent. $MyRow->EvCode;
					$outputRobin .='<input type="checkbox" name="RobinInd[]" value="'.$ElimCode.'">' . $MyRow->EvCode . '&nbsp;-&nbsp;' . $MyRow->EvEventName . '<br/>';
				}
				break;
			default:
				if ($MyRow->EvElim1>0 || $MyRow->EvElim2>0) {
					if(!$Elim1) {
						$Elim1=1;
					}
					if($MyRow->EvElim2) {
						$Elim2=1;
					}
					$ElimCode='IE' . $MyRow->EvCode;
					$outputElim .='<input type="checkbox" name="EliminationInd[]" value="'.$ElimCode.'">' . $MyRow->EvCode . '&nbsp;-&nbsp;' . $MyRow->EvEventName . '<br/>';
				}
		}

		// based on the SO status we build brackets and Final Ranks
		$BraCode='IB' . $MyRow->EvCode;
		$FinCode='IF' . $MyRow->EvCode;
		if($MyRow->EvShootOff) {
			$outputIndFin .='<input type="checkbox" name="FinalInd[]" value="'.$FinCode.'">' . $MyRow->EvCode . '&nbsp;-&nbsp;' . $MyRow->EvEventName . '<br/>';
			$outputIndBra .='<input type="checkbox" name="BracketsInd[]" value="'.$BraCode.'">' . $MyRow->EvCode . '&nbsp;-&nbsp;' . $MyRow->EvEventName . '<br/>';
		} else if ($MyRow->EvElimType==5) {
			$outputIndFin .='<input type="checkbox" name="FinalInd[]" value="'.$FinCode.'">' . $MyRow->EvCode . '&nbsp;-&nbsp;' . $MyRow->EvEventName . '<br/>';
		}
	}

	// select the ACTUAL Team Events
	$Sql = "SELECT max(t1.TeTimeStamp) as LastUpdate, EvElimType, EvTeamEvent, EvE1ShootOff, max(t1.TeHits) as Arrows, min(t1.TeHits) as MinArrows, EvCode, EvEventName, EvFinalFirstPhase, EvMedals, ifnull(t2.TeCoId,t3.TeCoId) as HasMedal, (t2.TeCoId is NOT NULL) as HasGoldMedal, EvShootOff
    FROM Events 
    inner join Teams t1 on t1.TeEvent=EvCode and t1.TeTournament=EvTournament
    left join Teams t2 on t2.TeEvent=EvCode and t2.TeTournament=EvTournament and t2.TeRankFinal=EvWinnerFinalRank
    left join Teams t3 on t3.TeEvent=EvCode and t3.TeTournament=EvTournament and t3.TeRankFinal=(EvWinnerFinalRank+2)
    WHERE EvTournament=" . StrSafe_DB($_SESSION['TourId']) . " AND EvTeamEvent=1 and EvCodeParentWinnerBranch=0
    group by EvCode, EvProgr 
    ORDER BY EvProgr";

	$RsEv=safe_r_sql($Sql);
	while($MyRowEv=safe_fetch($RsEv)) {
		if($MyRowEv->EvMedals and $MyRowEv->HasMedal) {
			$ShowMedals=true;
		}
		if($MyRowEv->EvFinalFirstPhase and !$MyRowEv->HasGoldMedal) {
			$ShowFinalBook=false;
		}

		$QualCode='TQ' . $MyRowEv->EvCode;
		$FinCode='TF' . $MyRowEv->EvCode;
		$BraCode='TB' . $MyRowEv->EvCode;

		$outputTeamAbs .='<div style="display:flex;margin-bottom:0.5em;align-items:center;"><div><input type="checkbox" name="QualificationTeam[]" value="' . $QualCode . '"></div><div>' . $MyRowEv->EvCode . '&nbsp;-&nbsp;' . $MyRowEv->EvEventName . '<br/>'.$MyRowEv->MinArrows.($MyRowEv->MinArrows== $MyRowEv->Arrows ? '' : '-'.$MyRowEv->Arrows).' / '.substr($MyRowEv->LastUpdate,0,-3).'</div></div>';

		// Field/3D eliminations and Pools...
		switch($MyRowEv->EvElimType) {
			case 0:
				// do nothing
				break;
			case 5:
				// RoundRobin
				if($MyRowEv->EvE1ShootOff) {
					$Robin=1;
					$ElimCode='R' .$MyRowEv->EvTeamEvent. $MyRowEv->EvCode;
					$outputRobinTeam .='<input type="checkbox" name="RobinTeam[]" value="'.$ElimCode.'">' . $MyRowEv->EvCode . '&nbsp;-&nbsp;' . $MyRowEv->EvEventName . '<br/>';
				}
				break;
		}

		// solo chi ha la fase > 0 va avanti
		if($MyRowEv->EvFinalFirstPhase AND !in_array($MyRowEv->EvCode, $_SESSION['MenuFinT'])) {
			$outputTeamBra .='<input type="checkbox" name="BracketsTeam[]" value="' . $BraCode . '">' . $MyRowEv->EvCode . '&nbsp;-&nbsp;' . $MyRowEv->EvEventName . '<br/>';
		}
		if(($MyRowEv->EvFinalFirstPhase or $MyRowEv->EvElimType==5) AND !(in_array($MyRowEv->EvCode, $_SESSION['MenuFinT']) or in_array($MyRowEv->EvCode, $_SESSION['MenuRobin']))) {
			$outputTeamFin .='<input type="checkbox" name="FinalTeam[]" value="' . $FinCode . '">' . $MyRowEv->EvCode . '&nbsp;-&nbsp;' . $MyRowEv->EvEventName . '<br/>';
		}
	}
}

$JS_SCRIPT=array(
	'<link type="text/css" rel="stylesheet" href="'.$CFG->ROOT_DIR.'Final/OrisCompleteBookChoose.css" />',
	'<script type="text/javascript" src="'.$CFG->ROOT_DIR.'Final/OrisCompleteBookChoose.js"></script>',
);

$PAGE_TITLE=get_text('CompleteResultBook');
$IncludeFA = true;
$IncludeJquery = true;

include('Common/Templates/head.php');
?>
<form method="POST" target="PrintOut">
<table class="Tabella freeWidth">
<tr><th class="Title" colspan="4"><?php echo get_text('CompleteResultBook'); ?></th></tr>

<!-- Delete / Show records line -->
<tr>
    <td class="Left" colspan="2"></td>
    <td colspan="2" class="Right">
        <span><?php echo get_text('showRecords','Tournament'); ?><input name="showRecords" type="checkbox" id="showRecords" <?php echo $RECORDS ? 'checked="checked"' : ''; ?> /></span>
    </td>
</tr>
<tr class="Divider"><th colspan="4"></th></tr>

<!-- Stats -->
<tr>
    <td class="Bold Deletable"><input type="checkbox" value="STE" name="STE" class="removeAfterUpload" /><?php echo get_text('StatEvents','Tournament'); ?></td>
    <td class="Bold Center" colspan="2"></td>
    <td class="Bold Deletable"><input type="checkbox" value="STC" name="STC" class="removeAfterUpload" /><?php echo get_text('StatCountries','Tournament'); ?></td>
</tr>

<!-- Startlists -->
<tr>
    <td class="Bold Deletable"><input type="checkbox" value="ENE" name="ENE" class="removeAfterUpload" /><?php echo get_text('StartlistTeam','Tournament'); ?></td>
    <td class="Bold Deletable"><input type="checkbox" value="ENS" name="ENS" class="removeAfterUpload" /><?php echo get_text('StartlistSession','Tournament'); ?></td>
    <td class="Bold Deletable InBook"><input type="checkbox" value="ENC" name="ENC" class="removeAfterUpload" /><?php echo get_text('StartlistCountry','Tournament'); ?></td>
    <td class="Bold Deletable"><input type="checkbox" value="ENA" name="ENA" class="removeAfterUpload" /><?php echo get_text('StartlistAlpha','Tournament'); ?></td>
</tr>

<?php
if($IsRunArchery) {
	echo '<tbody id="Tbody-EVENTS">';

	// Final Rankings
	echo '<tr class="tit_Bra'.(($outputIndFin or $outputTeamFin) ? '' : ' hidden').'">';
	// Individual rank
	echo '<td class="Bold Left Deletable"><div id="tit_IndFin" '.($outputIndFin ? '' : 'class="hidden"').'>'
		. '<input type="checkbox" id="allIndFin" onclick="setAllCheck(\'FinalInd[]\',this.id);">&nbsp;'
		. get_text('Rankings') . ' - ' . get_text('Individual')
		. '</div></td>'
		. '<td class="Left Deletable InBook" id="sel_IndFin">'
		. ($outputIndFin ? $outputIndFin : '&nbsp;')
		. '</td>';

	// Team Rank
	echo '<td class="Bold Left Deletable"><div id="tit_TeamFin" '.($outputTeamFin ? '' : 'class="hidden"').'>'
		. '<input type="checkbox" id="allTeamFin" onclick="setAllCheck(\'FinalTeam[]\',this.id);">&nbsp;'
		. get_text('Rankings') . ' - ' . get_text('Team')
		. '</div></td>'
		. '<td class="Left Deletable InBook" id="sel_TeamFin">'
		. ($outputTeamFin ? $outputTeamFin : '&nbsp;')
		. '</td>';

	echo '</tr>';
	echo '</tbody>';
} else {
	// Regular archery
	// Qualifications (Events)
	echo '<tr class="tit_Abs'.(($outputIndAbs or $outputTeamAbs) ? '' : ' hidden').'"><th colspan="4">'.get_text('Q-Session', 'Tournament').'</th></tr>';
	echo '<tbody id="Tbody-QUAL">';
	echo '<tr class="tit_Abs'.(($outputIndAbs or $outputTeamAbs) ? '' : ' hidden').'">';

	// Individual Qualifications
	echo '<td class="Bold Left Deletable"><div id="tit_IndAbs" '.($outputIndAbs ? '' : 'class="hidden"').'>';
	echo '<input type="checkbox" id="allResultIndAbs" onclick="setAllCheck(\'QualificationInd[]\',this.id);">&nbsp;'.get_text('ResultIndAbs','Tournament');
	echo (getModuleParameter('ISK-NG','CalcFinInd',0, 0, true) == 1 ? '<br><span class="text-danger">'.get_text('RkCalcOffWarning', 'ISK').'</span>' : '');
	echo '</div></td>';

	echo '<td class="Left Deletable InBook" id="sel_IndAbs">';
	echo $outputIndAbs ? $outputIndAbs : '&nbsp;';
	echo '</td>';

	// Team Qualifications
	echo '<td class="Bold Left Deletable"><div id="tit_TeamAbs" '.($outputTeamAbs ? '' : 'class="hidden"').'>';
	echo '<input type="checkbox" id="allResultTeamAbs" onclick="setAllCheck(\'QualificationTeam[]\',this.id);">&nbsp;' . get_text('ResultSqAbs', 'Tournament');
	echo (getModuleParameter('ISK-NG','CalcFinTeam',0, 0, true) == 1 ? '<br><span class="text-danger">'.get_text('RkCalcOffWarning', 'ISK').'</span>' : '');
	echo '</div></td>';

	echo '<td class="Left Deletable InBook" id="sel_TeamAbs">';
	echo $outputTeamAbs ? $outputTeamAbs : '&nbsp;';
	echo '</td>';

	echo '</tr>';
	echo '</tbody>';

	// Eliminations (HF & 3D)
	if($Elim4) {
		$ElimCode='EL4';
		$outputElim='<input type="checkbox" name="EliminationStartlist[]" value="'.$ElimCode.'" class="removeAfterUpload">' . get_text('StartList', 'Tournament') . ' '.get_text('WA_Pool4').'<br/>' . $outputElim;
	}
	if($Elim3) {
		$ElimCode='EL3';
		$outputElim='<input type="checkbox" name="EliminationStartlist[]" value="'.$ElimCode.'" class="removeAfterUpload">' . get_text('StartList', 'Tournament') . ' '.get_text('WG_Pool2').'<br/>' . $outputElim;
	}
	if($Elim2) {
		$ElimCode='EL2';
		$outputElim='<input type="checkbox" name="EliminationStartlist[]" value="'.$ElimCode.'" class="removeAfterUpload">' . get_text('StartlistSession', 'Tournament') . ' '.get_text('Eliminations').' 2<br/>' . $outputElim;
	}
	if($Elim1) {
		$ElimCode='EL1';
		$outputElim='<input type="checkbox" name="EliminationStartlist[]" value="'.$ElimCode.'" class="removeAfterUpload">' . get_text('StartlistSession', 'Tournament') . ' '.get_text('Eliminations'). ' 1<br/>' . $outputElim;
	}

	echo '<tr class="tit_Elim'.($outputElim ? '' : ' hidden').'"><th colspan="4">'.get_text('E-Session', 'Tournament').'</th></tr>';
	echo '<tbody id="Tbody-ELIM">';
	echo '<tr class="tit_Elim'.($outputElim ? '' : ' hidden').'">';
	echo '<td class="Bold Left Deletable">';
	echo '<input type="checkbox" id="allResultElim" onclick="setAllCheck(\'EliminationInd[]\',this.id);">&nbsp;';
	echo get_text('Elimination');
	echo '</td>';
	echo '<td class="Left Deletable InBook">';
	echo $outputElim ? $outputElim : '&nbsp;';
	echo '</td>';
	echo '<td colspan="2" class="Left">&nbsp;</td>';
	echo '</tr>';
	echo '</tbody>';

	// Round Robin
	echo '<tr class="tit_Robin'.(($outputRobin or $outputRobinTeam) ? '' : ' hidden').'"><th colspan="4">'.get_text('R-Session', 'Tournament').'</th></tr>';
	echo '<tbody id="Tbody-ROBIN">';
	echo '<tr class="tit_Robin'.(($outputRobin or $outputRobinTeam) ? '' : ' hidden').'">';
	echo '<td class="Bold Left Deletable">';
	if($outputRobin) {
		echo '<input type="checkbox" id="allResultRobin" onclick="setAllCheck(\'RobinInd[]\',this.id);">&nbsp;';
		echo get_text('R-Session','Tournament');
	}
	echo '</td>';
	echo '<td class="Left Deletable InBook">';
	echo $outputRobin ?: '&nbsp;';
	echo '</td>';
	echo '<td class="Bold Left Deletable">';
	if($outputRobinTeam) {
		echo '<input type="checkbox" id="allResultRobinTeam" onclick="setAllCheck(\'RobinTeam[]\',this.id);">&nbsp;';
		echo get_text('R-Session','Tournament');
	}
	echo '</td>';
	echo '<td class="Left Deletable InBook">';
	echo $outputRobinTeam ?: '&nbsp;';
	echo '</td>';
	echo '</tr>';
	echo '</tbody>';

	// Brackets & Final Rankings
	echo '<tr class="tit_Bra'.(($outputIndBra or $outputTeamBra or $outputIndFin or $outputTeamFin) ? '' : ' hidden').'"><th colspan="4">'.get_text('Events', 'Tournament').'</th></tr>';
	echo '<tbody id="Tbody-EVENTS">';
	echo '<tr class="tit_Bra'.(($outputIndBra or $outputTeamBra) ? '' : ' hidden').'">';

	// Individual brackets
	echo '<td class="Bold Left Deletable"><div id="tit_IndBra" '.($outputIndBra ? '' : 'class="hidden"').'>'
		. '<input type="checkbox" id="allIndBra" onclick="setAllCheck(\'BracketsInd[]\',this.id);">&nbsp;'
		. get_text('Brackets') . ' - ' . get_text('Individual')
		. '</div></td>'
		. '<td class="Left Deletable InBook" id="sel_IndBra">'
		. ($outputIndBra ? $outputIndBra : '&nbsp;')
		. '</td>';

	// Team brackets
	echo '<td class="Bold Left Deletable"><div id="tit_TeamBra" '.($outputTeamBra ? '' : 'class="hidden"').'>'
		. '<input type="checkbox" id="allTeamBra" onclick="setAllCheck(\'BracketsTeam[]\',this.id);">&nbsp;'
		. get_text('Brackets') . ' - ' . get_text('Team')
		. '</div></td>'
		. '<td class="Left Deletable InBook" id="sel_TeamBra">'
		. ($outputTeamBra ? $outputTeamBra : '&nbsp;')
		. '</td>';

	echo '</tr>';

	// divider
	echo '<tr class="Divider"><th colspan="4"></th></tr>';

	// Final Rankings
	echo '<tr class="tit_Bra'.(($outputIndFin or $outputTeamFin) ? '' : ' hidden').'">';
	// Individual rank
	echo '<td class="Bold Left Deletable"><div id="tit_IndFin" '.($outputIndFin ? '' : 'class="hidden"').'>'
		. '<input type="checkbox" id="allIndFin" onclick="setAllCheck(\'FinalInd[]\',this.id);">&nbsp;'
		. get_text('Rankings') . ' - ' . get_text('Individual')
		. '</div></td>'
		. '<td class="Left Deletable InBook" id="sel_IndFin">'
		. ($outputIndFin ? $outputIndFin : '&nbsp;')
		. '</td>';

	// Team Rank
	echo '<td class="Bold Left Deletable"><div id="tit_TeamFin" '.($outputTeamFin ? '' : 'class="hidden"').'>'
		. '<input type="checkbox" id="allTeamFin" onclick="setAllCheck(\'FinalTeam[]\',this.id);">&nbsp;'
		. get_text('Rankings') . ' - ' . get_text('Team')
		. '</div></td>'
		. '<td class="Left Deletable InBook" id="sel_TeamFin">'
		. ($outputTeamFin ? $outputTeamFin : '&nbsp;')
		. '</td>';

	echo '</tr>';
	echo '</tbody>';

	// ORIS SPECIFIC FILES
	echo '<tr class="Divider tit_MedBook'.(($ShowMedals or $ShowFinalBook) ? '' : ' hidden').'"><th colspan="4"></th></tr>';
	echo '<tr class="tit_MedBook'.(($ShowMedals or $ShowFinalBook) ? '' : ' hidden').'">
    <td class="Bold Center Deletable InBook"><div class="tit_Med'.($ShowMedals ? '' : ' hidden').'"><input type="checkbox" name="MEDSTD">'.get_text('MedalStanding').'</div></td>
    <td colspan="2" class="Bold Center Deletable"><div class="tit_Book'.($ShowFinalBook ? '' : ' hidden').'"><input type="checkbox" name="BOOK" onclick="SelectBook(this)">'.get_text('CompleteResultBook').'</div></td>
    <td class="Bold Center Deletable InBook"><div class="tit_Med'.($ShowMedals ? '' : ' hidden').'"><input type="checkbox" name="MEDLST">'.get_text('MedalList').'</div></td>
    </tr>';
	echo '<tr class="tit_RecBook">
    <td class="Bold Center Deletable InBook"><div class="tit_Rec"><input type="checkbox" name="RECSTD">'.get_text('StatRecordsStanding','Tournament').'</div></td>
    <td colspan="2" class="Bold Center Deletable InBook"><div class="tit_Staff"><input type="checkbox" name="STF">'.get_text('StaffOnField','Tournament').'</div></td>
    <td class="Bold Center Deletable InBook"><div class="tit_Rec"><input type="checkbox" name="RECBRK">'.get_text('StatRecordsBroken','Tournament').'</div></td>
    </tr>';
}

if (!IsBlocked(BIT_BLOCK_PUBBLICATION)) {
	echo '<tr class="Divider"><th colspan="4" class="Title"></th></tr>';
	echo '<tr><td colspan="4" class="Center"><input type="submit" value="' . get_text('CmdOk') . '"></td></tr>';
}
?>
</table>
</form>
<?php
include('Common/Templates/tail.php');
