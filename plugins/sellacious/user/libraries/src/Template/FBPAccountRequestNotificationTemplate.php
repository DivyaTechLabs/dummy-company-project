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

use Exception;
use JHtml;
use JLog;
use Joomla\Event\AbstractEvent;
use JText;
use Sellacious\User\UserHelper;
use stdClass;

/**
 * FBP Account Request Template
 *
 * @since  2.4.4
 */
class FBPAccountRequestNotificationTemplate extends AbstractNotificationTemplate
{
	/**
	 * Request data object
	 *
	 * @var   object
	 *
	 * @since  2.4.4
	 */
	protected $request;

	/**
	 * Constructor
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @since   2.4.4
	 */
	public function __construct(AbstractEvent $event)
	{
		$this->request = $event->getArgument('accountrequest');
	}

	/**
	 * Get a list of recipients of given type based on the event,
	 * For guest users we can only promise of having email and/or phone
	 *
	 * @param   string  $type  The recipient type
	 *
	 * @return  array  An array containing user id for registered users / an object [name, email, phone] for guests
	 *
	 * @since   2.4.4
	 */
	public function getRecipients($type)
	{
		if ($type == 'admin')
		{
			return UserHelper::getSuperUsers();
		}

		if ($type == 'self')
		{
			$recipient        = new stdClass;
			$recipient->email = $this->request->email;

			return array($recipient);
		}

		return array();
	}

	/**
	 * Load the list data
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.4
	 */
	protected function loadObject()
	{
		$obj = null;

		try
		{
			$data = array(
				'name'            => $this->request->name,
				'email'           => $this->request->email,
				'phone'           => $this->request->phone,
				'company_name'    => $this->request->company_name,
				'address'         => $this->request->address,
				'city'            => $this->request->city,
				'state_loc'       => $this->request->state_loc,
				'zip'             => $this->request->zip,
				'submission_date' => JHtml::_('date', $this->request->submission_date, 'M d, Y h:i a'),
			);

			$obj = (object) $data;
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING);
		}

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
		return 'fbp_account_request';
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

		$this->addVariable(new TemplateVariable('company_name', JText::_($prefix . '_COMPANY_NAME'), ''));
		$this->addVariable(new TemplateVariable('name', JText::_($prefix . '_NAME'), ''));
		$this->addVariable(new TemplateVariable('email', JText::_($prefix . '_EMAIL'), ''));
		$this->addVariable(new TemplateVariable('phone', JText::_($prefix . '_PHONE'), ''));
		$this->addVariable(new TemplateVariable('address', JText::_($prefix . '_ADDRESS'), ''));
		$this->addVariable(new TemplateVariable('city', JText::_($prefix . '_CITY'), ''));
		$this->addVariable(new TemplateVariable('state_loc', JText::_($prefix . '_STATE_LOC'), ''));
		$this->addVariable(new TemplateVariable('zip', JText::_($prefix . '_ZIP'), ''));
		$this->addVariable(new TemplateVariable('submission_date', JText::_($prefix . '_SUBMISSION_DATE'), ''));
	}
}
