<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Listing\ListingType;

use stdClass;

defined('_JEXEC') or die;

class AbstractListingType
{
	/**
	 * @var   int
	 *
	 * @since  2.4.0
	 */
	public $id;

	/**
	 * @var   string
	 *
	 * @since  2.4.0
	 */
	public $title;

	/**
	 * @var   int[]
	 *
	 * @since  2.4.0
	 */
	public $usergroups;

	/**
	 * @var   int
	 *
	 * @since  2.4.0
	 */
	public $parent_id;

	/**
	 * @var   string
	 *
	 * @since  2.4.0
	 */
	public $parent_title;

	/**
	 * @var   int[]
	 *
	 * @since  2.4.0
	 */
	public $parent_usergroups;

	/**
	 * @var   int[]
	 *
	 * @since  2.4.0
	 */
	protected $authorised_usergroups;

	/**
	 * AbstractListingType constructor.
	 *
	 * @param   stdClass  $record
	 *
	 * @since  2.4.0
	 */
	public function __construct(stdClass $record)
	{
		$groups1 = json_decode($record->usergroups);
		$groups2 = json_decode($record->parent_usergroups);

		$groups1 = $groups1 ? array_map('intval', $groups1) : array();
		$groups2 = $groups2 ? array_map('intval', $groups2) : array();

		$this->id                = (int) $record->id;
		$this->title             = (string) $record->title;
		$this->usergroups        = $groups1;
		$this->parent_id         = (int) $record->parent_id;
		$this->parent_title      = (string) $record->parent_title;
		$this->parent_usergroups = $groups2;
	}

	/**
	 * Get the effective authorised usergroups
	 *
	 * @return  int[]
	 *
	 * @since   2.4.0
	 */
	public function getAuthorisedGroups()
	{
		if ($this->authorised_usergroups === null)
		{
			if ($this->parent_usergroups)
			{
				if ($this->usergroups)
				{
					$this->authorised_usergroups = array_intersect($this->parent_usergroups, $this->usergroups);
				}
				else
				{
					$this->authorised_usergroups = $this->parent_usergroups;
				}
			}
			else
			{
				$this->authorised_usergroups = $this->usergroups;
			}
		}

		return $this->authorised_usergroups;
	}
}
