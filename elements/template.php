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

    class JFormFieldTemplate extends JFormFieldK2Template {

        var $type = 'template';

    }

} else {

    require_once (JPATH_ADMINISTRATOR . '/components/com_k2/elements/base.php');

    class K2ElementTemplate extends K2Element {

        public function fetchElement($name, $value, &$node, $control_name) {

            jimport('joomla.filesystem.folder');
            $mainframe = JFactory::getApplication();
            $fieldName = $name;
            $componentPath = JPATH_SITE . DS . 'components' . DS . 'com_k2' . DS . 'templates';
            $componentFolders = JFolder::folders($componentPath);
            $db = JFactory::getDBO();

            $query = "SELECT template FROM #__template_styles WHERE client_id = 0 AND home = 1";

            $db->setQuery($query);
            $defaultemplate = $db->loadResult();

            if (JFolder::exists(JPATH_SITE . DS . 'templates' . DS . $defaultemplate . DS . 'html' . DS . 'com_k2' . DS . 'templates')) {
                $templatePath = JPATH_SITE . DS . 'templates' . DS . $defaultemplate . DS . 'html' . DS . 'com_k2' . DS . 'templates';
            } else {
                $templatePath = JPATH_SITE . DS . 'templates' . DS . $defaultemplate . DS . 'html' . DS . 'com_k2';
            }

            if (JFolder::exists($templatePath)) {
                $templateFolders = JFolder::folders($templatePath);
                $folders = @array_merge($templateFolders, $componentFolders);
                $folders = @array_unique($folders);
            } else {
                $folders = $componentFolders;
            }

            $exclude = 'default';
            $options = array();
            foreach ($folders as $folder) {
                if (preg_match(chr(1) . $exclude . chr(1), $folder)) {
                    continue;
                }
                $options[] = JHTML::_('select.option', $folder, $folder);
            }

            array_unshift($options, JHTML::_('select.option', '', '-- ' . JText::_('K2_USE_DEFAULT') . ' --'));

            return JHTML::_('select.genericlist', $options, $fieldName, 'class="inputbox"', 'value', 'text', $value, $control_name . $name);
        }

    }

    class JFormFieldTemplate extends K2ElementTemplate {

        var $type = 'template';

    }

    class JElementTemplate extends K2ElementTemplate {

        var $_name = 'template';

    }

}