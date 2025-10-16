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
    require_once(JPATH_ADMINISTRATOR . "/components/com_k2/fields/k2template.php");

    jimport('joomla.form.formfield');
    jimport('joomla.filesystem.file');
    jimport('joomla.filesystem.folder');

    class JFormFieldModuletemplate extends JFormFieldK2Template {

        var $type = 'moduletemplate';

    }

} else {

    require_once (JPATH_ADMINISTRATOR . '/components/com_k2/elements/base.php');

    class K2ElementModuleTemplate extends K2Element {

        function fetchElement($name, $value, &$node, $control_name) {

            jimport('joomla.filesystem.folder');

            $moduleName = $node->attributes()->modulename;

            $moduleTemplatesPath = JPATH_SITE . DS . 'modules' . DS . $moduleName . DS . 'tmpl';
            $moduleTemplatesFolders = JFolder::folders($moduleTemplatesPath);

            $db = JFactory::getDBO();

            $query = "SELECT template FROM #__template_styles WHERE client_id = 0 AND home = 1";

            $db->setQuery($query);
            $defaultemplate = $db->loadResult();
            $templatePath = JPATH_SITE . DS . 'templates' . DS . $defaultemplate . DS . 'html' . DS . $moduleName;

            if (JFolder::exists($templatePath)) {
                $templateFolders = JFolder::folders($templatePath);
                $folders = @array_merge($templateFolders, $moduleTemplatesFolders);
                $folders = @array_unique($folders);
            } else {
                $folders = $moduleTemplatesFolders;
            }

            $exclude = 'Default';
            $options = array();

            foreach ($folders as $folder) {
                if (preg_match(chr(1) . $exclude . chr(1), $folder)) {
                    continue;
                }
                $options[] = JHTML::_('select.option', $folder, $folder);
            }

            array_unshift($options, JHTML::_('select.option', 'Default', '-- ' . JText::_('K2_USE_DEFAULT') . ' --'));


            $fieldName = $name;


            return JHTML::_('select.genericlist', $options, $fieldName, 'class="inputbox"', 'value', 'text', $value, $control_name . $name);
        }

    }

    class JFormFieldModuleTemplate extends K2ElementModuleTemplate {

        var $type = 'moduletemplate';

    }

    class JElementModuleTemplate extends K2ElementModuleTemplate {

        var $_name = 'moduletemplate';

    }

}