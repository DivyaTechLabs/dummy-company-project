<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Joomla\Event\Event;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Language\LanguageText;
use Sellacious\Template\AddressFormatTemplate;

defined('_JEXEC') or die;

/**
 * Sellacious Address Preset helper
 *
 * @since   2.4.0
 */
class SellaciousHelperAddressPreset extends SellaciousHelperBase
{
	/**
	 * Retrieve a list of all country ids that a given address preset belongs to
	 *
	 * @param   int   $presetId  Preset id
	 * @param   bool  $excluded  Whether the preset id should be included or excluded in result
	 *
	 * @return  int[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getCountries($presetId = 0, $excluded = false)
	{
		$db    = $this->db;
		$query = $db->getQuery(true);

		$query->select('c.country_id')
			->from($db->qn('#__sellacious_address_preset_countries', 'c'));

		if ($presetId)
		{
			$query->where('preset_id' . ($excluded ? ' != ' : ' = ') . $db->q($presetId));
		}

		$db->setQuery($query);
		$countries = $db->loadColumn();

		return (array) $countries;
	}

	/**
	 * Method to get address preset for a country
	 *
	 * @param   int   $countryId  Id of the country
	 * @param   bool  $cached     Whether to get result cached
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getPreset($countryId = null, $cached = false)
	{
		if (!$countryId)
		{
			// Fallback Preset
			$config = ConfigHelper::getInstance('com_sellacious');

			return $config->get('geolocation_levels.user_address');
		}

		static $preset = null;

		if (!$cached || !isset($preset[$countryId]))
		{
			$db    = $this->db;
			$query = $db->getQuery(true);

			$query->select('a.form_config')
				->from($db->qn('#__sellacious_address_presets', 'a'))
				->join('inner', $db->qn('#__sellacious_address_preset_countries', 'b') . ' ON b.preset_id = a.id')
				->where('b.country_id = ' . (int) $countryId)
				->where('a.state = 1');

			$db->setQuery($query);

			$preset[$countryId] = $db->loadResult();
		}

		return $preset[$countryId];
	}

	/**
	 * Method to get country names from Presets, if they exist for countries in the list
	 *
	 * @param   int[]  $countryIds  List of countries to search in presets
	 * @param   int[]  $excludeIds  Preset ids to exclude
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getPresetCountryNames($countryIds, $excludeIds = array())
	{
		$db    = $this->db;
		$query = $db->getQuery(true);

		$countryIds = ArrayHelper::toInteger($countryIds);
		$excludeIds = !empty($excludeIds) ? ArrayHelper::toInteger($excludeIds) : $excludeIds;

		$query->select('GROUP_CONCAT(c.title SEPARATOR \', \') as countries')
			->from($db->qn('#__sellacious_address_presets', 'a'))
			->join('inner', $db->qn('#__sellacious_address_preset_countries', 'b') . ' ON b.preset_id = a.id')
			->join('inner', $db->qn('#__sellacious_locations', 'c') . ' ON c.id = b.country_id')
			->where('b.country_id IN (' . implode(',', $countryIds) . ')');

		if ($excludeIds)
		{
			$query->where('a.id NOT IN (' . implode(',', $excludeIds) . ')');
		}

		$db->setQuery($query);

		return $db->loadResult();
	}

	/**
	 * Method to get address field label from country preset
	 *
	 * @param   string  $fieldName  Name of the field
	 * @param   int     $countryId  Id of the country
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getAddressFieldLabel($fieldName, $countryId)
	{
		$languageC = JFactory::getLanguage();
		$tag       = $languageC->getTag();
		$language  = new LanguageText($tag);
		$preset    = $this->getPreset($countryId, true);

		if (empty($preset))
		{
			return null;
		}

		$label  = '';
		$preset = json_decode($preset);

		foreach ($preset as $i => $cfg)
		{
			$cfg = new Registry($cfg);

			if ($cfg->get('name') == $fieldName)
			{
				$label = JText::_($cfg->get('label'));

				if ($cfg->get('labelValue'))
				{
					// If there's a string present in language which is equal to label in config, then it should be translatable
					$string = $language->getString($cfg->get('label'));
					$label  = $cfg->get('labelValue');
					$label  = $label == $string ? JText::_($cfg->get('label')) : $label;
				}

				break;
			}
		}

		// If label not found, attempt to get the label from address form
		if (empty($label))
		{
			$form  = JForm::getInstance('com_sellacious.address.form', 'user_address');
			$field = $form->getField($fieldName);
			$label = JText::_($field->getAttribute('label'));
		}

		return $label;
	}

	/**
	 * Method to get address format from the country preset
	 *
	 * @param   int  $countryId
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getFormat($countryId)
	{
		$db    = $this->db;
		$query = $db->getQuery(true);

		$query->select('a.address_config')
			->from($db->qn('#__sellacious_address_presets', 'a'))
			->join('inner', $db->qn('#__sellacious_address_preset_countries', 'b') . ' ON b.preset_id = a.id')
			->where('b.country_id = ' . (int) $countryId)
			->where('a.state = 1');

		$db->setQuery($query);

		return $db->loadResult();
	}

	/**
	 * Method to get address format html
	 *
	 * @param   string  $address  Address object
	 * @param   bool    $nl2br    Whether to convert new lines to HTML line breaks in the format
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getFormatHtml($address, $nl2br = false)
	{
		if (!isset($address->country))
		{
			return null;
		}

		$format = $this->getFormat($address->country);

		if (empty($format))
		{
			return null;
		}

		// Replace shortcodes in the format from the address template class
		$event = new Event('onLoadAddressFormat');
		$event->setArgument('address', $address);

		$instance = new AddressFormatTemplate($event);
		$html     = $instance->parse($format);
		$html     = preg_replace('/\h+/', ' ', $html);
		$html     = $nl2br ? nl2br($html) : $html;

		return $html;
	}

	/**
	 * Assign selected preset to given countries un-assign from others
	 *
	 * @param   int        $presetId   Preset Id of the preset to be added
	 * @param   int|int[]  $countries  Target countries, other associations will be removed
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setCountries($presetId, $countries)
	{
		$current    = $this->getCountries($presetId);
		$countries = (array) $countries;

		$remove = array_diff($current, $countries);
		$addNew = array_diff($countries, $current);

		$this->removeCountries($presetId, $remove);
		$this->addCountries($presetId, $addNew);
	}

	/**
	 * Method to remove country(ies) from a preset
	 *
	 * @param   int        $preset_id  Preset id in concern
	 * @param   int|int[]  $countries  Country id or array of it to be removed
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function removeCountries($preset_id, $countries)
	{
		$countries = ArrayHelper::toInteger((array) $countries);

		if (count($countries) == 0)
		{
			return;
		}

		$query = $this->db->getQuery(true);

		$query->delete('#__sellacious_address_preset_countries')
			->where('preset_id = ' . $this->db->q($preset_id))
			->where($this->db->qn('country_id') . ' IN (' . implode(',', $this->db->q($countries)) . ')');

		$this->db->setQuery($query)->execute();
	}

	/**
	 * Method to add country(ies) to a preset, in addition to any existing countries
	 *
	 * @param   int        $preset_id  Preset id in concern
	 * @param   int|int[]  $countries  Country id or array of it to be removed
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function addCountries($preset_id, $countries)
	{
		$countries = ArrayHelper::toInteger((array) $countries);

		if (count($countries) == 0)
		{
			return;
		}

		if ($this->count(array('id' => $preset_id)) == 0)
		{
			throw new Exception(JText::sprintf('COM_SELLACIOUS_ADDRESS_PRESET_NOT_FOUND'));
		}

		$db    = $this->db;
		$query = $db->getQuery(true);

		$query->insert('#__sellacious_address_preset_countries')
			->columns(array('preset_id', 'country_id'));

		foreach ($countries as $country_id)
		{
			$filters = array(
				'list.from'   => '#__sellacious_address_preset_countries',
				'preset_id'  => $preset_id,
				'country_id' => $country_id,
			);

			if (!$this->count($filters))
			{
				$query->values($db->q($preset_id) . ', ' . $db->q($country_id));
			}
		}

		$db->setQuery($query)->execute();
	}
}
