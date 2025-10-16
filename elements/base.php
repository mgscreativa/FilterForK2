<?php

/**
 * @version     2.6.x
 * @package     K2
 * @author      JoomlaWorks http://www.joomlaworks.net
 * @copyright   Copyright (c) 2006 - 2014 JoomlaWorks Ltd. All rights reserved.
 * @license     GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */
// no direct access
defined('_JEXEC') or die;
require_once (dirname(__FILE__) . "/../helper.php");
jimport('joomla.form.formfield');


if (file_exists(JPATH_ADMINISTRATOR . "/components/com_k2/elements/base.php")) {

    require_once(JPATH_ADMINISTRATOR . "/components/com_k2/elements/base.php");
}

if (!class_exists("K2Element")) {

    class K2Element extends JFormField {

        function getInput() {
            return $this->fetchElement($this->name, $this->value, $this->element, $this->options['control']);
        }

        function getLabel() {
            if (method_exists($this, 'fetchTooltip')) {
                return $this->fetchTooltip($this->element['label'], $this->description, $this->element, $this->options['control'], $this->element['name'] = '');
            } else {
                return parent::getLabel();
            }
        }

        function render($layoutId = null, array $data = array()) {
            return $this->getInput();
        }

    }

}