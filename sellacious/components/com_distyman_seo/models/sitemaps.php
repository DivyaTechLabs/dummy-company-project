<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/**
 * Sellacious model.
 *
 * @since   2.4.5
 */
class DistymanSeoModelSitemaps extends SellaciousModelList
{
	/**
	 * @var  string
	 *
	 * @since   2.4.5
	 */
	protected $option = 'com_distyman_seo';

	/**
	 * The constructor method
	 *
	 * @param   array  $config  The config array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.5
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'filename',
				'urls_count',
				'filesize',
				'modified_at'
			);
		}

		parent::__construct($config);
	}


	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return  JDatabaseQuery
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.5
	 */
	protected function getListQuery()
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select(array('a.*'))
			->from($db->qn('#__distyman_seo_sitemaps', 'a'))
			->where('expired = 0');

		$ordering = $this->getState('list.fullordering', '');

		if (trim($ordering))
		{
			$query->order($db->escape($ordering));
		}

		return $query;
	}

	/**
	 * Process list items and add submission results
	 *
	 * @param   stdClass[]  $items
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.5.1
	 */
	public function processList($items)
	{
		$items    = parent::processList($items);
		$db       = $this->getDbo();
		$idsQuery = $db->getQuery(true);

		$idsQuery ->select(array('MAX(a.id)'))
			->from($db->qn('#__distyman_seo_sitemap_submissions', 'a'))
			->where('a.sitemap_id IN ('. implode(',', $db->q(ArrayHelper::getColumn($items, 'id'))) . ')')
			->group('a.sitemap_id');

		$query = $db->getQuery(true);

		$query->select(array('a.*'))
			->from($db->qn('#__distyman_seo_sitemap_submissions', 'a'))
			->where('a.id IN (' . $idsQuery . ')');

		$res = $db->setQuery($query)->loadObjectList();

		$submissions = [];

		foreach ($res as $submission)
		{
			$submissions[$submission->sitemap_id] = $submission;
		}

		foreach ($items as $item)
		{
			$item->submitted_at     = $submissions[$item->id]->submitted_at;
			$item->submitted_status = $submissions[$item->id]->submitted_status;
			$item->status           = $submissions[$item->id]->status;
			$item->errors           = $submissions[$item->id]->errors;

			$config     = ConfigHelper::getInstance('com_distyman_seo');
			$taxonomies = json_decode($item->taxonomies, true);

			$priorities = [];
			$ptooltips  = [];
			$freq       = [];
			$ftooltips  = [];

			if (is_array($taxonomies) && count($taxonomies) > 0 )
			{
				foreach ($taxonomies as $taxonomy)
				{
					$f  = $config->get(sprintf('%s.sitemaps.change_frequency', $taxonomy), 'daily');
					$p  = $config->get(sprintf('%s.sitemaps.priority', $taxonomy));
					$p2 = $config->get(sprintf('%s.sitemaps.priority_page_2', $taxonomy));
					$ps = array_filter([$p, $p2]);

					sort($ps);

					array_push($priorities, ...$ps);
					$ptooltips[] = ucfirst($taxonomy)  . ': ' . implode(',', $ps);

					$freq[]      = ucfirst($f);
					$ftooltips[] = ucfirst($taxonomy)  . ': ' . ucfirst($f);
				}
			}

			$item->priorities         = $priorities;
			$item->priority_tooltips  = $ptooltips;
			$item->frequencies        = $freq;
			$item->frequency_tooltips = $ftooltips;
		}

		return $items;
	}
}
