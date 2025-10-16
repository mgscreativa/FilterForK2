<?php

/**
 * @version     $Id: header.php 1747 2012-10-29 17:25:18Z lefteris.kavadas $
 * @package     K2
 * @author      JoomlaWorks http://www.joomlaworks.net
 * @copyright   Copyright (c) 2006 - 2012 JoomlaWorks Ltd. All rights reserved.
 * @license     GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */
defined('_JEXEC') or die;

require_once (dirname(__FILE__) . '/base.php');

class K2ElementHeader extends K2Element {

    public function fetchElement($name, $value, $node, $control_name) {

        $document = JFactory::getDocument();
        $document->addStyleSheet(JURI::root(true) . '/media/k2/assets/css/k2.modules.css?v=2.6.2');

        return '<div class="paramHeaderContainer"><div class="paramHeaderContent">' . JText::_($value) . '</div><div class="k2clr"></div></div>';
    }

    public function fetchTooltip($label, $description, $node, $control_name, $name) {
        return NULL;
    }

}

class JFormFieldHeader extends K2ElementHeader {

    var $type = 'header';

}

class JElementHeader extends K2ElementHeader {

    var $_name = 'header';

}
