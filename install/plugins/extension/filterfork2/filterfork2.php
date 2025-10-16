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
class plgExtensionFilterfork2 extends JPlugin {

    public function __construct($subject, $config) {
        parent::__construct($subject, $config);
        $this->loadLanguage();
    }

    public function onExtensionBeforeSave($context, $table, $isNew) {

        if (($context == "com_modules.module" || $context == "com_advancedmodules.module" || ( class_exists("JTableModule") && $table instanceof JTableModule)) && $table->module == "mod_filterfork2") {
            $tmp = new JRegistry($table->params);
            $tmp->set('fieldmanager', json_encode($_POST['extrafields']));
            $table->params = $tmp->__toString();
        }
    }

}
