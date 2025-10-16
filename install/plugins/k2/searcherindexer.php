<?php

/**
 * @version		$Id: searcherindexer.php 1.3.0 2013-02-20 styleware $
 * @package		Filter for K2
 * @author		Styleware http://www.styleware.eu
 * @copyright	Copyright (c) 2010-2013 Styleware,  All rights reserved.
 * @license		GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */
defined('_JEXEC') or die;
//Version 2.x
if (file_exists(JPATH_ADMINISTRATOR . DS . 'components' . DS . 'com_k2' . DS . 'lib' . DS . 'k2plugin.php')) {
    JLoader::register('K2Plugin', JPATH_ADMINISTRATOR . DS . 'components' . DS . 'com_k2' . DS . 'lib' . DS . 'k2plugin.php');
} else { //Version 3
    JLoader::register('K2Plugin', JPATH_ADMINISTRATOR . DS . 'components' . DS . 'com_k2' . DS . 'classes' . DS . 'plugin.php');
}

class plgK2Searcherindexer extends K2Plugin {

    public $pluginName = 'searcherindexer';

    public function __construct($subject, $params) {
        parent::__construct($subject, $params);
        $this->loadLanguage();
    }

    public function onK2PrepareContent($item, $params, $start) {


        static $k2x = null;
        $app = JFactory::getApplication();
        if (!$app->isSite())
            return;


        if (!isset($item->extra_fields))
            return;
        if (empty($item->extra_fields))
            return;

        if (is_null($k2x)) {
            $k2x = file_exists(JPATH_ADMINISTRATOR . DS . 'components' . DS . 'com_k2' . DS . 'lib' . DS . 'k2plugin.php');
        }

        $serialize = false;

        if (is_string($item->extra_fields)) {
            $serialize = true;
            $item->extra_fields = json_decode($item->extra_fields);
        }

        $fields = $this->params->get('extraFieldsSelect', array());

        if (!is_array($fields))
            return;
        foreach ((array) $item->extra_fields as $k => $v) {

            if ($k2x) {
                if (isset($v->id) && in_array($v->id, $fields) && isset($v->value) && is_numeric($v->value)) {
                    if (is_array($item->extra_fields)) {
                        $item->extra_fields[$k]->value = $this->params->get("prefix", "$ ") . number_format((double) $v->value, $this->params->get("decimals", 2), $this->params->get("decimal_point", ','), $this->params->get("thousand_point", '.'));
                    } else {
                        $item->extra_fields->{$k}->value = $this->params->get("prefix", "$ ") . number_format((double) $v->value, $this->params->get("decimals", 2), $this->params->get("decimal_point", ','), $this->params->get("thousand_point", '.'));
                    }
                }
            } else {
                if (in_array($k, $fields) && isset($v->value) && is_numeric($v->value)) {
                    if (is_array($item->extra_fields)) {
                        $item->extra_fields[$k]->value = $this->params->get("prefix", "$ ") . number_format((double) $v->value, $this->params->get("decimals", 2), $this->params->get("decimal_point", ','), $this->params->get("thousand_point", '.'));
                    } else {
                        $item->extra_fields->{$k}->value = $this->params->get("prefix", "$ ") . number_format((double) $v->value, $this->params->get("decimals", 2), $this->params->get("decimal_point", ','), $this->params->get("thousand_point", '.'));
                    }
                }
            }
        }

        if ($serialize) {
            $item->extra_fields = json_encode($item->extra_fields);
        }
    }

    public function filterfork2_reindex($start, $limit) {

        require_once(JPATH_SITE . DS . "/modules/mod_filterfork2/helper.php");

        $extraFieldModel = null;

        if (!modFilterfork2Compat::is_k2_3()) {
            require_once (JPATH_SITE . DS . "administrator" . DS . 'components' . DS . 'com_k2' . DS . 'models' . DS . 'extrafield.php');
            $extraFieldModel = new K2ModelExtraField;
        } else {
            $extraFieldModel = modFilterfork2Helper::getInstance();
        }

        $db = JFactory::getDBO();

        if ($start == 0) {
            $db->setQuery("TRUNCATE TABLE #__k2_searcher");
            $db->query();
        }

        if (modFilterfork2Compat::is_k2_3()) {

            $db->setQuery("SELECT COUNT(id) FROM #__k2_items WHERE state=1 ");
        } else {
            $db->setQuery("SELECT COUNT(id) FROM #__k2_items WHERE trash=0 AND published = 1");
        }

        $total = $db->loadResult();
        if (!$total || ($total == $start || $total < $start))
            return '1';


        if (modFilterfork2Compat::is_k2_3()) {
            $db->setQuery("SELECT id,extra_fields,language FROM #__k2_items WHERE state=1 ORDER BY id ASC LIMIT " . (int) $start . "," . (int) $limit);
        } else {
            $db->setQuery("SELECT id,extra_fields,language FROM #__k2_items WHERE trash=0 AND published = 1 ORDER BY id ASC LIMIT " . (int) $start . "," . (int) $limit);
        }

        $rows = $db->loadObjectList();

        $vals = array();

        foreach ((array) $rows as $row) {
            $fields = json_decode($row->extra_fields);

            if (empty($fields))
                continue;

            $ids = array();


            if (modFilterfork2Compat::is_k2_3()) {


                foreach ((array) $fields as $k => $f) {

                    $ids[] = (int) $k;
                    $fields->{$k}->id = $k;
                }
            } else {
                foreach ((array) $fields as $f) {
                    if (empty($f->id))
                        continue;
                    $ids[] = (int) $f->id;
                }
            }

            if (empty($ids))
                continue;

            $db->setQuery("SELECT id,type,value FROM  `#__k2_extra_fields` WHERE id IN(" . implode(',', $ids) . ")");
            $tfields = $db->loadObjectList('id');

            $falang = $this->getItemFalangTextFieldsTranslations($row, $tfields);


            foreach ((array) $fields as $f) {



                if (is_array($f->value)) {
                    if ((empty($f->value) && !is_numeric(trim($f->value[0])) && ($tfields[$f->id]->type != 'link' || empty($f->url)) ) || !array_key_exists($f->id, $tfields))
                        continue;
                }else if ((empty($f->value) && !is_numeric(trim($f->value)) && ($tfields[$f->id]->type != 'link' || empty($f->url)) ) || !array_key_exists($f->id, $tfields)) {

                    continue;
                }


                switch ($tfields[$f->id]->type) {
                    case "select":
                    case "radio":

                        if (modFilterfork2Compat::is_k2_3()) {
                            //in version 3 the type for multiple select list is also select with multiple flag set to 1 in the json value.
                            $tfields[$f->id]->value = json_decode($tfields[$f->id]->value);
                            $tfields[$f->id]->value->options = (array) $tfields[$f->id]->value->options;


                            if (isset($tfields[$f->id]->value->multiple) && $tfields[$f->id]->value->multiple) {

                                foreach ((array) $f->value as $v) {

                                    $order = array_search($v, $tfields[$f->id]->value->options);


                                    if (!empty($v))
                                        $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($v) . "','" . (int) $f->id . "_" . $db->escape(md5($v)) . "',0,'" . $row->language . "'," . (int) $order . ")";
                                }

                                break;
                            }else {
                                $order = array_search($f->value, $tfields[$f->id]->value->options);
                                $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($f->value) . "','" . (int) $f->id . "_" . $db->escape(md5($f->value)) . "',0,'" . $row->language . "'," . (int) $order . ")";
                                break;
                            }
                        }




                        $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($f->value) . "','" . (int) $f->id . "_" . $db->escape(md5($f->value)) . "',0,'" . $row->language . "',0)";
                        break;
                    case "multipleSelect":
                        foreach ((array) $f->value as $v) {
                            if (!empty($v))
                                $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($v) . "','" . (int) $f->id . "_" . $db->escape(md5($v)) . "',0,'" . $row->language . "',0)";
                        }
                        break;
                    case "labels":
                    case "textfield":
                    case "text":
                    case "textarea":
                        if ($tfields[$f->id]->type == 'textfield' || $tfields[$f->id]->type == 'text' || $tfields[$f->id]->type == 'textarea') {
                            
							$labels = array($f->value);
							
							if($this->params->get("explodeTextFields","no") == "yes"){
								$labels = explode($this->params->get('textFieldsSeparator', ','), $f->value);
							}
						
						} else {
                            $labels = explode(',', $f->value);
                        }

                        foreach ((array) $labels as $v) {
                            if (!empty($v) && !is_numeric(trim($v))) {

                                $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($v) . "','" . (int) $f->id . "_" . $db->escape(md5($v)) . "', NULL ,'" . $row->language . "',0)";
                            } else if (is_numeric(trim($v))) {
                                $v = trim($v);
                                $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($v) . "','" . (int) $f->id . "_" . $db->escape(md5($v)) . "'," . (double) $v . ",'" . $row->language . "',0)";
                            }
                        }
                        break;


                    case "date":
                        $val = $f->value;
                        if (!empty($val))
                            $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($val) . "','" . (int) $f->id . "_" . $db->escape(md5($val)) . "'," . (int) strtotime($val) . ",'" . $row->language . "',0)";
                        break;

                    default:

                        $val = $extraFieldModel->getSearchValue($f->id, isset($f->value) ? $f->value : $f);

                        if (!empty($val))
                            $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($val) . "','" . (int) $f->id . "_" . $db->escape(md5($val)) . "',0,'" . $row->language . "',0)";
                        break;
                }
            }

            $vals = (array) array_merge((array) $vals, (array) $falang);
        }

        if (!empty($vals)) {

            $db->setQuery("INSERT IGNORE INTO #__k2_searcher VALUES" . implode(',', $vals));
            $db->query();
        }
        return (string) ($start + count($rows)) . "," . $start;
    }

    public function onAfterFalangSave($post) {

        if (isset($post['select_language_id']) && isset($post['reference_id']) && is_numeric($post['reference_id']) && is_numeric($post['select_language_id'])) {

            $db = JFactory::getDBO();
            $db->setQuery("SELECT lang_code FROM #__languages WHERE lang_id = " . (int) $post['select_language_id'] . " LIMIT 1");

            $code = null;

            $code = stripslashes($db->loadResult());

            if (!$code)
                return;

            $default_lang = JComponentHelper::getParams('com_languages')->get('site');

            if ($code == $default_lang)
                return;

            $fields = array();

            foreach ((array) $post as $k => $v) {

                if (stripos($k, "K2ExtraField_") !== false) {

                    $fields[$k] = (int) str_ireplace("K2ExtraField_", '', $k);
                }
            }
            if (empty($fields))
                return;
            $db->setQuery("SELECT * from #__k2_extra_fields WHERE id in(" . implode(',', $fields) . ")");
            $rows = $db->loadObjectList();

            $fields = array();
            $vals = array();

            foreach ((array) $rows as $f) {

                if (!isset($post['K2ExtraField_' . $f->id]) && !empty($post['K2ExtraField_' . $f->id])) {

                    continue;
                }


                if (in_array($f->type, array("labels", "textfield", "text", "textarea"))) {

                    $f->value = (string) $post['K2ExtraField_' . $f->id];

                    if ($f->type == 'textfield' || $f->type == 'text' || $f->type == 'textarea') {

						$labels = array($f->value);
							
						if($this->params->get("explodeTextFields","no") == "yes"){
							$labels = explode($this->params->get('textFieldsSeparator', ','), $f->value);
						}
							
                    } else {
                        $labels = explode(',', $f->value);
                    }

                    foreach ((array) $labels as $v) {
                        if (!empty($v) && !is_numeric(trim($v))) {
                            $fields[] = $f->id;
                            $vals[] = "(" . (int) $post['reference_id'] . "," . (int) $f->id . ",'" . $db->escape($v) . "','" . (int) $f->id . "_" . $db->escape(md5($v)) . "', NULL ,'" . $db->escape($code) . "',0)";
                        } else if (is_numeric(trim($v))) {
                            $v = trim($v);
                            $fields[] = $f->id;
                            $vals[] = "(" . (int) $post['reference_id'] . "," . (int) $f->id . ",'" . $db->escape($v) . "','" . (int) $f->id . "_" . $db->escape(md5($v)) . "'," . (double) $v . ",'" . $db->escape($code) . "',0)";
                        }
                    }
                }
            }

            if (!empty($vals)) {

                $db->setQuery("DELETE FROM #__k2_searcher WHERE itemid = " . (int) $post['reference_id'] . " AND language = '" . $db->escape($code) . "' AND fid IN(" . implode(',', $fields) . ")");
                $db->query();

                $db->setQuery("INSERT IGNORE INTO #__k2_searcher VALUES" . implode(',', $vals));
                $db->query();
            }
        }
    }

    protected function getItemFalangTextFieldsTranslations($item, $tfields) {

        static $falang_driver_active = null;

        if (is_null($falang_driver_active)) {
            $falang_driver_active = (bool) JPluginHelper::isEnabled('system', 'falangdriver');
        }

        $db = JFactory::getDBO();
        if (!$falang_driver_active)
            return array();

        $exclude_lang = JComponentHelper::getParams('com_languages')->get('site');
        if ($item->language != "*") {
            $exclude_lang = $item->language;
        }
        $db->setQuery("SELECT la.lang_code as code,fl.value as value FROM #__falang_content as fl 
						INNER JOIN #__languages AS la ON la.lang_id = fl.language_id
						WHERE fl.published = 1 AND fl.reference_table = \"k2_items\" AND fl.reference_field = \"extra_fields\" AND la.lang_code !='" . $db->escape($exclude_lang) . "'  AND fl.reference_id = " . $item->id);

        $rows = (array) $db->loadObjectList();

        $res = array();

        foreach ((array) $rows as $row) {
            $fields = json_decode($row->value);
            if (!empty($fields)) {
                foreach ((array) $fields as $f) {
                    if (in_array(strtolower($tfields[$f->id]->type), array("labels", "textfield", "text", "textarea")) && is_string($f->value)) {

                        if ($tfields[$f->id]->type == 'labels') {

                            $labels = explode(',', $f->value);
                        } else {
							
							$labels = array($f->value);
							
							if($this->params->get("explodeTextFields","no") == "yes"){
								$labels = explode($this->params->get('textFieldsSeparator', ','), $f->value);
							}
                        }

                        foreach ((array) $labels as $v) {
                            if (!empty($v) && !is_numeric(trim($v))) {
                                $res[] = "(" . (int) $item->id . "," . (int) $f->id . ",'" . $db->escape($v) . "','" . (int) $f->id . "_" . $db->escape(md5($v)) . "',NULL,'" . stripslashes($row->code) . "',0)";
                            } else if (is_numeric(trim($v))) {
                                $v = trim($v);
                                $res[] = "(" . (int) $item->id . "," . (int) $f->id . ",'" . $db->escape($v) . "','" . (int) $f->id . "_" . $db->escape(md5($v)) . "'," . (double) $v . ",'" . stripslashes($row->code) . "',0)";
                            }
                        }
                    }
                }
            }
        }


        return $res;
    }

    public function onAfterK2Save($row, $isnew) {

        require_once(JPATH_SITE . DS . "/modules/mod_filterfork2/helper.php");

        $extraFieldModel = null;

        if (!modFilterfork2Compat::is_k2_3()) {
            require_once (JPATH_SITE . DS . "administrator" . DS . 'components' . DS . 'com_k2' . DS . 'models' . DS . 'extrafield.php');
            $extraFieldModel = new K2ModelExtraField;
        } else {
            $extraFieldModel = modFilterfork2Helper::getInstance();
        }

        $db = JFactory::getDBO();
        $db->setQuery("DELETE FROM #__k2_searcher WHERE itemid = {$row->id}");
        $db->query();

        $fields = json_decode($row->extra_fields);



        if (empty($fields))
            return;
        $ids = array();

        if (modFilterfork2Compat::is_k2_3()) {


            foreach ((array) $fields as $k => $f) {

                $ids[] = (int) $k;
                $fields->{$k}->id = $k;
            }
        } else {
            foreach ((array) $fields as $f) {
                if (empty($f->id))
                    continue;
                $ids[] = (int) $f->id;
            }
        }

        if (empty($ids))
            return;


        $db->setQuery("SELECT id,type,value FROM  `#__k2_extra_fields` WHERE id IN(" . implode(',', $ids) . ")");

        $tfields = $db->loadObjectList('id');

        $falang = $this->getItemFalangTextFieldsTranslations($row, $tfields);

        $vals = array();

        foreach ((array) $fields as $f) {



            if (is_array($f->value)) {
                if ((empty($f->value) && !is_numeric(trim($f->value[0])) && ($tfields[$f->id]->type != 'link' || empty($f->url)) ) || !array_key_exists($f->id, $tfields))
                    continue;
            }else if ((empty($f->value) && !is_numeric(trim($f->value)) && ($tfields[$f->id]->type != 'link' || empty($f->url)) ) || !array_key_exists($f->id, $tfields)) {

                continue;
            }





            switch ($tfields[$f->id]->type) {
                case "select":
                case "radio":

                    if (modFilterfork2Compat::is_k2_3()) {
                        //in version 3 the type for multiple select list is also select with multiple flag set to 1 in the json value.
                        $tfields[$f->id]->value = json_decode($tfields[$f->id]->value);
                        $tfields[$f->id]->value->options = (array) $tfields[$f->id]->value->options;


                        if (isset($tfields[$f->id]->value->multiple) && $tfields[$f->id]->value->multiple) {

                            foreach ((array) $f->value as $v) {

                                $order = array_search($v, $tfields[$f->id]->value->options);


                                if (!empty($v))
                                    $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($v) . "','" . (int) $f->id . "_" . $db->escape(md5($v)) . "',0,'" . $row->language . "'," . (int) $order . ")";
                            }

                            break;
                        }else {
                            $order = array_search($f->value, $tfields[$f->id]->value->options);
                            $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($f->value) . "','" . (int) $f->id . "_" . $db->escape(md5($f->value)) . "',0,'" . $row->language . "'," . (int) $order . ")";
                            break;
                        }
                    }


                    $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($f->value) . "','" . (int) $f->id . "_" . $db->escape(md5($f->value)) . "',0,'" . $row->language . "',0)";
                    break;
                case "multipleSelect":

                    foreach ((array) $f->value as $v) {
                        if (!empty($v))
                            $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($v) . "','" . (int) $f->id . "_" . $db->escape(md5($v)) . "',0,'" . $row->language . "',0)";
                    }
                    break;
                case "labels":
                case "textfield":
                case "text":
                case "textarea":



                    if ($tfields[$f->id]->type == 'textfield' || $tfields[$f->id]->type == 'text' || $tfields[$f->id]->type == 'textarea') {

                        $labels = array($f->value);
							
						if($this->params->get("explodeTextFields","no") == "yes"){
							$labels = explode($this->params->get('textFieldsSeparator', ','), $f->value);
						}
							
                    } else {
                        $labels = explode(',', $f->value);
                    }

                    foreach ((array) $labels as $v) {
                        if (!empty($v)) {
                            $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($v) . "','" . (int) $f->id . "_" . $db->escape(md5($v)) . "'," . (is_numeric($v) ? (double) $v : 0) . ",'" . $row->language . "',0)";
                        } else if (is_numeric(trim($v))) {
                            $v = trim($v);
                            $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($v) . "','" . (int) $f->id . "_" . $db->escape(md5($v)) . "'," . (double) $v . ",'" . $row->language . "',0)";
                        }
                    }
                    break;

                case "date":
                    $val = $f->value;
                    if (!empty($val))
                        $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($val) . "','" . (int) $f->id . "_" . $db->escape(md5($val)) . "'," . (int) strtotime($val) . ",'" . $row->language . "',0)";
                    break;

                default:

                    $val = $extraFieldModel->getSearchValue($f->id, isset($f->value) ? $f->value : $f);
                    if (!empty($val))
                        $vals[] = "(" . (int) $row->id . "," . (int) $f->id . ",'" . $db->escape($val) . "','" . (int) $f->id . "_" . $db->escape(md5($val)) . "',0,'" . $row->language . "',0)";
                    break;
            }
        }

        if (!empty($vals)) {

            if (!empty($falang))
                $vals = (array) array_merge((array) $vals, (array) $falang);
            $db->setQuery("INSERT IGNORE INTO #__k2_searcher VALUES" . implode(',', $vals));
            $db->query();
        }
    }

}