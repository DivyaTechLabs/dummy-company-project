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
use Sellacious\Config\ConfigHelper;
use Sellacious\SEO\MetaTag\AbstractPageMeta;

/**
 * Class to handle meta generation for a category page
 *
 * @since    2.4.6
 */
class CategoryPageMeta extends AbstractPageMeta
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
		return JPATH_SELLACIOUS . '/components/com_distyman_seo/models/manifests/meta_elements_category.xml';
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
		if ($oldCfg = $config->get('category.basic.category_page_title_suffix'))
		{
			$doc = Factory::getDocument();

			return $doc->getTitle() . ' ' . $oldCfg;
		}

		$elements     = (array) $config->get('category.basic.category_page_title');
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
		$elements     = (array) $config->get('category.basic.category_page_metakey');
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
		$elements = (array) $config->get('category.basic.category_page_metadesc');

		return $this->generateMeta($this->parseElements($elements));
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
				'title'   => $this->getElements(['category_name', 'shop_name']),
				'metakey' => $this->getElements(['category_name'])
			];
		}

		return isset($meta[$metaTag]) ? $meta[$metaTag] : [];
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
		$titleSuffix = $config->get('category.basic.category_page_title_suffix');

		if (!$titleSuffix)
		{
			return null;
		}

		$metaCfg = [];

		$el = new PageMetaElement(['value' => $titleSuffix, 'label' => '', 'title' => $titleSuffix, 'is_default' => 0, 'example' => $titleSuffix]);

		$metaCfg[] = $this->getElement('category_name');
		$metaCfg[] = $el;

		return $metaCfg;
	}

	/**
	 * Prepare category record which will be used to generate meta tags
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

			$query->select('a.title as category_name, b.title as parent_category, c2.title as root_category, a.item_count as total_products')
				->from($db->qn('#__sellacious_categories', 'a'))
				->join('LEFT', $db->qn('#__sellacious_categories', 'b') . ' ON b.id = a.parent_id AND b.id > 1')
				->join('LEFT OUTER', $db->qn('#__sellacious_categories', 'c2') . ' ON a.lft > c2.lft AND a.rgt < c2.rgt AND c2.id > 1')
				->where('a.id = ' . $this->recordId)
				->where('a.state = 1')
				->group('a.id');

			$db->setQuery($query);

			$record   = $db->loadObject();
			$registry = new Registry($record);

			$registry->set('shop_name', $config->get('shop_name', ''));
		}

		return $registry;
	}
}
