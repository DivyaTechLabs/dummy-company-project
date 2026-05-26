<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Schema\Sync;

/**
 * Table diff meta record
 *
 * @property-read  string $name
 * @property-read  string $type
 * @property-read  mixed  $expected
 * @property-read  mixed  $actual
 *
 * @since   2.6.0
 */
class TableDiff
{
	const TABLE_MISSING = 'TABLE_MISSING';

	const TABLE_EXTRA = 'TABLE_EXTRA';

	const TABLE_ATTRIBUTE_MISMATCH = 'TABLE_ATTRIBUTE_MISMATCH';

	const TABLE_COLUMN_MISSING = 'TABLE_COLUMN_MISSING';

	const TABLE_COLUMN_EXTRA = 'TABLE_COLUMN_EXTRA';

	const TABLE_COLUMN_ATTRIBUTE_MISMATCH = 'TABLE_COLUMN_ATTRIBUTE_MISMATCH';

	const TABLE_INDEX_MISSING = 'TABLE_INDEX_MISSING';

	const TABLE_INDEX_EXTRA = 'TABLE_INDEX_EXTRA';

	const TABLE_INDEX_ATTRIBUTE_MISMATCH = 'TABLE_INDEX_ATTRIBUTE_MISMATCH';

	const TABLE_INDEX_FIELD_MISMATCH = 'TABLE_INDEX_FIELD_MISMATCH';

	/**
	 * Type of the difference
	 *
	 * @var   string
	 *
	 * @since   2.6.0
	 */
	protected string $type;

	/**
	 * Name of the relevant field or index for the difference
	 *
	 * @var   ?string
	 *
	 * @since   2.6.0
	 */
	protected ?string $name = null;

	/**
	 * Expected value relevant to the difference
	 *
	 * @var   ?string|array
	 *
	 * @since   2.6.0
	 */
	protected $expected;

	/**
	 * Actual current value relevant to the difference
	 *
	 * @var   ?string|array
	 *
	 * @since   2.6.0
	 */
	protected $actual;

	/**
	 * Constructor
	 *
	 * @param   string         $type
	 * @param   ?string        $name
	 * @param   ?string|array  $expected
	 * @param   ?string|array  $actual
	 *
	 * @since   2.6.0
	 */
	public function __construct(string $type, ?string $name = null, $expected = null, $actual = null)
	{
		$this->name     = $name;
		$this->type     = $type;
		$this->expected = $expected;
		$this->actual   = $actual;
	}

	/**
	 * Getter for object property
	 *
	 * @param   string  $name
	 *
	 * @return  mixed
	 *
	 * @since   2.6.0
	 */
	public function __get($name)
	{
		return $this->$name ?? null;
	}

	/**
	 * Getter for object properties as array
	 *
	 * @return  array
	 *
	 * @since   2.6.0
	 */
	public function toArray()
	{
		$value = [
			'type' => $this->type,
			'name' => $this->name,
		];

		if ($this->expected)
		{
			$value['expected'] = $this->expected;
		}

		if ($this->actual)
		{
			$value['actual'] = $this->actual;
		}

		return $value;
	}
}
