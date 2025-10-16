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
JTable::addIncludePath(JPATH_SITE . '/administrator/components/com_k2/tables');
$lang = JFactory::getLanguage();
$lang->load('com_k2');

class modFilterfork2HelperK23 extends modFilterfork2Helper {

    protected function __construct($mid, $params) {
        $this->params = $params;
        $this->mid = $mid;

        if (JFactory::getApplication()->isSite()) {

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

                    if (isset($v['min']) && $v['min'] != '' && is_numeric($v['min']) && isset($v['max']) && $v['max'] != '' && is_numeric($v['max']) && $v['max'] > $v['min']) {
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

                foreach ((array) $rows as $k => $v) {
                    if (!isset($this->limits[$k])) {
                        $this->limits[$k] = new stdClass();
                        $this->limits[$k]->min = $v->min;
                        $this->limits[$k]->max = $v->max;
                    }
                }
            }


            $rows = array();
            $hashes = array();

            $lists = array();


            if (!empty($fields)) {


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


                        $que = "SELECT s.hash,s.val,f.id,f.name  FROM #__k2_searcher AS s 
							INNER JOIN #__k2_extra_fields as f on f.id = s.fid
							
							INNER JOIN #__k2_items as i  ON s.itemid = i.id
							WHERE f.state = 1 AND  s.fid IN(" . implode(',', $fields) . ") AND  i.id IN (" . implode(',', $current) . ") " . sprintf($langFilter, "s.") . " GROUP BY s.hash ORDER BY  f.id, (CASE WHEN f.type IN('select','radio') THEN s.value_order END) ASC,s.`numeric` ASC,s.val ASC";
                    }
                } elseif ($this->params->get('catfilter', 0) == 0) {

                    $que = "SELECT s.hash,s.val,f.id,f.name FROM #__k2_searcher s 
							INNER JOIN #__k2_items as i  ON s.itemid = i.id
							INNER JOIN #__k2_extra_fields as f on f.id = s.fid
							WHERE 
							i.state = 1 AND
							f.state = 1 AND s.fid IN(" . implode(',', $fields) . ") 
							AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ")
							" . sprintf($langFilter, "s.") . " GROUP BY s.hash ORDER BY f.id, (CASE WHEN f.type IN('select','radio') THEN s.value_order END) ASC,s.`numeric` ASC,s.val ASC";
                } else {

                    $cats = (array) $this->params->get('category_id', array());

                    if ($this->params->get('getChildren')) {

                        $cats = $this->treeRecurse($cats);
                    }

                    $que = "SELECT s.hash,s.val,f.id,f.name FROM #__k2_searcher s 
								INNER JOIN #__k2_extra_fields as f on f.id = s.fid
								INNER JOIN #__k2_items as i  ON s.itemid = i.id ";

                    if ($this->isAdditionalCatsEnabled()) {
                        $que .= "  LEFT JOIN #__k2_additional_categories AS ca ON ca.`itemID` = i.`id`";
                    }

                    $que .= " WHERE i.state = 1 AND f.state = 1 AND s.fid IN(" . implode(',', $fields) . ")
							
								AND (i.catid IN(" . implode(',', $cats) . ") " . ($this->isAdditionalCatsEnabled() ? " OR ca.catid IN(" . implode(',', $cats) . ")" : "") . ") 
								" . sprintf($langFilter, "s.") . " GROUP BY s.hash ORDER BY f.id, (CASE WHEN f.type IN('select','radio') THEN s.value_order END) ASC,s.`numeric` ASC,s.val ASC";
                }

                $rows = array();
                //die(str_replace("#_","jos",$que));
                $db->setQuery($que);
                $rows = (array) $db->loadObjectList();
                $c = 1;





                foreach ((array) $rows as $r) {

                    $hashes[] = $r->hash;

                    if (!isset($lists[$r->id])) {
                        $lists[$r->id] = array("disabled"=>false,"name" => $r->name, "options" => array());
                        $this->val_hash_xref[$r->id] = array();
                        $this->hash_val_xref[$r->id] = array();

                        if (in_array($this->selected_filters[$r->id]['type'], array('selects', 'selectm', 'chosens', 'chosenm', 'radio'))) {
                            if ($this->selected_filters[$r->id]['type'] == 'radio') {
                                array_unshift($lists[$r->id]['options'], JText::_("K2_ALL_RESULTS"));
                            } else {
                                array_unshift($lists[$r->id]['options'], '');
                            }
                        }


                        $c = 1;
                        $this->val_hash_xref[$r->id][$c] = $r->hash;
                        $this->hash_val_xref[$r->id][$r->hash] = $c;
                        $lists[$r->id]['options'][$c] = $r->val;
                        $c++;
                    } else {
                        $this->val_hash_xref[$r->id][$c] = $r->hash;
                        $this->hash_val_xref[$r->id][$r->hash] = $c;
                        $lists[$r->id]['options'][$c] = $r->val;
                        $c++;
                    }



                    if ($this->selected_filters[$r->id]['type'] == 'range') {
                        $lists[$r->id] = array("name" => $r->name, "options" => array());
                    }
                }



                $chained = $this->getChainedFields();

                foreach ((array) $chained as $id => $parent) {


                    $lists[$id]['options'] = array(0 => "");
					$lists[$id]['disabled'] = true;
					


                    if (isset($_REQUEST['f'][$this->getNamespace()][$parent])) {
						
						$data = array();
								
						$tmp = $parent;
				
						do{
						
							if(isset($_REQUEST['f'][$this->getNamespace()][$tmp]) && !empty($_REQUEST['f'][$this->getNamespace()][$tmp])){
							
								$data[$tmp] = (int)$_REQUEST['f'][$this->getNamespace()][$tmp];
				
							}else{
								break;
								array();
							}
						
							$tmp = isset($chained[$tmp]) && !empty($chained[$tmp])?$chained[$tmp]:null;
						
				
						}while($tmp);
					
						

                        $lists[$id]['options'] += (array) $this->getChainedValues($id, $data, $internal = true);
						$lists[$id]['disabled'] = false;
					
					}
                }
            }



            foreach ((array) $lists as $k => $v) {

                if (empty($v['options']) && !isset($chained[$k]) && $this->selected_filters[$k]['type'] != 'range')
                    unset($lists[$k]);
            }


            $fields[] = 'cats';
            $fields[] = 'tags';
            $fields[] = 'text';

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

            $this->fields = $fields;
            $this->lists = $lists;
        }
    }

    public function getChainedValues($fid, $val, $internal = false) {

        if (!$fid) {

            return array();
        }
		
		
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
		
		foreach((array)$hashes as $id=>$hash){
			$j[] = "INNER JOIN #__k2_searcher as b".(int)$id." ON s.itemid = b".(int)$id.".itemid ";
			$w[] = " b".(int)$id.".fid = " . (int) $id . " AND b".(int)$id.".hash ='" . $hash . "' " . sprintf($langFilter, "b".(int)$id.".");
		}


        $que = "";


        if ($this->params->get('source') == 'specific') {

            $value = $this->params->get('items');

            $current = array();

            if (is_string($value) && !empty($value)) {
                $current[] = $value;
            }

            if (is_array($value)) {
                $current = $value;
            }

            $current = array_map('intval', $current);

            //will filter out only options for the selected items
            if (count($current)) {


                $que = "SELECT s.hash,s.val,f.id,f.name  FROM #__k2_searcher AS s ";
				
				$que .= implode("\n",$j);
				
				
				
				$que .= " INNER JOIN #__k2_extra_fields as f on f.id = s.fid
				INNER JOIN #__k2_items as i  ON s.itemid = i.id
				WHERE ".implode(" AND ",$w)." AND  f.state = 1 AND  s.fid ".(int)$fid." AND  i.id IN (" . implode(',', $current) . ") " . sprintf($langFilter, "s.") . " GROUP BY s.hash ORDER BY  f.id, (CASE WHEN f.type IN('select','radio') THEN s.value_order END) ASC,s.`numeric` ASC,s.val ASC";
            }else{
				return array();
			}
        } elseif ($this->params->get('catfilter', 0) == 0) {

            $que = "SELECT s.hash,s.val,f.id,f.name FROM #__k2_searcher s ";
			
			$que .= implode("\n",$j);
			
			$que .= " INNER JOIN #__k2_items as i  ON s.itemid = i.id
			INNER JOIN #__k2_extra_fields as f on f.id = s.fid
			WHERE ".implode(" AND ",$w)." AND
				i.state = 1 AND
				f.state = 1 AND s.fid = ".(int)$fid." 
				AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ")
					" . sprintf($langFilter, "s.") . " GROUP BY s.hash ORDER BY f.id, (CASE WHEN f.type IN('select','radio') THEN s.value_order END) ASC,s.`numeric` ASC,s.val ASC";
        } else {

            $cats = (array) $this->params->get('category_id', array());

            if ($this->params->get('getChildren')) {

                $cats = $this->treeRecurse($cats);
            }

            $que = "SELECT s.hash,s.val,f.id,f.name FROM #__k2_searcher s ";
			
					$que .= implode("\n",$j);
					
					$que .= " INNER JOIN #__k2_extra_fields as f on f.id = s.fid
					INNER JOIN #__k2_items as i  ON s.itemid = i.id ";

            if ($this->isAdditionalCatsEnabled()) {
                $que .= "  LEFT JOIN #__k2_additional_categories AS ca ON ca.`itemID` = i.`id`";
            }

            $que .= " WHERE ".implode(" AND ",$w)." AND
			i.state = 1 AND f.state = 1 AND s.fid = ".(int)$fid."
							
			AND (i.catid IN(" . implode(',', $cats) . ") " . ($this->isAdditionalCatsEnabled() ? " OR ca.catid IN(" . implode(',', $cats) . ")" : "") . ") 
			" . sprintf($langFilter, "s.") . " GROUP BY s.hash ORDER BY f.id, (CASE WHEN f.type IN('select','radio') THEN s.value_order END) ASC,s.`numeric` ASC,s.val ASC";
        }

       // die($que);
        $db = JFactory::getDBO();

        $db->setQuery("SELECT * FROM #__k2_extra_fields WHERE id = " . (int) $fid . " LIMIT 1");

      

        $row = $db->loadObject();

        if (in_array($row->type, array("select", "radio", "multipleSelect"))) {

            $val = json_decode($row->value, true);

            //$hashes = array();
            //	foreach($this->hash_val_xref as $hashes){
            //$hashes = array_keys($this->hash_val_xref

            $db->setQuery($que);
            $rows = $db->loadObjectList();

          

            foreach ((array) $rows as $r) {


                if ($internal) {

                    $res[$this->positionByHash($fid, $r->hash)] = $r->val;
                } else {
                    $tmp = array();


                    $tmp[] = $this->positionByHash($fid, $r->hash);

                    $tmp[] = $r->val;

                    $res[] = $tmp;
                }
            }



          
        } else if (in_array($row->type, array("text", "textfield", "labels", "textarea"))) {

            $db->setQuery($que);
            $rows = $db->loadObjectList();

          

            foreach ((array) $rows as $r) {

                if ($internal) {

                    $res[$this->positionByHash($fid, $r->hash)] = $r->val;
                } else {

                    $tmp = array();


                    $tmp[] = $this->positionByHash($fid, $r->hash);

                    $tmp[] = $r->val;

                    $res[] = $tmp;
                }
            }



           
        }
       
	    return $res;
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
							AND i.state = 1 
							AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ") 
							AND m.state = 1
							" . $langFilter . "
					UNION
					
					SELECT m.* FROM #__k2_categories m 
						INNER JOIN #__k2_additional_categories AS ca ON ca.`catid` = m.`id` 
						INNER JOIN #__k2_items as i ON i.id = ca.itemID
						 " . $this->getFalangFilteredContentByLanguage() . " 
						WHERE ca.itemID IN(" . implode(',', $current) . ")  
							AND i.state = 1 
							AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ") 
							AND m.state = 1
							" . $langFilter . "
										
					ORDER BY lft,level,title";
                } else {

                    $query = "

				SELECT m.* FROM #__k2_categories m 

				INNER JOIN #__k2_items as i ON m.id = i.catid 
				 " . $this->getFalangFilteredContentByLanguage() . " 
				 WHERE i.id IN (" . implode(',', $current) . ") AND i.state = 1 AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ") 

				AND m.state = 1  " . $langFilter . " ORDER BY lft,level,title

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

                $query = 'SELECT m.* FROM #__k2_categories m WHERE  state = 1 ' . $langFilter . ' ORDER BY lft,level,title';
            } else {

                $query = 'SELECT m.* FROM #__k2_categories m WHERE id IN(' . implode(',', $cats) . ') AND state = 1 ' . $langFilter . ' ORDER BY lft';
            }
        }

        $db->setQuery($query);

        $mitems = $db->loadObjectList();

        $children = array();

        if (!is_array($cats) && $cats == '*') {

            $indent = 0;
        } else {
            $indent = isset($mitems[0]) ? $mitems[0]->parent_id : 0;
        }


        $categories['name'] = JText::_('K2_SELECT_CATS');
        $categories['options'] = array();

        $correction = array();

        foreach ($mitems as $item) {


            if (array_key_exists($item->parent_id, $correction)) {

                $item->treename = str_repeat('- ', ($correction[$item->parent_id] + 1)) . $item->title;
                $correction[$item->id] = $correction[$item->parent_id] + 1;
            } else {
                $item->treename = $item->title;
                $correction[$item->id] = 0;
            }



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
								

				WHERE i.id IN (" . implode(',', $current) . ") AND i.state = 1 AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ") " . $langFilter . "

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
							
							WHERE i.state = 1 AND i.access IN(' . implode(',', $user->getAuthorisedViewLevels()) . ') ' . $langFilter . '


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

                    $query .= " WHERE (i.catid IN (" . implode(',', $cats) . ") OR ca.catid IN(" . implode(',', $cats) . ") ) AND i.state = 1 AND ";
                } else {

                    $query .= " WHERE i.catid IN (" . implode(',', $cats) . ") AND i.state = 1 AND ";
                }
                $query .= "  i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ") " . $langFilter . "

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

            $query = "SELECT DISTINCT SQL_CALC_FOUND_ROWS i.*, c.title AS categoryname,c.id AS categoryid, c.alias AS categoryalias, c.params AS categoryparams ";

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

            $query .=" WHERE i.state = 1 AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ") ";

            if($id !== null) {
                $query .= " AND i.id = " . $id;
            } else {
                $query .= " AND i.extra_fields LIKE '%{\"id\":\"1\",\"value\":\"1\"}%'";
            }

            $query .= " AND i.state = 1 ";

            $query .= " AND c.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ") ";

            $query .= " AND c.state = 1 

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

            $query = "SELECT SQL_CALC_FOUND_ROWS i.*, CASE WHEN i.modified = 0 THEN i.created ELSE i.modified END as lastChanged, c.title AS categoryname,c.id AS categoryid, c.alias AS categoryalias, c.params AS categoryparams";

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

            $query .= " WHERE i.state = 1 AND i.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ")  AND c.state = 1 AND c.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ")  AND c.state = 1";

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

                            $categories = $this->treeRecurse($cid);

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


                            $categories = $this->treeRecurse((array) $cid);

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

                    $cats = $this->treeRecurse((array) $cats);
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
                $query .= " AND (i.media IS NOT NULL AND i.media!='')";

            if ($ordering == 'comments')
                $query .= " AND comments.state = 1";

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

                            $sub_query['fields'] = "(" . $sub_query['fields'] . " AND EXISTS(SELECT  MD5(group_concat( fid ORDER BY fid ASC SEPARATOR ',' )) as fhash FROM #__k2_searcher WHERE itemid = i.id AND 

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
        }
        // die(str_replace("#_","jos",$query));

        $dispatcher = JDispatcher::getInstance();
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

        if (!class_exists('K2Items')) {
            require_once (JPATH_ADMINISTRATOR . '/components/com_k2/resources/items.php');
        }


        if (count($items)) {

            foreach ($items as $k => $item) {
                $item = new K2Items($item);

                //execute the plugin events


                $params->set('parsedInModule', 1);

                $item->events = $item->getEvents('mod_filterfork2', $params, 0, $params->get('K2Plugins', 1), $params->get('JPlugins', 1));



                //parse the item parameters 	
                $item->params = new JRegistry($item->params);

                //Clean title
                $item->title = JFilterOutput::ampReplace($item->title);


                if ($item->catid) {
                    $item->category = $item->getCategory();
                    $item->category->name = $item->category->title;
                }

                $compat_sizes_map = array("Small" => "S", "XSmall" => "XS", "Medium" => "M", "Large" => "L", "XLarge", "XL");


                //Images
                if ($params->get('itemImage') && $params->get("itemImgSize", null)) {

                    if (array_key_exists($params->get("itemImgSize"), $compat_sizes_map) && !$item->getImage($params->get("itemImgSize"))) {
                        $params->set("itemImgSize", $compat_sizes_map[$params->get("itemImgSize")]);
                    }

                    $item->image = $item->getImage($params->get("itemImgSize"));
                    if (is_object($item->image))
                        $item->image = $item->image->src;
                }

                //Read more link

                $item->link = $item->getLink();

                //Tags

                $item->tags = $item->getTags();

                //Category link

                if ($params->get('itemCategory'))
                    $item->categoryLink = $item->getCategoryLink();

                //Extra fields
                $item->extra_fields = $item->getExtraFields();

                //Comments counter
                if ($params->get('itemCommentsCounter'))
                    $item->numOfComments = $item->getNumOfComments();

                //Attachments

                if ($params->get('itemAttachments'))
                    $item->attachments = $item->getAttachments();



                //Video

                if ($params->get('itemVideo') && $format != 'feed') {

                    $params->set('vfolder', 'media/k2/videos');

                    $params->set('afolder', 'media/k2/audio');


                    $item->video = $item->getVideo();
                    $item->video_caption = $item->getVideo_caption();
                    $item->video_credits = $item->getVideo_credits();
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

                //Clean the plugin tags

                $item->introtext = preg_replace("#{(.*?)}(.*?){/(.*?)}#s", '', $item->introtext);


                // Extra fields plugins

                if (is_array($item->extra_fields)) {
                    // Get dispatcher
                    $dispatcher = JDispatcher::getInstance();

                    foreach ($item->extra_fields as $key => $extraField) {

                        if ($extraField->type == 'textarea' || $extraField->type == 'textfield') {

                            $tmp = new JObject();

                            $tmp->text = $extraField->value;

                            if ($params->get('JPlugins', 1)) {
                                JPluginHelper::importPlugin('content');

                                $dispatcher->trigger('onContentPrepare', array('mod_filterfork2', &$tmp, &$params, $limitstart));
                            }

                            if ($params->get('K2Plugins', 1)) {
                                JPluginHelper::importPlugin('K2');
                                $dispatcher->trigger('onK2PrepareContent', array(&$tmp, &$params, $limitstart));
                            }

                            $extraField->value = $tmp->text;
                        }
                    }
                }


                //compatibility 
                $this->params->set('itemRating', false);

                if (!isset($item->author->profile)) {
                    $item->author->profile = new stdClass;
                }
                $item->author->profile->url = $item->author->site;
                $item->author->profile->gender = $item->getAuthorGender();


                $items[$k] = $item;
            }

            return $items;
        }

        return null;
    }

    public function treeRecurse(array $cats) {

        $db = JFactory::getDBO();

        $tmp = array();
        foreach ((array) $cats as $id) {

            if (in_array($id, $tmp))
                continue;

            $query = $db->getQuery(true)
                    ->select("n.id")
                    ->from('#__k2_categories AS n, #__k2_categories AS p')
                    ->where('n.lft BETWEEN p.lft AND p.rgt')
                    ->where('p.id = ' . (int) $id);


            $tmp = (array) array_merge((array) $tmp, (array) $db->setQuery($query)->loadColumn());
        }

        $cats = $tmp;
        unset($tmp);
        $cats = array_map('intval', array_unique($cats));
        return $cats;
    }

    public function getSearchValue($id, $currentValue) {

        $row = JTable::getInstance('ExtraFields', 'K2Table');

        $row->load($id);


        $jsonObject = json_decode($row->value);

        $value = '';
        if ($row->type == 'link') {

            $value .= $currentValue->text . ' ';
            $value .= $currentValue->url . ' ';
        } else if (in_array($row->type, array('csv', 'image'))) {
            foreach ($jsonObject as $option) {
                if ($option->value == $currentValue)
                    $value .= $option->name;
            }
        }


        if (file_exists(JPATH_ADMINISTRATOR . '/components/com_k2/extrafields/' . $row->type . '/indexer.php')) {
            require_once(JPATH_ADMINISTRATOR . '/components/com_k2/extrafields/' . $row->type . '/indexer.php');


            if (function_exists(strtolower($row->type) . '_indexer')) {
                $value = call_user_func_array(strtolower($row->type) . '_indexer', array($row, $currentValue));
            }
        } else
            foreach ($jsonObject as $option) {
                if ($option->value == $currentValue)
                    $value .= $option->name;
            }

        return $value;
    }

    public function prepareSearch($search) {

        jimport('joomla.filesystem.file');
        $db = JFactory::getDBO();
        $language = JFactory::getLanguage();
        $defaultLang = $language->getDefault();
        $currentLang = $language->getTag();
        $length = JString::strlen($search);
        $sql = '';


        if (empty($search)) {
            return $sql;
        }

        if (JString::substr($search, 0, 1) == '"' && JString::substr($search, $length - 1, 1) == '"') {
            $mode = 'exact';
        } else {
            $mode = 'any';
        }

        $search = JString::substr($search, 1, ($length - 2));


        switch ($mode) {
            case 'exact' :
                $text = $db->quote('%' . $db->escape($search, true) . '%', false);
                $where = $db->quoteName('i.title') . ' LIKE ' . $text . ' OR ' . $db->quoteName('i.introtext') . ' LIKE ' . $text . ' OR ' . $db->quoteName('i.fulltext') . ' LIKE ' . $text . ' OR ' . $db->quoteName('i.extra_fields') . ' LIKE ' . $text . ' OR ' . $db->quoteName('i.tags') . ' LIKE ' . $text;
                break;

            case 'all' :
            case 'any' :
            default :
                $words = explode(' ', $search);
                $searchConditions = array();
                foreach ($words as $word) {
                    $word = $db->quote('%' . $db->escape($word, true) . '%', false);
                    $wordConditions = array();
                    $wordConditions[] = $db->quoteName('i.title') . ' LIKE ' . $word;
                    $wordConditions[] = $db->quoteName('i.introtext') . ' LIKE ' . $word;
                    $wordConditions[] = $db->quoteName('i.fulltext') . ' LIKE ' . $word;
                    $wordConditions[] = $db->quoteName('i.extra_fields') . ' LIKE ' . $word;
                    $wordConditions[] = $db->quoteName('i.tags') . ' LIKE ' . $word;
                    $searchConditions[] = implode(' OR ', $wordConditions);
                }
                $where = '(' . implode(($mode == 'all' ? ') AND (' : ') OR ('), $searchConditions) . ')';
                break;
        }

        return "AND " . $where;
    }

}
