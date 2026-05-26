<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Template;

// No direct access
defined('_JEXEC') or die;

use JHtml;
use JText;
use stdClass;

/**
 * FBP Account Request Template
 *
 * @since  2.4.4
 */
class FBPAccountRequestRejectedNotificationTemplate extends FBPAccountRequestNotificationTemplate
{
	/**
	 * Load the list data
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.4
	 */
	protected function loadObject()
	{
		$obj                = parent::loadObject();
		$obj->rejected_date = JHtml::_('date', $this->request->processed_date, 'M d, Y h:i a');
		$obj->rejected_by   = $this->request->rejected_by;

		return $obj;
	}

	/**
	 * Method to get the name of this template object. Must be unique for each context
	 *
	 * @return  string
	 *
	 * @since   2.4.4
	 */
	public function getName()
	{
		return 'fbp_account_request_rejected';
	}

	/**
	 * Set default variables and sample
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	protected function loadVariables()
	{
		parent::loadVariables();

		$prefix = 'PLG_SELLACIOUS_EMAILTEMPLATE_FBP_ACCOUNT_REQUEST_SHORTCODE';

		$this->addVariable(new TemplateVariable('rejected_date', JText::_($prefix . '_REJECTED_DATE'), ''));
		$this->addVariable(new TemplateVariable('rejected_by', JText::_($prefix . '_REJECTED_BY'), ''));
	}
}
