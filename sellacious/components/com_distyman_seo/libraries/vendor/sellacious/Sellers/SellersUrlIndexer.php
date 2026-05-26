<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Sellers;

defined('_JEXEC') or die;

use Exception;
use Joomla\CMS\Factory;
use JText;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\UrlIndexHelper;

/**
 * Class to handle the Stores URL and add it to index
 *
 * @package  Sellacious
 *
 * @since    2.6.0
 */
class SellersUrlIndexer extends AbstractUrlIndexer
{
	/**
	 * Constructor method
	 *
	 * @param   string  $key
	 *
	 * @since   2.6.0
	 */
	public function __construct($key)
	{
		parent::__construct($key, 'sellers');
	}

	/**
	 * Method to return the label
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	public function getLabel()
	{
		return JText::_('COM_DISTYMAN_SEO_INDEXER_LABEL_SELLERS');
	}

	/**
	 * Method to build the url index
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.0
	 */
	public function index()
	{
		$mfrUrl = new SellersIndexUrl($this);

		$this->builder->addUrl($mfrUrl);

		$this->builder->flush();
	}

	/**
	 * Method to change the updated date of urls when any associated record of different context is changed
	 *
	 * @param   string  $event    The update event type
	 * @param   string  $context  The associated record
	 * @param   array   $pks      The list of primary keys
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.0
	 */
	public function onUpdate($event, $context, $pks)
	{
		if ($context === 'com_sellacious.user')
		{
			$db    = Factory::getDbo();
			$query = $db->getQuery(true);

			$query->select('COUNT(id)')
				->from('#__sellacious_sellers')
				->where('user_id IN (' . implode(', ', $pks) . ')');

			$mfrCount = (int) $db->setQuery($query)->loadResult();

			if ($mfrCount > 0)
			{
				$mfrUrl = new SellersIndexUrl($this);

				$mfrUrl->setUpdatedAt(Factory::getDate()->toSql());

				$this->builder->addUrl($mfrUrl);

				$this->builder->flush();
			}
		}
		elseif ($context === 'com_menus.item')
		{
			$app   = Factory::getApplication();
			$menu  = $app->getMenu('site');
			$items = $menu->getItems('id', $pks);

			foreach ($items as $item)
			{
				if ($item->component === 'com_sellacious' && $item->query['view'] === 'stores')
				{
					$urlIndexHelper = UrlIndexHelper::getInstance();

					$urlIndexHelper->addIndexer($this->getKey());

					break;
				}
			}
		}
	}
}
