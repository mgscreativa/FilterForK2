<?php

if (isset($task) && $task == "filterfork2") {
    if (isset($f)) {
        shRemoveFromGETVarsList('f');

        $shAppendString = http_build_query(array("f" => $f), '', '&');
    }

    if (isset($mid)) {
        shRemoveFromGETVarsList('mid');
    }

    if (JFactory::getDocument()->getType() != "json") {

        foreach ((array) $GLOBALS['shRebuildNonSef'] as $k => $v) {

            if ($v == "&f[]=Array")
                unset($GLOBALS['shRebuildNonSef'][$k]);
        }
        parse_str($string, $vars);

        if (isset($vars['f'])) {
            unset($vars['f']);
            $string = urldecode(http_build_query($vars, '', '&'));
        }

        include JPATH_SITE.'/plugins/sh404sefextplugins/k2/adapters/com_k2.v2.php';
    }
} else {
    include JPATH_SITE.'/plugins/sh404sefextplugins/k2/adapters/com_k2.v2.php';
}

	
		