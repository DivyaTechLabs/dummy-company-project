<?php
/**
 * @version     __DEOPLOY_VERSION__
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;


/**
 * Users HTML helper
 *
 * @since  3.0
 */
class JHtmlUsers
{
	/**
	 * Show the blocked/unblocked links
	 *
	 * @param   integer  $value      The state value
	 * @param   integer  $i          Row number
	 * @param   boolean  $canChange  Is user allowed to change?
	 *
	 * @return  string       HTML code
	 *
	 * @since 1.6.0
	 */
	public static function blocked($value = 0, $i, $canChange = true)
	{
		JHtml::_('bootstrap.tooltip');

		// Array of image, task, title, action
		$states = array(
			0 => array('unpublish', 'users.publish', 'COM_SELLACIOUS_USERS_BLOCK', 'COM_SELLACIOUS_USERS_ACTIVE'),
			1 => array('publish', 'users.unpublish', 'COM_SELLACIOUS_USERS_ACTIVE', 'COM_SELLACIOUS_USERS_BLOCK'),
		);
		$state = ArrayHelper::getValue($states, (int) $value, $states[1]);
		$icon  = $state[0];

		if ($canChange)
		{
			$html = '<a href="#" onclick="return listItemTask(\'cb' . $i . '\',\'' . $state[1] . '\')" class="btn btn-micro hasTooltip'
				. ($value == 1 ? ' active' : '') . '" title="' . JHtml::_('tooltipText', $state[3])
				. '"><span class="icon-' . $icon . '" aria-hidden="true"></span></a>';
		}
		else
		{
			$html = '<a class="btn btn-micro hasTooltip disabled' . ($value == 1 ? ' active' : '') . '" title="'
				. JHtml::_('tooltipText', $state[2]) . '"><span class="icon-' . $icon . '" aria-hidden="true"></span></a>';
		}

		return $html;
	}

	/**
	 * Show the show/hide switch button
	 *
	 * @param   string  $type      The account type
	 * @param   int     $state     The state value
	 * @param   int     $rowIndex  Row number
	 *
	 * @return  string
	 *
	 * @since   __DEPLOY_VERSION_
	 */
	public static function hide($type, $state, $rowIndex)
	{
		if ($state == 1)
		{
			$task    = 'users.hide';
			$title   = JText::sprintf('COM_SELLACIOUS_USERS_HIDE_SWITCH_TOOLTIP', JText::_('LIB_SELLACIOUS_USER_ROLE_' . strtoupper($type) . '_LABEL'));
			$checked = 'checked';
		}
		else
		{
			$task    = 'users.show';
			$title   = JText::sprintf('COM_SELLACIOUS_USERS_SHOW_SWITCH_TOOLTIP', JText::_('LIB_SELLACIOUS_USER_ROLE_' . strtoupper($type) . '_LABEL'));
			$checked = '';
		}

		$html = '<div class="jff-radioswitch">
				<label for="' . $type . $rowIndex . '" class="radio-switch hasTooltip" title="' . $title . '">
					<input type="checkbox" id="' . $type . $rowIndex . '" value="1"
						class="jff-radioswitch-ui visibility-switch"
						onclick="return listItemTask(\'cb' . $rowIndex . '\',\'' . $task . ucfirst($type) . '\');"
						' . $checked . '>
					<span></span>
				</label>
			</div>';

		return $html;
	}
}
