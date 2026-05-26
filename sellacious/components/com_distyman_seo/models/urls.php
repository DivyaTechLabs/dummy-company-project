<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// no direct access
defined('_JEXEC') or die;

use Sellacious\SEO\SeoFactory;
use Sellacious\SEO\Sitemap\SitemapBuilder;

/**
 * Sellacious model.
 *
 * @since   2.4.6
 */
class DistymanSeoModelUrls extends SellaciousModelList
{
	/**
	 * @var  string
	 *
	 * @since   2.4.6
	 */
	protected $option = 'com_distyman_seo';

	/**
	 * The constructor method
	 *
	 * @param   array  $config  The config array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.6
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'noindex',
				'paginated',
				'created_at',
				'updated_at',
				'expired',
				'expired_at'
			);
		}

		parent::__construct($config);
	}

	/**
	 * Method to auto-populate the model state.
	 *
	 * This method should only be called once per instantiation and is designed
	 * to be called on the first call to the getState() method unless the model
	 * configuration flag to ignore the request is set.
	 *
	 * Note. Calling getState in this method will result in recursion.
	 *
	 * @param   string  $ordering   An optional ordering field.
	 * @param   string  $direction  An optional direction (asc|desc).
	 *
	 * @return  void
	 *
	 * @since   2.5.5
	 */
	protected function populateState($ordering = null, $direction = null)
	{
		parent::populateState($ordering, $direction);

		if ($this->app->input->getCmd('layout') === 'history')
		{
			$this->state->set('history.url_id', $this->app->input->getInt('url_id'));
		}
	}

	/**
	 * Get the filter form
	 *
	 * @param   array    $data      Form data
	 * @param   boolean  $loadData  Load current data
	 *
	 * @return  JForm|boolean  The JForm object or false
	 *
	 * @since   2.5.5
	 */
	public function getFilterForm($data = array(), $loadData = true)
	{
		$form = parent::getFilterForm($data, $loadData);

		if ($form instanceof JForm && $this->getState('history.url_id'))
		{
			$form->removeField('indexability', 'filter');
			$form->removeField('canonical', 'filter');
			$form->removeField('context', 'filter');
			$form->removeField('paginated', 'filter');
			$form->removeField('expired', 'filter');
			$form->removeField('is_home', 'filter');
			$form->removeField('sitemap', 'filter');
		}

		return $form;
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return  JDatabaseQuery
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.6
	 */
	protected function getListQuery()
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($this->getState('list.select', 'a.*, s.filename'))
			->from($db->qn('#__distyman_seo_urls', 'a'))
			->join('left', '#__distyman_seo_sitemaps as s ON s.id = a.sitemap_id');

		$search = $this->getState('filter.search');

		if ($search)
		{
			$query->where('a.sef_url LIKE ' . $db->q('%' . $search . '%'));
		}

		$hid = $this->getState('history.url_id');

		if ($hid)
		{
			$query->join('left', $db->qn('#__distyman_seo_urls', 'b') . ' ON a.unique_key = b.unique_key AND a.context = b.context');
			$query->where('b.id = ' . (int) $hid);
			$query->group(['a.id']);

			$query->order('a.created_at DESC');
		}
		else
		{
			$this->applyFilters($query);

			$query->select('COUNT(b.id) AS versions');
			$query->join('left', $db->qn('#__distyman_seo_urls', 'b') . ' ON a.unique_key = b.unique_key AND a.context = b.context');
			$query->group(['a.id']);

			$ordering = $this->getState('list.fullordering', '');

			if (trim($ordering))
			{
				$query->order($db->escape($ordering));
			}
		}

		return $query;
	}

	/**
	 * Apply filters to the given list query
	 *
	 * @param   JDatabaseQuery  $query
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.5
	 */
	protected function applyFilters($query): void
	{
		$db = $this->getDbo();

		$indexability = $this->getState('filter.indexability', '');

		if ($indexability !== '')
		{
			$query->where('a.noindex = ' . (int) $indexability);
		}

		$canonical = $this->getState('filter.canonical', '');

		if ($canonical !== '')
		{
			$query->where('a.noindex = ' . (int) $canonical);
		}

		$context = $this->getState('filter.context', '');

		if ($context != '')
		{
			$query->where('a.context = ' . $db->q($context));
		}

		$paginated = $this->getState('filter.paginated', '');

		if ($paginated !== '')
		{
			$query->where('a.paginated = ' . (int) $paginated);
		}

		$expired = $this->getState('filter.expired', 0);

		if ($expired !== '2')
		{
			$query->where('a.expired = ' . (int) $expired);
		}

		$isHome = $this->getState('filter.is_home');

		if ($isHome == 1)
		{
			$builder = SitemapBuilder::getInstance();

			$query->where('a.sef_url = ' . $db->q($builder->getHomeUrl()));
		}

		$sitemap = $this->getState('filter.sitemap', 'all');

		if ($sitemap != 'all')
		{
			$query->where('a.sitemap_id = ' . (int) $sitemap);
		}
	}

	/**
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   2.4.6
	 */
	public function getUrlsCountQuery()
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select('COUNT(id) AS all_urls')
			->from('#__distyman_seo_urls')
			->where('expired = 0');

		return $query;
	}

	/**
	 * Method to get the count of URLs
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.6
	 */
	public function getUrlCounts()
	{
		$count    = [];
		$indexers = SeoFactory::getIndexers();

		foreach ($indexers as $name => $ignored)
		{
			$indexer = SeoFactory::getIndexer($name);

			if (isset($count[$indexer->getTaxonomy()]))
			{
				$count[$indexer->getTaxonomy()]['value'] += $indexer->getUrlCount();
			}
			else
			{
				$count[$indexer->getTaxonomy()] = ['label' => $indexer->getCountLabel(), 'value' => $indexer->getUrlCount()];
			}
		}

		$count['product']['value']      = $count['product']['value'] + $count['variant']['value'];
		$count['category']['value']     = $count['category']['value'] + $count['categories']['value'];
		$count['manufacturer']['value'] = $count['manufacturer']['value'] + $count['manufacturers']['value'];
		$count['seller']['value']       = $count['seller']['value'] + $count['sellers']['value'];
		$count['statics']['value']      = $count['statics']['value'] + $count['product_search']['value'];

		unset($count['sellers']);
		unset($count['variant']);
		unset($count['categories']);
		unset($count['manufacturers']);
		unset($count['sellers']);
		unset($count['product_search']);

		$db    = $this->getDbo();
		$query = $this->getUrlsCountQuery();

		$query->where('noindex = 0');

		$indexCount     = $db->setQuery($query)->loadResult();
		$count['index'] = ['label' => JText::_('COM_DISTYMAN_SEO_URLS_COUNT_INDEX'), 'value' => $indexCount];

		$query = $this->getUrlsCountQuery();

		$query->where('noindex = 1');

		$noIndexCount     = $db->setQuery($query)->loadResult();
		$count['noindex'] = ['label' => JText::_('COM_DISTYMAN_SEO_URLS_COUNT_NOINDEX'), 'value' => $noIndexCount];

		return $count;
	}
}
