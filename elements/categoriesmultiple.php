<?php

/**
 * @version		2.6.x
 * @package		K2
 * @author		JoomlaWorks http://www.joomlaworks.net
 * @copyright	Copyright (c) 2006 - 2014 JoomlaWorks Ltd. All rights reserved.
 * @license		GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */
// no direct access
defined('_JEXEC') or die;

require_once (dirname(__FILE__) . "/../helper.php");
if (modFilterfork2Compat::is_k2_3()) {
    require_once(JPATH_ADMINISTRATOR . "/components/com_k2/fields/k2categories.php");

    jimport('joomla.form.formfield');
    jimport('joomla.filesystem.file');
    jimport('joomla.filesystem.folder');

    class JFormFieldCategoriesMultiple extends JFormFieldK2Categories {

        public $type = 'categoriesmultiple';
		
		public function getInput() {
            // Load javascript
            JHtml::_('jquery.framework');
          

            // Set values if are not set
            if (!is_array($this->value)) {
                $this->value = array();
            }
            $this->multiple = (bool) $this->element['k2multiple'];


            // Get some variables from XML
            $this->size = (int) $this->element['size'];

            // Build attributes string
            $attributes = '';
            if ($this->multiple) {
                $attributes .= ' multiple="multiple"';
            }

            if ($this->size) {
                $attributes .= ' size="' . $this->size . '"';
            }


            // Init output
            $output = '';


            // Then the categories list
            $output .= K2HelperHTML::categories($this->name . '[]', $this->value, '', null, $attributes);



            // Return
            return $output;
        }

    }

} else {


    require_once (JPATH_ADMINISTRATOR . '/components/com_k2/elements/base.php');

    class K2ElementCategoriesMultiple extends K2Element {

        function fetchElement($name, $value, &$node, $control_name) {
            $params = JComponentHelper::getParams('com_k2');
            $document = JFactory::getDocument();
            if (version_compare(JVERSION, '1.6.0', 'ge')) {
                JHtml::_('behavior.framework');
            } else {
                JHTML::_('behavior.mootools');
            }
            //K2HelperHTML::loadjQuery();

            $db = JFactory::getDBO();
            $query = 'SELECT m.* FROM #__k2_categories m WHERE trash = 0 ORDER BY parent, ordering';
            $db->setQuery($query);
            $mitems = $db->loadObjectList();
            $children = array();
            if ($mitems) {
                foreach ($mitems as $v) {

                    $v->title = $v->name;
                    $v->parent_id = $v->parent;

                    $pt = $v->parent;
                    $list = @$children[$pt] ? $children[$pt] : array();
                    array_push($list, $v);
                    $children[$pt] = $list;
                }
            }
            $list = JHTML::_('menu.treerecurse', 0, '', array(), $children, 9999, 0, 0);
            $mitems = array();

            foreach ($list as $item) {
                $item->treename = JString::str_ireplace('&#160;', '- ', $item->treename);
                $mitems[] = JHTML::_('select.option', $item->id, '   ' . $item->treename);
            }

            $doc = JFactory::getDocument();

            $js = "
			\$K2(document).ready(function(){
				
				\$K2('#jform_params_catfilter0').click(function(){
					\$K2('#jformparamscategory_id').attr('disabled', 'disabled');
					\$K2('#jformparamscategory_id option').each(function() {
						\$K2(this).attr('selected', 'selected');
					});
					\$K2('#jformparamscategory_id').trigger('liszt:updated');
				});
				
				\$K2('#jform_params_catfilter1').click(function(){
					\$K2('#jformparamscategory_id').removeAttr('disabled');
					\$K2('#jformparamscategory_id option').each(function() {
						\$K2(this).removeAttr('selected');
					});
					\$K2('#jformparamscategory_id').trigger('liszt:updated');
				});
				
				if (\$K2('#jform_params_catfilter0').attr('checked')) {
					\$K2('#jformparamscategory_id').attr('disabled', 'disabled');
					\$K2('#jformparamscategory_id option').each(function() {
						\$K2(this).attr('selected', 'selected');
					});
					\$K2('#jformparamscategory_id').trigger('liszt:updated');
				}
				
				if (\$K2('#jform_params_catfilter1').attr('checked')) {
					\$K2('#jformparamscategory_id').removeAttr('disabled');
					\$K2('#jformparamscategory_id').trigger('liszt:updated');
				}
				
			});
			";




            $fieldName = $name . '[]';


            $doc->addScriptDeclaration($js);
            $output = JHTML::_('select.genericlist', $mitems, $fieldName, 'class="inputbox" multiple="multiple" size="10"', 'value', 'text', $value);
            return $output;
        }

    }

    class JFormFieldCategoriesMultiple extends K2ElementCategoriesMultiple {

        var $type = 'categoriesmultiple';

    }

    class JElementCategoriesMultiple extends K2ElementCategoriesMultiple {

        var $_name = 'categoriesmultiple';

    }

}