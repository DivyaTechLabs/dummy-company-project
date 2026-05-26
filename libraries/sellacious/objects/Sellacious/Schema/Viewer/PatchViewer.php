<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Protected License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Schema\Viewer;

use Sellacious\Schema\Sync\Patch\TablePatch;
use Sellacious\Schema\Sync\TableDiff;

/**
 * Class to render diff in a tabular format
 *
 * @since   2.6.0
 */
class PatchViewer
{
	/**
	 * The patch object
	 *
	 * @var   TablePatch
	 *
	 * @since   2.6.0
	 */
	protected TablePatch $patch;

	/**
	 * Constructor
	 *
	 * @param   TablePatch  $patch
	 *
	 * @since   2.6.0
	 */
	public function __construct(TablePatch $patch)
	{
		$this->patch = $patch;
	}

	/**
	 * Render differences in the specified tabular format
	 *
	 * @return  array
	 *
	 * @since   2.6.0
	 */
	public function render(): array
	{
		$items = [];

		foreach ($this->patch->getAll() as $diff)
		{
			switch ($diff->type)
			{
				case TableDiff::TABLE_EXTRA:
				case TableDiff::TABLE_MISSING:
					$item = [];
					break;

				case TableDiff::TABLE_ATTRIBUTE_MISMATCH:
					$item = [
						'attribute_name' => implode(', ', array_keys($diff->expected)),
						'expected'       => $diff->expected,
						'actual'         => $diff->actual,
					];
					break;

				case TableDiff::TABLE_INDEX_EXTRA:
					$item = [
						'field_name' => $diff->name,
						'actual'     => $diff->actual,
					];
					break;

				case TableDiff::TABLE_INDEX_MISSING:
				case TableDiff::TABLE_COLUMN_EXTRA:
				case TableDiff::TABLE_COLUMN_MISSING:
					$item = [
						'field_name' => $diff->name,
					];
					break;

				case TableDiff::TABLE_INDEX_ATTRIBUTE_MISMATCH:
				case TableDiff::TABLE_COLUMN_ATTRIBUTE_MISMATCH:
					$item = [
						'field_name'     => $diff->name,
						'attribute_name' => implode(', ', array_keys($diff->expected)),
						'expected'       => $diff->expected,
						'actual'         => $diff->actual,
					];
					break;

				case TableDiff::TABLE_INDEX_FIELD_MISMATCH:
					$item = [
						'field_name' => $diff->name,
						'expected'   => $diff->expected,
						'actual'     => $diff->actual,
					];
					break;
				default:
					continue 2;
			}

			$item['extension_name'] = $this->patch->getOwner();
			$item['table_name']     = $this->patch->getSchema()->name;
			$item['mismatch_type']  = $diff->type;

			$items[] = $item;
		}

		return $items;
	}
}
