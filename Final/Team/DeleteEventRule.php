<?php
require_once(dirname(dirname(dirname(__FILE__))) . '/config.php');
require_once('Common/Fun_Sessions.inc.php');
require_once('Qualification/Fun_Qualification.local.inc.php');
require_once('Common/Fun_Various.inc.php');

$JSON=array('error' => 1);
if (!CheckTourSession() or !hasFullACL(AclCompetition, 'cData', AclReadWrite)) {
    JsonOut($JSON);
}

if (IsBlocked(BIT_BLOCK_TOURDATA)) {
    JsonOut($JSON);
}

if (isset($_REQUEST['EvCode']) and isset($_REQUEST['DelGroup'])) {
    $Delete = "";
    if(isset($_REQUEST['Cl']) OR isset($_REQUEST['Div']) OR isset($_REQUEST['SubCl']) OR isset($_REQUEST['AddOns'])) {
        $Delete = "DELETE FROM EventClass WHERE EcCode=" . StrSafe_DB($_REQUEST['EvCode']) . " AND EcTeamEvent=" . StrSafe_DB($_REQUEST['DelGroup']) . " AND EcTournament=" . StrSafe_DB($_SESSION['TourId']).
            " AND EcClass=" . StrSafe_DB($_REQUEST['Cl']??'') . " AND EcDivision=" . StrSafe_DB($_REQUEST['Div']??'') . " AND EcSubClass=" . StrSafe_DB($_REQUEST['SubCl']??'') . " AND EcExtraAddons=" . intval($_REQUEST['AddOns']??0);
    } else {
        $Delete = "DELETE FROM EventClass WHERE EcCode=" . StrSafe_DB($_REQUEST['EvCode']) . " AND EcTeamEvent=" . StrSafe_DB($_REQUEST['DelGroup']) . " AND EcTournament=" . StrSafe_DB($_SESSION['TourId']);
    }
    $Rs=safe_w_sql($Delete);
    if(safe_w_affected_rows()) {
        //Calculate MAX no of team component
        calcMaxTeamPerson(array($_REQUEST['EvCode']));
        safe_w_sql("UPDATE Events SET EvTourRules='' where EvCode=" . StrSafe_DB($_REQUEST['EvCode']) . " AND EvTeamEvent='1' AND EvTournament = " . StrSafe_DB($_SESSION['TourId']));
        // reset shootoff
        ResetShootoff($_REQUEST['EvCode'],1,0);
        //Rebuild Teams
        MakeTeamsAbs(null,null,$_REQUEST['EvCode']);
        $JSON['error']=0;
    }
}
JsonOut($JSON);
