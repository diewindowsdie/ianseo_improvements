<?php
require_once(dirname(__FILE__, 2) . '/config.php');
require_once('Common/Lib/CommonLib.php');
require_once('Common/Lib/Fun_Modules.php');
$JSON=[
    'error'=>1
];

if(!CheckTourSession() or !hasFullACL(AclCompetition, 'cSchedule', AclReadWrite)) {
    JsonOut($JSON);
}

if(empty($_SESSION['ActiveSession'])) {
    $_SESSION['ActiveSession']=Get_Tournament_Option('ActiveSession',[]);
}

$JSON['error']=0;
if(in_array($_REQUEST['Activate'], $_SESSION['ActiveSession']) and empty($_REQUEST["reqAction"])) {
    unset($_SESSION['ActiveSession'][array_search($_REQUEST['Activate'], $_SESSION['ActiveSession'])]);
} else if(!empty($_REQUEST["reqAction"])) {
    $_SESSION['ActiveSession'][]=$_REQUEST['Activate'];
}
$JSON['active']=$_SESSION['ActiveSession'];
Set_Tournament_Option('ActiveSession', $_SESSION['ActiveSession']);
runJack("ScheduleRunUpdate", $_SESSION['TourId'], array("ActiveSession"=>$_SESSION['ActiveSession'], "TourId"=>$_SESSION['TourId']));

JsonOut($JSON);
