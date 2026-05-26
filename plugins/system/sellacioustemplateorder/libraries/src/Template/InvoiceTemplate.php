<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sellacious\Template;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use JLog;
use Joomla\Event\AbstractEvent;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use JText;
use stdClass;

/**
 * Template class for invoice PDF shortcodes
 * TODO: All hardcoded shortcodes should be moved here in the future
 *
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class InvoiceTemplate extends AbstractTemplate
{
	/**
	 * @var   Registry
	 *
	 * @since   2.4.0
	 */
	protected $invoiceData;

	/**
	 * @param   AbstractEvent  $event  Event object
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct(AbstractEvent $event)
	{
		$this->invoiceData = $event->getArgument('invoice_data', new Registry);
	}

	/**
	 * Method to get the name of this template object.
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		return 'invoice';
	}

	/**
	 * Get the replacement values for the variables. This will be used to parse the template.
	 *
	 * @return  string[]
	 *
	 * @since   2.4.0
	 */
	public function getValues()
	{
		if (!$this->values)
		{
			$data         = $this->loadObject();
			$this->values = $data ? ArrayHelper::fromObject($data) : array();
		}

		return parent::getValues();
	}

	/**
	 * Load the replacement data for shortcodes
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function loadObject()
	{
		$obj = null;

		try
		{
			$obj                 = new stdClass;
			$obj->invoice_number = $this->invoiceData->get('invoice_number', '');
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), \JLog::WARNING);
		}

		return $obj;
	}

	/**
	 * Set default variables and sample
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadVariables()
	{
		parent::loadVariables();

		$this->addVariable(new TemplateVariable('invoice_number', JText::_('PLG_SELLACIOUSTEMPLATEORDER_INVOICE_SHORTCODE_INVOICE_NUMBER'), ''));
	}
}
