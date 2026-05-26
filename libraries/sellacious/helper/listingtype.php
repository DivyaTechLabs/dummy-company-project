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
use Joomla\Utilities\ArrayHelper;
use Sellacious\User\User;

defined('_JEXEC') or die;

/**
 * Sellacious helper
 *
 * @since   2.4.0
 *
 * @deprecated   Use Sellacious\Listing\ListingType\ListingTypeHelper
 */
class SellaciousHelperListingType extends SellaciousHelperBase
{
	/**
	 * Method to get listing types
	 *
	 * @param   int   $sellerUid  If seller user id is provided, it will check access to each listing type
	 * @param   bool  $onlyIds    Whether to only fetch ids
	 *
	 * @return  stdClass[]|int[]
	 *
	 * @since   2.4.0
	 *
	 * @deprecated   Use Sellacious\Listing\ListingType\ListingTypeHelper
	 */
	public function getListingTypes($sellerUid = null, $onlyIds = false)
	{
		$filters = array();

		try
		{
			$filters['list.where'][] = 'a.state = 1 AND a.level = 1 AND a.type = ' . $this->db->q('listing');
			$filters['list.order']   = 'a.lft ASC';

			$listingTypes = $this->loadObjectList($filters);

			foreach ($listingTypes as $key => $listingType)
			{
				if ($sellerUid > 0)
				{
					$user   = User::getInstance($sellerUid);
					$groups = $user->getAuthorisedGroups();

					$usergroups = isset($listingType->usergroups) ? json_decode($listingType->usergroups) : array();

					if (!empty($usergroups) && empty(array_intersect($usergroups, $groups)) && !$user->authorise('app.admin'))
					{
						unset($listingTypes[$key]);
					}
				}

				$this->helper->translation->translateRecord($listingType, 'sellacious_listing_types');
			}

			if ($onlyIds)
			{
				$listingTypes = ArrayHelper::getColumn($listingTypes, 'id');
			}
		}
		catch (Exception $e)
		{
			$listingTypes = array();

			JLog::add($e->getMessage(), JLog::WARNING);
		}

		return $listingTypes;
	}

	/**
	 * Method to get item conditions for a listing type
	 *
	 * @param   int   $listingTypeId  Id of the Listing type
	 * @param   bool  $idsOnly        Whether to only get item condition ids
	 * @param   bool  $translate      Whether to translate results or provide translations separately
	 * @param   bool  $onlyActive     Whether to get only published results
	 *
	 * @return  stdClass[]|int[]
	 *
	 * @since   2.4.0
	 *
	 * @deprecated   Use Sellacious\Listing\ListingType\ListingTypeHelper
	 */
	public function getItemConditions($listingTypeId, $idsOnly = false, $translate = false, $onlyActive = false)
	{
		$filters = array(
			'list.select' => 'a.id, a.title, a.state',
			'list.where'  => array(
				'a.parent_id = ' . (int) $listingTypeId,
				'a.type = ' . $this->db->q('item_condition')
			),
			'list.order'  => 'a.lft ASC'
		);

		if ($onlyActive)
		{
			$filters['list.where'][] = 'a.state = 1';
		}

		if ($idsOnly)
		{
			return $this->loadColumn($filters);
		}

		$itemConditions = $this->loadObjectList($filters);

		if ($translate)
		{
			foreach ($itemConditions as $itemCondition)
			{
				$this->helper->translation->translateRecord($itemCondition, 'sellacious_listing_types');
			}
		}

		return $itemConditions;
	}

	/**
	 * Method to get listing type title from id
	 *
	 * @param   int  $id
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 *
	 * @deprecated   Use Sellacious\Listing\ListingType\ListingTypeHelper
	 */
	public function getTitleById($id)
	{
		if ($id < 2)
		{
			return '';
		}

		$filters = array(
			'list.select' => 'a.title',
			'id'          => (int) $id,
			'state'       => 1
		);

		$title = $this->loadResult($filters);

		$this->helper->translation->translateValue($id, 'sellacious_listing_types', 'title', $title);

		return $title;
	}

	/**
	 * Method to get listing type id from title
	 *
	 * @param   string  $title     Title of the listing type
	 * @param   bool    $parentId  Parent id
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 *
	 * @deprecated   Use Sellacious\Listing\ListingType\ListingTypeHelper
	 */
	public function getIdByTitle($title, $parentId = null)
	{
		$filters = array(
			'list.select' => 'a.id',
			'title'       => $title,
			'state'       => 1
		);

		if ($parentId > 0)
		{
			$filters['parent_id'] = (int) $parentId;
		}

		return (int) $this->loadResult($filters);
	}
}
