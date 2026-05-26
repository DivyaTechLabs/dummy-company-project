<?php
/**
 * @version     __DEPLOY_VERSION__
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2024 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\MetaTag\PageMeta;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;
use Sellacious\SEO\MetaTag\AbstractPageMeta;

/**
 * Class to handle meta generation for a seller page
 *
 * @since   __DEPLOY_VERSION__
 */
class SellerPageMeta extends AbstractPageMeta
{
	/**
	 * @var   Registry
	 *
	 * @since  __DEPLOY_VERSION__
	 */
	protected Registry $data;

	/**
	 * @param   integer  $recordId  Record ID
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function __construct($recordId = 0)
	{
		parent::__construct($recordId);

		// Initialise
		$this->data = new Registry;
	}

	/**
	 * Full path of the XML file from which meta tag elements will be loaded
	 *
	 * @return  string
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function getManifestPath(): string
	{
		return JPATH_SELLACIOUS . '/components/com_distyman_seo/models/manifests/meta_elements_seller.xml';
	}

	/**
	 * Get generated title for the page
	 *
	 * @return  string
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function generateTitle(): string
	{
		return $this->getMeta();
	}

	/**
	 * Get generated meta keys for the page
	 *
	 * @return  string
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function generateMetaKey(): string
	{
		return $this->getMeta('metakey');
	}

	/**
	 * Get generated meta description for the page
	 *
	 * @return  string
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function generateMetaDesc(): string
	{
		return $this->getMeta('metadesc');
	}

	/**
	 * Set data which will be used to set meta-data for this page
	 *
	 * @param   array  $data  Data provided from the page
	 *
	 * @return  void
	 *
	 * @since  __DEPLOY_VERSION__
	 */
	public function setData(array $data)
	{
		$this->data = new Registry($data);
	}

	/**
	 * Get default meta tag configuration in case there's nothing saved
	 *
	 * @param   string  $metaTag  Name of the meta tag
	 *
	 * @return  PageMetaElement[]
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function getDefaultConfig(string $metaTag = 'title'): array
	{
		static $meta = null;

		if (!isset($meta))
		{
			$meta = [
				'title'   => $this->getElements(['seller_name', 'shop_name']),
				'metakey' => $this->getElements(['seller_name'])
			];
		}

		return $meta[$metaTag] ?? [];
	}

	/**
	 * Get generated meta tag for the seller page
	 *
	 * @param   string  $type  Type of meta tag
	 *
	 * @return  string
	 *
	 * @since  __DEPLOY_VERSION__
	 */
	protected function getMeta(string $type = 'title'): string
	{
		$config       = ConfigHelper::getInstance('com_distyman_seo');
		$elements     = (array) $config->get('seller.basic.seller_page_' . $type);
		$metaElements = $elements ? $this->parseElements($elements) : $this->getDefaultConfig($type);

		return $this->generateMeta($metaElements);
	}

	/**
	 * Prepare record which will be used to generate meta tags
	 *
	 * @return  Registry
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected function getRecord(): ?Registry
	{
		static $registry = null;

		if (!isset($registry))
		{
			$config = ConfigHelper::getInstance('com_sellacious');
			$db     = Factory::getDbo();
			$query  = $db->getQuery(true);

			$query->select('u.name as seller_name, a.title as seller_company_name')
				->from($db->qn('#__sellacious_sellers', 'a'))
				->join('inner', $db->qn('#__users', 'u') . ' ON u.id = a.user_id')
				->where('u.id = ' . $this->recordId);

			$db->setQuery($query);

			$record   = $db->loadObject();
			$registry = new Registry($record);

			$registry->set('shop_name', $config->get('shop_name', ''));
			$registry->set('total_listings', $this->data->get('total_items', 0));
		}

		return $registry;
	}
}
