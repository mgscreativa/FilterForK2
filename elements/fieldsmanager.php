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

class K2ElementFieldsmanager extends K2Element {

    function fetchElement($name, $value, $node, $control_name) {
        $db = JFactory::getDBO();
        $db->setQuery("SELECT params FROM #__modules WHERE id = " . JRequest::getInt("id", 0) . " AND module = 'mod_filterfork2' LIMIT 1");
        $params = $db->loadResult();
        $params = new JRegistry($params);


        $document = JFactory::getDocument();
        JHtml::_('behavior.framework');
        if (class_exists('K2HelperHTML')) {
            //K2HelperHTML::loadjQuery();
        } else {

            $document = JFactory::getDocument();
            if (version_compare(JVERSION, '3.0.0', 'ge')) {
                JHtml::_('jquery.framework');
                JHtml::_('jquery.ui', array('core', 'sortable'));
            } else {
                $document->addScript('//ajax.googleapis.com/ajax/libs/jquery/1.8.3/jquery.min.js');
                $document->addScript('//ajax.googleapis.com/ajax/libs/jqueryui/1.8/jquery-ui.min.js');
            }
        }
        $mainframe = JFactory::getApplication();

        $fieldName = $name;
        $attribute = (defined("K2_JVERSION") && K2_JVERSION == '25') ? $node->getAttribute('multiple') : $node->attributes()->multiple;
        if (!$attribute) {
            $fieldName .= '[]';
        }

        $image = JURI::root(true) . '/administrator/templates/' . $mainframe->getTemplate() . '/images/admin/publish_x.png';


        $js = "
		if(typeof \$K2 == 'undefined'){
			var \$K2 = jQuery.noConflict();
		}
		\$K2(document).ready(function(){
			\$K2('#fieldsList').sortable({
				axis:'y',
				containment: 'parent',
				cancel:'select,input,img',
				cursor:'move',
				items: 'li',
				
			});
			\$K2('body').css('overflow-y', 'scroll');
			\$K2('#fieldsList .remove').click(function(){
				\$K2(this).parent().remove();
			});
		});
		
		function add_field(){
		
			var id = \$K2('#select_filter').val();
			var current = \$K2('#select_filter option:selected').attr('data-type');
			var text = \$K2('#select_filter optgroup').children('option:selected').text();
			if(!id) return false;
			
			if(jQuery('#field_container'+id).length > 0){
				alert('" . addslashes(JText::_("K2_FIELD_IS_IN_LIST")) . "');
				return false;
			}
			//predefined filter types to use in js
			var arr = [
						{val : 'chosenm', text: '" . addslashes(JText::_("K2_CHOSEN_MULTIPLE_FILTER")) . "'},
						{val : 'chosens', text: '" . addslashes(JText::_("K2_CHOSEN_SINGLE_FILTER")) . "'},
						{val : 'range', text: '" . addslashes(JText::_("K2_RANGE_FILTER")) . "'},
						{val : 'checkbox', text: '" . addslashes(JText::_("K2_CHECKBOXES_FILTER")) . "'},
						{val : 'radio', text: '" . addslashes(JText::_("K2_RADIO_FILTER")) . "'},
						{val : 'selectm', text: '" . addslashes(JText::_("K2_MULTIPLE_SELECT_FILTER")) . "'},
						{val : 'selects', text: '" . addslashes(JText::_("K2_SINGLE_SELECT_FILTER")) . "'},
						
						{val : 'date', text: '" . addslashes(JText::_("K2_DATE_RANGE")) . "'}
			];
		
				//create main li container. Will be sortable.
				var container = \$K2('<li/>',{id:'field_container'+id}).appendTo(\$K2('#fieldsList'));
				//remove field button
				var img = \$K2('<img/>',{class:'remove', src:'" . $image . "', style:'cursor:pointer', alt:'" . addslashes(JText::_('K2_REMOVE_ENTRY_FROM_LIST')) . "'}).appendTo(container);
				
				img.click(function(){\$K2(this).parent().remove();});
				
				//dragging handle
				var span = \$K2('<span/>',{class:'handle',style:'width:150px; float:left;'}).html(text).appendTo(container);
				//holds field id in array so in sorting the position can be altered automatically
				var input = \$K2('<input/>',{value:id, type:'hidden', name:'" . $fieldName . "'}).appendTo(container);
				
				
				//remove type from text search field
				if(id == 'text'){
					var select =  \$K2('<span>" . addslashes(JText::_("K2_FULLTEXT_FILTER")) . "</span>').appendTo(container);
				}else{
				
				//filter type
				var select =  \$K2('<select>',{name:'extrafields['+id+'][type]'}).appendTo(container);
				
				//remove range filter for category and tags filter
				\$K2(arr).each(function() {
					if( (id == 'cats' || id == 'tags' || current !='textfield') && this.val == 'range'){
						return true;
					}else if( (id == 'cats' || id == 'tags' || current !='date') && this.val == 'date'){
						return true;
					}
					else{
						select.append(\$K2('<option>').attr('value',this.val).text(this.text));
					}
				});
				
				//show range step input box
				select.change(function(){
					
					if(this.value == 'range'){ 
						\$K2('.rangeStepHandler',this.parentNode).css('display','block');
					} else{ 
						\$K2('.rangeStepHandler',this.parentNode).css('display','none');
					}
				
				});
				}
				var rangeContainer = \$K2('<div>',{class:'rangeStepHandler',style:'display:none;'}).appendTo(container);
				
				var range = '<span style=\'float:left;\'>Step:</span> <input size=\"5\" type=\"text\" name=\"extrafields['+id+'][step]\" value=\"\" />';
					range += '<span style=\'float:left;\'>Min:</span> <input size=\"5\" type=\"text\" name=\"extrafields['+id+'][min]\" value=\"\" />';
					range += '<span style=\'float:left;\'>Max:</span> <input size=\"5\" type=\"text\" name=\"extrafields['+id+'][max]\" value=\"\" />';
				rangeContainer.html(range);
				var div = \$K2('<div/>',{style:'clear:both;'}).appendTo(container);
				
				\$K2('#fieldsList').sortable('refresh');
			
		
			return false;
		
		}
		
		
		";

        $document->addScriptDeclaration($js);
        $document->addStyleSheet(JURI::root(true) . '/media/k2/assets/css/k2.modules.css?v=2.6.6');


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

        $mitems_option = array();
        //add extra fields

        $list = "<select name='select_filter' id='select_filter' class='inputbox'>";
        //current group id
        $gid = null;

        foreach ((array) $mitems as $k => $v) {

            if ($v->gid != $gid) {
                $gid = $v->gid;

                if (!is_null($gid))
                    $list .="</optgroup>";
                $list .="<optgroup label='" . htmlspecialchars(stripslashes($v->gname)) . "'>";
            }
            $list.="<option value='" . $k . "' data-type='" . ($v->type == "text" ? "textfield" : $v->type) . "'>" . $v->name . "</option>";
            //$mitems_option[] = JHTML::_('select.option',  $k, '   '.$v->name,array('class'=>$v->type) );
        }
        $list .="<optgroup label='" . JText::_("K2_CORE_FIELDS") . "'>";
        $list.="<option value='cats' data-type=''>" . JText::_("K2_CATEGORY_FILTER_OPTION") . "</option>";
        $list.="<option value='tags' data-type=''>" . JText::_("K2_TAGS_FILTER_OPTION") . "</option>";
        $list.="<option value='text' data-type=''>" . JText::_("K2_TEXT_FILTER_OPTION") . "</option>";
        $list .="</optgroup>";
        $list .="</select>";
        //add tags and categories
        //$mitems_option[] = JHTML::_('select.option',  'cats', JText::_("K2_CATEGORY_FILTER_OPTION"));
        //$mitems_option[] = JHTML::_('select.option',  'tags', JText::_("K2_TAGS_FILTER_OPTION"));
        //$mitems_option[] = JHTML::_('select.option',  'text', JText::_("K2_TEXT_FILTER_OPTION"));

        $output = $list; //JHTML::_('select.genericlist',  $mitems_option, "select_filter", 'class="inputbox" style="width:30%;" ', 'value', 'text', null );
        $output .= "<button onclick='return add_field();'>" . JText::_("K2_ADD_FILTER") . "</button>";

        $output .= '<div style="clear:both"></div><ul id="fieldsList">';

        if (!empty($value))
            foreach ((array) $value as $k) {

                $name = '';
                if ($k == 'cats')
                    $name = JText::_("K2_CATEGORY_FILTER_OPTION");
                else if ($k == 'tags')
                    $name = JText::_("K2_TAGS_FILTER_OPTION");
                else if ($k == 'text')
                    $name = JText::_("K2_TEXT_FILTER_OPTION");
                else
                    $name = stripslashes($mitems[$k]->name);

                $output .= '
			<li  style=\'list-style-type: none !important;\' id="field_container' . $k . '" class="hasTip" title="' . JText::_('K2_GROUP_FIELDS') . ' ' . (isset($mitems[$k]) ? htmlspecialchars(stripslashes($mitems[$k]->gname)) : "core field") . '">
				<img style=" display: block;float: left;margin: 15px;" class="remove" src="' . $image . '" alt="' . JText::_('K2_REMOVE_ENTRY_FROM_LIST') . '" />
				<span class="handle" style="display: block; float: left; margin: 15px 0;width: 150px;">' . $name . '</span>
				
				<input type="hidden" value="' . $k . '" name="' . $fieldName . '"/>';

                if ($k == "text") {
                    $output .="<span>" . JText::_("K2_FULLTEXT_FILTER") . "</span>";
                } else {


                    $output .='<select onchange="if(this.value == \'range\'){ $K2(\'.rangeStepHandler\',this.parentNode).css(\'display\',\'block\'); } else{ $K2(\'.rangeStepHandler\',this.parentNode).css(\'display\',\'none\'); }" name="extrafields[' . $k . '][type]">';


                    $output .='<option value="chosenm" ' . ($fields[$k]['type'] == 'chosenm' || empty($fields[$k]['type']) ? 'selected="selected"' : '') . '>' . JText::_("K2_CHOSEN_MULTIPLE_FILTER") . '</option>';

                    $output .='	<option value="chosens" ' . ($fields[$k]['type'] == 'chosens' ? 'selected="selected"' : '') . '>' . JText::_("K2_CHOSEN_SINGLE_FILTER") . '</option>';
                    if ($k != 'cats' && $k != 'tags' && $k != 'text' && ($mitems[$k]->type == 'textfield' || $mitems[$k]->type == 'text')) {
                        $output .= '<option value="range" ' . ($fields[$k]['type'] == 'range' ? 'selected="selected"' : '') . '>' . JText::_("K2_RANGE_FILTER") . '</option>';
                    }
                    $output .='<option value="checkbox" ' . ($fields[$k]['type'] == 'checkbox' ? 'selected="selected"' : '') . '>' . JText::_("K2_CHECKBOXES_FILTER") . '</option>';
                    $output .='<option value="radio" ' . ($fields[$k]['type'] == 'radio' ? 'selected="selected"' : '') . '>' . JText::_("K2_RADIO_FILTER") . '</option>';
                    $output .='<option value="selectm" ' . ($fields[$k]['type'] == 'selectm' ? 'selected="selected"' : '') . '>' . JText::_("K2_MULTIPLE_SELECT_FILTER") . '</option>';
                    $output .='<option value="selects" ' . ($fields[$k]['type'] == 'selects' ? 'selected="selected"' : '') . '>' . JText::_("K2_SINGLE_SELECT_FILTER") . '</option>';
                    if (isset($mitems[$k]->type) && $mitems[$k]->type == 'date') {
                        $output .='<option value="date" ' . ($fields[$k]['type'] == 'date' ? 'selected="selected"' : '') . '>' . JText::_("K2_DATE_RANGE") . '</option>';
                    }
                    $output .='</select>';
                }
                if (!in_array($k, array('cats', 'tags', 'text')) && $fields[$k]['type'] != "date") {
                    $output .='<div class="rangeStepHandler" style="' . ($fields[$k]['type'] == 'range' ? 'display:block;' : 'display:none;') . '">
					
					<span style=\'float:left;margin: 14px 15px 14px 150px;\'>Step:</span> <input size="5" type="text" name="extrafields[' . $k . '][step]" value="' . ( isset($fields[$k]['step'])?(double) $fields[$k]['step']:'') . '" />
					<br />
					<span style=\'float:left;margin: 14px 15px 14px 150px;\'>Min:</span> <input size="5" type="text" name="extrafields[' . $k . '][min]" value="' . (isset($fields[$k]['min'])?(double) $fields[$k]['min']:'') . '" />
					<br />
					<span style=\'float:left;margin: 14px 15px 14px 150px;\'>Max:</span> <input size="5" type="text" name="extrafields[' . $k . '][max]" value="' . (isset($fields[$k]['max'])?(double) $fields[$k]['max']:'') . '" />
					</div>';
                }

                $output .='<div style="clear:both;"></div>
			</li>
			';
            }
        $output .= '</ul>';
        return $output;
    }

}

class JFormFieldFieldsmanager extends K2ElementFieldsmanager {

    var $type = 'fieldsmanager';

}

class JElementFieldsmanager extends K2ElementFieldsmanager {

    var $_name = 'fieldsmanager';

}
