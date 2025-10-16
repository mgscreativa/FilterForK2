<?php

defined('_JEXEC') or die('Restricted access');

jimport('joomla.application.component.view');
jimport('joomla.application.module.helper');

//K2 version 3 compatability
if (file_exists(JPATH_SITE . '/components/com_k2/views/view.php')) {
    require_once JPATH_SITE . '/components/com_k2/views/view.php';
}

class K2ViewItemlist extends K2View {

    function display($tpl = 'generic') {

        $mainframe = JFactory::getApplication();

        //load the language files that are needed
        JFactory::getLanguage()->load('com_k2', JPATH_SITE, JFactory::getLanguage()->getTag(), true);
        JFactory::getLanguage()->load('mod_filterfork2', JPATH_SITE, JFactory::getLanguage()->getTag(), true);


        if (isset($this->mid)) {
            $mid = $this->mid;
        } else {
            $mid = JRequest::getInt('mid', 0);
        }
        $db = JFactory::getDBO();

        //include the module helper		
        require_once(JPATH_BASE . "/modules/mod_filterfork2/helper.php");

        //create filter instance. 
        $filter = modFilterfork2Helper::getInstance($mid);


		$componentParams = JComponentHelper::getParams('com_k2');
		
		$componentParams->merge($filter->getParams());

		$params = $componentParams;
		
        $itemAuthorAvatarWidthSelect = $params->get('itemAuthorAvatarWidthSelect', 'custom');
        $itemAuthorAvatarWidth = $params->get('itemAuthorAvatarWidth', 50);
        // User avatar
        if ($itemAuthorAvatarWidthSelect == 'inherit') {
            $avatarWidth = $componentParams->get('userImageWidth');
        } else {
            $avatarWidth = $itemAuthorAvatarWidth;
        }
        $this->assign("avatarWidth", $avatarWidth);
        $this->assign("itemAuthorAvatarWidth", $itemAuthorAvatarWidth);
        //get the request namespace.
        $namespace = $filter->getNamespace();


        $limitstart = JRequest::getInt('k2f' . $filter->getMID() . 'limitstart', 0);
        $limit = $params->get('itemsPerPage', 5);



        if (JRequest::getInt('filterfork2_reindex', 0)) {
            JPluginHelper::importPlugin('k2');
            $numitems = JRequest::getVar('numitem', 20);
            $start = JRequest::getVar('start', 20);
            $rs = $mainframe->triggerEvent('filterfork2_reindex', array($start, $numitems));

            foreach ($rs as $value) {
                if (is_string($value))
                    echo $value;
                break;
            }
            exit;
        }




        //get filtered items.
        $items = $filter->getData();


        //else assign them to the view with the current filter instance.
        $this->assign('filter', $filter);
        $this->assign("items", $items);

        //alter the paggination links.	
        require_once(dirname(__FILE__) . "/../pagination.php");
        $pagination = new FilterPagination((int) $filter->getTotal(), $limitstart, $limit, 'k2f' . $filter->getMID());
        $pagination->resetData();


        if ($params->get('resultsOnSeparatePage', 0) == 0 || $params->get('resultsOnSeparatePage', 0) == 2) {
            $data = $pagination->getData();

            $keys = array_keys(get_object_vars($data));


            foreach ($keys as $k) {

                if (is_object($data->{$k}) && isset($data->{$k}->base) && is_numeric($data->{$k}->base)) {

                    $data->{$k}->link = "javascript:window.filterfork2[".$filter->getMID()."].filter_data(" . $data->{$k}->base . ")";
                }
            }

            foreach ($data->pages as $k => $o) {

                if (is_object($data->pages[$k]) && isset($data->pages[$k]->base) && is_numeric($data->pages[$k]->base)) {

                    $data->pages[$k]->link = "javascript:window.filterfork2[".$filter->getMID()."].filter_data(" . $data->pages[$k]->base . ")";
                }
            }
        }




        $this->assign('pagination', $pagination);






        // Set title
        $document = JFactory::getDocument();
        $application = JFactory::getApplication();



        $def = array();
        $def['separate_page_template'] = "inherit_module";
        $def['getTemplate'] = "Default";
        $def['itemTitle'] = "inherit_module";
        $def['itemTitleLinked'] = "inherit_module";
        $def['itemRating'] = "inherit_module";
        $def['itemAuthor'] = "inherit_module";
        $def['itemAuthorAvatarWidthSelect'] = "inherit_module";
        $def['itemAuthorAvatarWidth'] = "";
        $def['userDescription'] = "inherit_module";
        $def['itemIntroText'] = "inherit_module";
        $def['itemIntroTextWordLimit'] = "";
        $def['itemImage'] = "inherit_module";
        $def['itemImgSize'] = "inherit_module";
        $def['itemVideo'] = "inherit_module";
        $def['itemVideoCaption'] = "inherit_module";
        $def['itemVideoCredits'] = "inherit_module";
        $def['itemAttachments'] = "inherit_module";
        $def['itemTags'] = "inherit_module";
        $def['itemCategory'] = "inherit_module";
        $def['itemDateCreated'] = "inherit_module";
        $def['itemHits'] = "inherit_module";
        $def['itemReadMore'] = "inherit_module";
        $def['itemExtraFields'] = "inherit_module";
        $def['itemCommentsCounter'] = "inherit_module";
        $def['itemPreText'] = "";
        $def['itemCustomLink'] = "inherit_module";
        $def['itemCustomLinkTitle'] = "";
        $def['itemCustomLinkURL'] = "http://";
        $def['itemCustomLinkMenuItem'] = "";


        $cat_params = array_slice(array_keys($def), 2);




        foreach ((array) $cat_params as $c => $v) {
            $params->set(preg_replace("/item/i", "catItem", $cat_params[$c], 1), $params->get($cat_params[$c]));
        }
		
		
		$params->set("catItemCommentsAnchor", $params->get("itemCommentsCounter"));
		$params->set("catItemAttachmentsCounter",$params->get("itemAttachments"));
		
				

        if (empty($items)) {
            $this->assign('componentParams', $componentParams);
            $this->assign('params', $params);
            $this->setLayout("noresults");
            $tpl = null;
            $path = dirname(JModuleHelper::getLayoutPath('mod_filterfork2', $params->get("getTemplate", "Default") . '/noresults'));

            $this->_addPath('template', $path);

            $res = new stdClass();
            $res->total = (int) $filter->getTotal();



            $res->items = $this->loadTemplate($tpl);

            header("HTTP/1.0 200 OK");
            header('Content-type: text/json; charset=utf-8');
            header("Cache-Control: no-cache, must-revalidate");
            header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
            header("Pragma: no-cache");

            echo json_encode($res);
            exit;
        } else if ($params->get('separate_page_template', 'generic') == 'generic') {


            // Set default values to avoid division by zero
            $this->setLayout("category");
            $tpl = null;
            $this->assign('componentParams', $componentParams);
            $this->assign('params', $params);

            $JPATH_COMPONENT = JPATH_SITE . "/components/com_k2";

            // Look for template files in component folders
            $this->_addPath('template', JPATH_SITE . DS . 'templates');
            $this->_addPath('template', $JPATH_COMPONENT . DS . 'templates' . DS . 'default');

            // Look for overrides in template folder (K2 template structure)
            $this->_addPath('template', JPATH_SITE . DS . 'templates' . DS . $mainframe->getTemplate() . DS . 'html' . DS . 'com_k2' . DS . 'templates');
            $this->_addPath('template', JPATH_SITE . DS . 'templates' . DS . $mainframe->getTemplate() . DS . 'html' . DS . 'com_k2' . DS . 'templates' . DS . 'default');

            // Look for overrides in template folder (Joomla! template structure)
            $this->_addPath('template', JPATH_SITE . DS . 'templates' . DS . $mainframe->getTemplate() . DS . 'html' . DS . 'com_k2' . DS . 'default');
            $this->_addPath('template', JPATH_SITE . DS . 'templates' . DS . $mainframe->getTemplate() . DS . 'html' . DS . 'com_k2');

            // Look for specific K2 theme files
            if ($params->get('theme')) {
                $this->_addPath('template', $JPATH_COMPONENT . DS . 'templates' . DS . $params->get('theme'));
                $this->_addPath('template', JPATH_SITE . DS . 'templates' . DS . $mainframe->getTemplate() . DS . 'html' . DS . 'com_k2' . DS . 'templates' . DS . $params->get('theme'));
                $this->_addPath('template', JPATH_SITE . DS . 'templates' . DS . $mainframe->getTemplate() . DS . 'html' . DS . 'com_k2' . DS . $params->get('theme'));
            }
        } else {
            $this->assign('componentParams', $componentParams);
            $this->assign('params', $params);
            $path = null;
            if ($params->get('resultsOnSeparatePage', 0) == 0) {

                $this->setLayout("items");
                $tpl = null;
                $path = dirname(JModuleHelper::getLayoutPath('mod_filterfork2', $params->get("getTemplate", "Default") . '/items'));
            } else {
                $path = dirname(JModuleHelper::getLayoutPath('mod_filterfork2', $params->get("getTemplate", "Default") . '/separate_page_module'));
                $tpl = "module";
                $this->setLayout("separate_page");
            }
            $this->_addPath('template', $path);
        }




        $this->assign("onK2CategoryDisplay", '');



        $nullDate = $db->getNullDate();
        $this->assignRef('nullDate', $nullDate);






        $links = array();
        $primary = array();
        $leading = array();
        $secondary = array();



        //create foo category to avoid notices if used by template.
        $category = null;

        if (modFilterfork2Compat::is_k2_3()) {
            $category = JTable::getInstance('Categories', 'K2Table');
        } else {
            $category = JTable::getInstance('K2Category', 'Table');
        }

        // Set default values to avoid division by zero
        if ($this->params->get('num_leading_columns') == 0)
            $this->params->set('num_leading_columns', 1);
        if ($this->params->get('num_primary_columns') == 0)
            $this->params->set('num_primary_columns', 1);
        if ($this->params->get('num_secondary_columns') == 0)
            $this->params->set('num_secondary_columns', 1);
        if ($this->params->get('num_links_columns') == 0)
            $this->params->set('num_links_columns', 1);

        $category->params = $this->params;

        //just in case.
        $category->params->set('catTitle', 0);
        $category->params->set('catTitleItemCounter', 0);
        $category->params->set('catDescription', 0);
        $category->params->set('catImage', 0);
        $category->params->set('catFeedLink', 0);
        $category->params->set('catFeedIcon', 0);
        $category->params->set('subCategories', 0);


        $category->event = new stdClass();
        $category->event->K2CategoryDisplay = '';
        $this->assign('category', $category);


        // Ensure that all items have a group. If an item with no group is found then assign to it the leading group

        foreach ((array) $items as $i => $v) {

            $items[$i]->itemGroup = 'leading';

            //Item group
            if ($i < ($category->params->get('num_links') + $category->params->get('num_leading_items') + $category->params->get('num_primary_items') + $category->params->get('num_secondary_items')))
                $items[$i]->itemGroup = 'links';
            if ($i < ($category->params->get('num_secondary_items') + $category->params->get('num_leading_items') + $category->params->get('num_primary_items')))
                $items[$i]->itemGroup = 'secondary';
            if ($i < ($category->params->get('num_primary_items') + $category->params->get('num_leading_items')))
                $items[$i]->itemGroup = 'primary';
            if ($i < $category->params->get('num_leading_items'))
                $items[$i]->itemGroup = 'leading';

            $icategory = null;

            if (modFilterfork2Compat::is_k2_3()) {
                $icategory = JTable::getInstance('Categories', 'K2Table');
                $icategory->load($items[$i]->catid);
            } else {
                $icategory = JTable::getInstance('K2Category', 'Table');
                $icategory->load($items[$i]->catid);
            }


            $items[$i]->category = $icategory;
            $items[$i]->category->link = urldecode(JRoute::_(K2HelperRoute::getCategoryRoute($icategory->id . ':' . urlencode($icategory->alias))));


            $iparams = is_object($items[$i]->params)? $items[$i]->params : new JRegistry($items[$i]->params);
            $items[$i]->params = clone $this->params;
            $items[$i]->params->merge($iparams);
        }



        // Leading items
        $offset = 0;
        $length = $category->params->get('num_leading_items');
        $leading = array_values(array_slice($items, $offset, $length));

        // Primary
        $offset = (int) $category->params->get('num_leading_items');
        $length = (int) $category->params->get('num_primary_items');
        $primary = array_values(array_slice($items, $offset, $length));

        // Secondary
        $offset = (int) ($category->params->get('num_leading_items') + $category->params->get('num_primary_items'));
        $length = (int) $category->params->get('num_secondary_items');
        $secondary = array_values(array_slice($items, $offset, $length));

        // Links
        $offset = (int) ($category->params->get('num_leading_items') + $category->params->get('num_primary_items') + $category->params->get('num_secondary_items'));
        $length = (int) $category->params->get('num_links');
        $links = array_values(array_slice($items, $offset, $length));


        // Assign data
        $this->assignRef('leading', $leading);
        $this->assignRef('primary', $primary);
        $this->assignRef('secondary', $secondary);
        $this->assignRef('links', $links);


        $res = new stdClass();
        $res->total = (int) $filter->getTotal();



        $res->items = $this->loadTemplate($tpl);

        $app = JFactory::getApplication();

        if ($app->getCfg('sef') != '0') {
            // Replace src links.
            $base = JUri::base(true) . '/';
            $buffer = $res->items;

            $regex = '#href="index.php\?([^"]*)#m';
            $buffer = preg_replace_callback($regex, array('K2ViewItemlist', 'route'), $buffer);
            $this->checkBuffer($buffer);

            // Check for all unknown protocals (a protocol must contain at least one alpahnumeric character followed by a ":").
            $protocols = '[a-zA-Z0-9]+:';
            $regex = '#(src|href|poster)="(?!/|' . $protocols . '|\#|\')([^"]*)"#m';
            $buffer = preg_replace($regex, "$1=\"$base\$2\"", $buffer);
            $this->checkBuffer($buffer);

            $regex = '#(onclick="window.open\(\')(?!/|' . $protocols . '|\#)([^/]+[^\']*?\')#m';
            $buffer = preg_replace($regex, '$1' . $base . '$2', $buffer);
            $this->checkBuffer($buffer);

            // ONMOUSEOVER / ONMOUSEOUT
            $regex = '#(onmouseover|onmouseout)="this.src=([\']+)(?!/|' . $protocols . '|\#|\')([^"]+)"#m';
            $buffer = preg_replace($regex, '$1="this.src=$2' . $base . '$3$4"', $buffer);
            $this->checkBuffer($buffer);

            // Background image.
            $regex = '#style\s*=\s*[\'\"](.*):\s*url\s*\([\'\"]?(?!/|' . $protocols . '|\#)([^\)\'\"]+)[\'\"]?\)#m';
            $buffer = preg_replace($regex, 'style="$1: url(\'' . $base . '$2$3\')', $buffer);
            $this->checkBuffer($buffer);

            // OBJECT <param name="xx", value="yy"> -- fix it only inside the <param> tag.
            $regex = '#(<param\s+)name\s*=\s*"(movie|src|url)"[^>]\s*value\s*=\s*"(?!/|' . $protocols . '|\#|\')([^"]*)"#m';
            $buffer = preg_replace($regex, '$1name="$2" value="' . $base . '$3"', $buffer);
            $this->checkBuffer($buffer);

            // OBJECT <param value="xx", name="yy"> -- fix it only inside the <param> tag.
            $regex = '#(<param\s+[^>]*)value\s*=\s*"(?!/|' . $protocols . '|\#|\')([^"]*)"\s*name\s*=\s*"(movie|src|url)"#m';
            $buffer = preg_replace($regex, '<param value="' . $base . '$2" name="$3"', $buffer);
            $this->checkBuffer($buffer);

            // OBJECT data="xx" attribute -- fix it only in the object tag.
            $regex = '#(<object\s+[^>]*)data\s*=\s*"(?!/|' . $protocols . '|\#|\')([^"]*)"#m';
            $buffer = preg_replace($regex, '$1data="' . $base . '$2"$3', $buffer);
            $this->checkBuffer($buffer);

            $res->items = $buffer;
        }



        header("HTTP/1.0 200 OK");
        header('Content-type: text/json; charset=utf-8');
        header("Cache-Control: no-cache, must-revalidate");
        header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
        header("Pragma: no-cache");

        echo json_encode($res);
        exit;
    }

    private function checkBuffer($buffer) {
        if ($buffer === null) {
            switch (preg_last_error()) {
                case PREG_BACKTRACK_LIMIT_ERROR:
                    $message = "PHP regular expression limit reached (pcre.backtrack_limit)";
                    break;
                case PREG_RECURSION_LIMIT_ERROR:
                    $message = "PHP regular expression limit reached (pcre.recursion_limit)";
                    break;
                case PREG_BAD_UTF8_ERROR:
                    $message = "Bad UTF8 passed to PCRE function";
                    break;
                default:
                    $message = "Unknown PCRE error calling PCRE function";
            }

            throw new RuntimeException($message);
        }
    }

    protected static function route(&$matches) {
        $url = $matches[1];
        $url = str_replace('&amp;', '&', $url);
        $route = JRoute::_('index.php?' . $url);

        return 'href="' . $route;
    }

}
