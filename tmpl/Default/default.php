<?php
/**
 * @version		$Id: default.php 1.4.0 2013-06-17 $
 * @package		Filter for K2
 * @author		Styleware http://www.styleware.eu
 * @copyright	Copyright (c) 2013 Styleware,  All rights reserved.
 * @license		GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */
// no direct access
defined('_JEXEC') or die;
?>
<div id="k2ModuleBox<?php echo $module->id; ?>" class="k2Filter <?php if ($params->get('moduleclass_sfx')) echo ' ' . $params->get('moduleclass_sfx'); ?>">
    <?php if ($params->get('itemPreText')): ?>
        <p class="modulePretext"><?php echo $params->get('itemPreText'); ?></p>
    <?php endif; ?>

    <!--Filter Placeholder-->
    <?php if ($params->get('ShowCounter', 1)) { ?>
        <div id="k2FilterPlaceHolder">
            <strong> <?php echo JText::_('K2_ITEMS_COUNT'); ?> </strong> <i><?php echo (int) $filter->getTotal(); ?></i>
        </div>
    <?php } ?>
    <?php if ($filter->getTotal() || in_array($params->get('resultsOnSeparatePage', 0), array(1, 2))): //Filter Container?>
        <div id="k2FilterSelectors">
            <form method='get' id='filterForK2Module<?php echo $module->id; ?>Form' action='<?php echo JRoute::_("index.php?option=com_k2&view=itemlist&task=filterfork2&mid=" . $filter->getMID() . "&Itemid=" . $filter->getMenuItemId()); ?>'>
                <input type="hidden" name="option" value="com_k2" />
                <input type="hidden" name="view" value="itemlist" />
                <input type="hidden" name="task" value="filterfork2" />
                <input type="hidden" name="mid" value="<?php echo $filter->getMID(); ?>" />
                <input type="hidden" name="Itemid" value="<?php echo $filter->getMenuItemId(); ?>" />

                <?php
                $counter = 0;
                foreach ((array) $filtersOrdering as $key => $fid) {
                    if (!in_array($fid, $fields))
                        continue;
                    if (!isset($lists[$fid]) && $fid != 'text' && (!isset($selectedFilters[$fid]['type']) || !in_array($selectedFilters[$fid]['type'], array('range', 'date'))))
                        continue;
                    $k = $fid;
                    if ($k != 'text') {
                        $v = $lists[$fid];
                        $field = $selectedFilters[$fid];
                    }


                    if ($k == 'text') {
                        $field = array();
                        $field['type'] = 'text';
                    }


                    // Define a CSS class for the last container on each row
                    if ((($counter + 1) % ($params->get('num_columns_select')) == 0) || $key == end(array_keys($filtersOrdering)) || count($filtersOrdering) < $params->get('num_columns_select'))
                        $lastContainer = ' selectContainerLast';
                    else
                        $lastContainer = '';
                    ?>
                    <div class="filter_field_<?php echo $k; ?> <?php echo "field_" . $field['type']; ?> k2FilterSelect<?php echo $lastContainer; ?>" <?php echo (count($filtersOrdering) == 1) ? '' : ' style="width:' . number_format(100 / $params->get('num_columns_select'),2) . '%;"'; ?>>			
                        <div class="k2FilterSelectInner">
                            <?php
                            //include the field block template
                            require(JModuleHelper::getLayoutPath('mod_filterfork2', $getTemplate . DS . "blocks" . DS . strtolower($field['type'])));
                            ?>
                        </div>
                    </div>
                    <?php if ((($counter + 1) % ($params->get('num_columns_select')) == 0) || $key == end(array_keys($filtersOrdering))) : ?>
                        <div class="clr"></div>
                        <?php
                    endif;

                    $counter++;
                }
                ?>  

                <?php if ($filter->is_separatepage_withouth_ajax() || ($filter->is_separatepage_with_ajax() && !$filter->is_current_module_results_page())) { ?>
                    <div class="filterForK2Submit">
                        <input class="button" type="submit" value="<?php echo JText::_("PLG_FILTERFORK2_FILTER"); ?>" /> 
                    </div>
                <?php } ?>
                <?php if ($params->get('resetFilters', 0) == 1) { ?>
                    <div class="filterForK2Submit">
                        <input class="button reset_button" type="button" value="<?php echo JText::_("PLG_FILTERFORK2_RESET"); ?>" /> 
                    </div>
                <?php } ?>	
            </form>

        </div>

        <?php if ($params->get('resultsOnSeparatePage', 0) == 0) { ?>
            <div class="clr"></div>
            <div id="k2FilterContainer<?php echo $module->id; ?>">
                <?php echo $viewOutput; ?>
            </div>

        <?php } ?>
    <?php endif; ?>

    <div class="clr"></div>
</div>