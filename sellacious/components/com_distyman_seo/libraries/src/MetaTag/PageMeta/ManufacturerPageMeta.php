<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\MetaTag\PageMeta;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use JText;
use Sellacious\Config\ConfigHelper;
use Sellacious\SEO\MetaTag\AbstractPageMeta;

/**
 * Class to handle meta generation for a manufacturer page
 *
 * @since    2.4.6
 */
class ManufacturerPageMeta extends AbstractPageMeta
{
	/**
	 * Full path of the XML file from which meta tag elements will be loaded
	 *
	 * @return  string
	 *
	 * @since   2.5.6
	 */
	public function getManifestPath(): string
	{
		return JPATH_SELLACIOUS . '/components/com_distyman_seo/models/manifests/meta_elements_manufacturer.xml';
	}

	/**
	 * Get generated title for the page
	 *
	 * @return  string
	 *
	 * @since   2.4.6
	 */
	public function generateTitle()
	{
		$config = ConfigHelper::getInstance('com_distyman_seo');

		// Backward compatibility for old config.
		if ($oldCfg = $config->get('manufacturer.basic.mfr_page_title_suffix'))
		{
			$doc = Factory::getDocument();

			return $doc->getTitle() . ' ' . $oldCfg;
		}

		$elements     = (array) $config->get('manufacturer.basic.mfr_page_title');
		$metaElements = $elements ? $this->parseElements($elements) : $this->getDefaultConfig();

		return $this->generateMeta($metaElements);
	}

	/**
	 * Get generated meta keys for the page
	 *
	 * @return  string
	 *
	 * @since   2.4.6
	 */
	public function generateMetaKey()
	{
		$config       = ConfigHelper::getInstance('com_distyman_seo');
		$elements     = (array) $config->get('manufacturer.basic.mfr_page_metakey');
		$metaElements = $elements ? $this->parseElements($elements) : $this->getDefaultConfig('metakey');

		return $this->generateMeta($metaElements, ',');
	}

	/**
	 * Get generated meta description for the page
	 *
	 * @return  string
	 *
	 * @since   2.4.6
	 */
	public function generateMetaDesc()
	{
		$config   = ConfigHelper::getInstance('com_distyman_seo');
		$elements = (array) $config->get('manufacturer.basic.mfr_page_metadesc');

		return $this->generateMeta($this->parseElements($elements));
	}

	/**
	 * If old config is still saved for title, then make sure it's available in new config
	 * TODO: Remove this method and its usages for later versions
	 *
	 * @return  PageMetaElement[]|null
	 *
	 * @since   2.4.6
	 */
	public function getOldTitleConfig()
	{
		$config      = ConfigHelper::getInstance('com_distyman_seo');
		$titleSuffix = $config->get('manufacturer.basic.mfr_page_title_suffix');

		if (!$titleSuffix)
		{
			return null;
		}

		$productMeta = [];

		$el  = new PageMetaElement(
			[
				'value'      => JText::_('COM_SELLACIOUS_TITLE_MANUFACTURER'),
				'label'      => '',
				'title'      => 'COM_SELLACIOUS_TITLE_MANUFACTURER',
				'is_default' => 0,
				'example'    => JText::_('COM_SELLACIOUS_TITLE_MANUFACTURER')
			]
		);
		$el2 = new PageMetaElement(['value' => $titleSuffix, 'label' => '', 'title' => $titleSuffix, 'is_default' => 0, 'example' => $titleSuffix]);

		$productMeta[] = $this->getElement('manufacturer_name');
		$productMeta[] = $el;
		$productMeta[] = $el2;

		return $productMeta;
	}

	/**
	 * Get default meta tag configuration in case there's nothing saved
	 *
	 * @param   string  $metaTag  Name of the meta tag
	 *
	 * @return  PageMetaElement[]
	 *
	 * @since   2.4.6
	 */
	public function getDefaultConfig($metaTag = 'title')
	{
		static $meta = null;

		if (!isset($meta))
		{
			$meta = [
				'title'   => $this->getElements(['manufacturer_name', 'shop_name']),
				'metakey' => $this->getElements(['manufacturer_name'])
			];
		}

		return isset($meta[$metaTag]) ? $meta[$metaTag] : [];
	}

	/**
	 * Prepare record which will be used to generate meta tags
	 *
	 * @return  Registry
	 *
	 * @since   2.4.6
	 */
	protected function getRecord()
	{
		static $registry = null;

		if (!isset($registry))
		{
			$config = ConfigHelper::getInstance('com_sellacious');
			$db     = Factory::getDbo();
			$query  = $db->getQuery(true);

			$query->select('u.name as manufacturer_name, a.title as manufacturer_company_name, a.product_count_active as total_products')
				->from($db->qn('#__sellacious_manufacturers', 'a'))
				->join('inner', $db->qn('#__users', 'u') . ' ON u.id = a.user_id')
				->where('u.id = ' . $this->recordId);

			$db->setQuery($query);

			$record   = $db->loadObject();
			$registry = new Registry($record);

			$registry->set('shop_name', $config->get('shop_name', ''));
		}

		return $registry;
	}
}
