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
use Joomla\CMS\Factory;
use Joomla\Event\AbstractEvent;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use JText;
use Sellacious\Config\ConfigHelper;
use stdClass;

/**
 * Template class for invoice number pattern shortcodes
 *
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class InvoiceNumberPatternTemplate extends AbstractTemplate
{
	/**
	 * @var   Registry
	 *
	 * @since   2.4.0
	 */
	protected $order;

	/**
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $invoiceId;

	/**
	 * @param   AbstractEvent  $event  Event object
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct(AbstractEvent $event)
	{
		$this->order     = $event->getArgument('order');
		$this->invoiceId = (int) $event->getArgument('invoice_id');

		if (!$this->order)
		{
			$this->order = new Registry;
		}
	}

	/**
	 * Method to get the name of this template object. Must be unique for each context
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		return 'invoice_number_pattern';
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
			$date   = Factory::getDate();
			$config = ConfigHelper::getInstance('com_sellacious');
			$hash   = strtoupper(substr(md5(time()), 0, 5));

			$obj         = new stdClass;
			$obj->userid = (int) $this->order->get('customer_uid');
			$obj->hash   = $hash;
			$obj->yyyy   = $date->format('Y');
			$obj->mm     = $date->format('m');
			$obj->dd     = $date->format('d');
			$obj->yy     = $date->format('y');
			$obj->m      = base_convert($date->month, 10, 16);
			$obj->d      = base_convert($date->day, 10, 36);
			$obj->oid    = (int) $this->order->get('id');
			$obj->onum   = $this->order->get('order_number');

			if ($this->invoiceId > 0)
			{
				$numShift  = (int) $config->get('invoice_number_shift', 0);
				$numPad    = (int) $config->get('invoice_number_pad', 4);
				$numPad    = max($numPad, 1);
				$invoiceId = str_pad($this->invoiceId + $numShift, $numPad, '0', STR_PAD_LEFT);

				$obj->invid = $invoiceId;
			}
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

		// Y:{16-99} M:{1-C} D:{1-V}
		$this->addVariable(new PatternTemplateVariable('userid', JText::_('COM_SELLACIOUS_CONFIG_INVOICE_SHORTCODE_USERID'), ''));
		$this->addVariable(new PatternTemplateVariable('hash', JText::_('COM_SELLACIOUS_CONFIG_INVOICE_SHORTCODE_HASH'), ''));
		$this->addVariable(new PatternTemplateVariable('yyyy', JText::_('COM_SELLACIOUS_CONFIG_INVOICE_SHORTCODE_YYYY'), ''));
		$this->addVariable(new PatternTemplateVariable('yy', JText::_('COM_SELLACIOUS_CONFIG_INVOICE_SHORTCODE_YY'), ''));
		$this->addVariable(new PatternTemplateVariable('mm', JText::_('COM_SELLACIOUS_CONFIG_INVOICE_SHORTCODE_MM'), ''));
		$this->addVariable(new PatternTemplateVariable('dd', JText::_('COM_SELLACIOUS_CONFIG_INVOICE_SHORTCODE_DD'), ''));
		$this->addVariable(new PatternTemplateVariable('m', JText::_('COM_SELLACIOUS_CONFIG_INVOICE_SHORTCODE_M'), ''));
		$this->addVariable(new PatternTemplateVariable('d', JText::_('COM_SELLACIOUS_CONFIG_INVOICE_SHORTCODE_D'), ''));
		$this->addVariable(new PatternTemplateVariable('oid', JText::_('COM_SELLACIOUS_CONFIG_INVOICE_SHORTCODE_OID'), ''));
		$this->addVariable(new PatternTemplateVariable('onum', JText::_('COM_SELLACIOUS_CONFIG_INVOICE_SHORTCODE_ONUM'), ''));
		$this->addVariable(new PatternTemplateVariable('invid', JText::_('COM_SELLACIOUS_CONFIG_INVOICE_SHORTCODE_INVID'), ''));
	}
}
