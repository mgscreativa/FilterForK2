<?php

/**
 * @version		$Id: filterfork2.php 1.3.1 2013-04-03 styleware $
 * @package		Filter for K2
 * @author		Styleware http://www.styleware.eu
 * @copyright	Copyright (c) 2010-2013 Styleware,  All rights reserved.
 * @license		GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */
defined('JPATH_BASE') or die;

jimport('joomla.plugin.plugin');

//override k2 sh404 extension, so that we can handle filter requests

if (file_exists(JPATH_BASE . "/components/com_k2/sef_ext/com_k2.php")) {


    class Sh404sefExtpluginCom_k2 {

        public function getSefPluginPath($vars) {
            return dirname(__FILE__) . "/com_k2.php";
        }

        public function getPluginType() {
            return Sh404sefClassBaseextplugin::TYPE_SH404SEF_ROUTER;
        }

        public function getComponentType() {
            return Sh404sefClassBaseextplugin::TYPE_SH404SEF_ROUTER;
        }

        public function getMetaPluginPath() {
            return null;
        }

    }

}

function onBeforeFalangTranslation($rows, $ids, $reference_table, $language, $refTablePrimaryKey, $tableArray, $querySQL, $allowfallback) {

    $db = JFactory::getDBO();
    if (stripos($querySQL, "SQL_CALC_FOUND_ROWS") !== false && stripos($querySQL, "#__k2_items") !== false && stripos($querySQL, "/*FALANG_CONTEXT*/") && (class_exists("modFilterfork2Helper") && modFilterfork2Helper::$total == 0)) {

        $db->setQuery("SELECT FOUND_ROWS()");

        modFilterfork2Helper::$total = (int) $db->loadResult(false);
    }
}

function onAfterFalangTranslationSave($post) {

    if ($post['catid'] == "k2_items") {
        $dispatcher = JDispatcher::getInstance();
        JPluginHelper::importPlugin('k2');
        $results = $dispatcher->trigger('onAfterFalangSave', array($post));
    }
}

class plgSystemFilterForK2 extends JPlugin {

    private $caching = 0;
    private $restore_cache = false;

    public function __construct($subject, $config) {
        parent::__construct($subject, $config);
    }

    public function buildRule($router, $uri) {

        $vars = $uri->getQuery(true);

        if ((isset($vars['option']) && isset($vars['view']) && isset($vars['task'])) && ($vars['option'] == "com_k2" && $vars['view'] == "itemlist" && $vars['task'] == "filterfork2" && isset($vars['Itemid']))) {

            $menu = JFactory::getApplication()->getMenu();

            $menuItem = $menu->getItem($vars['Itemid']);

            if (isset($menuItem->query['task']) && $menuItem->query['task'] == "filterfork2") {
                //if(isset($menuItem->query['option']) && $menuItem->query['option'] == $vars['option']) unset($vars["option"]);
                if (isset($menuItem->query['view']) && $menuItem->query['view'] == $vars['view'])
                    unset($vars["view"]);
                if (isset($menuItem->query['task']) && $menuItem->query['task'] == $vars['task'])
                    unset($vars["task"]);
                if (isset($menuItem->query['mid']) && $menuItem->query['mid'] == $vars['mid'])
                    unset($vars["mid"]);

                $uri->setQuery($vars);
            }
        }
    }

    public function onAfterGetMenuTypeOptions(array &$list, MenusModelMenutypes $subject){



        if(isset($list['COM_K2'])){

            $db = JFactory::getDBO();
            $db->setQuery("SELECT * FROM #__modules WHERE client_id = 0 AND published = 1 AND module = 'mod_filterfork2'");
            $rows = $db->loadObjectList();

            foreach ((array) $rows as $row) {
                $filterfork2 = new JObject();
                $filterfork2->title = stripslashes($row->title);
                $filterfork2->description = 'PLG_FILTERFORK2_MENUTYPE_DESC';
                $filterfork2->request = array('option' => 'com_k2', 'view' => 'itemlist', 'task' => "filterfork2", "mid" => $row->id);
                $list["COM_K2"][] = $filterfork2;

                $subject->addReverseLookupUrl($filterfork2);

            }



           // return $list;


        }

        if(isset($list['com_k2'])){

            $db = JFactory::getDBO();
            $db->setQuery("SELECT * FROM #__modules WHERE client_id = 0 AND published = 1 AND module = 'mod_filterfork2'");
            $rows = $db->loadObjectList();

            foreach ((array) $rows as $row) {
                $filterfork2 = new JObject();
                $filterfork2->title = stripslashes($row->title);
                $filterfork2->description = 'PLG_FILTERFORK2_MENUTYPE_DESC';
                $filterfork2->request = array('option' => 'com_k2', 'view' => 'itemlist', 'task' => "filterfork2", "mid" => $row->id);
                $list["com_k2"][] = $filterfork2;

                $subject->addReverseLookupUrl($filterfork2);

            }



           // return $list;


        }


    }


    public function onAfterRoute() {

        if(class_exists("Sh404sefFactory") && Sh404sefFactory::getConfig()->Enabled && file_exists(JPATH_SITE.'/plugins/sh404sefextplugins/k2/k2.php')){

                if(!JPluginHelper::isEnabled("sh404sefextplugins","k2")) {

                   require_once dirname(__FILE__)."/sh404.php";

                }else{

                    if(JFactory::getApplication()->isAdmin()){
                        JFactory::getApplication()->enqueueMessage("You need to disable the K2 sh404 plugin.", "notice");
                    }
                }




        }


        $app = JFactory::getApplication();

        if (JFactory::getConfig()->get("sef", 0) == 1) {
            $joomlaRouter = $app->getRouter();
            $joomlaRouter->attachBuildRule(array($this, 'buildRule'));
        }



        $app->registerEvent("onBeforeTranslation", "onBeforeFalangTranslation");
        $app->registerEvent("onAfterTranslationSave", "onAfterFalangTranslationSave");


        if (!defined('DS'))
            define('DS', DIRECTORY_SEPARATOR);

        $option = JRequest::getVar("option");
        $view = JRequest::getVar("view");
        $task = JRequest::getVar("task");
        $format = JRequest::getVar("format", "html");
        $tmpl = JRequest::getVar("tmpl", "");
        $app = JFactory::getApplication('site');

        // Load module lang file
        $lang = JFactory::getLanguage();
        $lang->load("mod_filterfork2");

        $path = dirname(__FILE__);

		if ($option == "com_k2" && $view == "itemlist" && $task == "chained") {
			return $this->getChainedValues();
		}

        if ($option == "com_k2" && $view == "itemlist" && $task == "filterfork2") {

            ini_set('error_reporting', ini_get("error_reporting") & ~E_NOTICE & ~E_STRICT & ~E_DEPRECATED);

            if (JFactory::getApplication()->isSite()) {
                $this->caching = JFactory::getConfig()->get('config.caching');
                JFactory::getConfig()->set('config.caching', 0);
                $this->restore_cache = 1;
            }

            if (!defined('JPATH_ROOT'))
                define('JPATH_ROOT', JPath::clean(JPATH_SITE));
            if (!defined('JPATH_COMPONENT'))
                define('JPATH_COMPONENT', JPATH_BASE . DS . 'components' . DS . 'com_k2');
            if (!defined('JPATH_COMPONENT_SITE'))
                define('JPATH_COMPONENT_SITE', JPATH_SITE . DS . 'components' . DS . 'com_k2');
            if (!defined('JPATH_COMPONENT_ADMINISTRATOR'))
                define('JPATH_COMPONENT_ADMINISTRATOR', JPATH_ADMINISTRATOR . DS . 'components' . DS . 'com_k2');

            //properly load the controller depending on the K2 version
            if (file_exists(JPATH_COMPONENT_SITE . DS . "controllers/itemlist.php")) {
                require_once(JPATH_COMPONENT_SITE . DS . "controllers/itemlist.php");
            } else {
                require_once(JPATH_COMPONENT_SITE . DS . "controller.php");
            }
            $state = array();
            $state['name'] = "itemlist";
            $state['default_task'] = "display";
            $state['base_path'] = dirname(__FILE__);
            $state['model_path'] = JPATH_COMPONENT_SITE . DS . "models";
            $state['view_path'] = dirname(__FILE__);

            if (class_exists("K2ControllerItemlist")) {
                $k2controller = new K2ControllerItemlist();
            } else {
                $k2controller = new K2Controller();
            }


            $k2controller->__construct($state);


            $format = JRequest::getCMD("format", "html");
            if ($format == "json") {
                //clear all buffers, so that nothing breaks the json generated!
                $level = ob_get_level();
				while ($level)
				{
					ob_end_clean();
					$newLevel = ob_get_level();
					if ($newLevel >= $level)
					{
						break;
					}
					$level = $newLevel;
				}

                $view = $k2controller->getView("itemlist", "json");
            } else {
                $view = $k2controller->getView("itemlist", "html");
            }

            $cache = JFactory::getCache("com_k2");
            $cache->clean();
        }

        //reindex extra fields functionality
        if ($option == "com_k2" && $view == "filterfork2_reindex" && $app->isAdmin()) {

            ini_set('error_reporting', ini_get("error_reporting") & ~E_NOTICE & ~E_STRICT & ~E_DEPRECATED);

            if (!defined('JPATH_ROOT'))
                define('JPATH_ROOT', JPath::clean(JPATH_SITE));
            if (!defined('JPATH_COMPONENT'))
                define('JPATH_COMPONENT', JPATH_BASE . DS . 'components' . DS . 'com_k2');
            if (!defined('JPATH_COMPONENT_SITE'))
                define('JPATH_COMPONENT_SITE', JPATH_SITE . DS . 'components' . DS . 'com_k2');
            if (!defined('JPATH_COMPONENT_ADMINISTRATOR'))
                define('JPATH_COMPONENT_ADMINISTRATOR', JPATH_ADMINISTRATOR . DS . 'components' . DS . 'com_k2');


            //Check if the user is super admin (the needed capability for reindex)
            $user = JFactory::getUser();
            $isroot = $user->get('isRoot');
            if (!$isroot)
                die("");

            JPluginHelper::importPlugin('k2');
            $numitems = JRequest::getVar('numitem', 20);
            $start = JRequest::getVar('start', 20);
            $rs = $app->triggerEvent('filterfork2_reindex', array($start, $numitems));

            foreach ($rs as $value) {
                if (is_string($value))
                    echo $value;
                break;
            }
            exit;
        }

    }
	
	protected function getChainedValues(){
		
		$mid = JFactory::getApplication()->input->getInt("mid",null);
		$fid = JFactory::getApplication()->input->getInt("update",null);
		
		header("HTTP/1.0 200 OK");
        header('Content-type: text/json; charset=utf-8');
        header("Cache-Control: no-cache, must-revalidate");
        header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
        header("Pragma: no-cache");
		
		
		if(!$mid || !$fid){
			die(json_encode(array(array("",""))));
		}
		
		//include the module helper		
        require_once(JPATH_BASE . "/modules/mod_filterfork2/helper.php");
		
		
		
		$filter = modFilterfork2Helper::getInstance($mid);
		
		
		$chfields = $filter->getChainedFields();
		
		if(!isset($chfields[$fid])){
			die(json_encode(array(array("",""))));
		}
		
		$options = array();
		
		
		$val = null;
		
		$data = array();
		foreach((array)$_GET['f'][$filter->getNamespace()] as $k => $v){
			$k = (int)$k;
			$v = (int)$v;
			
			if(!$k || !$v) continue;
			
			$data[$k] = $v;
			
		}
		
		
	//	$val = isset($_GET['f'][$filter->getNamespace()][$chfields[$fid]])?$_GET['f'][$filter->getNamespace()][$chfields[$fid]]:null;
		
		$options = (array)$filter->getChainedValues($fid,$data);
	
	
		echo json_encode($options);
		
		
		
		
	
		
		
		exit;
	}
	
	
    public function onAfterDispatch() {
        if ($this->restore_cache) {
            JFactory::getConfig()->set('config.caching', $this->caching);
        }
    }

}
