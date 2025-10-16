<?php

class JHtmlFcalendar {

    public static function setup($value, $name, $id, $mid, $format = '%Y-%m-%d', $attribs = null) {
        static $done;

        if ($done === null) {
            $done = array();
        }




        if(!strtotime($value)){
            $value=null;
        }


        $readonly = isset($attribs['readonly']) && $attribs['readonly'] == 'readonly';
        $disabled = isset($attribs['disabled']) && $attribs['disabled'] == 'disabled';
        if (is_array($attribs)) {
            $attribs = JArrayHelper::toString($attribs);
        }

        if (!$readonly && !$disabled) {
            // Load the calendar behavior
            JHTML::_('behavior.calendar');
            JHTML::_('behavior.tooltip');

            // Only display the triggers once for each control.
            if (!in_array($id, $done)) {
                $document = JFactory::getDocument();
                $document
                        ->addScriptDeclaration(
                                'window.addEvent(\'domready\', function() {Calendar.setup({
				// Id of the input field
				inputField: "' . $id . '",
				// Format of the input field
				ifFormat: "' . $format . '",
				// Trigger for the calendar (button ID)
				button: "' . $id . '_img",
				// Alignment (defaults to "Bl")
				align: "Tl",
				singleClick: true,
				onSelect:function(cal){
						var p = cal.params;
		var update = (cal.dateClicked || p.electric);
		if (update && p.inputField) {
			p.inputField.value = cal.date.print(p.ifFormat);
			if (typeof p.inputField.onchange == "function")
				p.inputField.onchange();
		}
		if (update && p.displayArea)
			p.displayArea.innerHTML = cal.date.print(p.daFormat);
		if (update && typeof p.onUpdate == "function")
			p.onUpdate(cal);
		if (update && p.flat) {
			if (typeof p.flatCallback == "function")
				p.flatCallback(cal);
		}
		if (update && p.singleClick && cal.dateClicked)
			cal.callCloseHandler();
				window.filterfork2['.$mid.'].filter_data();
			
				},
				firstDay: ' . JFactory::getLanguage()->getFirstDay() . '
				});});'
                );
                $done[] = $id;
            }
            return '<input size="8"  class="filteDataForSerialize dateFilter" type="date" title="' . (0 !== (int) $value ? JHTML::_('date', $value, null, null) : '') . '" name="' . $name . '" id="' . $id
                    . '" value="' . htmlspecialchars($value, ENT_COMPAT, 'UTF-8') . '" ' . $attribs . ' />'
                    . JHTML::_('image', 'system/calendar.png', JText::_('JLIB_HTML_CALENDAR'), array('class' => 'calendar', 'id' => $id . '_img'), true);
        } else {
            return '<input size="8"  type="date" title="' . (0 !== (int) $value ? JHTML::_('date', $value, null, null) : '')
                    . '" value="' . (0 !== (int) $value ? JHTML::_('date', $value, 'Y-m-d H:i:s', null) : '') . '" ' . $attribs
                    . ' /><input class="filteDataForSerialize dateFilter" type="hidden" name="' . $name . '" id="' . $id . '" value="' . htmlspecialchars($value, ENT_COMPAT, 'UTF-8') . '" />';
        }
    }

}
