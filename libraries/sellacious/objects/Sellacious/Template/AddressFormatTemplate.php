<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Template;

defined('_JEXEC') or die;

use Exception;
use Joomla\Event\AbstractEvent;
use Joomla\Utilities\ArrayHelper;
use JText;
use SellaciousHelper;
use stdClass;

/**
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class AddressFormatTemplate extends AbstractTemplate
{
	/**
	 * Sellacious Helper
	 *
	 * @var   SellaciousHelper
	 *
	 * @since  2.4.0
	 */
	protected $helper;

	/**
	 * Address object
	 *
	 * @var   object
	 *
	 * @since  2.4.0
	 */
	protected $address;

	/**
	 * Constructor
	 *
	 * @param   AbstractEvent  $event
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct(AbstractEvent $event)
	{
		$this->address = $event->getArgument('address');
		$this->helper  = SellaciousHelper::getInstance();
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
		return 'address_format';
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
	 * Load shortcode replacements
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function loadObject()
	{
		$obj     = null;
		$address = $this->address;
		$data    = array();

		try
		{
			$countryId   = isset($address->country) ? $address->country : 0;
			$country     = isset($address->country) ? ($this->helper->location->getFieldValue($address->country, 'title') ?: $address->country) : '';
			$countryIso  = isset($address->country) ? $this->helper->location->getFieldValue($address->country, 'iso_code', '') : '';
			$state_loc   = isset($address->state_loc) ? ($this->helper->location->getFieldValue($address->state_loc, 'title') ?: $address->state_loc) : '';
			$stateIso    = isset($address->state_loc) ? $this->helper->location->getFieldValue($address->state_loc, 'iso_code', '') : '';
			$district    = isset($address->district) ? ($this->helper->location->getFieldValue($address->district, 'title') ?: $address->district) : '';
			$residential = $address->residential ? JText::_('COM_SELLACIOUS_ADDRESS_FORM_FIELD_TYPE_OPTION_RESIDENTIAL') : JText::_('COM_SELLACIOUS_ADDRESS_FORM_FIELD_TYPE_OPTION_OFFICE');

			$data['country']        = $country ? '<span class="address_country">' . $country . '</span>' : $country;
			$data['state_loc']      = $state_loc ? '<span class="address_state_loc">' . $state_loc . '</span>' : $state_loc;
			$data['district']       = $district ? '<span class="address_district">' . $district . '</span>' : $district;
			$data['name']           = isset($address->name) ? '<span class="address_name">' . $address->name . '</span>' : '';
			$data['first_name']     = isset($address->first_name) ? '<span class="address_first_name">' . $address->first_name . '</span>' : '';
			$data['middle_name']    = isset($address->middle_name) ? '<span class="address_middle_name">' . $address->middle_name . '</span>' : '';
			$data['last_name']      = isset($address->last_name) ? '<span class="address_last_name">' . $address->last_name . '</span>' : '';
			$data['company']        = isset($address->company) ? '<span class="address_company">' . $address->company . '</span>' : '';
			$data['po_box']         = isset($address->po_box) ? '<span class="address_po_box">' . $address->po_box . '</span>' : '';
			$data['address']        = isset($address->address) ? '<span class="address_address">' . $address->address . '</span>' : '';
			$data['landmark']       = isset($address->landmark) ? '<span class="address_landmark">' . $address->landmark . '</span>' : '';
			$data['city']           = isset($address->city) ? '<span class="address_city">' . $address->city . '</span>' : '';
			$data['zip']            = isset($address->zip) ? '<span class="address_zip">' . $address->zip . '</span>' : '';
			$data['mobile']         = isset($address->mobile) ? '<span class="address_mobile"><i class="fa fa-mobile-alt fa-lg"></i> ' . $address->mobile . '</span>' : '';
			$data['zip']            = isset($address->zip) ? '<span class="address_zip">' . $address->zip . '</span>' : '';
			$data['residential']    = isset($address->residential) ? '<span class="address_residential">' . $residential . '</span>' : '';
			$data['province']       = isset($address->province) ? '<span class="address_province">' . $address->province . '</span>' : '';
			$data['street']         = isset($address->street) ? '<span class="address_street">' . $address->street . '</span>' : '';
			$data['locality']       = isset($address->locality) ? '<span class="address_locality">' . $address->locality . '</span>' : '';
			$data['settlement']     = isset($address->settlement) ? '<span class="address_settlement">' . $address->settlement . '</span>' : '';
			$data['municipality']   = isset($address->municipality) ? '<span class="address_municipality">' . $address->municipality . '</span>' : '';
			$data['federal_entity'] = isset($address->federal_entity) ? '<span class="address_federal_entity">' . $address->federal_entity . '</span>' : '';

			foreach ($data as $key => $item)
			{
				$label                 = $this->helper->addressPreset->getAddressFieldLabel($key, $countryId);
				$data[$key . '_label'] = $label ? '<span class="lbl-address_' . $key . '">' . $label . '</span>' : '';
			}

			$data['country_iso']   = $countryIso ? '<span class="address_country_iso">' . $countryIso . '</span>' : $countryIso;
			$data['state_loc_iso'] = $stateIso ? '<span class="address_state_loc_iso">' . $stateIso . '</span>' : $stateIso;

			$obj = (object) $data;
		}
		catch (Exception $e)
		{
			\JLog::add($e->getMessage(), \JLog::WARNING);
		}

		return $obj;
	}

	/**
	 * Set default variables and sample
	 *
	 * @since   2.4.0
	 */
	protected function loadVariables()
	{
		parent::loadVariables();

		$fields = array('country', 'name', 'first_name', 'middle_name', 'last_name', 'company', 'po_box', 'address',
			'landmark', 'state_loc', 'district', 'city', 'zip' , 'mobile', 'residential',
			'province', 'street', 'locality', 'settlement', 'municipality', 'federal_entity');

		foreach ($fields as $field)
		{
			$this->addVariable(new TemplateVariable($field, '', ''));
			$this->addVariable(new TemplateVariable($field . '_label', '', ''));

			if ($field == 'country' || $field == 'state_loc')
			{
				$this->addVariable(new TemplateVariable($field . '_iso', '', ''));
			}
		}
	}
}
