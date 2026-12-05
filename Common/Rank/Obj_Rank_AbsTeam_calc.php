<?php
/**
 * Obj_Rank_AbsTeam
 * Implementa l'algoritmo di default per il calcolo della rank di qualificazione assoluta a squadre
 *
 * La tabella in cui vengono scritti i valori è la Teams.
 *
 * Per questa classe $opts ha la seguente forma:
 *
 * array(
 * 		events	=> array(<ev_1>,<ev_2>...<ev_n>) || string,			[calculate/read]
 * 		tournament => #												[calculate/read]
 * 		cutRank => #												[read]
 * 		skipExisting => #											[calculate]
 * 		components => #												[read]
 *
 * )
 *
 * con:
 * 	 events: l'array degli eventi assoluti oppure se scalare, una stringa usata in LIKE
 *	 tournament: Se impostato è l'id del torneo su cui operare altrimenti prende quello in sessione.
 *	 skipExisting: Se 1 non sovrascrive posizione e frecce di SO dove sono già valorizzati - Solo per Distanza = 0
 *   components: se impostato a false non ritorna i nomi dei componenti altrimenti sì

 */
class Obj_Rank_AbsTeam_calc extends Obj_Rank_AbsTeam {
/**
 * calculate()
 *
 * @Override
 *
 * (non-PHPdoc)
 * @see ianseo/Common/Rank/Obj_Rank#calculate()
*/
    public function calculate() {
        $this->rankChanged = array();
        $this->teamMemberChanged = array();
        $this->scoreChanged = array();
        $subCalculation = array();
        $filter = '';
        if(!empty($this->opts['calcEventsCoid']) and is_array($this->opts['calcEventsCoid'])) {
            $this->opts['events']=[];
            $filter = array();
            foreach ($this->opts['calcEventsCoid'] as $kcEC=>$vcEC) {
                $subCalculation[$kcEC] = $vcEC;
                $filter[] = "(EvCode = '" . $kcEC . "' AND  TecCoId IN (" . $vcEC . "))";
                $this->opts['events'][] = $kcEC;
            }
            $filter = " AND (". implode(' OR ', $filter). ")";

        } else if (!empty($this->opts['events'])) {
            if (is_array($this->opts['events'])) {
                array_walk($this->opts['events'], 'StrSafe_DB');
                $filter="AND EvCode IN ('" . implode("','",$this->opts['events']) . "')";
            }
            elseif(preg_match('/[%_]/', $this->opts['events'])) {
                $filter="AND EvCode LIKE " . StrSafe_DB($this->opts['events']);
            } else {
                $filter="AND EvCode = " . StrSafe_DB($this->opts['events']);
            }
        }

        $evPartial=array();
        $evMulti=array();
        $Sql = "SELECT DISTINCT EvCode, EvMultiTeam, EvMultiTeamNo, EvPartialTeam " .
            "FROM Events " .
            "INNER JOIN TeamEligibleComponent ON EvCode=TecEvent AND EvTournament=TecTournament " .
            "WHERE EvTournament={$this->tournament} AND EvTeamEvent=1 {$filter}";
        $q = safe_r_SQL($Sql);
        while ($r = safe_fetch($q)) {
            if($r->EvMultiTeam) {
                $evMulti[$r->EvCode]=$r->EvMultiTeamNo;
            }
            if($r->EvPartialTeam) {
                $evPartial[$r->EvCode]=$r->EvPartialTeam;
            }
        }
        $teamScore=array();
        $teamComponents=array();
        $teamComponentsInTeam=array();
        $teamComponentsCounter=array();

        $Sql = "SELECT DISTINCT TeEvent, TeCoId, TeSubTeam, TecId, TecECTeamEvent, EcNumber, QuScore, QuGold, QuXnine, QuHits ".
            "FROM `TeamEligibleComponent` ".
            "INNER JOIN Teams on TeEvent=TecEvent AND TecoId=TecCoId AND TeTournament=TecTournament AND TeSubTeam=IF(TecSubTeam!=0,TecSubTeam,TeSubTeam)" .
            "INNER JOIN Entries on TecId=EnId ".
            "INNER Join Qualifications on TecId=QuId ".
            "INNER JOIN Events On EvCode=TecEvent AND EvTeamEvent=1 AND EvTournament=TecTournament ".
            "INNER JOIN EventClass On EcCode=TecEvent and EcTeamEvent=TecECTeamEvent and EcTournament=TecTournament and EcDivision=EnDivision and EcClass=EnClass ".
            "WHERE TecTournament={$this->tournament} {$filter} ".
            "ORDER BY TeEvent, TeCoId, TeSubTeam, TecECTeamEvent, QuScore DESC, QuGold DESC, QuXnine DESC, QuHits DESC";
        $q = safe_r_SQL($Sql);
        $curEv = '';
        while ($r = safe_fetch($q)) {
            if($curEv != $r->TeEvent) {
                if($curEv != '') {
                   if($this->createTeam($curEv, $evMulti[$curEv]??0, $evPartial[$curEv]??0, $teamScore, $teamComponents, $teamComponentsCounter, $subCalculation)) {
                       $this->rankChanged[] = $curEv;
                   }
                }
                //Reset for next event
                $teamScore=array();
                $teamComponents=array();
                $teamComponentsInTeam=array();
                $teamComponentsCounter=array();
                $curEv = $r->TeEvent;
            }

            if(!array_key_exists($r->TeCoId, $teamScore)) {
                $teamScore[$r->TeCoId]=array($r->TeSubTeam=>array("s"=>0,"g"=>0,"x"=>0,"h"=>0));
                $teamComponents[$r->TeCoId]=array($r->TeSubTeam=>array());
                $teamComponentsInTeam[$r->TeCoId]=array();
                $teamComponentsCounter[$r->TeCoId]=array($r->TeSubTeam=>0);
            }
            if(!array_key_exists($r->TeSubTeam, $teamScore[$r->TeCoId])) {
                $teamScore[$r->TeCoId][$r->TeSubTeam]=array("s"=>0,"g"=>0,"x"=>0,"h"=>0);
                $teamComponents[$r->TeCoId][$r->TeSubTeam]=array();
                $teamComponentsCounter[$r->TeCoId][$r->TeSubTeam]=0;
            }
            if(!array_key_exists($r->TecECTeamEvent, $teamComponents[$r->TeCoId][$r->TeSubTeam])) {
                $teamComponents[$r->TeCoId][$r->TeSubTeam][$r->TecECTeamEvent]=array();
                $teamComponentsCounter[$r->TeCoId][$r->TeSubTeam]+=intval($r->EcNumber);
            }
            if(!in_array($r->TecId, $teamComponentsInTeam[$r->TeCoId]) and count($teamComponents[$r->TeCoId][$r->TeSubTeam][$r->TecECTeamEvent])<$r->EcNumber AND ($r->QuScore!=0 OR $r->QuHits!=0)) {
                $teamScore[$r->TeCoId][$r->TeSubTeam]['s'] += $r->QuScore;
                $teamScore[$r->TeCoId][$r->TeSubTeam]['g'] += $r->QuGold;
                $teamScore[$r->TeCoId][$r->TeSubTeam]['x'] += $r->QuXnine;
                $teamScore[$r->TeCoId][$r->TeSubTeam]['h'] += $r->QuHits;
                $teamComponents[$r->TeCoId][$r->TeSubTeam][$r->TecECTeamEvent][] = $r->TecId;
                $teamComponentsInTeam[$r->TeCoId][] = $r->TecId;
                $teamComponentsCounter[$r->TeCoId][$r->TeSubTeam]--;
            }
        }
        if($curEv != '') {
            if($this->createTeam($curEv, $evMulti[$curEv]??0, $evPartial[$curEv]??0, $teamScore, $teamComponents, $teamComponentsCounter, $subCalculation)) {
                $this->rankChanged[] = $curEv;
            }
        }


        $filter=(($f=$this->safeFilter())!==false ? $f : "");
        $orderBy="TeEvent, TeScore DESC, TeGold DESC, TeXnine DESC, TeSubTeam ";

        $q="
            SELECT
                TeTournament,TeCoId,TeSubTeam,TeEvent,IF(EvFinalFirstPhase=0,99999,coalesce(RrQualified, EvNumQualified)) AS QualifiedNo, EvFinalFirstPhase, EvFirstQualified, TeRank AS ActualRank,
                TeRank as actualRank, TeSO as actualSO,
                IF(EvRunning=1,IFNULL(ROUND(TeScore/TeHits,3),0),TeScore) AS TeScore, 
                IF(EvRunning=1,IFNULL(ROUND(TeGold/TeHits,3),0),TeGold) AS TeGold,
                IF(EvRunning=1,IFNULL(ROUND(TeXnine/TeHits,3),0),TeXnine) AS TeXnine,
                TeHits AS Hits 
                
             FROM Teams
            INNER JOIN Events ON TeEvent=EvCode AND TeTournament=EvTournament AND EvTeamEvent=1
            inner join IrmTypes on IrmId=TeIrmType and IrmShowRank=1
            left join (select max(RrPartSourceRank) as RrQualified, RrPartEvent from RoundRobinParticipants where RrPartTournament={$this->tournament} and RrPartTeam=1 and RrPartSourceLevel=0 group by RrPartEvent) RoundRobin on RrPartEvent=EvCode and EvElimTYpe=5
             WHERE
                TeTournament={$this->tournament} AND TeFinEvent=1 AND TeIsValidTeam=1
                {$filter}
             ORDER BY
                {$orderBy}
        ";
        //print $q;exit;

        $r=safe_r_sql($q);

        if (safe_num_rows($r)>0) {
            $curGroup = "";
            $myRank = 1;
            $myPos = 0;

            $myScoreOld = 0;
            $myGoldOld = 0;
            $myXNineOld = 0;
            $mySoScore=array();
            $myGroupStartPos=0;
            $currentRow=-1;

            while($myRow=safe_fetch($r)) {
                $currentRow++;

                if ($curGroup != $myRow->TeEvent) {
                    $curGroup = $myRow->TeEvent;

                    $myRank = 1;
                    $myPos = 0;
                    $myScoreOld = 0;
                    $myGoldOld = 0;
                    $myXNineOld = 0;
                    $mySoScore=array();
                    $myGroupStartPos = $currentRow;

                    /*
                     * If starting phase is 1/12, I check the 8th position for shootoff,
                     */
                    if($Saved=SavedInPhase($myRow->EvFinalFirstPhase )) {
                        if(safe_num_rows($r) > ($myGroupStartPos + $Saved)) {
                            safe_data_seek($r,$myGroupStartPos + $Saved - 1);
                            $tmpMyRow = safe_fetch($r);
                            if($curGroup == $tmpMyRow->TeEvent) {
                                $tmpScore = $tmpMyRow->TeScore;
                                $tmpMyRow = safe_fetch($r);
                                //Controllo se c'è parimerito per entrare
                                if ($tmpScore == $tmpMyRow->TeScore AND $curGroup == $tmpMyRow->TeEvent) {
                                    $mySoScore[] = $tmpScore;
                                }
                            }
                            $tmpMyRow = NULL;
                        }
                        safe_data_seek($r,$myGroupStartPos+1);
                    }

                /*
                 * Carico l'ultimo punteggio per entrare.
                 * Vado a brancare la riga con l'ultimo Score buono
                 */
                    if(safe_num_rows($r) > ($myGroupStartPos + $myRow->QualifiedNo)) {
                        safe_data_seek($r,$myGroupStartPos + $myRow->QualifiedNo -1);
                        $tmpMyRow = safe_fetch($r);
                        if($curGroup == $tmpMyRow->TeEvent) {
                            $tmpScore = $tmpMyRow->TeScore;
                            $tmpMyRow = safe_fetch($r);
                            //Controllo se c'è parimerito per entrare
                            if ($tmpScore == $tmpMyRow->TeScore AND $curGroup == $tmpMyRow->TeEvent) {
                                $mySoScore[] = $tmpScore;
                            }
                        }
                        $tmpMyRow = NULL;
                    }
                    safe_data_seek($r,$myGroupStartPos+1);
                }
                $myPos++;
                $so=-1;

                // As for $mySoScore loading, in case of same score there is a SO.
                if(in_array($myRow->TeScore,$mySoScore)) {
                    if ($myRow->TeScore!=$myScoreOld) {
                        $myRank = $myPos;
                    }
                    $so=1;
                } else {
                    // all the other are tie only in case of Full Tie
                    if (!($myRow->TeScore==$myScoreOld AND $myRow->TeGold==$myGoldOld AND $myRow->TeXnine==$myXNineOld)) {
                        $myRank = $myPos;
                    }
                }

                //Before the first qualified we remove CT
                if ($myRow->EvFirstQualified != 1 AND $myPos == $myRow->EvFirstQualified) {
                    safe_w_SQL("UPDATE Teams SET TeSO=0 WHERE TeSO < 0 AND TeSO > " . (-1*$myRank) . " AND TeEvent='{$myRow->EventCode}' AND TeTournament={$this->tournament}");
                }
                //After the last qualified we do not check SO/CT any more
                if($myRow->EvFinalFirstPhase==0 OR ($myRank>($myRow->QualifiedNo + $myRow->EvFirstQualified -1))) {
                    $so = 0;
                }

                $myScoreOld = $myRow->TeScore;
                $myGoldOld = $myRow->TeGold;
                $myXNineOld = $myRow->TeXnine;


                $tmpRowData = array(	// passo 1 item alla volta
                    'team' 		=> $myRow->TeCoId,
                    'subteam' 	=> $myRow->TeSubTeam,
                    'event'		=> $myRow->TeEvent,
                    'rank'		=> $myRank,
                    'finalrank' => ($myRow->EvFinalFirstPhase ? -1 : $myRank),
                    'tiebreak'	=> '',
                    'decoded'	=> '',
                    'closest'   => 0,
                    'so'		=> ($so * $myRank)
                );
                if($myRow->actualRank!=0 AND $myRow->actualSO!=0 and $myRow->actualSO==($so * $myRank) AND array_key_exists('skipExisting',$this->opts) AND $this->opts['skipExisting']==1) {
                    $tmpRowData = array(	// passo 1 item alla volta
                        'team' 		=> $myRow->TeCoId,
                        'subteam' 	=> $myRow->TeSubTeam,
                        'event'		=> $myRow->TeEvent,
                        'so'		=> ($so * $myRank)
                    );
                }

                if(($x=$this->setRow(array($tmpRowData))) === false) {
                    return false;
                }
                if($myRank != $myRow->actualRank AND ($so * $myRank)!=$myRow->actualSO) {
                    $this->rankChanged[] = $myRow->TeEvent;
                }

            }
        }
        $this->rankChanged = array_unique($this->rankChanged);
        $this->teamMemberChanged = array_unique($this->teamMemberChanged);
        $this->scoreChanged = array_unique($this->scoreChanged);
        return true;
    }

/**
 * setRow().
 * Imposta le IndRank degli elementi passati.
 *
 * Questo è il metodo da chiamare quando si risolvono gli spareggi perchè chi non passa ha la rank a posto
 * grazie a calculate() e gli altri (sia quelli a cavallo che i buoni di sicuro) vanno impostati a mano.
 *
 *
 * @param mixed $items: array degli elementi da scrivere.
 * 		La struttra è la seguente:
 * 			array(
 * 				array(
 * 					team 		=> <id>		 (chiave)
 * 					subteam		=> <subteam> (chiave)
 * 					event 		=> <ev>		 (chiave)
 * 					rank 		=> <rank>
 * 					tiebreak 	=> <arrowstring>
 * 					so 			=> <so>
 * 				)
 * 			)
 *		con <id> l'id della squadra,<subteam> il subteam, <ev> l'evento, <arrowstring> l'arrowstring delle frecce di tie (opzionale),
 *		<rank> la rank da impostare (opzionale), e <so> prima degli spareggi vale come la rank se non ci sono spareggi; 0 per chi non passa e negativo come la rank in caso di gialli (opzionale).
 *		L'arrowstring, e l'so comunque sono considerati solo se <dist>==0
 *
 *		Deve essere presente almeno un campo opzionale se no il metodo ritorna errore.
 *
 *
 * @return mixed: ritorna le affected_rows oppure false se c'è qualche errore
 * 		(non salva gli eventuali elementi successivi a quello che ha generato l'errore)
*/
    public function setRow($items=array()) {
    // campi mandatory per $item
        $params=array('team','subteam','event');

        $affected=0;

        foreach ($items as $item) {
            /*print '<pre>';
            print_r($item);
            print '</pre>';*/

            $paramsOk=true;

            $canUp=false;
    /*
     *  controllo che ci siano i campi mandatory
     */
            foreach ($params as $p) {
                if (!array_key_exists($p,$item)) {
                    $paramsOk=false;
                    $ret=false;
                    break;
                }
            }

            if (!$paramsOk) continue;


            $date=date('Y-m-d H:i:s');

            $q = "UPDATE Teams SET TeTimeStamp='{$date}' ";

        /* campi opzionali e basta */
            if (array_key_exists('rank',$item)) {
                $canUp=true;
                $q.=",TeRank={$item['rank']}";
                if (array_key_exists('finalrank',$item) AND $item['finalrank']!=-1) {
                    $q.=",TeRankFinal={$item['finalrank']}";
                }
            }


            if (array_key_exists('tiebreak',$item)) {
                $canUp=true;
                $q.=",TeTiebreak='{$item['tiebreak']}'";
            }

            if (array_key_exists('decoded',$item)) {
                $canUp=true;
                $q.=",TeTbDecoded='{$item['decoded']}'";
            }

            if (array_key_exists('closest',$item)) {
                $canUp=true;
                $q.=",TeTbClosest='{$item['closest']}'";
            }

            if (array_key_exists('so',$item)) {
                $canUp=true;
                $q.=",TeSO={$item['so']}";
            }


            $q .=" WHERE TeCoId=" . $item['team'] . " AND TeSubTeam=" . $item['subteam']. " AND TeFinEvent=1 AND TeEvent='" . $item['event'] . "' AND TeTournament=" . $this->tournament;

            //print $q.'<br><br>';

            if (!$canUp) {
                return false;
            }
            $r=safe_w_sql($q);

            $affected+=safe_w_affected_rows();
        }

        return $affected;
    }

    private function createTeam($ev, $evMulti, $evPartial, $teamScore, $teamComponents, $teamComponentsCounter, $subCalculation) {
        $teamValues=array();
        $kTValues=array();
        $componentValues=array();
        $kCValues=array();
        foreach ($teamScore as $kTeam=>$vsubTeam) {
            foreach ($vsubTeam as $kSubTeam=>$vScore) {
                if($evPartial or (!$evPartial and $teamComponentsCounter[$kTeam][$kSubTeam]==0)) {
                    //in case no partial team and the team is complete
                    $teamValues[] = "UPDATE Teams SET `TeScore`= " . intval($teamScore[$kTeam][$kSubTeam]['s']) . ", 
                        `TeHits`=" . intval($teamScore[$kTeam][$kSubTeam]['h']) . ", 
                        `TeGold`=" . intval($teamScore[$kTeam][$kSubTeam]['g']) . ", 
                        `TeXnine`=" . intval($teamScore[$kTeam][$kSubTeam]['x']) . ", 
                        `TeIsValidTeam`=1 
                        WHERE `TeEvent`='$ev' and `TeTournament`=$this->tournament and `TeFinEvent`=1 and `TeCoId`=$kTeam AND `TeSubTeam`=$kSubTeam ";
                    $kTValues[] =  "($kTeam, $kSubTeam)";

                    $tcCounter=0;
                    foreach($teamComponents[$kTeam][$kSubTeam] as $kSubRule=>$vSubRule) {
                        foreach($vSubRule as $kAth=>$vAth) {
                            $tcCounter++;
                            $kCValues[] = "($kTeam, $kSubTeam, $vAth)";
                            $componentValues[] = "($kTeam, $kSubTeam, $this->tournament, '$ev', $vAth, 1, $tcCounter)";
                        }
                    }
                }
            }
        }
        $didChange = false;
        $Sql = "UPDATE Teams SET `TeScore`=0, `TeHits`=0, `TeGold`=0, `TeXnine`=0, `TeIsValidTeam`=0 
            WHERE `TeEvent`='$ev' and `TeTournament`=$this->tournament and `TeFinEvent`=1 ";
            if(!empty($subCalculation[$ev])) {
                $Sql .= "AND TeCoId IN (".$subCalculation[$ev].")";
            }
            if(count($kTValues)) {
                $Sql .= "AND (`TeCoId`, `TeSubTeam`) NOT IN (" . implode(',', $kTValues) . ")";
            }
        safe_w_SQL($Sql);
        if (safe_w_affected_rows()) {
            $this->scoreChanged[] = $ev;
        }
        foreach ($teamValues as $Sql) {
            safe_w_SQL($Sql);
            if (safe_w_affected_rows()) {
                $this->scoreChanged[] = $ev;
            }
        }
        $Sql = "DELETE FROM TeamComponent WHERE `TcTournament`=$this->tournament and `TcEvent`='$ev' and `TcFinEvent`=1 ";
        if(!empty($subCalculation[$ev])) {
            $Sql .= "AND TcCoId IN (".$subCalculation[$ev].")";
        }
        if(count($kCValues)) {
            $Sql .= "and (`TcCoId`, `TcSubTeam`,  `TcId`) NOT IN (" . implode(',', $kCValues) . ")";
        }
        safe_w_SQL($Sql);
        if (safe_w_affected_rows()) {
            $didChange = true;
            $this->teamMemberChanged[] = $ev;
        }
        if(count($componentValues)) {
            $Sql = "INSERT INTO TeamComponent (`TcCoId`, `TcSubTeam`, `TcTournament`, `TcEvent`, `TcId`, `TcFinEvent`, `TcOrder`) 
                VALUES " .implode(',',$componentValues). " ON DUPLICATE KEY UPDATE `TcOrder` = VALUES(`TcOrder`)";
        }
        safe_w_SQL($Sql);
        if(safe_w_affected_rows()) {
            $didChange = true;
            $this->teamMemberChanged[] = $ev;
        }
        return $didChange;
    }
}
