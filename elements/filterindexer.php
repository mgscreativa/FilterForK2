<?php

defined('_JEXEC') or die('Restricted access');

JHTML::_('behavior.framework');


require_once (dirname(__FILE__) . '/base.php');

class K2ElementFilterindexer extends K2Element {

    var $_name = 'Filterindexer';

    function fetchElement($name, $value, $node, $control_name) {



        if (!defined('_FILTERFORK2INDEXFORM_')) {

            define('_FILTERFORK2INDEXFORM_', 1);

            $uri = str_replace(DS, "/", str_replace(JPATH_SITE, JURI::base(), dirname(__FILE__)));

            $uri = str_replace("/administrator/", "", $uri);





            JHTML::script($uri . "/filterfork2indexform.js");
        }

        $db = JFactory::getDBO();

        if (modFilterfork2Compat::is_k2_3()) {
            $db->setQuery("SELECT COUNT(id) FROM #__k2_items WHERE state=1 ");
        } else {
            $db->setQuery("SELECT COUNT(id) FROM #__k2_items WHERE trash=0 ");
        }
        $total = $db->loadResult();

        if ($total > 0) {

            $html = '<script type="text/javascript" >

			var url="' . JURI::root() . 'administrator/index.php?option=com_k2&view=filterfork2_reindex&module=' . JRequest::getInt('id', 0) . '";

			</script>';

            $html .='<h3>' . JText::_('Total items') . "  " . $total . '</h3>';



            $html .='<div id="filterfork2_reindex">';

            $html .='<label for="num_item">' . JText::_('Number of items to index per step ') . '</label>';

            $html .='<select style="float: left;margin: 5px 5px 5px 0;" name="num_item" id="num_item" >

						<option value="20" selected>20</option>

						<option value="50">50</option>

						<option value="100">100</option>

						<option value="150">150</option>

						<option value="200">200</option>

					</select><br />';

            $html .='<input type="button" class="button" onclick="filterfork2_reindex(0)" value="' . JText::_('Start re-indexing') . '" />';

            $html .='<input type="button" class="button" onclick="filterfork2_cancel()" value="Cancel" />';

            $html .='<div id="loadingspan" style="display:none">Loading...</div><br /><br />';



            $html .='<div id="update-status">	</div>';

            $html .='</div>					';
        } else
            $html = JText::_('K2-items not found');



        return $html;
    }

}

class JFormFieldFilterindexer extends K2ElementFilterindexer {

    var $type = 'Filterindexer';

}

class JElementFilterindexer extends K2ElementFilterindexer {

    var $_name = 'Filterindexer';

}

?>