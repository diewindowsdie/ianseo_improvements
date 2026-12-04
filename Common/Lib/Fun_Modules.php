<?php

function module_exists($name) {
    if ($name === "ISK-NG_Live") {
        return true;
    }

	global $CFG;
	return file_exists($CFG->INCLUDE_PATH.'/Modules/'.$name);
}

function getModuleParameter($module, $param, $defaultValue='', $TourId=0, $clear=false) {
	static $Parameters=array();
	if($clear and isset($Parameters[$module][$param])) unset($Parameters[$module][$param]);
	if(empty($TourId) and !empty($_SESSION['TourId'])) {
		$TourId=$_SESSION['TourId'];
	} else {
		unset($Parameters[$module][$param]);
	}
	if(empty($Parameters[$module][$param])) {
		$TmpSql = "SELECT MpValue, MpParameter
			FROM ModulesParameters
			WHERE MpModule=" . StrSafe_DB($module) . "
			AND MpTournament=" .  StrSafe_DB($TourId);
		$Rs=safe_r_sql($TmpSql);
		while($r=safe_fetch($Rs)) {
			if($r->MpValue) {
				if(($tmp=@unserialize($r->MpValue))===false) {
					$tmp=$r->MpValue;
				}
			} else {
				$tmp=$r->MpValue;
			}
			$Parameters[$module][$r->MpParameter]=$tmp;
		}
	}
	if(isset($Parameters[$module][$param])) {
		return $Parameters[$module][$param];
	} else {
		return $defaultValue;
	}
}

function getModuleParameterLike($module, $param, $TourId=0) {
	$Ret=array();
	if(empty($TourId) and !empty($_SESSION['TourId'])) {
		$TourId=$_SESSION['TourId'];
	}
	$TmpSql = "SELECT MpValue, MpParameter
		FROM ModulesParameters
		WHERE MpModule=" . StrSafe_DB($module) . "
		and MpParameter like ".StrSafe_DB($param)."
		AND MpTournament=" .  StrSafe_DB($TourId);
	$Rs=safe_r_sql($TmpSql);
	while($r=safe_fetch($Rs)) {
		if($r->MpValue) {
			if(($tmp=@unserialize($r->MpValue))===false) {
				$tmp=$r->MpValue;
			}
		} else {
			$tmp=$r->MpValue;
		}
		$Ret[$r->MpParameter]=$tmp;
	}

	return $Ret;
}

function getModule($module, $like='', $TourId=0) {
	$ret=array();
	if(empty($TourId) and !empty($_SESSION['TourId'])) {
		$TourId=$_SESSION['TourId'];
	}
	$TmpSql = "SELECT MpValue, MpParameter
		FROM ModulesParameters
		WHERE MpModule=" . StrSafe_DB($module) ."
		AND MpTournament=" .  StrSafe_DB($TourId)
		. ($like ? " AND MpParameter like '$like'" : '');

	$Rs=safe_r_sql($TmpSql);
	while($r=safe_fetch($Rs)) {
		if($r->MpValue) {
			if(($tmp=@unserialize($r->MpValue))===false) {
				$tmp=$r->MpValue;
			}
		} else {
			$tmp=$r->MpValue;
		}
		$ret[$r->MpParameter]=$tmp;
	}

	return $ret;
}

function setModuleParameter($module, $param, $value, $TourId=0) {
	if(empty($TourId)) $TourId=$_SESSION['TourId'];
	$Query = "INSERT into ModulesParameters
		SET MpValue=" . StrSafe_DB(serialize($value)) . ",
		MpModule=" . StrSafe_DB($module) . ",
		MpParameter=" . StrSafe_DB($param) . ",
		MpTournament=" .  StrSafe_DB($TourId) . "
		ON DUPLICATE KEY UPDATE MpValue=" . StrSafe_DB(serialize($value)) ;
	safe_w_SQL($Query);
	return getModuleParameter($module, $param, $value, $TourId, true);
}

function resetModuleParameters($module, $saved=[], $TourId=0) {
	if(empty($TourId)) $TourId=$_SESSION['TourId'];
	$Query = "delete from ModulesParameters
		where MpTournament={$TourId}
			and MpModule=" . StrSafe_DB($module);
	if($saved) {
		$Query.=" and MpParameter not in (" . implode(',', StrSafe_DB($saved)) . ")";
	}
	safe_w_SQL($Query);
}

function delModuleParameter($module, $param, $TourId=0) {
	if(empty($TourId)) $TourId=$_SESSION['TourId'];
	$Query = "delete from ModulesParameters
		where
		MpModule=" . StrSafe_DB($module) . "
		AND MpParameter=" . StrSafe_DB($param) . "
		AND MpTournament=" .  StrSafe_DB($TourId);
	safe_w_SQL($Query);
	return getModuleParameter($module, $param, '', $TourId, true);
}

function registerJack($JackEvent, $notifiedModule, $include, $callback, $TourId=0, $extraParams=array()) {
	$jackArray = getModuleParameter("Jack", $JackEvent, array(), $TourId);
	if(!array_key_exists($notifiedModule, $jackArray)) {
		$jackArray[$notifiedModule] = array('include'=>'','callback'=>'','extraparams'=>'');
	}
	$jackArray[$notifiedModule]['include'] = $include;
	$jackArray[$notifiedModule]['callback'] = $callback;
	$jackArray[$notifiedModule]['extraparams'] = $extraParams;

	return setModuleParameter("Jack", $JackEvent, $jackArray, $TourId);
}

function removeJack($JackEvent, $notifiedModule, $TourId=0) {
	$jackArray = getModuleParameter("Jack", $JackEvent, array(), $TourId);
	if(array_key_exists($notifiedModule, $jackArray)) {
		unset($jackArray[$notifiedModule]);
	}
	if(count($jackArray)!=0) {
		return setModuleParameter("Jack", $JackEvent, $jackArray, $TourId);
	} else {
		return delModuleParameter("Jack", $JackEvent, $TourId);
	}
}

/**
 * Self-repairing UDP broadcast with active buffer draining/flushing.
 *
 * @param mixed $TourId
 * @param mixed $JackEvent
 * @param mixed $param
 * @param array $udpData Expected keys: 'port' (int), optional 'interfaces' (array)
 * @return bool
 */
function sendUdpBroadcastAsync($TourId, $JackEvent, $param, array $udpData) {
    static $sock = null;
    static $broadcastIps = null;

    // Helper: Rebuild and re-initialize socket handle
    $rebuildSocket = function () use (&$sock) {
        if ($sock !== null && is_resource($sock)) {
            @socket_close($sock);
        }
        $sock = null;

        $newSock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        if ($newSock === false) {
            return false;
        }

        @socket_set_option($newSock, SOL_SOCKET, SO_BROADCAST, 1);
        @socket_set_nonblock($newSock);

        // Maximize send buffer (8MB -> 4MB -> 1MB fallback)
        if (!@socket_set_option($newSock, SOL_SOCKET, SO_SNDBUF, 8388608)) {
            if (!@socket_set_option($newSock, SOL_SOCKET, SO_SNDBUF, 4194304)) {
                @socket_set_option($newSock, SOL_SOCKET, SO_SNDBUF, 1048576);
            }
        }

        $sock = $newSock;
        return true;
    };

    // Helper: Drain unread socket errors from the OS kernel queue
    $flushSocketErrors = function () use (&$sock, $rebuildSocket) {
        if ($sock === null || !is_resource($sock)) {
            return;
        }

        // Reading SO_ERROR clears the pending error state from the socket's internal OS queue
        $soError = @socket_get_option($sock, SOL_SOCKET, SO_ERROR);

        // Clear PHP-level error state
        socket_clear_error($sock);

        // If the OS socket reported a broken pipe, bad descriptor, or memory overrun, recycle it
        if ($soError !== 0 && $soError !== false) {
            $rebuildSocket();
        }
    };

    // 1. Ensure a valid socket handle exists
    if ($sock === null && !$rebuildSocket()) {
        return false;
    }

    // 2. Resolve target broadcast addresses (cached in memory)
    if ($broadcastIps === null) {
        $broadcastIps = [];
        $ifList = @net_get_interfaces();

        if ($ifList !== false) {
            foreach ($ifList as $ifName => $ifUni) {
                if (isset($udpData['interfaces']) && count($udpData['interfaces']) > 0 && !in_array($ifName, $udpData['interfaces'], true)) {
                    continue;
                }
                foreach ($ifUni['unicast'] as $if) {
                    if (isset($if['broadcast']) && filter_var($if['broadcast'], FILTER_VALIDATE_IP)) {
                        $broadcastIps[] = $if['broadcast'];
                    }
                }
            }
        }

        if (empty($broadcastIps)) {
            $broadcastIps[] = '255.255.255.255';
        }
    }

    // 3. Prepare payload
    $payloadData = [
        'comp' => getCodeFromId($TourId),
        'evt'  => $JackEvent,
        'data' => $param
    ];

    $msg = json_encode($payloadData) . "\n";
    $msgLength = strlen($msg);
    $port = (int)($udpData['port'] ?? 0);

    if ($port <= 0) {
        return false;
    }

    // 4. Send with inline error check & post-transmission drain
    $allSent = true;

    foreach ($broadcastIps as $ip) {
        $sentBytes = socket_sendto($sock, $msg, $msgLength, 0, $ip, $port);

        if ($sentBytes === false) {
            // Socket stuck or buffered out -> Clear error queue & rebuild handle
            $flushSocketErrors();

            // Retry sending once on a clean socket
            if ($sock !== null) {
                $sentBytes = socket_sendto($sock, $msg, $msgLength, 0, $ip, $port);
            }

            if ($sentBytes === false) {
                $allSent = false;
            }
        }
    }

    // 5. POST-TRANSMISSION FLUSH: Force-clear pending OS socket errors/locks
    $flushSocketErrors();

    return $allSent;
}

function runJack($JackEvent, $TourId=0, $param=array()) {
    global $CFG;
    if(module_exists('MQTTDistribution')) {
        require_once($CFG->DOCUMENT_PATH.'Modules/MQTTDistribution/LibMsgMQTT.inc.php');
        sendMqttMessageAsync($TourId, $JackEvent, $param);
    }
    $udpData = getModuleParameter('UDPBroadcast', 'setup', array('enable'=>false, 'port'=>1701, 'jackDisable'=>false), $TourId);
    if($udpData['enable']) {
        sendUdpBroadcastAsync($TourId, $JackEvent, $param, $udpData);
    }


    if(!($udpData['jackDisable'])) {
        //IMPORTANT: Don't change name of $Targets Variable!!!! Used in API-JSON call
        $Targets = getModuleParameter('Jack', $JackEvent, array(), $TourId, true);
        //if($Targets) {
//		error_log("Event $JackEvent triggered ".json_encode($param));
        //}
        foreach ($Targets as $Target => $Command) {
            if (is_file($Command['include'])) {
                require_once($Command['include']);
                foreach ($param as $k => $v) {
                    $Command['callback'] = str_replace("@" . $k, $v, $Command['callback']);
                }
                try {
                    //SISTEMAREDOPO NIMES - PROC RSI chiude su errore
                    eval($Command['callback']);
                } catch (Exception $e) {
                    debug_svela($e);
                }
            }
        }
    }
}