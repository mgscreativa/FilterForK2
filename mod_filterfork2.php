<?php

/**
 * @version		$Id: mod_filterfork2.php 2.7.0 2016-06-17 $
 * @package		Filter for K2
 * @author		StyleWare http://www.styleware.eu
 * @copyright	Copyright (c) 2010 - 2016 StyleWare, All rights reserved.
 * @license		GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */
// no direct access
defined('_JEXEC') or die;


$language = JFactory::getLanguage();
$language->load('mod_k2.j16', JPATH_ADMINISTRATOR, null, true);


require_once(dirname(__FILE__) . DS . 'helper.php');

// Params
$moduleclass_sfx = $params->get('moduleclass_sfx', '');


jimport('joomla.html.html');

//include custom calendar for date ranges
JHTML::addIncludePath(dirname(__FILE__) . "/html");



$getTemplate = $params->get('getTemplate', 'Default');

$itemCustomLinkTitle = $params->get('itemCustomLinkTitle', '');
if ($params->get('itemCustomLinkMenuItem')) {
    $menu = JMenu::getInstance('site');
    $menuLink = $menu->getItem($params->get('itemCustomLinkMenuItem'));

    if (!$itemCustomLinkTitle) {
        $itemCustomLinkTitle = $menuLink->title;
    }
    $params->set('itemCustomLinkURL', JRoute::_($menuLink->link . '&Itemid=' . $menuLink->id));
}

// Get component params
$componentParams = JComponentHelper::getParams('com_k2');


//initialize filter object
$filter = modFilterfork2Helper::getInstance($module->id, $params);


//Load scripts and styles based on current use
$filter->addScriptsAndStyles();


require_once(JPATH_SITE . "/plugins/system/filterfork2/itemlist/view.module.php");

$view = new K2ViewModule();

$view->assign("mid", $module->id);
ob_start();
$res = $view->display();
$viewOutput = ob_get_clean();


if ($res !== false || $params->get('resultsOnSeparatePage', 0) == 1 || $params->get('resultsOnSeparatePage', 0) == 2) {

    $filtersOrdering = $filter->getfiltersOrdering();
    $fields = $filter->getFields();
    $lists = $filter->getLists();
    $selectedFilters = $filter->getSelectedFilters();
    $limits = $filter->getLimits();
    $namespace = $filter->getNamespace();
    $selectedInterval = $filter->getSelectedInterval();
	$chained =  (array)array_flip((array)$filter->getChainedFields());
	$chained_parents =  (array)$filter->getChainedFields();



    require(JModuleHelper::getLayoutPath('mod_filterfork2', $getTemplate . DS . 'default'));
}