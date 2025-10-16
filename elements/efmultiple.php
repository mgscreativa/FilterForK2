<?php

/**
 * @version		$Id: efmultiple.php 5 2013-08-17 Z grigor.mihov $
 * @package		K2
 * @author		Styleware http://www.styleware.eu
 * @copyright	Copyright (c) 2012 Styleware,  All rights reserved.
 * @license		GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */
// no direct access
defined('_JEXEC') or die('Restricted access');

require_once(dirname(__FILE__) . "/base.php");

jimport('joomla.form.formfield');

class JFormFieldEfmultiple extends JFormField {

    var $type = 'Efmultiple';

    function getInput() {
        return JElementEfmultiple::fetchElement($this->name, $this->value, $this->element, $this->options['control']);
    }

}

jimport('joomla.html.parameter.element');

class JElementEfmultiple extends Jform {

    var $_name = 'Efmultiple';

    function fetchElement($name, $value, &$node, $control_name) {
        $params = &JComponentHelper::getParams('com_k2');



        $db = &JFactory::getDBO();

        if (modFilterfork2Compat::is_k2_3()) {
            $query = "SELECT m.id, m.name FROM #__k2_extra_fields m  WHERE m.type NOT IN ('csv', 'header', 'image', 'labels', 'link') and m.state = 1 ORDER BY m.ordering";
        } else {
            $query = "SELECT m.id, m.name FROM #__k2_extra_fields m  WHERE m.type NOT IN ('csv', 'header', 'image', 'labels', 'link') and m.published = 1 ORDER BY m.ordering";
        }
        $db->setQuery($query);
        $mitems = $db->loadObjectList();

        //check is there extrafields
        if (empty($mitems)) {
            $output = "WARNING: You need to create one or more K2 Extra fields!";
            return $output;
        }

        foreach ($mitems as $item) {

            $mitems_option[] = JHTML::_('select.option', $item->id, '   ' . $item->name);
        }

        $mitems = array();




        $fieldName = $name . '[]';


        $output = JHTML::_('select.genericlist', $mitems_option, $fieldName, 'class="inputbox" style="width:90%;" multiple="multiple" size="10"', 'value', 'text', $value);
        return $output;
    }

}
