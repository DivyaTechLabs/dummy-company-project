<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Categories;

use Exception;
use JFactory;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\UrlIndexHelper;

/**
 * Class to handle the "All Categories" URL and add them to index
 *
 * @package  Sellacious
 *
 * @since    2.4.4
 */
class CategoriesUrlIndexer extends AbstractUrlIndexer
{
	/**
	 * Constructor method
	 *
	 * @param   string  $key
	 *
	 * @since   2.4.4
	 */
	public function __construct($key)
	{
		parent::__construct($key, 'categories');
	}

	/**
	 * Method to build the url index
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function index()
	{
		$indexUrl = new CategoriesIndexUrl($this);

		$this->builder->addUrl($indexUrl);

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
	 * @since   2.4.4
	 */
	public function onUpdate($event, $context, $pks)
	{
		if (in_array($context, ['com_sellacious.category', 'com_sellacious.product']))
		{
			$indexUrl = new CategoriesIndexUrl($this);

			$indexUrl->setUpdatedAt(JFactory::getDate()->toSql());

			$this->builder->addUrl($indexUrl);

			$this->builder->flush();
		}
		elseif ($context === 'com_menus.item')
		{
			$app   = JFactory::getApplication();
			$menu  = $app->getMenu('site');
			$items = $menu->getItems('id', $pks);

			foreach ($items as $item)
			{
				if ($item->component === 'com_sellacious' && $item->query['view'] === 'categories')
				{
					$urlIndexHelper = UrlIndexHelper::getInstance();

					$urlIndexHelper->addIndexer($this->getKey());

					break;
				}
			}
		}
	}
}
