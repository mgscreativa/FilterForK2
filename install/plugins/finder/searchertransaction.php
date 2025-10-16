<?php

/**
 * @version		$Id: searchertransaction 1.3.0 2013-02-20 Styleware $
 * @package		Filter for K2
 * @author		Styleware http://www.styleware.eu
 * @copyright	Copyright (c) 2010-2013 Styleware,  All rights reserved.
 * @license		GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */
defined('JPATH_BASE') or die;

jimport('joomla.application.component.helper');
// Load the base adapter.
require_once JPATH_ADMINISTRATOR . '/components/com_finder/helpers/indexer/adapter.php';

class plgFinderSearchertransaction extends FinderIndexerAdapter {

    protected $context = 'K2';
    protected $extension = 'com_k2';
    protected $layout = 'item';
    protected $type_title = 'K2 Item';
    protected $table = '#__k2_items';
    protected $state_field = 'published';

    public function __construct($subject, $config) {
        parent::__construct($subject, $config);
        $this->loadLanguage();
    }

    public function onFinderAfterDelete($context, $table) {
        if ($context == 'com_k2.item') {
            $id = $table->id;

            if ($id) {
                $db = JFactory::getDBO();
                $db->setQuery("DELETE FROM #__k2_searcher WHERE itemid = {$id}");
                $db->query();
            }
        }
        return true;
    }

    protected function setup() {
        return true;
    }

    protected function index(FinderIndexerResult $item, $format = 'html') {
        return;
    }

}
