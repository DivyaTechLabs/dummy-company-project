<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Rajesh Lohar <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access.

namespace Sellacious\User\UserRole;

use Exception;
use JDatabaseDriver;
use Joomla\CMS\Factory;
use SellaciousHelper;
use stdClass;

defined('_JEXEC') or die;

/**
 * Seller Role class, provides information to perform task for autocomplete field
 *
 * @since  2.4.0
 */
class SellerRole extends AbstractUserRole
{
	/**
	 * Type of Users role
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	const ROLE_NAME = 'seller';

	/**
	 * Table name to fetch users list
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	const TABLE_NAME = '#__sellacious_sellers';

	/**
	 * Table name for seller's additional info
	 *
	 * @var   string
	 *
	 * @since   2.6.2
	 */
	const TABLE_NAME_ADDITIONAL = '#__sellacious_seller_additional_info';

	/**
	 * Records to update
	 *
	 * @var  stdClass[]
	 *
	 * @since   2.6.2
	 */
	protected array $records = [];

	/**
	 * Number of records to hold before updating. Zero value means no auto update.
	 *
	 * @var   integer
	 *
	 * @since   2.6.2
	 */
	protected int $flushSize = 1000;

	/**
	 * Record index to track how many records are currently appended
	 *
	 * @var   integer
	 *
	 * @since  2.6.2
	 */
	protected int $cursor;

	/**
	 * @var   JDatabaseDriver
	 *
	 * @since   2.6.2
	 */
	protected $dbo;

	/**
	 * Generate unique seller slug/alias from username
	 *
	 * @return  int
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public static function generateAliases(): int
	{
		$helper    = SellaciousHelper::getInstance();
		$sellerIds = $helper->seller->loadColumn(array('list.select' => 'a.id', 'alias' => ''));

		foreach ($sellerIds as $sellerId)
		{
			$seller = $helper->seller->getTable();

			$seller->load($sellerId);

			// Earlier we didn't have alias property so we need to regenerate it
			$seller->check();

			$seller->store();
		}

		return count($sellerIds);
	}

	/**
	 * Save seller additional information
	 *
	 * @param   integer  $userId  Seller user id
	 * @param   array    $data    Data to save
	 *
	 * @return  boolean
	 *
	 * @since   2.6.2
	 */
	public static function saveAdditionalInfo(int $userId, array $data): bool
	{
		$db     = Factory::getDbo();
		$info   = static::getAdditionalInfo($userId);
		$record = (object) $data;

		$record->user_id = $userId;

		if ($info)
		{
			return $db->updateObject(self::TABLE_NAME_ADDITIONAL, $record, ['user_id']);
		}
		else
		{
			return $db->insertObject(self::TABLE_NAME_ADDITIONAL, $record, 'id');
		}
	}

	/**
	 * Get Terms, Warranty and Testing data saved for seller
	 *
	 * @param   int  $userId  Seller user ID
	 *
	 * @return  stdClass|null
	 *
	 * @since   2.6.2
	 */
	public static function getAdditionalInfo(int $userId): ?stdClass
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.terms, a.warranty, a.testing_fee, a.testing_time, a.units_burnt_in_testing, a.testing_description')
			->from($db->qn(self::TABLE_NAME_ADDITIONAL, 'a'))
			->where('a.user_id = ' . $userId);

		return $db->setQuery($query)->loadObject();
	}

	/**
	 * Refresh total listings for each seller
	 *
	 * @param   integer|integer[]  $sellerUids  (Optional) Specific seller user ids
	 * @param   integer|integer[]  $productIds  (Optional) Specific Product Ids
	 *
	 * @return  void
	 *
	 * @since   2.6.2
	 */
	public static function refreshProductCount($sellerUids = [], $productIds = [])
	{
		$sellerUids = array_map('intval', array_filter((array) $sellerUids));
		$productIds = array_map('intval', array_filter((array) $productIds));

		static::refreshTotalProductsCount($sellerUids, $productIds);
	}

	/**
	 * Refresh total listings count for each seller
	 *
	 * @param   array  $sellerUids
	 * @param   array  $productIds
	 *
	 * @return  void
	 *
	 * @since   2.6.2
	 */
	protected static function refreshTotalProductsCount(array $sellerUids, array $productIds)
	{
		$obj = new self;
		$db  = $obj->getDbo();

		$obj->reset();

		if (!$sellerUids && !$productIds)
		{
			$obj->clearProductCount();
		}

		$query = $db->getQuery(true);

		$query->select('SUM(IF(psx.state = 1, 1, 0)) as product_count_active, SUM(1) as product_count_total, psx.seller_uid')
			->from('#__sellacious_product_sellers as psx')
			->innerJoin('#__sellacious_products as p ON p.id = psx.product_id AND p.state = 1')
			->group('psx.seller_uid');

		//TODO: We have to consider variant listings for this count

		if (count($sellerUids))
		{
			$query->where('psx.seller_uid IN (' . implode(',', $db->q($sellerUids)) . ')');
		}
		else
		{
			$query->where('psx.seller_uid > 0');
		}

		if ($productIds)
		{
			// On product update, count of all its seller need to be updated
			$subQuery = $db->getQuery(true)
				->select('seller_uid')
				->from($db->qn('#__sellacious_product_sellers'))
				->where(sprintf('product_id IN (%s)', implode(',', $productIds)));

			$query->where(sprintf('psx.seller_uid IN (%s)', (string) $subQuery));
		}

		$iterator = $db->setQuery($query)->getIterator();

		foreach ($iterator as $item)
		{
			$obj->appendToQueue($item);
		}

		$obj->flush();
	}

	
	/**
	 * Get database driver object
	 *
	 * @return   JDatabaseDriver
	 *
	 * @since   2.6.2
	 */
	protected function getDbo(): JDatabaseDriver
	{
		if (!$this->dbo)
		{
			$this->dbo = Factory::getDbo();
		}

		return $this->dbo;
	}

	/**
	 * Reset the queue
	 *
	 * @return  void
	 *
	 * @since   2.6.2
	 */
	protected function reset()
	{
		$this->records = array();
		$this->cursor  = 0;
	}

	
	/**
	 * Append a new record
	 *
	 * @param   stdClass  $record  Total products to which the seller is assigned
	 *
	 * @return  void
	 *
	 * @since   2.6.2
	 */
	protected function appendToQueue(stdClass $record)
	{
		$this->records[$record->seller_uid] = $record;

		$this->cursor++;

		// Flush data if the queue has reached the flush size
		if ($this->flushSize > 0 && $this->cursor >= $this->flushSize)
		{
			static::flush();
		}
	}

	/**
	 * Process the queued records
	 *
	 * @return  void
	 *
	 * @since   2.6.2
	 */
	protected function flush()
	{
		if (!$this->records)
		{
			return;
		}

		try
		{
			$userIds = array_keys($this->records);
			$db      = $this->getDbo();
			$query   = $db->getQuery(true)
				->update(self::TABLE_NAME);

			$case1 = '(CASE ';
			$case2 = '(CASE ';

			foreach ($this->records as $record)
			{
				$case1 .= sprintf('WHEN user_id = %d THEN %d ', $record->seller_uid, $record->product_count_active);
				$case2 .= sprintf('WHEN user_id = %d THEN %d ', $record->seller_uid, $record->product_count_total);
			}

			$case1 .= ' END)';
			$case2 .= ' END)';

			$query->set(sprintf('product_count_active = %s', $case1))
				->set(sprintf('product_count_total = %s', $case2))
				->where(sprintf('user_id IN (%s)', implode(',', $userIds)));

			$db->setQuery($query)->execute();

			$this->reset();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}
	}

	/**
	 * Clear product counts for all sellers
	 *
	 * @return  void
	 *
	 * @since   2.6.2
	 */
	protected function clearProductCount()
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->update(self::TABLE_NAME)
			->set(['product_count_active = 0', 'product_count_total = 0']);

		$db->setQuery($query)->execute();
	}
}
