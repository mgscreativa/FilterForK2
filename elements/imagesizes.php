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
    require_once(JPATH_ADMINISTRATOR . "/components/com_k2/fields/k2imagesizes.php");

    jimport('joomla.form.formfield');
    jimport('joomla.filesystem.file');
    jimport('joomla.filesystem.folder');

    class JFormFieldImageSizes extends JFormFieldK2ImageSizes {

        public $type = 'ImageSizes';

        public function __construct($form = null) {


            parent::__construct($form);
        }

        public function getInput() {

            if ((string) $this->element['add_inherit_option']) {

                $params = JComponentHelper::getParams('com_k2');
                $sizes = (array) $params->get('imageSizes');
                $option = new stdClass;
                $option->id = (string) $this->element['add_inherit_option'];
                $option->name = ((string) $this->element['inherit_option_name'] ? JText::_((string) $this->element['inherit_option_name']) : JText::_("INHERIT_MODULE"));
                array_unshift($sizes, $option);
                $params->set('imageSizes', $sizes);
            }

            return parent::getInput();
        }

    }

} else {

    jimport('joomla.form.helper');
    JFormHelper::loadFieldClass('list');

    class JFormFieldImageSizes extends JFormFieldList {

        public $type = 'ImageSizes';

        public function __construct($form = null) {


            parent::__construct($form);
        }

    }

}