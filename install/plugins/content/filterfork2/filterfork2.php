<?php

/**
 * @copyright	Copyright (C) 2005 - 2012 Open Source Matters, Inc. All rights reserved.
 * @license		GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access.
defined('_JEXEC') or die;

/**
 * Joomla! master extension plugin.
 *
 * @package		Joomla.Plugin
 * @subpackage	Extension.Joomla
 * @since		1.6
 */
class plgContentFilterfork2 extends JPlugin {

    public function __construct($subject, $config) {
        parent::__construct($subject, $config);
        $this->loadLanguage();
    }

    public function onContentPrepareForm($form, $data) {


        if ($form->getName() != "com_menus.item") {
            return true;
        }
    
        if (
            !isset($data->request['option']) ||
            $data->request['option'] != "com_k2" ||
            !isset($data->request['view']) ||
            $data->request['view'] != "itemlist" ||
            !isset($data->request['task']) ||
            $data->request['task'] != "filterfork2") {
            return true;
        }

        //	menu-options-options
        JFactory::getLanguage()->load('com_k2', JPATH_SITE, JFactory::getLanguage()->getTag(), true);
        JFactory::getLanguage()->load('mod_filterfork2', JPATH_SITE, JFactory::getLanguage()->getTag(), true);

        JForm::addFormPath(JPATH_ROOT . "/plugins/system/filterfork2");
        $form->loadFile('item', false);
    }

    public function onContentAfterDelete($context, $table) {
        if ($context == 'com_k2.items') {
            $id = $table->id;

            if ($id) {
                $db = JFactory::getDBO();
                $db->setQuery("DELETE FROM #__k2_searcher WHERE itemid = {$id}");
                $db->query();
            }
        } else if ($context == 'com_k2.extrafields') {
            $id = $table->id;

            if ($id) {
                $db = JFactory::getDBO();
                $db->setQuery("DELETE FROM #__k2_searcher WHERE fid = {$id}");
                $db->query();
            }
        }
        return true;
    }

}
