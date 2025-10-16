<?php

defined('JPATH_PLATFORM') or die;
jimport('joomla.html.pagination');

class FilterPagination extends JPagination {

    protected $data = null;
    protected static $built_data = null;

    public function resetData() {
        $this->data = null;
        self::$built_data = null;
    }

    public function getData() {


        if (!is_object($this->data)) {
           $this->data = $this->_buildDataObject();
        }

        return $this->data;
    }

    protected function _buildDataObject() {


        if (!self::$built_data) {
            self::$built_data = parent::_buildDataObject();
        }

        return self::$built_data;
    }

}
