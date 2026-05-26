<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

class AjaxController extends JControllerLegacy
{
	/**
	 * @var    string  The prefix to use with controller messages
	 *
	 * @since   1.6.0
	 */
	protected $text_prefix = 'COM_AJAX_MODULE';

	/**
	 * Hold a JInput object for easier access to the input variables.
	 *
	 * @var    \JInput
	 *
	 * @since  3.0
	 */
	protected $input;

	/**
	 * Ajax interface trigger for invalid extension type
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	public function onAjax()
	{
		$results = null;
		$ignore  = $this->input->get('ignoreMessages', true, 'bool');

		try
		{
			if ($module = $this->input->getCmd('module'))
			{
				$results = AjaxHelper::moduleAjax();
			}
			elseif ($plugin = $this->input->getCmd('plugin'))
			{
				$results = AjaxHelper::pluginAjax();
			}
			elseif ($template = $this->input->getCmd('template'))
			{
				$results = AjaxHelper::templateAjax();
			}

			echo new JResponseJson($results, null, false, $ignore);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e, null, false, $ignore);
		}
	}
}
