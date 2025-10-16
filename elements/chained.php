<?php

/**
 * @version		$Id: fieldsmanager.php 1.4.0 2013-06-17 $
 * @package		filterfork2
 * @author		StyleWare
 * @copyright	Copyright (c) 2013 StyleWare. All rights reserved.
 * @license		GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */
// no direct access
defined('_JEXEC') or die;


require_once (dirname(__FILE__) . '/base.php');

class K2ElementChained extends K2Element {

    function fetchElement($name, $value, $node, $control_name) {
       

	   $db = JFactory::getDBO();
        $db->setQuery("SELECT params FROM #__modules WHERE id = " . JRequest::getInt("id", 0) . " AND module = 'mod_filterfork2' LIMIT 1");
        $params = $db->loadResult();
        $params = new JRegistry($params);


        $fieldName = $name;
  
		
		    $fields = (array) json_decode($params->get('fieldmanager', null), true);


        JTable::addIncludePath(JPATH_ADMINISTRATOR . DS . 'components' . DS . 'com_k2' . DS . 'tables');


        //load all extrafields from K2
        if (modFilterfork2Compat::is_k2_3()) {

            $db->setQuery('SELECT f.id,f.name,g.name as gname,g.id as gid, f.type FROM #__k2_extra_fields as f
		
			INNER JOIN #__k2_extra_fields_groups as g ON g.id = f.group

			WHERE g.scope = "item" AND f.state=1 ORDER BY f.group,f.ordering');
        } else {

            $db->setQuery('SELECT f.id,f.name,g.name as gname,g.id as gid, f.type FROM #__k2_extra_fields as f
		
			INNER JOIN #__k2_extra_fields_groups as g ON g.id = f.group

			WHERE f.published=1 ORDER BY f.group,f.ordering');
        }

        $mitems = $db->loadObjectList('id');
		
		
	
    
        $output = '<div style="clear:both"></div><table>';
		$output .= '<thead><tr>';
		$output .= '<th>'.JText::_("K2_CHAINED_FIELDS").'</th>';
		$output .= '<th>'.JText::_("K2_CHAINED_FIELDS_DEPENDS_ON").'</th>';
		$output .= '</tr></thead><tbody>';
		
        if (!empty($fields))
		
            foreach ((array) $fields as $k =>$v) {
				

             if(!in_array($v['type'],array("chosens","selects"))) continue;
			 
			       $name = '';
                if ($k == 'cats')
                    $name = JText::_("K2_CATEGORY_FILTER_OPTION");
                else if ($k == 'tags')
                    $name = JText::_("K2_TAGS_FILTER_OPTION");
                else if ($k == 'text')
                    $name = JText::_("K2_TEXT_FILTER_OPTION");
                else
                    $name = $mitems[$k]->name;

				
				
				$output .= '<tr>';
				
				$output .= '<td>'.$name.'</td>';
				
				
				$list = '<select name="'.$fieldName.'['.$k.']"><option value="">-</option>';
				
				
				 foreach ((array) $fields as $k1 =>$v1) {
					 if($k1 == $k) continue;
					 if(!in_array($v1['type'],array("chosens","selects"))) continue;
					 
					 
					       $name1 = '';
                if ($k1 == 'cats')
                    $name1 = JText::_("K2_CATEGORY_FILTER_OPTION");
                else if ($k1 == 'tags')
                    $name1 = JText::_("K2_TAGS_FILTER_OPTION");
                else if ($k1 == 'text')
                    $name1 = JText::_("K2_TEXT_FILTER_OPTION");
                else
                    $name1 = $mitems[$k1]->name;
					 
					 
					 $list .= "<option value='".$k1."' ".(isset($value[$k]) && $value[$k] == $k1? "selected='selected'":"").">". $name1 ."</option>";
				 }
				 
				$list .="</select>";
				
				$output .= '<td>'.$list.'</td>';
				
				$output .= '</tr>';
		
            }
        $output .= '</tbody></table>';
        return $output;
    }

}

class JFormFieldChained extends K2ElementChained {

    var $type = 'chained';

}

class JElementChained extends K2ElementChained {

    var $_name = 'chained';

}
