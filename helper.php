<?php

/**
 * @version		$Id: helper.php 1.4.0 2013-06-17 $
 * @package		Filter for K2
 * @author		Styleware http://www.styleware.eu
 * @copyright	Copyright (c) 2013 Styleware,  All rights reserved.
 * @license		GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */
// no direct access
defined('_JEXEC') or die;

require_once (JPATH_SITE . DS . 'components' . DS . 'com_k2' . DS . 'helpers' . DS . 'route.php');
require_once (JPATH_SITE . DS . 'components' . DS . 'com_k2' . DS . 'helpers' . DS . 'utilities.php');
$lang = JFactory::getLanguage();
$lang->load('com_k2');

//loading external files


final class modFilterfork2Compat {

    public static function is_k2_3() {
        static $res = null;
        if (!is_null($res))
            return $res;

        return $res = !file_exists(JPATH_SITE . DS . "administrator" . DS . 'components' . DS . 'com_k2' . DS . 'models' . DS . 'extrafield.php');
    }

}

class modFilterfork2Helper {

    protected static $instances = array();
    static protected $format = null;
    protected $mid = null;
    protected $params = null;
    protected $filters_ordering = array();
    protected $fields = array();
    protected $selected_filters = array();
    protected $selected_interval = array();
    protected $limits = array();
    protected $lists = array();
    protected $val_hash_xref = array();
	protected $hash_val_xref = array();
    public static $total = 0;
    public static $limitstart = "k2flimitstart"; //deprecated
    protected $_total = 0;
    static public $items = null;
    static protected $isAdditionalCatsEnabled = null;

    public static function getInstance($mid = null, $params = null) {

        if (isset(self::$instances[$mid]) && self::$instances[$mid] instanceof self) {
            return self::$instances[$mid];
        }

        if (empty($mid) && !empty(self::$instances)) {

            return current(self::$instances);
        }

        if (empty($mid) || empty($params)) {

            $db = JFactory::getDBO();
            if ($mid) {
                $query = "SELECT * FROM #__modules WHERE module='mod_filterfork2' AND id=" . $mid . " AND client_id=0";
            } else {
                $query = "SELECT * FROM #__modules WHERE module='mod_filterfork2' AND client_id=0 ";
            }

            $db->setQuery($query, 0, 1);

            $module = $db->loadObject();
            $params = new JRegistry($module->params);
            $mid = $module->id;
        }

        if (modFilterfork2Compat::is_k2_3()) {
            require_once(dirname(__FILE__) . "/helperk23.php");
            return self::$instances[$mid] = new modFilterfork2HelperK23($mid, $params);
        }

        return self::$instances[$mid] = new self($mid, $params);
    }

    public static function getFormatedValue($id, $val) {


        if (!self::shouldFormat($id))
            return $val;
        $format = self::$format;
        return $format['prefix'] . number_format((double) $val, $format['decimals'], $format['decimal_point'], $format['thousand_point']) . $format['suffix'];
    }

    public static function shouldFormat($id) {

        $format = self::getFormat();
        if (!is_array($format['fields']))
            return false;
        return is_numeric($id) & in_array($id, $format['fields']);
    }

    public static function getFormat() {

        if (!is_null(self::$format))
            return self::$format;

        $plugin = JPluginHelper::getPlugin('k2', 'searcherindexer');
        $params = new JRegistry($plugin->params);

        return self::$format = array("fields" => $params->get("extraFieldsSelect", array()),
            "decimals" => $params->get("decimals", 2),
            "prefix" => $params->get("prefix", "$ "),
            "suffix" => $params->get("suffix", ""),
            "decimal_point" => $params->get("decimal_point", ","),
            "thousand_point" => $params->get("thousand_point", "."));
    }

    public function getFields() {
        return $this->fields;
    }

    public function getParams() {
        return $this->params;
    }

    public function getLists() {
        return $this->lists;
    }

	
	public function getChainedValues($fid,$val,$internal=false){
		
		
		if(!$fid) return array();
		
		
		$db = JFactory::getDBO();
		
		$db->setQuery("SELECT * FROM #__k2_extra_fields WHERE id = ".(int)$fid." LIMIT 1");
		
		
		
		$row = $db->loadObject();
		
		$res = array();
			
		if(!$internal){
			
			$res = array(array("","--" . JText::_('K2_SELECT_GENERIC_STRING') . " " . ucfirst($row->name) . "--"));
		}
		
		
		if(empty($val)) return $res;
		
		
		$hashes = array();
		
		foreach((array)$val as $p=>$v){
			$hash = $this->hashByPosition($p,$v);
			if($hash){
				$hashes[$p] = $hash;
			}
			
		}
		
	
		
		if(empty($hashes)){
			return $res;
		}		

		 $user = JFactory::getUser();

        $langFilter = "";
        if (JFactory::getApplication()->getLanguageFilter()) {
            $languageTag = JFactory::getLanguage()->getTag();
            $langFilter = " AND %slanguage IN (" . $db->Quote($languageTag) . ", " . $db->Quote('*') . ")";
        }

		$j = array();
			$w = array();
			
			
			foreach((array)$hashes as $id=>$hash){
				$j[] = "INNER JOIN #__k2_searcher as b".(int)$id." ON s.itemid = b".(int)$id.".itemid ";
				$w[] = " b".(int)$id.".fid = " . (int) $id . " AND b".(int)$id.".hash ='" . $hash . "' " . sprintf($langFilter, "b".(int)$id.".");
			}
			

        $que = "";

		 if ($this->params->get('source') == 'specific') {
		
		
		 $value = $this->params->get('items');

            $current = array();

            if (is_string($value) && !empty($value))
                $current[] = $value;

            if (is_array($value))
                $current = $value;

            $current = array_map('intval', $current);

            //will filter out only options for the selected items
			
			
			
            if (count($current)) {

                $que = "SELECT s.* FROM #__k2_searcher AS s ";
									
					
						
				$que .= implode("\n",$j);
				
						
						
				$que .= " WHERE ".implode(" AND ",$w)." AND s.fid ".(int)$fid."  AND i.id IN (" . implode(',', $current) . ") " . sprintf($langFilter, "s.")." GROUP BY s.hash ORDER BY s.val ASC";
            }else{
				return $res;
			}
        } elseif ($this->params->get('catfilter', 0) == 0) {

            $que = "SELECT s.* FROM #__k2_searcher AS s ";
						$que .= implode("\n",$j);


						$que .=" INNER JOIN #__k2_items as i  ON s.itemid = i.id
						WHERE ".implode(" AND ",$w). " AND
						i.trash = 0 AND i.published = 1

						AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ")
						AND s.fid = ".(int)$fid." " . sprintf($langFilter, "s.")." GROUP BY s.hash ORDER BY s.val ASC";
        } else {

            $cats = (array) $this->params->get('category_id', array());

            if ($this->params->get('getChildren')) {

                if (!class_exists('K2ModelItemlist')) {
                    require_once (JPATH_SITE . DS . 'components' . DS . 'com_k2' . DS . 'models' . DS . 'itemlist.php');
                }
                $cats = K2ModelItemlist::getCategoryTree($cats);
            }

            $cats = array_unique(array_map("intval", $cats));


            $que = "SELECT s.* FROM #__k2_searcher AS s ";
			$que .= implode("\n",$j);


				$que .=" INNER JOIN #__k2_items as i  ON s.itemid = i.id ";

            if ($this->isAdditionalCatsEnabled()) {
                $que .= "  LEFT JOIN #__k2_additional_categories AS ca ON ca.`itemID` = i.`id`";
            }

            $que .= " WHERE i.trash = 0 AND i.published = 1 AND ".implode(" AND ",$w)."

						  AND (i.catid IN(" . implode(',', $cats) . ") " . ($this->isAdditionalCatsEnabled() ? " OR ca.catid IN(" . implode(',', $cats) . ")" : "") . ")
						  AND s.fid = ".(int)$fid."  " . sprintf($langFilter, "s.")." GROUP BY s.hash ORDER BY s.val ASC";
        }





		if(in_array($row->type,array("select","radio","multipleSelect"))){

			$val = json_decode($row->value,true);




			$db->setQuery($que);

			$rows = $db->loadObjectList();




			foreach((array)$rows as $r){


				if($internal){

					$res[$this->positionByHash($fid,$r->hash)] = $val[($r->val-1)]['name'];





				}else{
					$tmp = array();


					$tmp[] = $this->positionByHash($fid,$r->hash);

					$tmp[] = $val[($r->val-1)]['name'];

					$res[($r->val)] = $tmp;
				}

			}

			if(!$internal){
				ksort($res);
				$res = array_values($res);
			}


		}else if(in_array($row->type,array("textfield","labels","textarea"))){

			$db->setQuery($que);
			$rows = $db->loadObjectList();



			foreach((array)$rows as $r){

				if($internal){

					$res[$this->positionByHash($fid,$r->hash)] = $r->val;

				}else{

					$tmp = array();


					$tmp[] = $this->positionByHash($fid,$r->hash);

					$tmp[] = $r->val;

					$res[] = $tmp;
				}
			}






		}

			return $res;



	}




    public function hashByPosition($fid, $pos) {
        if (is_numeric($fid) && is_numeric($pos) && $pos > 0 && isset($this->val_hash_xref[$fid][$pos])) {
            return $this->val_hash_xref[$fid][$pos];
        }

        return null;
    }

	public function positionByHash($fid, $hash) {


        if (is_numeric($fid) && !empty($hash) && isset($this->hash_val_xref[$fid][$hash])) {
            return $this->hash_val_xref[$fid][$hash];
        }

        return null;
    }

    public function is_separatepage_withouth_ajax() {
        return $this->params->get('resultsOnSeparatePage', 0) == 1;
    }

    public function is_separatepage_with_ajax() {
        return $this->params->get('resultsOnSeparatePage', 0) == 2;
    }

    public function is_current_module_results_page() {

        return JRequest::getCmd("option") == "com_k2" && JRequest::getCmd("view") == "itemlist" &&
                JRequest::getCmd("task", null) == "filterfork2" && JRequest::getInt("mid", 0) == $this->getMID();
    }

    public function getMID() {
        return $this->mid;
    }

    public function getFiltersOrdering() {
        return $this->filters_ordering;
    }

    public function getSelectedFilters() {
        return $this->selected_filters;
    }

    public function getSelectedInterval() {
        return $this->selected_interval;
    }

    public function getLimits() {
        return $this->limits;
    }

    public function getNamespace() {
        $namespace = $this->params->get('namespace', 'module');
        if ($namespace == 'module')
            $namespace = $this->getMID();
        else
            $namespace = "g";
        return $namespace;
    }

    public function isAdditionalCatsEnabled() {

        if (is_null(self::$isAdditionalCatsEnabled)) {
            self::$isAdditionalCatsEnabled = (bool) JPluginHelper::isEnabled('k2', 'k2additonalcategories');
        }

        return self::$isAdditionalCatsEnabled;
    }

    public function isFalangDriverActive() {
        $db = JFactory::getDBO();
        if (!is_a($db, "JFalangDatabase")) {
            return false;
        }
        return true;
    }

    /*
     * Returns INNER JOIN on the falang table by item id and language id, since the join is that way items withouth
     * any translations will be skipped.
     */

    public function getFalangFilteredContentByLanguage($context = "k2_items", $join_on = "i.id") {

        if ($this->isFalangDriverActive()) {

            $lang_id = null;

            $registry = JFactory::getConfig();

            $default_lang = JComponentHelper::getParams('com_languages')->get('site');

            $current_lang = JFactory::getLanguage()->getTag();

            //default language is in use, so no need to filter out the items
            if ($current_lang == $default_lang)
                return '';


            //error_reporting(E_ALL);
            //ini_set("display_errors",1);

            $falang = FalangManager::getInstance();

            $lang_id = $falang->getLanguageID($current_lang);


            $query = sprintf(" INNER JOIN #__falang_content AS falang ON falang.reference_id = %s AND falang.reference_table = '%s' AND falang.language_id = %s ", $join_on, $context, $lang_id);


            return $query;
        }

        return '';
    }

	public function getChainedFields($remove_roots=true){

		$chained =  JArrayHelper::fromObject($this->params->get("chained",array()));
		if(empty($chained)) return array();
		if($remove_roots){
			$chained = array_filter($chained,function($v){
				return !empty($v);
			});
		}


		return $chained;

	}

    protected function __construct($mid, $params) {
        $this->params = $params;
        $this->mid = $mid;

        self::$limitstart = $this->getLimitStart();


        $db = JFactory::getDBO();
        $user = JFactory::getUser();

        $langFilter = "";
        if (JFactory::getApplication()->getLanguageFilter()) {
            $languageTag = JFactory::getLanguage()->getTag();
            $langFilter = " AND %slanguage IN (" . $db->Quote($languageTag) . ", " . $db->Quote('*') . ")";
        }

        //ordered by drag and drop from the admin fields
        $this->filters_ordering = $params->get('extraFieldsSettings', array());

        //holds actual settings for the selected filters
        $this->selected_filters = json_decode($params->get('fieldmanager', null), true);

        //holds the id`s of all used extra fields
        $fields = array();



        foreach ((array) $this->selected_filters as $k => $v) {
            if (isset($v['type']) && $v['type'] == 'range') {
                $this->selected_interval[$k] = (double) $v['step'] == 0 ? 1 : (double) $v['step'];

				if(isset($v['min']) && $v['min'] !='' && is_numeric($v['min']) && isset($v['max']) && $v['max'] != '' && is_numeric($v['max']) && $v['max'] > $v['min'] ){
					$this->limits[$k] = new stdClass();
					$this->limits[$k]->min = $v['min'];
					$this->limits[$k]->max = $v['max'];

				}



			}
            if ($k != 'cats' && $k != 'tags' && $k != 'text') {
                $fields[] = $k;
            }
        }


        if (!empty($this->selected_interval)) {


			$db->setQuery("SELECT fid,max(`numeric`) as max ,min(`numeric`) as min from #__k2_searcher where fid IN(" . implode(',', array_keys($this->selected_interval)) . ") " . sprintf($langFilter, "") . " GROUP BY fid");
            $rows = array();

			$rows = $db->loadObjectList('fid');

			foreach((array)$rows as $k => $v){
				if(!isset($this->limits[$k])){
					$this->limits[$k] = new stdClass();
					$this->limits[$k]->min = $v->min;
					$this->limits[$k]->max = $v->max;

				}
			}

        }


        $rows = array();

        if (!empty($fields)) {

            $db->setQuery("SELECT * FROM #__k2_extra_fields WHERE id IN(" . implode(',', $fields) . ") ORDER BY ordering");
            $rows = (array) $db->loadObjectList('id');
        }
        //all existing fields + the built in types
        $fields = array_keys($rows);
        $only_k2_fields = $fields;
        $fields[] = 'cats';
        $fields[] = 'tags';
        $fields[] = 'text';

        $this->fields = $fields;

        $lists = array();
        $hashes = array();

        $text_fields_ids = array();

        foreach ((array) $rows as $r) {
            $f = json_decode($r->value);
            foreach ((array) $f as $v) {
                $hashes[] = $r->id . "_" . md5($v->value);
            }

            if (in_array(strtolower($r->type), array("labels", "textfield", "text", "textarea"))) {

                $text_fields_ids[] = $r->id;
            }
        }


        if (!empty($only_k2_fields)) {

            //Some falang compatability stuff. Ensure that for all text fields only the current language from the index table is selected



            if ($this->isFalangDriverActive() && !empty($text_fields_ids)) {

                $default_lang = JComponentHelper::getParams('com_languages')->get('site');



                $languageTag = JFactory::getLanguage()->getTag();
                if ($languageTag != $default_lang) {

                    $db->setQuery("SELECT DISTINCT hash FROM(SELECT hash, if( fid IN (" . implode(",", $text_fields_ids) . ") AND language != " . $db->Quote($languageTag) . ",0,1) as lang FROM #__k2_searcher WHERE fid IN(" . implode(",", $only_k2_fields) . ") " . sprintf($langFilter, "") . " GROUP BY hash) AS prefiltered WHERE prefiltered.lang = 1 ");
                } else {
                    $db->setQuery("SELECT DISTINCT hash FROM #__k2_searcher WHERE fid IN(" . implode(",", $only_k2_fields) . ") " . sprintf($langFilter, ""));
                }
            } else {
                $db->setQuery("SELECT DISTINCT hash FROM #__k2_searcher WHERE fid IN(" . implode(",", $only_k2_fields) . ") " . sprintf($langFilter, ""));
            }
            $hashes = $db->loadColumn();
        }

        $que = "";


        if ($this->params->get('source') == 'specific') {

            $value = $this->params->get('items');

            $current = array();

            if (is_string($value) && !empty($value))
                $current[] = $value;

            if (is_array($value))
                $current = $value;

            $current = array_map('intval', $current);

            //will filter out only options for the selected items
            if (count($current)) {

                $que = "SELECT DISTINCT s.hash FROM #__k2_searcher AS s
						  INNER JOIN #__k2_items as i  ON s.itemid = i.id
						  WHERE s.hash IN('" . implode("','", $hashes) . "') AND i.id IN (" . implode(',', $current) . ") " . sprintf($langFilter, "s.");
            }
        } elseif ($this->params->get('catfilter', 0) == 0) {

            $que = "SELECT DISTINCT s.hash FROM #__k2_searcher AS s
						  INNER JOIN #__k2_items as i  ON s.itemid = i.id
						  WHERE
						  i.trash = 0 AND i.published = 1

						  AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ")
						  AND s.hash IN('" . implode("','", $hashes) . "') " . sprintf($langFilter, "s.");
        } else {

            $cats = (array) $this->params->get('category_id', array());

            if ($this->params->get('getChildren')) {

                if (!class_exists('K2ModelItemlist')) {
                    require_once (JPATH_SITE . DS . 'components' . DS . 'com_k2' . DS . 'models' . DS . 'itemlist.php');
                }
                $cats = K2ModelItemlist::getCategoryTree($cats);
            }

            $cats = array_unique(array_map("intval", $cats));


            $que = "SELECT DISTINCT s.hash FROM #__k2_searcher AS s
						  INNER JOIN #__k2_items as i  ON s.itemid = i.id ";

            if ($this->isAdditionalCatsEnabled()) {
                $que .= "  LEFT JOIN #__k2_additional_categories AS ca ON ca.`itemID` = i.`id`";
            }

            $que .= " WHERE i.trash = 0 AND i.published = 1

						  AND (i.catid IN(" . implode(',', $cats) . ") " . ($this->isAdditionalCatsEnabled() ? " OR ca.catid IN(" . implode(',', $cats) . ")" : "") . ")
						  AND s.hash IN('" . implode("','", $hashes) . "') " . sprintf($langFilter, "s.");
        }



        $hashes = array();

        if (!empty($que)) {


            $db->setQuery($que);
            $hashes = $db->loadColumn();
        }

        //prepare category list
        $categories = $this->getCategoryList();

        if (!empty($categories)) {
            $lists['cats'] = $categories;

            if (isset($this->selected_filters['cats']['type']) && in_array($this->selected_filters['cats']['type'], array('selects', 'selectm', 'chosens', 'chosenm', 'radio'))) {
                if ($this->selected_filters['cats']['type'] == 'radio') {

                    $tmp = array(0 => JText::_("K2_ALL_RESULTS"));

                    $lists['cats']['options'] = $tmp + $lists['cats']['options'];
                } else {
                    $tmp = array(0 => '');

                    $lists['cats']['options'] = $tmp + $lists['cats']['options'];
                }
            }
        }

        //prepare tags list
        $tags = $this->getTagList();

        if (!empty($tags)) {
            $lists['tags'] = $tags;
            if (isset($this->selected_filters['tags']['type']) && in_array($this->selected_filters['tags']['type'], array('selects', 'selectm', 'chosens', 'chosenm', 'radio'))) {
                if ($this->selected_filters['tags']['type'] == 'radio') {


                    $tmp = array(0 => JText::_("K2_ALL_RESULTS"));

                    $lists['tags']['options'] = $tmp + $lists['tags']['options'];
                } else {
                    $tmp = array(0 => '');

                    $lists['tags']['options'] = $tmp + $lists['tags']['options'];
                }
            }
        }

        //prepare extra fields list


		$chained = $this->getChainedFields();



        foreach ((array) $rows as $r) {




            $lists[$r->id] = array("name" => $r->name, "options" => array());

            if (in_array($r->type, array('radio', 'select', 'multipleSelect'))) {
                $f = json_decode($r->value);
                $c = 1;
                foreach ((array) $f as $v) {
                    if (in_array($r->id . "_" . md5($v->value), $hashes)) {
                        $lists[$r->id]['options'][$c] = $v->name;
                        if (!isset($this->val_hash_xref[$r->id])) {
                            $this->val_hash_xref[$r->id] = array();
                            $c = 1;
                        }
                        $this->val_hash_xref[$r->id][$c] = $r->id . "_" . md5($v->value);
						$this->hash_val_xref[$r->id][$r->id . "_" . md5($v->value)] = $c;
                        $c++;
                    }
                }
                /*
                  if(is_array($lists[$r->id])  && count($lists[$r->id])){
                  natcasesort($lists[$r->id]['options']);
                  }
                 */
            } elseif ($this->selected_filters[$r->id]['type'] != 'range') {

                $db->setQuery("SELECT hash,val as value FROM #__k2_searcher WHERE fid = {$r->id} " . sprintf($langFilter, "") . " AND hash IN('" . implode("','", $hashes) . "') GROUP BY hash ORDER BY `numeric` ASC,val ASC ");

                $rows2 = $db->loadObjectList();
                $c = 1;
                foreach ((array) $rows2 as $v) {
                    $lists[$r->id]['options'][$c] = $v->value;
                    if (!isset($this->val_hash_xref[$r->id])) {
                        $this->val_hash_xref[$r->id] = array();
                        $c = 1;
                    }
                    $this->val_hash_xref[$r->id][$c] = $v->hash;
					$this->hash_val_xref[$r->id][$v->hash] = $c;

                    $c++;
                }
            }

			if(isset($chained[$r->id]) && !empty($chained[$r->id])){
				if(isset($_REQUEST['f'][$this->getNamespace()][$chained[$r->id]]) && is_numeric($_REQUEST['f'][$this->getNamespace()][$chained[$r->id]]) && !empty($_REQUEST['f'][$this->getNamespace()][$chained[$r->id]])){

					$data = array();

					$tmp = $chained[$r->id];

					do{

						if(isset($_REQUEST['f'][$this->getNamespace()][$tmp]) && !empty($_REQUEST['f'][$this->getNamespace()][$tmp])){

							$data[$tmp] = (int)$_REQUEST['f'][$this->getNamespace()][$tmp];

						}else{
							break;
							array();
						}

						$tmp = isset($chained[$tmp]) && !empty($chained[$tmp])?$chained[$tmp]:null;


					}while($tmp);



					$lists[$r->id] = array("disabled"=>false,"name" => $r->name, "options" => $this->getChainedValues($r->id,$data,true));






				}else{
					$lists[$r->id] = array("disabled"=>true,"name" => $r->name, "options" => array());
				}


			}



            if (empty($lists[$r->id]['options']) && $this->selected_filters[$r->id]['type'] != 'range' && !isset($chained[$r->id]))
                unset($lists[$r->id]);

            else if (in_array($this->selected_filters[$r->id]['type'], array('selects', 'selectm', 'chosens', 'chosenm', 'radio'))) {
                if ($this->selected_filters[$r->id]['type'] == 'radio') {
                    array_unshift($lists[$r->id]['options'], JText::_("K2_ALL_RESULTS"));
                } else {
                    $lists[$r->id]['options'][0] =  '';
                }
            }

			if(isset($lists[$r->id]['options']) && is_array($lists[$r->id]['options'])){
				ksort($lists[$r->id]['options']);
			}
        }


        //print_r($this->val_hash_xref);
        //die();



        $this->lists = $lists;
    }




    protected function getCategoryList() {



        if (!isset($this->selected_filters['cats']))
            return'';


        $db = JFactory::getDBO();
        $user = JFactory::getUser();

        $langFilter = "";
        if (JFactory::getApplication()->getLanguageFilter()) {

            $languageTag = JFactory::getLanguage()->getTag();

            $langFilter = " AND m.language IN (" . $db->Quote($languageTag) . ", " . $db->Quote('*') . ")";
        }


        $cats = array();

        if ($this->params->get('source') == 'specific') {

            $value = $this->params->get('items');

            $current = array();

            if (is_string($value) && !empty($value))
                $current[] = $value;

            if (is_array($value))
                $current = $value;

            $current = array_map('intval', $current);


            if (count($current)) {

                if ($this->isAdditionalCatsEnabled()) {

                    $query .="

					SELECT m.* FROM #__k2_categories m
						INNER JOIN #__k2_items as i ON m.id = i.catid
						" . $this->getFalangFilteredContentByLanguage() . "
						WHERE i.id IN (" . implode(',', $current) . ")
							AND i.trash = 0 AND i.published = 1
							AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ")
							AND m.trash = 0
							" . $langFilter . "
					UNION

					SELECT m.* FROM #__k2_categories m
						INNER JOIN #__k2_additional_categories AS ca ON ca.`catid` = m.`id`
						INNER JOIN #__k2_items as i ON i.id = ca.itemID
						" . $this->getFalangFilteredContentByLanguage() . "
						WHERE ca.itemID IN(" . implode(',', $current) . ")
							AND i.trash = 0 AND i.published = 1
							AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ")
							AND m.trash = 0
							" . $langFilter . "

					ORDER BY parent, ordering";
                } else {



                    //die(str_replace("#_","jos",$query));


                    $query = "

				SELECT m.* FROM #__k2_categories m

				INNER JOIN #__k2_items as i ON m.id = i.catid
				" . $this->getFalangFilteredContentByLanguage() . "
				 WHERE i.id IN (" . implode(',', $current) . ") AND i.trash = 0 AND

				 i.published = 1 AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ")

				AND m.trash = 0  " . $langFilter . " ORDER BY parent, ordering

				";
                }
            }
        } elseif ($this->params->get('catfilter', 0) == 0) {

            $cats = '*';
        } else {

            $cats = (array) $this->params->get('category_id', array());
        }


        $indent = 0;


        if (!isset($query)) {

            if (!is_array($cats) && $cats == '*') {

                $query = 'SELECT m.* FROM #__k2_categories m WHERE  trash = 0 AND published = 1 ' . $langFilter . ' ORDER BY parent, ordering';
            } else {

                $query = 'SELECT m.* FROM #__k2_categories m WHERE id IN(' . implode(',', $cats) . ') AND trash = 0 AND published = 1 ' . $langFilter . ' ORDER BY parent, ordering';
            }
        }
//die(str_replace("#_","jos",$query));
        $db->setQuery($query);

        $mitems = $db->loadObjectList();

        $children = array();

        if (!is_array($cats) && $cats == '*') {

            $indent = 0;
        } else {
            $indent = isset($mitems[0]) ? $mitems[0]->parent : 0;
        }


        if ($mitems) {

            foreach ($mitems as $v) {



                $v->title = $v->name;

                $v->parent_id = $v->parent;


                $pt = $v->parent;

                $list = isset($children[$pt]) ? $children[$pt] : array();

                array_push($list, $v);

                $children[$pt] = $list;
            }
        }




        $list = JHTML::_('menu.treerecurse', $indent, '', array(), $children, 9999, 0, 0);


        $mitems = array();

        $categories['name'] = JText::_('K2_SELECT_CATS');
        $categories['options'] = array();

        foreach ($list as $item) {



            $item->treename = JString::str_ireplace('&#160;', '- ', $item->treename);

            $categories['options'][$item->id] = $item->treename;
        }

        return $categories;
    }

    protected function getTagList() {

        if (!isset($this->selected_filters['tags']))
            return'';

        $db = JFactory::getDBO();

        $user = JFactory::getUser();

        $cats = array();

        $query = null;

        $langFilter = "";
        if (JFactory::getApplication()->getLanguageFilter()) {

            $languageTag = JFactory::getLanguage()->getTag();

            $langFilter = " AND i.language IN (" . $db->Quote($languageTag) . ", " . $db->Quote('*') . ")";
        }

        if ($this->params->get('source') == 'specific') {

            $value = $this->params->get('items');

            $current = array();

            if (is_string($value) && !empty($value))
                $current[] = $value;

            if (is_array($value)) {

                $current = $value;

                $current = array_map('intval', $current);

                if (count($current)) {

                    $query = "SELECT t.id,t.name FROM #__k2_tags as t

				INNER JOIN #__k2_tags_xref as tx ON t.id = tx.tagID

				INNER JOIN #__k2_items as i ON tx.itemID = i.id
				" . $this->getFalangFilteredContentByLanguage() . "


				WHERE i.id IN (" . implode(',', $current) . ") AND i.trash = 0 AND



				i.published = 1 AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ") " . $langFilter . "

				GROUP BY t.id ORDER BY t.name ASC



				";
                }
            }
        } elseif ($this->params->get('catfilter', 0) == 0) {

            $cats = '*';
        } else {

            $cats = (array) $this->params->get('category_id', array());
        }

        if (!$query) {

            if (!is_array($cats) && $cats == '*') {

                $query = 'SELECT t.id,t.name FROM #__k2_tags as t
							INNER JOIN #__k2_tags_xref as tx ON t.id = tx.tagID
							INNER JOIN #__k2_items as i ON tx.itemID = i.id
							' . $this->getFalangFilteredContentByLanguage() . '

							WHERE i.published = 1 AND i.access IN(' . implode(',', $user->getAuthorisedViewLevels()) . ') ' . $langFilter . '


				ORDER BY name ASC';
            } else {

                $query = "SELECT t.id,t.name FROM #__k2_tags as t

				INNER JOIN #__k2_tags_xref as tx ON t.id = tx.tagID";

                //INNER JOIN #__k2_items as i ON tx.itemID = i.id ";




                $query .= " INNER JOIN #__k2_items as i ON tx.itemID = i.id ";
                $query .= $this->getFalangFilteredContentByLanguage();

                if ($this->isAdditionalCatsEnabled()) {
                    $query .= " LEFT JOIN #__k2_additional_categories AS ca ON ca.`itemID` = i.`id` ";
                }


                if ($this->isAdditionalCatsEnabled()) {

                    $query .= " WHERE (i.catid IN (" . implode(',', $cats) . ") OR ca.catid IN(" . implode(',', $cats) . ") ) AND i.trash = 0 AND ";
                } else {

                    $query .= " WHERE i.catid IN (" . implode(',', $cats) . ") AND i.trash = 0 AND ";
                }
                $query .= " i.published = 1 AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ") " . $langFilter . "

				GROUP BY t.id ORDER BY t.name ASC



				";
            }
        }



        $db->setQuery($query);

        $mitems = $db->loadObjectList();


        if (empty($mitems))
            return null;



        $tags['name'] = JText::_('K2_SELECT_TAGS');
        $tags['options'] = array();


        foreach ($mitems as $item) {

            $tags['options'][$item->id] = $item->name;
        }




        return $tags;
    }

    public function addScriptsAndStyles() {

        $app = JFactory::getApplication();
        $document = JFactory::getDocument();
        $range = (bool) count($this->selected_interval);

		if (version_compare(JVERSION, '3.0', 'ge')) {
			JHtml::_('jquery.framework');
		}

		$format = modFilterfork2Helper::getFormat();




        $document->addScript(JURI::root(true) . '/modules/mod_filterfork2/js/filterjq.js');


		$chained =  JArrayHelper::fromObject($this->params->get("chained",array()));

		if(!$chained){
			$chained = array();
		}

		$chained = array_filter($chained,function($v){
			return !empty($v);
		});



        if ($this->params->get('UICORE', 1) && $range) {
            if (version_compare(JVERSION, '3.0', 'ge')) {
                JHtml::_('jquery.ui');
            } else {
                $document->addScript(JURI::root(true) . '/modules/mod_filterfork2/js/ui.core.js');
            }
        }
        if ($this->params->get('UIWIDGET', 1) && $range) {
            $document->addScript(JURI::root(true) . '/modules/mod_filterfork2/js/ui.widget.js');
        }
        if ($this->params->get('UIMOUSE', 1) && $range) {
            $document->addScript(JURI::root(true) . '/modules/mod_filterfork2/js/ui.mouse.js');
        }
        if ($this->params->get('UISLIDERS', 1) && $range) {
            $document->addScript(JURI::root(true) . '/modules/mod_filterfork2/js/ui.slider.js');
            $document->addScript(JURI::root(true) . '/modules/mod_filterfork2/js/ui.touch.js');
        }

        $document->addScript(JURI::root(true) . '/modules/mod_filterfork2/js/typing.js');
        //allow override of the css file
        if (JFile::exists(JPATH_SITE . '/templates/' . $app->getTemplate() . '/html/mod_filterfork2/' . $this->params->get('getTemplate', 'Default') . '/style.css')) {
            $document->addStyleSheet(JURI::root(true) . '/templates/' . $app->getTemplate() . '/html/mod_filterfork2/' . $this->params->get('getTemplate', 'Default') . '/style.css');
        } else {
            $document->addStyleSheet(JURI::root(true) . '/modules/mod_filterfork2/css/style.css');
        }



        $document->addStyleSheet(JURI::root(true) . '/modules/mod_filterfork2/css/jquery-ui.css');
        $document->addStyleSheet(JURI::root(true) . '/modules/mod_filterfork2/css/chosen.css');
        $document->addScript(JURI::root(true) . '/modules/mod_filterfork2/js/block.js');
        $document->addScript(JURI::root(true) . '/modules/mod_filterfork2/js/chosen.js');
		$document->addScript(JURI::root(true) . '/modules/mod_filterfork2/js/filter.js');


		$jsparams = new stdClass();
		$jsparams->ShowCounter = $this->params->get('ShowCounter', 1);
		$jsparams->resultsOnSeparatePage = $this->params->get('resultsOnSeparatePage', 0);
		$jsparams->is_separatepage_with_ajax = $this->is_separatepage_with_ajax();
		$jsparams->is_current_module_results_page = $this->is_current_module_results_page();
		$jsparams->prefix = $format['prefix'];
		$jsparams->decimals = $format['decimals'];
		$jsparams->thousand_point = $format['thousand_point'];
		$jsparams->decimal_point = $format['decimal_point'];
		$jsparams->suffix = $format['suffix'];

		$itemid = $this->getMenuItemId();
		if($itemid){
			$itemid = "&Itemid=".$itemid;
		}else{
			$itemid = "";
		}

		$jsparams->ajax_url = JURI::BASE() ."index.php?option=com_k2&view=itemlist&task=filterfork2&format=json".$itemid."&mid=" . $this->getMID()."&k2f".$this->getMID()."limitstart=";


		$jsparams->chained_ajax_url = 	JURI::BASE() . "index.php?option=com_k2&view=itemlist&task=chained&format=json&mid=" . $this->getMID()."&update=";

		$jsparams->chosen_no_results =  JText::_('K2_NO_RESULTS_MATCHED');
		static $init = array();

		if(!isset($init[$this->getMID()])){
			$document->addScriptDeclaration("

				window.filterfork2 = window.filterfork2 || {};
				jQuery(function(){
					window.filterfork2[".$this->getMID()."] = new k2filter(".$this->getMID().",".json_encode($jsparams).");


				});


			");
			$init[$this->getMID()] = true;
		}




    }

    public function getLimitStart() {

        if ($this->params->get('resultsOnSeparatePage', 0) == 1)
            return "limitstart";

        return "k2f" . $this->getMID() . "limitstart";
    }

    public function getTotal() {
        return (int) self::$total;
    }

    public function setLimit($i) {
        $old = $this->params->get("itemsPerPage");
        $this->params->set("itemsPerPage", (int) $i);

        return $old;
    }

    public function getLimit() {
        return $this->params->get("itemsPerPage");
    }

    public function getData($id = null, $raw = false, $format = 'html') {

        if (!empty(self::$items))
            return self::$items;
        jimport('joomla.filesystem.file');
        $params = $this->getParams();
        $mainframe = JFactory::getApplication();

        $limit = $this->getLimit();

        $cid = $params->get('category_id', NULL);

        $ordering = $params->get('itemsOrdering', '');

        $componentParams = JComponentHelper::getParams('com_k2');

        $limitstart = JRequest::getInt($this->getLimitStart(), 0);

        $user = JFactory::getUser();

        $aid = $user->get('aid');

        $db = JFactory::getDBO();

        $jnow = JFactory::getDate();

        $now = $jnow->toSQL();

        $nullDate = $db->getNullDate();

        $sType = $params->get('selectType', 'and');

        $vType = $params->get('selectTypeValues', 'and');

        $filter = JRequest::getVar('f', array());

        $filter = isset($filter[$this->getNamespace()]) ? (array) $filter[$this->getNamespace()] : array();

        $cats = isset($filter['cats']) ? (array) $filter['cats'] : array();

        $cats = array_map('intval', $cats);

        $tags = isset($filter['tags']) ? (array) $filter['tags'] : array();
        $tags = array_map('intval', $tags);
        unset($filter['cats'], $filter['tags']);




        $langFilter = "";
        if (JFactory::getApplication()->getLanguageFilter()) {

            $languageTag = JFactory::getLanguage()->getTag();

            $langFilter = "language IN (" . $db->Quote($languageTag) . ", " . $db->Quote('*') . ")";
        }



        $ranges = array();


        if (isset($filter['date']) && !empty($filter['date'])) {

            foreach ((array) $filter['date'] as $k => $v) {
                $start = null;
                $end = null;

                if (!isset($v['start']) && !isset($v['end']))
                    continue;

                if (isset($v['start'])) {
                    $start = strtotime($v['start']);
                }
                if (isset($v['end'])) {
                    $end = strtotime($v['end']);
                }



                if (!$start && !$end)
                   continue;

                $ranges[$k] = array(0 => $start, 1 => $end);
            }




            unset($filter['date']);
        }



        if (isset($filter['range']) && !empty($filter['range'])) {

            foreach ((array) $filter['range'] as $k => $v) {

                if (!is_numeric($k))
                    continue;
                $tmp = explode('-', $v);
                if (count($tmp) != 2)
                    continue;
                if (!is_numeric($tmp[0]) || !is_numeric($tmp[1]))
                    continue;

                $ranges[$k][] = $tmp[0];
                $ranges[$k][] = $tmp[1];
            }
            unset($filter['range']);
        }


        $ts_sql = '';

        if (!empty($filter['text'])) {

            $ts_sql = $this->prepareSearch(trim($filter['text']));
        }
        unset($filter['text']);

        if (count($tags) == 1 && current($tags) == '')
            $tags = null;

        if (count($cats) == 1 && current($cats) == '')
            $cats = null;

        $hashes = array();

        foreach ((array) $filter as $k => $v) {

            if (empty($v))
                continue;

            if (!is_array($v)) {
                $v = array($v);
                $filter[$k] = $v;
            }

            foreach ((array) $v as $k1 => $v1) {
                if (empty($v1))
                    continue;

                //get the hash based on the position in the filter list
                $filter[$k][$k1] = $this->val_hash_xref[$k][$v1];
                if (!empty($this->val_hash_xref[$k][$v1])) {
                    $hashes[] = $db->escape($this->val_hash_xref[$k][$v1]);
                }
            }
        }


        if ($params->get('source') == 'specific') {


            ksort($ranges);



            $value = $params->get('items');

            $current = array();

            if (is_string($value) && !empty($value))
                $current[] = $value;

            if (is_array($value))
                $current = $value;

            $items = array();

            $query .= "SELECT DISTINCT SQL_CALC_FOUND_ROWS i.*, c.name AS categoryname,c.id AS categoryid, c.alias AS categoryalias, c.params AS categoryparams ";

            $query .= " FROM #__k2_items as i

				LEFT JOIN #__k2_categories c ON c.id = i.catid ";

            if ($this->isAdditionalCatsEnabled()) {

                $query .= " LEFT JOIN #__k2_additional_categories AS ca ON ca.`itemID` = i.`id` ";
            }

            $query .= " " . $this->getFalangFilteredContentByLanguage() . " ";


            if (!empty($hashes)) {

                if ($sType == 'or') {

                    $query .=" LEFT JOIN #__k2_searcher AS cf ON i.id = cf.itemid " . (!empty($langFilter) ? " AND cf." . $langFilter : "") . " ";
                } else {

                    $query .=" INNER JOIN #__k2_searcher AS cf ON i.id = cf.itemid " . (!empty($langFilter) ? " AND cf." . $langFilter : "") . " ";
                }
            }

            if (!empty($ranges)) {

                foreach ((array) $ranges as $k => $v) {

                    if ($sType == 'or') {

                        $query .=" LEFT JOIN #__k2_searcher AS cf" . $k . " ON i.id = cf" . $k . ".itemid && cf" . $k . ".fid = " . $k . " " . (!empty($langFilter) ? " AND cf" . $k . "." . $langFilter : "") . " ";
                    } else {

                        $query .=" INNER JOIN #__k2_searcher AS cf" . $k . " ON i.id = cf" . $k . ".itemid && cf" . $k . ".fid = " . $k . " " . (!empty($langFilter) ? " AND cf" . $k . "." . $langFilter : "") . " ";
                    }
                }
            }

            if (!empty($tags)) {

                if ($sType == 'or') {

                    $query .=" LEFT JOIN #__k2_tags_xref AS tx ON i.id = tx.itemID ";
                } else {

                    $query .=" INNER JOIN #__k2_tags_xref AS tx ON i.id = tx.itemID ";
                }
            }

            $query .=" WHERE i.published = 1 AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ") ";

            if($id !== null) {
                $query .= " AND i.id = " . $id;
            } else {
                $query .= " AND i.extra_fields LIKE '%{\"id\":\"1\",\"value\":\"1\"}%'";
            }

            $query .= " AND i.trash = 0 AND c.published = 1 ";

            $query .= " AND c.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ") ";

            $query .= " AND c.trash = 0

				AND ( i.publish_up = " . $db->Quote($nullDate) . " OR i.publish_up <= " . $db->Quote($now) . " )

				AND ( i.publish_down = " . $db->Quote($nullDate) . " OR i.publish_down >= " . $db->Quote($now) . " )

				AND i.id IN(" . implode(',', $current) . ")";

            if ($mainframe->getLanguageFilter()) {

                $languageTag = JFactory::getLanguage()->getTag();

                $query .= " AND c.language IN (" . $db->Quote($languageTag) . ", " . $db->Quote('*') . ") AND i.language IN (" . $db->Quote($languageTag) . ", " . $db->Quote('*') . ")";
            }

            if (!empty($ts_sql)) {

                $query .= $ts_sql;
            }

            $sub_query = array();

            if (!empty($ranges)) {

                foreach ((array) $ranges as $k => $v) {
                    if (!empty($v[0]) && !empty($v[1])) {
                        if ($v[0] == $v[1]) {
                            $sub_query['range'][] = " ( cf" . $k . ".`numeric` = " . $v[0] . " ) ";
                        } else {
                            $sub_query['range'][] = " ( cf" . $k . ".`numeric` BETWEEN " . $v[0] . " AND " . $v[1] . " ) ";
                        }
                    } else if (!empty($v[0]) && empty($v[1])) {
                        $sub_query['range'][] = " ( cf" . $k . ".`numeric` >= " . $v[0] . " ) ";
                    } else if (empty($v[0]) && !empty($v[1])) {
                        $sub_query['range'][] = " ( cf" . $k . ".`numeric` <= " . $v[1] . " ) ";
                    }
                }


                if ($sType == 'and') {

                    $sub_query['range'] = implode(" AND ", $sub_query['range']);
                } else {
                    $sub_query['range'] = implode(" OR ", $sub_query['range']);
                }
            }



            if (!empty($cats)) {
                if ($this->isAdditionalCatsEnabled()) {
                    $sub_query['cats'] = " (i.catid IN(" . implode(',', $cats) . ") OR ca.catid IN(" . implode(',', $cats) . ") )";
                } else {
                    $sub_query['cats'] = " i.catid IN(" . implode(',', $cats) . ")";
                }
            }

            if (!empty($tags)) {

                $sub_query['tags'] = " tx.tagID IN(" . implode(',', $tags) . ") ";
            }

            $fields = array();

            $orHashes = array();

            $idsignature = array();

            foreach ((array) $filter as $k => $v) {

                if (!isset($v[0]) || empty($v[0]))
                    continue;

                $fields[$k] = array();

                foreach ((array) $v as $v1) {

                    $idsignature[] = $k;

                    $fields[$k][] = $db->escape($v1);
                }

                sort($fields[$k]);

                if (!count($fields[$k]))
                    unset($fields[$k]);

                else {

                    $orHashes[] = md5(implode(',', $fields[$k]));
                }
            }

            $fields = array_unique(array_map('intval', array_keys($fields)));

            $idsignature = array_map('intval', $idsignature);

            sort($idsignature);

            sort($fields);

            if (!empty($hashes)) {

                $sub_query['fields'] = " cf.hash IN('" . implode("','", $hashes) . "')";
            }

            if (!empty($cats) || !empty($tags) || !empty($hashes) || !empty($ranges)) {

                if ($vType == 'and') {

                    //or - and

                    if ($sType == 'or') {

                        if (!empty($orHashes)) {

                            $sub_query['fields'] = "(" . $sub_query['fields'] . " AND EXISTS(SELECT MD5(group_concat( DISTINCT hash ORDER BY hash ASC SEPARATOR ',' )) AS hset FROM #__k2_searcher WHERE itemid = i.id AND



					hash IN('" . implode("','", $hashes) . "') " . (!empty($langFilter) ? " AND " . $langFilter : "") . " GROUP BY fid HAVING hset IN ('" . implode("','", $orHashes) . "'))) ";

                            // die($sub_query['fields']);
                        }

                        if (!empty($tags)) {

                            $sub_query['tags'] = "(" . $sub_query['tags'] . " AND EXISTS(SELECT COUNT(*) FROM #__k2_tags_xref WHERE itemID = i.id AND tagID IN(" . implode(',', $tags) . ") HAVING COUNT(*) = " . count($tags) . "))";
                        }
                    }

                    //and - and
                    else {

                        if (!empty($orHashes)) {

                            $sub_query['fields'] = "(" . $sub_query['fields'] . " AND EXISTS(SELECT  MD5(group_concat(fid ORDER BY fid ASC SEPARATOR ',' )) as fhash FROM #__k2_searcher WHERE itemid = i.id AND

					fid IN(" . implode(',', $fields) . ") AND

					hash IN('" . implode("','", $hashes) . "') " . (!empty($langFilter) ? " AND " . $langFilter : "") . " GROUP BY itemid HAVING fhash = '" . md5(implode(',', $idsignature)) . "' )) ";

                            //die($sub_query['fields']);
                        }

                        if (!empty($tags)) {

                            $sub_query['tags'] = "(" . $sub_query['tags'] . " AND EXISTS(SELECT COUNT(*) FROM #__k2_tags_xref WHERE itemID = i.id AND tagID IN(" . implode(',', $tags) . ") HAVING COUNT(*) = " . count($tags) . "))";
                        }
                    }
                } elseif ($sType == 'and') { // and - or
                    if (!empty($hashes)) {
                        $sub_query['fields'] = "(" . $sub_query['fields'] . " AND EXISTS(SELECT COUNT(DISTINCT fid) FROM  #__k2_searcher WHERE

					itemid = i.id AND

					hash IN('" . implode("','", $hashes) . "') " . (!empty($langFilter) ? " AND " . $langFilter : "") . "

					GROUP BY itemid HAVING COUNT(DISTINCT fid) = " . count($fields) . "))";
                    }
                    //die($sub_query['fields']);
                }

                //or - or

                $query .= " AND (" . implode(strtoupper($sType), $sub_query) . ") ";



                // die(str_replace("#_","jos",$query));
            }
            $query .= " ORDER BY FIELD(i.id,'" . implode("','", $current) . "') ";
        } else {


            $query .= "SELECT SQL_CALC_FOUND_ROWS i.*, CASE WHEN i.modified = 0 THEN i.created ELSE i.modified END as lastChanged, c.name AS categoryname,c.id AS categoryid, c.alias AS categoryalias, c.params AS categoryparams";

            ksort($ranges);



            if ($ordering == 'best')
                $query .= ", (r.rating_sum/r.rating_count) AS rating";

            if ($ordering == 'comments')
                $query .= ", COUNT(comments.id) AS numOfComments";

            $query .= " FROM #__k2_items as i LEFT JOIN #__k2_categories c ON c.id = i.catid";

            if ($this->isAdditionalCatsEnabled()) {
                $query .= "  LEFT JOIN #__k2_additional_categories AS ca ON ca.`itemID` = i.`id`";
            }

            $query .= " " . $this->getFalangFilteredContentByLanguage() . " ";

            if ($ordering == 'best')
                $query .= " LEFT JOIN #__k2_rating r ON r.itemID = i.id";

            if ($ordering == 'comments')
                $query .= " LEFT JOIN #__k2_comments comments ON comments.itemID = i.id";

            if (!empty($hashes)) {

                if ($sType == 'or') {

                    $query .=" LEFT JOIN #__k2_searcher AS cf ON i.id = cf.itemid AND cf.fid IN(" . implode(',', array_map('intval', array_keys($filter))) . ") " . (!empty($langFilter) ? " AND cf." . $langFilter : "") . " ";
                } else {

                    $query .=" INNER JOIN #__k2_searcher AS cf ON i.id = cf.itemid AND cf.fid  IN(" . implode(',', array_map('intval', array_keys($filter))) . ") " . (!empty($langFilter) ? " AND cf." . $langFilter : "") . " ";
                }
            }

            if (!empty($ranges)) {

                foreach ((array) $ranges as $k => $v) {

                    if ($sType == 'or') {

                        $query .=" LEFT JOIN #__k2_searcher AS cf" . $k . " ON i.id = cf" . $k . ".itemid && cf" . $k . ".fid = " . $k . " " . (!empty($langFilter) ? " AND cf" . $k . "." . $langFilter : "") . " ";
                    } else {

                        $query .=" INNER JOIN #__k2_searcher AS cf" . $k . " ON i.id = cf" . $k . ".itemid && cf" . $k . ".fid = " . $k . " " . (!empty($langFilter) ? " AND cf" . $k . "." . $langFilter : "") . " ";
                    }
                }
            }




            if (!empty($tags)) {

                if ($sType == 'or') {

                    $query .=" LEFT JOIN #__k2_tags_xref AS tx ON i.id = tx.itemID ";
                } else {

                    $query .=" INNER JOIN #__k2_tags_xref AS tx ON i.id = tx.itemID ";
                }
            }

            $query .= " WHERE i.published = 1 AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ") AND i.trash = 0 AND c.published = 1 AND c.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ")  AND c.trash = 0";

            if($id !== null) {
                $query .= " AND i.id = " . $id;
            } else {
                $query .= " AND i.extra_fields LIKE '%{\"id\":\"1\",\"value\":\"1\"}%'";
            }

            $query .= " AND ( i.publish_up = " . $db->Quote($nullDate) . " OR i.publish_up <= " . $db->Quote($now) . " )";

            $query .= " AND ( i.publish_down = " . $db->Quote($nullDate) . " OR i.publish_down >= " . $db->Quote($now) . " )";

            $sub_query = array();


            if (!empty($ranges)) {

                foreach ((array) $ranges as $k => $v) {
                    if (!empty($v[0]) && !empty($v[1])) {
                        if ($v[0] == $v[1]) {
                            $sub_query['range'][] = " ( cf" . $k . ".`numeric` = " . $v[0] . " ) ";
                        } else {
                            $sub_query['range'][] = " ( cf" . $k . ".`numeric` BETWEEN " . $v[0] . " AND " . $v[1] . " ) ";
                        }
                    } else if (!empty($v[0]) && empty($v[1])) {
                        $sub_query['range'][] = " ( cf" . $k . ".`numeric` >= " . $v[0] . " ) ";
                    } else if (empty($v[0]) && !empty($v[1])) {
                        $sub_query['range'][] = " ( cf" . $k . ".`numeric` <= " . $v[1] . " ) ";
                    }
                }


                if ($sType == 'and') {

                    $sub_query['range'] = implode(" AND ", $sub_query['range']);
                } else {
                    $sub_query['range'] = implode(" OR ", $sub_query['range']);
                }
            }


            if ($params->get('catfilter') && empty($cats)) {

                if (!is_null($cid)) {

                    if (is_array($cid)) {

                        if ($params->get('getChildren')) {

                            if (!class_exists('K2ModelItemlist')) {
                                require_once (JPATH_SITE . DS . 'components' . DS . 'com_k2' . DS . 'models' . DS . 'itemlist.php');
                            }
                            $categories = K2ModelItemlist::getCategoryTree($cid);

                            $sql = @implode(',', $categories);
                            if ($this->isAdditionalCatsEnabled()) {
                                $query .= " AND (i.catid IN ({$sql}) OR ca.catid IN({$sql}))";
                            } else {
                                $query .= " AND i.catid IN ({$sql})";
                            }
                        } else {

                            JArrayHelper::toInteger($cid);


                            if ($this->isAdditionalCatsEnabled()) {
                                $query .= " AND (i.catid IN(" . implode(',', $cid) . ") OR ca.catid IN(" . implode(',', $cid) . ") )";
                            } else {
                                $query .= " AND i.catid IN(" . implode(',', $cid) . ")";
                            }
                        }
                    } else {

                        if ($params->get('getChildren')) {
                            if (!class_exists('K2ModelItemlist')) {
                                require_once (JPATH_SITE . DS . 'components' . DS . 'com_k2' . DS . 'models' . DS . 'itemlist.php');
                            }
                            $categories = K2ModelItemlist::getCategoryTree($cid);

                            $sql = @implode(',', $categories);

                            if ($this->isAdditionalCatsEnabled()) {
                                $query .= " AND (i.catid IN ({$sql}) OR ca.catid IN({$sql}))";
                            } else {
                                $query .= " AND i.catid IN ({$sql})";
                            }
                        } else {
                            if ($this->isAdditionalCatsEnabled()) {

                                $query .= " AND (i.catid = " . (int) $cid . " OR ca.catid = " . (int) $cid . ")";
                            } else {
                                $query .= " AND i.catid=" . (int) $cid;
                            }
                        }
                    }
                }
            } else if (!empty($cats)) {

                if ($params->get('getChildren')) {
                    if (!class_exists('K2ModelItemlist')) {
                        require_once (JPATH_SITE . DS . 'components' . DS . 'com_k2' . DS . 'models' . DS . 'itemlist.php');
                    }
                    $categories = array();

                    foreach ((array) $cats as $v) {
                        $categories = (array) array_merge((array) $categories, (array) K2ModelItemlist::getCategoryTree($v));
                    }
                    $cats = array_unique($categories);
                }

                if ($this->isAdditionalCatsEnabled()) {

                    $sub_query['cats'] = " (i.catid IN(" . implode(',', $cats) . ") OR ca.catid IN(" . implode(',', $cats) . "))";
                } else {
                    $sub_query['cats'] = " i.catid IN(" . implode(',', $cats) . ")";
                }
            }

            if (!empty($tags)) {

                $sub_query['tags'] = " tx.tagID IN(" . implode(',', $tags) . ") ";
            }

            if ($params->get('FeaturedItems') == '0')
                $query .= " AND i.featured != 1";

            if ($params->get('FeaturedItems') == '2')
                $query .= " AND i.featured = 1";

            if ($params->get('videosOnly'))
                $query .= " AND (i.video IS NOT NULL AND i.video!='')";

            if ($ordering == 'comments')
                $query .= " AND comments.published = 1";

            if ($mainframe->getLanguageFilter()) {

                $languageTag = JFactory::getLanguage()->getTag();

                $query .= " AND c.language IN (" . $db->Quote($languageTag) . ", " . $db->Quote('*') . ") AND i.language IN (" . $db->Quote($languageTag) . ", " . $db->Quote('*') . ")";
            }

            if (!empty($ts_sql)) {

                $query .= $ts_sql;
            }

            $fields = array();

            $orHashes = array();

            $idsignature = array();

            foreach ((array) $filter as $k => $v) {

                if (!isset($v[0]) || empty($v[0]))
                    continue;

                $fields[$k] = array();

                foreach ((array) $v as $v1) {

                    $idsignature[] = $k;

                    $fields[$k][] = $db->escape($v1);
                }

                sort($fields[$k]);

                if (!count($fields[$k]))
                    unset($fields[$k]);

                else {

                    $orHashes[] = md5(implode(',', $fields[$k]));
                }
            }

            $fields = array_unique(array_map('intval', array_keys($fields)));

            $idsignature = array_map('intval', $idsignature);

            sort($idsignature);

            sort($fields);

            if (!empty($hashes)) {

                $sub_query['fields'] = " cf.hash IN('" . implode("','", $hashes) . "')";
            }



            if (!empty($cats) || !empty($tags) || !empty($hashes) || !empty($ranges)) {



                if ($vType == 'and') {

                    //or - and

                    if ($sType == 'or') {

                        if (!empty($orHashes)) {

                            $sub_query['fields'] = "(" . $sub_query['fields'] . " AND EXISTS(SELECT MD5(group_concat( DISTINCT hash ORDER BY hash ASC SEPARATOR ',' )) AS hset FROM #__k2_searcher WHERE itemid = i.id AND



					hash IN('" . implode("','", $hashes) . "') " . (!empty($langFilter) ? " AND " . $langFilter : "") . " GROUP BY fid HAVING hset IN ('" . implode("' , '", $orHashes) . "'))) ";
                        }

                        if (!empty($tags)) {

                            $sub_query['tags'] = "(" . $sub_query['tags'] . " AND EXISTS(SELECT COUNT(*) FROM #__k2_tags_xref WHERE itemID = i.id AND tagID IN(" . implode(',', $tags) . ") HAVING COUNT(*) = " . count($tags) . "))";
                        }
                    }

                    //and - and
                    else {

                        if (!empty($orHashes)) {

                            $sub_query['fields'] = "(" . $sub_query['fields'] . " AND EXISTS(SELECT  MD5(group_concat(fid ORDER BY fid ASC SEPARATOR ',' )) as fhash FROM #__k2_searcher WHERE itemid = i.id AND

					fid IN(" . implode(',', $fields) . ") AND

					hash IN('" . implode("','", $hashes) . "') " . (!empty($langFilter) ? " AND " . $langFilter : "") . " GROUP BY itemid HAVING fhash = '" . md5(implode(',', $idsignature)) . "' )) ";

                            //die($sub_query['fields']);
                        }

                        if (!empty($tags)) {

                            $sub_query['tags'] = "(" . $sub_query['tags'] . " AND EXISTS(SELECT COUNT(*) FROM #__k2_tags_xref WHERE itemID = i.id AND tagID IN(" . implode(',', $tags) . ") HAVING COUNT(*) = " . count($tags) . "))";
                        }
                    }
                } elseif ($sType == 'and') { // and - or
                    if (!empty($hashes)) {
                        $sub_query['fields'] = "(" . $sub_query['fields'] . " AND EXISTS(SELECT COUNT(DISTINCT fid) FROM  #__k2_searcher WHERE

					itemid = i.id AND

					hash IN('" . implode("','", $hashes) . "') " . (!empty($langFilter) ? " AND " . $langFilter : "") . "

					GROUP BY itemid HAVING COUNT(DISTINCT fid) = " . count($fields) . "))";
                    }     //die($sub_query['fields']);
                }

                //or - or

                $query .= " AND (" . implode(strtoupper($sType), $sub_query) . ") ";
            }

            switch ($ordering) {




                case 'date' :

                    $orderby = 'i.created ASC';

                    break;

                case 'rdate' :

                    $orderby = 'i.created DESC';

                    break;

                case 'alpha' :

                    $orderby = 'i.title';

                    break;

                case 'ralpha' :

                    $orderby = 'i.title DESC';

                    break;

                case 'order' :

                    if ($params->get('FeaturedItems') == '2')
                        $orderby = 'i.featured_ordering';
                    else
                        $orderby = 'i.ordering';

                    break;
                case 'featured_first':

                    $orderby = 'i.featured DESC, i.featured_ordering DESC';

                    break;

                case 'rorder' :

                    if ($params->get('FeaturedItems') == '2')
                        $orderby = 'i.featured_ordering DESC';
                    else
                        $orderby = 'i.ordering DESC';

                    break;

                case 'hits' :

                    if ($params->get('popularityRange')) {

                        $datenow = JFactory::getDate();

                        $date = $datenow->toSQL();

                        $query .= " AND i.created > DATE_SUB('{$date}',INTERVAL " . $params->get('popularityRange') . " DAY) ";
                    }

                    $orderby = 'i.hits DESC';

                    break;

                case 'rand' :

                    $orderby = 'RAND()';

                    break;

                case 'best' :

                    $orderby = 'rating DESC';

                    break;

                case 'comments' :

                    if ($params->get('popularityRange')) {

                        $datenow = JFactory::getDate();

                        $date = $datenow->toSQL();

                        $query .= " AND i.created > DATE_SUB('{$date}',INTERVAL " . $params->get('popularityRange') . " DAY) ";
                    }

                    $orderby = 'numOfComments DESC';

                    break;

                case 'modified' :

                    $orderby = 'lastChanged DESC';

                    break;

                case 'publishUp' :

                    $orderby = 'i.publish_up DESC';

                    break;

                default :

                    $orderby = 'i.id DESC';

                    break;
            }






            $query .= " GROUP BY i.id ORDER BY " . $orderby;
        }


        //If this is not done here it will break SQL_CALC_FOUND_ROWS later.
        //We are executing FOUND_ROWS in falang plugin, right before translation queries
        if (class_exists("JFalangDatabase") && class_exists("FalangManager") && $db instanceof JFalangDatabase) {

            $jfManager = FalangManager::getInstance();

            $query .= " /*FALANG_CONTEXT*/ ";

        }





        $dispatcher = JEventDispatcher::getInstance();
        JPluginHelper::importPlugin('k2');
        $dispatcher->trigger('onK2BeforeSetQuery', array(&$query));



        $db->setQuery($query, $limitstart, $limit);

        $items = (array) $db->loadObjectList();


        if (!class_exists("JFalangDatabase") || !class_exists("FalangManager") || !($db instanceof JFalangDatabase) || (!$this->getTotal() && count($items))) {
            $db->setQuery("SELECT FOUND_ROWS()");
            $this->_total = (int) $db->loadResult();
            self::$total = $this->_total;
        }
        if ($raw) {
            return self::$items = $items;
        }

        if (!class_exists('K2ModelItem')) {
            require_once (JPATH_SITE . DS . 'components' . DS . 'com_k2' . DS . 'models' . DS . 'item.php');
        }
        $model = new K2ModelItem;

        if (count($items)) {
            JTable::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_k2/tables');
            foreach ($items as $k => $item) {

                $item->votingPercentage = $model->getVotesPercentage($item->id);
                $item->numOfvotes = $model->getVotesNum($item->id);
                $item->event = new stdClass();
                $item->params = new JRegistry($item->params);
                //Clean title

                $item->title = JFilterOutput::ampReplace($item->title);


                if ($item->catid) {

                    $item->category = null;

                    $item->category = JTable::getInstance('K2Category', 'Table');
                    $item->category->load($item->catid);
                    $item->category->link = urldecode(JRoute::_(K2HelperRoute::getCategoryRoute($item->category->id . ':' . urlencode($item->category->alias))));
                }



                //Images

                if ($params->get('itemImage')) {

                    $date = JFactory::getDate($item->modified);

                    $timestamp = '?t=' . $date->toUnix();

                    if (JFile::exists(JPATH_SITE . DS . 'media' . DS . 'k2' . DS . 'items' . DS . 'cache' . DS . md5("Image" . $item->id) . '_XS.jpg')) {

                        $item->imageXSmall = JURI::base(true) . '/media/k2/items/cache/' . md5("Image" . $item->id) . '_XS.jpg';

                        if ($componentParams->get('imageTimestamp')) {

                            $item->imageXSmall .= $timestamp;
                        }
                    }

                    if (JFile::exists(JPATH_SITE . DS . 'media' . DS . 'k2' . DS . 'items' . DS . 'cache' . DS . md5("Image" . $item->id) . '_S.jpg')) {

                        $item->imageSmall = JURI::base(true) . '/media/k2/items/cache/' . md5("Image" . $item->id) . '_S.jpg';

                        if ($componentParams->get('imageTimestamp')) {

                            $item->imageSmall .= $timestamp;
                        }
                    }

                    if (JFile::exists(JPATH_SITE . DS . 'media' . DS . 'k2' . DS . 'items' . DS . 'cache' . DS . md5("Image" . $item->id) . '_M.jpg')) {

                        $item->imageMedium = JURI::base(true) . '/media/k2/items/cache/' . md5("Image" . $item->id) . '_M.jpg';

                        if ($componentParams->get('imageTimestamp')) {

                            $item->imageMedium .= $timestamp;
                        }
                    }

                    if (JFile::exists(JPATH_SITE . DS . 'media' . DS . 'k2' . DS . 'items' . DS . 'cache' . DS . md5("Image" . $item->id) . '_L.jpg')) {

                        $item->imageLarge = JURI::base(true) . '/media/k2/items/cache/' . md5("Image" . $item->id) . '_L.jpg';

                        if ($componentParams->get('imageTimestamp')) {

                            $item->imageLarge .= $timestamp;
                        }
                    }

                    if (JFile::exists(JPATH_SITE . DS . 'media' . DS . 'k2' . DS . 'items' . DS . 'cache' . DS . md5("Image" . $item->id) . '_XL.jpg')) {

                        $item->imageXLarge = JURI::base(true) . '/media/k2/items/cache/' . md5("Image" . $item->id) . '_XL.jpg';

                        if ($componentParams->get('imageTimestamp')) {

                            $item->imageXLarge .= $timestamp;
                        }
                    }

                    if (JFile::exists(JPATH_SITE . DS . 'media' . DS . 'k2' . DS . 'items' . DS . 'cache' . DS . md5("Image" . $item->id) . '_Generic.jpg')) {

                        $item->imageGeneric = JURI::base(true) . '/media/k2/items/cache/' . md5("Image" . $item->id) . '_Generic.jpg';

                        if ($componentParams->get('imageTimestamp')) {

                            $item->imageGeneric .= $timestamp;
                        }
                    }

                    $image = 'image' . $params->get('itemImgSize', 'Small');

                    if (isset($item->$image))
                        $item->image = $item->$image;
                }

                //Read more link

                $item->link = urldecode(JRoute::_(K2HelperRoute::getItemRoute($item->id . ':' . urlencode($item->alias), $item->catid . ':' . urlencode($item->categoryalias))));

                //Tags

                $tags = $model->getItemTags($item->id);

                for ($i = 0; $i < sizeof($tags); $i++) {

                    $tags[$i]->link = JRoute::_(K2HelperRoute::getTagRoute($tags[$i]->name));
                }

                $item->tags = $tags;

                //Category link

                if ($params->get('itemCategory'))
                    $item->categoryLink = urldecode(JRoute::_(K2HelperRoute::getCategoryRoute($item->catid . ':' . urlencode($item->categoryalias))));

                //Extra fields

                $item->extra_fields = self::getItemExtraFields($item->extra_fields, $item);

                //Comments counter

                if ($params->get('itemCommentsCounter'))
                    $item->numOfComments = $model->countItemComments($item->id);

                //Attachments

                if ($params->get('itemAttachments'))
                    $item->attachments = $model->getItemAttachments($item->id);

                //Import plugins

                if ($format != 'feed') {

                    $dispatcher = JDispatcher::getInstance();

                    JPluginHelper::importPlugin('content');
                }

                //Video

                if ($params->get('itemVideo') && $format != 'feed') {

                    $params->set('vfolder', 'media/k2/videos');

                    $params->set('afolder', 'media/k2/audio');

                    $item->text = $item->video;

                    $dispatcher->trigger('onPrepareContent', array(&$item, &$params, $limitstart));

                    $item->video = $item->text;
                }

                // Introtext

                $item->text = '';

                if ($params->get('itemIntroText')) {

                    // Word limit

                    if ($params->get('itemIntroTextWordLimit')) {

                        $item->text .= K2HelperUtilities::wordLimit($item->introtext, $params->get('itemIntroTextWordLimit'));
                    } else {

                        $item->text .= $item->introtext;
                    }
                }

                if ($format != 'feed') {

                    $params->set('parsedInModule', 1);

                    // for plugins to know when they are parsed inside this module

                    if ($params->get('JPlugins', 1)) {

                        //Plugins

                        $item->event->BeforeDisplay = '';

                        $item->event->AfterDisplay = '';

                        $dispatcher->trigger('onContentPrepare', array('mod_filterfork2', &$item, &$params, $limitstart));

                        $results = $dispatcher->trigger('onContentAfterTitle', array('mod_filterfork2', &$item, &$params, $limitstart));

                        $item->event->AfterDisplayTitle = trim(implode("\n", $results));

                        $results = $dispatcher->trigger('onContentBeforeDisplay', array('mod_filterfork2', &$item, &$params, $limitstart));

                        $item->event->BeforeDisplayContent = trim(implode("\n", $results));

                        $results = $dispatcher->trigger('onContentAfterDisplay', array('mod_filterfork2', &$item, &$params, $limitstart));

                        $item->event->AfterDisplayContent = trim(implode("\n", $results));

                        $item->introtext = $item->text;
                    }

                    //Init K2 plugin events

                    $item->event->K2BeforeDisplay = '';

                    $item->event->K2AfterDisplay = '';

                    $item->event->K2AfterDisplayTitle = '';

                    $item->event->K2BeforeDisplayContent = '';

                    $item->event->K2AfterDisplayContent = '';

                    $item->event->K2CommentsCounter = '';

                    if ($params->get('K2Plugins', 1)) {

                        //K2 plugins

                        JPluginHelper::importPlugin('k2');

                        $results = $dispatcher->trigger('onK2BeforeDisplay', array(&$item, &$params, $limitstart));

                        $item->event->K2BeforeDisplay = trim(implode("\n", $results));

                        $results = $dispatcher->trigger('onK2AfterDisplay', array(&$item, &$params, $limitstart));

                        $item->event->K2AfterDisplay = trim(implode("\n", $results));

                        $results = $dispatcher->trigger('onK2AfterDisplayTitle', array(&$item, &$params, $limitstart));

                        $item->event->K2AfterDisplayTitle = trim(implode("\n", $results));

                        $results = $dispatcher->trigger('onK2BeforeDisplayContent', array(&$item, &$params, $limitstart));

                        $item->event->K2BeforeDisplayContent = trim(implode("\n", $results));

                        $results = $dispatcher->trigger('onK2AfterDisplayContent', array(&$item, &$params, $limitstart));

                        $item->event->K2AfterDisplayContent = trim(implode("\n", $results));

                        $dispatcher->trigger('onK2PrepareContent', array(&$item, &$params, $limitstart));

                        $item->introtext = $item->text;

                        if ($params->get('itemCommentsCounter')) {

                            $results = $dispatcher->trigger('onK2CommentsCounter', array(&$item, &$params, $limitstart));

                            $item->event->K2CommentsCounter = trim(implode("\n", $results));
                        }
                    }
                }

                //Clean the plugin tags

                $item->introtext = preg_replace("#{(.*?)}(.*?){/(.*?)}#s", '', $item->introtext);

                //Author

                if ($params->get('itemAuthor')) {


                    if ($params->get("separate_page_template") == "module") {

                        if (!empty($item->created_by_alias)) {

                            $item->author = $item->created_by_alias;

                            $item->authorGender = NULL;

                            $item->authorDescription = NULL;

                            if ($params->get('itemAuthorAvatar'))
                                $item->authorAvatar = K2HelperUtilities::getAvatar('alias');

                            $item->authorLink = Juri::root(true);
                        }

                        else {

                            $author = JFactory::getUser($item->created_by);

                            $item->author = $author->name;

                            $query = "SELECT `description`, `gender` FROM #__k2_users WHERE userID=" . (int) $author->id;

                            $db->setQuery($query, 0, 1);

                            $result = $db->loadObject();

                            if ($result) {

                                $item->authorGender = $result->gender;

                                $item->authorDescription = $result->description;
                            } else {

                                $item->authorGender = NULL;

                                $item->authorDescription = NULL;
                            }

                            if ($params->get('itemAuthorAvatar')) {

                                $item->authorAvatar = K2HelperUtilities::getAvatar($author->id, $author->email, $componentParams->get('userImageWidth'));
                            }

                            //Author Link

                            $item->authorLink = JRoute::_(K2HelperRoute::getUserRoute($item->created_by));
                        }
                    } else {
                        if (!empty($item->created_by_alias)) {
                            $item->author = new stdClass;
                            $item->author->name = $item->created_by_alias;
                            $item->author->avatar = K2HelperUtilities::getAvatar('alias');
                            $item->author->link = JURI::root();
                        } else {
                            $author = JFactory::getUser($item->created_by);
                            $item->author = $author;
                            $item->author->link = JRoute::_(K2HelperRoute::getUserRoute($item->created_by));
                            $item->author->profile = $model->getUserProfile($item->created_by);
                            $item->author->avatar = K2HelperUtilities::getAvatar($author->id, $author->email, $params->get('userImageWidth'));
                        }

                        if (!isset($item->author->profile) || is_null($item->author->profile)) {

                            $item->author->profile = new JObject;
                            $item->author->profile->gender = NULL;
                        }
                    }
                }

                // Extra fields plugins

                if (is_array($item->extra_fields)) {

                    foreach ($item->extra_fields as $key => $extraField) {

                        if ($extraField->type == 'textarea' || $extraField->type == 'textfield') {

                            $tmp = new JObject();

                            $tmp->text = $extraField->value;

                            if ($params->get('JPlugins', 1)) {

                                $dispatcher->trigger('onContentPrepare', array('mod_filterfork2', &$tmp, &$params, $limitstart));
                            }

                            if ($params->get('K2Plugins', 1)) {

                                $dispatcher->trigger('onK2PrepareContent', array(&$tmp, &$params, $limitstart));
                            }

                            $extraField->value = $tmp->text;
                        }
                    }
                }

                $rows[] = $item;
            }

            return $rows;
        }

        return null;
    }

    public function getMenuItemId() {
        $menu = JFactory::getApplication()->getMenu();;

        $menuItem = $menu->getItems('link', 'index.php?option=com_k2&view=itemlist&task=filterfork2&mid=' . $this->getMID(), true);
        if (isset($menuItem->id)) {
            $Itemid = $menuItem->id;
        } else {

            $menuItem = $menu->getItems('link', 'index.php?option=com_k2&view=itemlist&task=filterfork2', true);
            if (isset($menuItem->id)) {
                $Itemid = $menuItem->id;
            } else {
                $Itemid = JRequest::getInt('Itemid');
            }
        }


        //@TODO: Add override for the whole link for the form.


        return $Itemid;
    }

    public function prepareSearch($search) {

        jimport('joomla.filesystem.file');
        $db = JFactory::getDBO();
        $language = JFactory::getLanguage();
        $defaultLang = $language->getDefault();
        $currentLang = $language->getTag();
        $length = JString::strlen($search);
        $sql = '';

        if (JRequest::getVar('categories')) {
            $categories = @explode(',', JRequest::getVar('categories'));
            JArrayHelper::toInteger($categories);
            $sql .= " AND c.id IN (" . @implode(',', $categories) . ") ";
        }

        if (empty($search)) {
            return $sql;
        }

        if (JString::substr($search, 0, 1) == '"' && JString::substr($search, $length - 1, 1) == '"') {
            $type = 'exact';
        } else {
            $type = 'any';
        }

        if (JFile::exists(JPATH_ADMINISTRATOR . DS . 'components' . DS . 'com_joomfish' . DS . 'joomfish.php') && $currentLang != $defaultLang) {

            $conditions = array();
            $search_ignore = array();

            $ignoreFile = $language->getLanguagePath() . DS . $currentLang . DS . $currentLang . '.ignore.php';

            if (JFile::exists($ignoreFile)) {
                include $ignoreFile;
            }

            if ($type == 'exact') {

                $word = JString::substr($search, 1, $length - 2);

                if (JString::strlen($word) > 3 && !in_array($word, $search_ignore)) {
                    $escaped = $db->escape($word, true);
                    $langField = 'lang_code';
                    $word = $db->Quote('%' . $escaped . '%', false);

                    $jfQuery = " SELECT reference_id FROM #__jf_content as jfc LEFT JOIN #__languages as jfl ON jfc.language_id = jfl." . K2_JF_ID;
                    $jfQuery .= " WHERE jfc.reference_table = 'k2_items'";
                    $jfQuery .= " AND jfl." . $langField . "=" . $db->Quote($currentLang);
                    $jfQuery .= " AND jfc.published=1";
                    $jfQuery .= " AND jfc.value LIKE " . $word;
                    $jfQuery .= " AND (jfc.reference_field = 'title'
								OR jfc.reference_field = 'introtext'
								OR jfc.reference_field = 'fulltext'
								OR jfc.reference_field = 'image_caption'
								OR jfc.reference_field = 'image_credits'
								OR jfc.reference_field = 'video_caption'
								OR jfc.reference_field = 'video_credits'
								OR jfc.reference_field = 'extra_fields_search'
								OR jfc.reference_field = 'metadesc'
								OR jfc.reference_field = 'metakey'
					)";
                    $db->setQuery($jfQuery);
                    $result = $db->loadColumn();
                    $result = @array_unique($result);
                    JArrayHelper::toInteger($result);
                    if (count($result)) {
                        $conditions[] = "i.id IN(" . implode(',', $result) . ")";
                    }
                }
            } else {
                $search = explode(' ', JString::strtolower($search));
                foreach ($search as $searchword) {

                    if (JString::strlen($searchword) > 3 && !in_array($searchword, $search_ignore)) {

                        $escaped = $db->escape($searchword, true);
                        $word = $db->Quote('%' . $escaped . '%', false);
                        $langField = 'lang_code';

                        $jfQuery = " SELECT reference_id FROM #__jf_content as jfc LEFT JOIN #__languages as jfl ON jfc.language_id = jfl." . K2_JF_ID;
                        $jfQuery .= " WHERE jfc.reference_table = 'k2_items'";
                        $jfQuery .= " AND jfl." . $langField . "=" . $db->Quote($currentLang);
                        $jfQuery .= " AND jfc.published=1";
                        $jfQuery .= " AND jfc.value LIKE " . $word;
                        $jfQuery .= " AND (jfc.reference_field = 'title'
									OR jfc.reference_field = 'introtext'
									OR jfc.reference_field = 'fulltext'
									OR jfc.reference_field = 'image_caption'
									OR jfc.reference_field = 'image_credits'
									OR jfc.reference_field = 'video_caption'
									OR jfc.reference_field = 'video_credits'
									OR jfc.reference_field = 'extra_fields_search'
									OR jfc.reference_field = 'metadesc'
									OR jfc.reference_field = 'metakey'
						)";
                        $db->setQuery($jfQuery);
                        $result = $db->loadColumn();
                        $result = @array_unique($result);
                        foreach ($result as $id) {
                            $allIDs[] = $id;
                        }

                        if (JFile::exists(JPATH_ADMINISTRATOR . DS . 'components' . DS . 'com_joomfish' . DS . 'joomfish.php') && $currentLang != $defaultLang) {

                            if (isset($allIDs) && count($allIDs)) {
                                JArrayHelper::toInteger($allIDs);
                                $conditions[] = "i.id IN(" . implode(',', $allIDs) . ")";
                            }
                        }
                    }
                }
            }

            if (count($conditions)) {
                $sql .= " AND (" . implode(" OR ", $conditions) . ")";
            }
        } else {

            $escaped = $db->escape($search, true);
            $quoted = $db->Quote('%' . $escaped . '%', false);

            if ($type == 'exact') {
                $text = JString::trim($search, '"');
                $escaped = $db->escape($text, true);
                $quoted = $db->Quote('%' . $escaped . '%', false);
                $sql .= " AND ( LOWER(i.title) = " . $quoted . " OR LOWER(i.introtext) = " . $quoted . " OR LOWER(i.`fulltext`) = " . $quoted . " OR LOWER(i.extra_fields_search) = " . $quoted . " OR LOWER(i.image_caption) = " . $quoted . " OR LOWER(i.image_credits) = " . $quoted . " OR LOWER(i.video_caption) = " . $quoted . " OR LOWER(i.video_credits) = " . $quoted . " OR LOWER(i.metadesc) = " . $quoted . " OR LOWER(i.metakey) = " . $quoted . ") ";
            } else {
                $escaped = $db->escape($search, true);
                $text = $db->Quote($escaped);
                $sql .= " AND ( LOWER(i.title) LIKE " . $quoted . " OR LOWER(i.introtext) LIKE " . $quoted . " OR LOWER(i.`fulltext`) LIKE " . $quoted . " OR LOWER(i.extra_fields_search) LIKE " . $quoted . " OR LOWER(i.image_caption) LIKE " . $quoted . " OR LOWER(i.image_credits) LIKE " . $quoted . " OR LOWER(i.video_caption) LIKE " . $quoted . " OR LOWER(i.video_credits) LIKE " . $quoted . " OR LOWER(i.metadesc) LIKE " . $quoted . " OR LOWER(i.metakey) LIKE " . $quoted . ") ";
            }
        }

        return $sql;
    }

    public static function getItemExtraFields($itemExtraFields, $item = null) {

        static $K2ItemExtraFieldsInstances = array();
        if ($item && isset($K2ItemExtraFieldsInstances[$item->id])) {
            self::buildAliasBasedExtraFields($K2ItemExtraFieldsInstances[$item->id], $item);
            return $K2ItemExtraFieldsInstances[$item->id];
        }

        jimport('joomla.filesystem.file');
        $db = JFactory::getDBO();
        //	require_once (JPATH_ADMINISTRATOR.DS.'components'.DS.'com_k2'.DS.'lib'.DS.'JSON.php');
        //	$json = new Services_JSON;
        $jsonObjects = json_decode($itemExtraFields);
        $imgExtensions = array(
            'jpg',
            'jpeg',
            'gif',
            'png'
        );
        $params = K2HelperUtilities::getParams('com_k2');

        if (count($jsonObjects) < 1) {
            return NULL;
        }

        foreach ($jsonObjects as $object) {
            $extraFieldsIDs[] = $object->id;
        }
        JArrayHelper::toInteger($extraFieldsIDs);
        $condition = @implode(',', $extraFieldsIDs);

        $query = "SELECT extraFieldsGroup FROM #__k2_categories WHERE id=" . (int) $item->catid;
        $db->setQuery($query);
        $group = $db->loadResult();

        $query = "SELECT * FROM #__k2_extra_fields WHERE `group` = " . (int) $group . " AND published=1 AND (id IN ({$condition}) OR `type` = 'header') ORDER BY ordering ASC";
        $db->setQuery($query);
        $rows = $db->loadObjectList();
        $size = count($rows);

        for ($i = 0; $i < $size; $i++) {

            $value = '';
            $values = array();
            foreach ($jsonObjects as $object) {
                if ($rows[$i]->id == $object->id) {
                    if ($rows[$i]->type == 'textfield' || $rows[$i]->type == 'textarea' || $rows[$i]->type == 'date') {
                        $value = $object->value;
                        if ($rows[$i]->type == 'date' && $value) {
                            $offset = null;
                            $value = JHTML::_('date', $value, JText::_('K2_SEARCHER_DATE_FORMAT_LC'), $offset);
                        }
                    } else if ($rows[$i]->type == 'image') {
                        if ($object->value) {
                            $src = '';
                            if (JString::strpos('http://', $object->value) === false) {
                                $src .= JURI::root(true);
                            }
                            $src .= $object->value;
                            $value = '<img src="' . $src . '" alt="' . $rows[$i]->name . '" />';
                        } else {
                            $value = false;
                        }
                    } else if ($rows[$i]->type == 'labels') {
                        $labels = explode(',', $object->value);
                        if (!is_array($labels)) {
                            $labels = (array) $labels;
                        }
                        $value = '';
                        foreach ($labels as $label) {
                            $label = JString::trim($label);
                            $label = str_replace('-', ' ', $label);
                            $value .= '<a href="' . JRoute::_('index.php?option=com_k2&view=itemlist&task=search&searchword=' . urlencode($label)) . '">' . $label . '</a> ';
                        }
                    } else if ($rows[$i]->type == 'select' || $rows[$i]->type == 'radio') {
                        foreach (json_decode($rows[$i]->value) as $option) {
                            if ($option->value == $object->value) {
                                $value .= $option->name;
                            }
                        }
                    } else if ($rows[$i]->type == 'multipleSelect') {
                        foreach (json_decode($rows[$i]->value) as $option) {
                            if (@in_array($option->value, $object->value)) {
                                $values[] = $option->name;
                            }
                        }
                        $value = @implode(', ', $values);
                    } else if ($rows[$i]->type == 'csv') {
                        $array = $object->value;
                        if (count($array)) {
                            $value .= '<table cellspacing="0" cellpadding="0" class="csvTable">';
                            foreach ($array as $key => $row) {
                                $value .= '<tr>';
                                foreach ($row as $cell) {
                                    $value .= ($key > 0) ? '<td>' . $cell . '</td>' : '<th>' . $cell . '</th>';
                                }
                                $value .= '</tr>';
                            }
                            $value .= '</table>';
                        }
                    } else {

                        switch ($object->value[2]) {
                            case 'same' :
                            default :
                                $attributes = '';
                                break;

                            case 'new' :
                                $attributes = 'target="_blank"';
                                break;

                            case 'popup' :
                                $attributes = 'class="classicPopup" rel="{\'x\':' . $params->get('linkPopupWidth') . ',\'y\':' . $params->get('linkPopupHeight') . '}"';
                                break;

                            case 'lightbox' :

                                // Joomla! modal required
                                if (!defined('K2_JOOMLA_MODAL_REQUIRED'))
                                    define('K2_JOOMLA_MODAL_REQUIRED', true);

                                $filename = @basename($object->value[1]);
                                $extension = JFile::getExt($filename);
                                if (!empty($extension) && in_array($extension, $imgExtensions)) {
                                    $attributes = 'class="modal"';
                                } else {
                                    $attributes = 'class="modal" rel="{handler:\'iframe\',size:{x:' . $params->get('linkPopupWidth') . ',y:' . $params->get('linkPopupHeight') . '}}"';
                                }
                                break;
                        }
                        $object->value[0] = JString::trim($object->value[0]);
                        $object->value[1] = JString::trim($object->value[1]);

                        if ($object->value[1] && ($object->value[1] != 'http://' || $object->value[1] != 'https://')) {
                            if ($object->value[0] == '') {
                                $object->value[0] = $object->value[1];
                            }
                            $value = '<a href="' . $object->value[1] . '" ' . $attributes . '>' . $object->value[0] . '</a>';
                        } else {
                            $value = false;
                        }
                    }
                }
            }

            if ($rows[$i]->type == 'header') {
                $tmp = json_decode($rows[$i]->value);
                if (!$tmp[0]->displayInFrontEnd) {
                    $value = null;
                } else {
                    $value = $tmp[0]->value;
                }
            }

            // Detect alias
            $tmpValues = json_decode($rows[$i]->value);
            if (isset($tmpValues[0]) && isset($tmpValues[0]->alias) && !empty($tmpValues[0]->alias)) {
                $rows[$i]->alias = $tmpValues[0]->alias;
            } else {
                $filter = JFilterInput::getInstance();
                $rows[$i]->alias = $filter->clean($rows[$i]->name, 'WORD');
                if (!$rows[$i]->alias) {
                    $rows[$i]->alias = 'extraField' . $rows[$i]->id;
                }
            }

            if (JString::trim($value) != '') {
                $rows[$i]->value = $value;
                if (!is_null($item)) {
                    if (!isset($item->extraFields)) {
                        $item->extraFields = new stdClass;
                    }
                    $tmpAlias = $rows[$i]->alias;
                    $item->extraFields->$tmpAlias = $rows[$i];
                }
            } else {
                unset($rows[$i]);
            }
        }

        if ($item) {
            $K2ItemExtraFieldsInstances[$item->id] = $rows;
        }
        self::buildAliasBasedExtraFields($K2ItemExtraFieldsInstances[$item->id], $item);
        return $K2ItemExtraFieldsInstances[$item->id];
    }

    public static function buildAliasBasedExtraFields($extraFields, $item) {

        if (is_null($item)) {
            return false;
        }
        if (!isset($item->extraFields)) {
            $item->extraFields = new stdClass;
        }
        foreach ($extraFields as $extraField) {
            $tmpAlias = $extraField->alias;
            $item->extraFields->$tmpAlias = $extraField;
        }
    }

    //proxy methods for backward compatibility 
    public static function __callStatic($method, $args) {



        switch (strtolower($method)) {

            case "getitemid":
                $mid = JRequest::getInt("mid", null);
                $inst = self::getInstance($mid, $args[0]);
                return $inst->getMenuItemId();
                break;

            case "getitems":
                $mid = JRequest::getInt("mid", null);
                $inst = self::getInstance($mid, $args[0]);

                $old = $inst->setLimit($args[0]->get("itemsPerPage"));
                $data = $inst->getData((isset($args[1]) ? (bool) $args[1] : false));
                $inst->setLimit($old);
                return $data;
                break;
        }
    }

}
