<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Config\ConfigForm;

// No direct access
defined('_JEXEC') or die;

use Exception;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigForm;
use Sellacious\LongTexts\LongTextHelper;
use stdClass;

/**
 * Class for configuration form of 'Frequent Buyer Programme' options
 *
 * @since   2.4.4
 */
class FrequentBuyerProgramme extends ConfigForm
{
	const FBP_FIELD_HIDE = 0;
	const FBP_FIELD_SHOW = 1;
	const FBP_FIELD_REQUIRED = 2;

	/**
	 * Sub context will always be 'frequent_buyer_programme'
	 *
	 * @param   string  $subcontext  Context within the base context
	 * @param   string  $context     Base context
	 *
	 * @since   2.4.4
	 */
	public function __construct($subcontext = 'frequent_buyer_programme', $context = 'com_sellacious')
	{
		parent::__construct('frequent_buyer_programme', $context);
	}

	/**
	 * Process data on the config form
	 *
	 * @param   mixed  $data  The form data
	 *
	 * @return  boolean
	 *
	 * @since   2.4.4
	 */
	public function processFormData(&$data)
	{
		if (!parent::processFormData($data))
		{
			return false;
		}

		if (is_object($data))
		{
			$data->fbp_terms_description = LongTextHelper::getContents('com_sellacious.fbp.account_request', 0, 'tnc_body');
		}

		return true;
	}

	/**
	 * Save config form data
	 *
	 * @param   array|object  $data  Data to save for the config
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function save($data)
	{
		$tnc = $data['fbp_terms_description'];

		unset($data['fbp_terms_description']);

		foreach ($data as $key => $value)
		{
			$this->config->set($key, $value);
		}

		if (!$this->config->store())
		{
			return false;
		}

		LongTextHelper::save('com_sellacious.fbp.account_request', 0, 'tnc_body', $tnc);

		return true;
	}

	/**
	 * Get configurations for FBP Form Fields
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.4
	 */
	public function getFieldsConfig()
	{
		$fields = json_decode($this->getConfig('fbp_fields', '[]'));

		return ArrayHelper::pivot($fields, 'name');
	}

	/**
	 * Get default fields configuration for FBP Account request form
	 *
	 * @return  array
	 *
	 * @since   2.4.4
	 */
	public function getDefaultFields()
	{
		return [
			'company_name' => static::FBP_FIELD_REQUIRED,
			'name'         => static::FBP_FIELD_REQUIRED,
			'email'        => static::FBP_FIELD_REQUIRED,
			'phone'        => static::FBP_FIELD_REQUIRED,
			'address'      => static::FBP_FIELD_SHOW,
			'city'         => static::FBP_FIELD_SHOW,
			'state_loc'    => static::FBP_FIELD_SHOW,
			'zip'          => static::FBP_FIELD_SHOW,
			'terms'        => static::FBP_FIELD_SHOW
		];
	}
}
