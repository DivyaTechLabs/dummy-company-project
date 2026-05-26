<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Joomla\Component\ComSpPageBuilder\SEO\Indexing\Pages\SpPage;

use Exception;
use JMenu;
use JUri;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Url\AbstractIndexUrl;
use Sellacious\SEO\Indexing\Url\ItemUrlTrait;
use stdClass;

/**
 * Class to handle an SP page builder Pages url
 * Build an object with sef and non-sef links and last modified and no-index values for a single SP page builder Page
 *
 * @package     Sellacious
 *
 * @since       2.4.4
 */
class SpPageIndexUrl extends AbstractIndexUrl
{
	/**
	 * Each page corresponds to a specific sp page builder page item
	 */
	use ItemUrlTrait;

	/**
	 * The page id
	 *
	 * @var    stdClass
	 *
	 * @since  2.4.4
	 */
	protected $pageId;

	/**
	 * Constructor method
	 *
	 * @param   AbstractUrlIndexer  $indexer  The indexer
	 * @param   string              $pageId   The article
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function __construct(AbstractUrlIndexer $indexer, $pageId)
	{
		$this->pageId  = $pageId;

		$menu = JMenu::getInstance('site');

		$url = 'index.php?option=com_sppagebuilder&view=page&id=' . $pageId;

		// Loop through the menu items
		foreach ($menu->getItems('component', 'com_sppagebuilder') as $item)
		{
			if ($item->query['view'] === 'page' && $item->query['id'] == $this->pageId)
			{
				$url = $url . '&Itemid=' . $item->id;

				break;
			}
		}

		$uri = new JUri($url);

		parent::__construct($indexer, $uri, 'id:' . $pageId);
	}

	/**
	 * Method to get the state of the record
	 *
	 * @return  boolean
	 *
	 * @since   2.4.4
	 */
	public function isActive()
	{
		return $this->record && $this->record->published == 1;
	}

	/**
	 * Method to get the last modified date
	 *
	 * @return  string
	 *
	 * @since   2.4.4
	 */
	protected function calculateUpdatedAt()
	{
		return $this->record ? max($this->record->created_on, $this->record->modified) : '';
	}
}
