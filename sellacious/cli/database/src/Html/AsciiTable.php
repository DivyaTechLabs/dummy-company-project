<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Distyman\Html;

use Exception;
use Joomla\Utilities\ArrayHelper;

/**
 * Utility class to render an ASCII table for a tabular data
 *
 * @since   2.5.5
 */
class AsciiTable
{
	/**
	 * An associative list of table name and the cell alignment for each
	 * Example: [col1 => 'L', col2 => 'R', ...'C']
	 *
	 * @var  array<string, string>
	 *
	 * @since   2.5.5
	 */
	private array $columns;

	/**
	 * The table rows
	 *
	 * @var  array
	 *
	 * @since   2.5.5
	 */
	private array $rows;

	/**
	 * Constructor accepts rows and alignment array
	 * [col1, col2, ...] - To use left alignment for all
	 * [col1 => 'L', col2 => 'R', ...'C'] To use specific alignment for each
	 *
	 * @param   array  $columns  Array specifying table columns
	 *
	 * @since  2.5.5
	 */
	public function __construct(array $columns)
	{
		if (ArrayHelper::isAssociative($columns))
		{
			$this->columns = $columns;
		}
		else
		{
			$this->columns = array_fill_keys($columns, 'L');
		}
	}

	/**
	 * Set table rows
	 *
	 * @param   array  $rows
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since  2.5.5
	 */
	public function setRows(array $rows)
	{
		foreach ($rows as $i => $row)
		{
			if (count($row) !== count($this->columns))
			{
				throw new Exception('The number of values must match the columns count. Mismatch at row: ' . ($i + 1));
			}
		}

		$this->rows = $rows;
	}

	/**
	 * Generate the table
	 *
	 * @return  void
	 *
	 * @since  2.5.5
	 */
	public function generate(): string
	{
		$widths = $this->getWidths();
		$lines  = [];

		$lines[] = $this->formatDivider($widths);
		$lines[] = $this->formatRow(array_keys($this->columns), $widths);
		$lines[] = $this->formatDivider($widths);

		foreach ($this->rows as $row)
		{
			$lines[] = $this->formatRow($row, $widths);
		}

		$lines[] = $this->formatDivider($widths);

		return implode(PHP_EOL, $lines);
	}

	/**
	 * Get the suitable widths for each column to fit all the values in the table
	 *
	 * @return  array<string, int>
	 *
	 * @since  2.5.5
	 */
	private function getWidths(): array
	{
		$widths  = [];
		$columns = array_keys($this->columns);

		foreach ($columns as $index => $col)
		{
			$widths[$col] = max(strlen($col), ...array_map(fn($row) => strlen($row[$index]), $this->rows));
		}

		return $widths;
	}

	/**
	 * Print the divider row for the table with provided column widths
	 *
	 * @param   array<string, int>  $widths
	 *
	 * @return  string
	 *
	 * @since  2.5.5
	 */
	private function formatDivider(array $widths): string
	{
		return '|-' . implode('-|-', array_map(fn($w) => str_repeat('-', $w), $widths)) . '-|';
	}

	/**
	 * Print the data row for the table while filling up the provided column widths
	 *
	 * @param   array<string>       $row
	 * @param   array<string, int>  $widths
	 *
	 * @return  string
	 *
	 * @since  2.5.5
	 */
	private function formatRow(array $row, array $widths): string
	{
		$index = 0;
		$cells = [];

		foreach ($this->columns as $column => $alignment)
		{
			$cells[] = $this->alignText($row[$index], $widths[$column], $alignment);

			$index++;
		}

		return '| ' . implode(' | ', $cells) . ' |';
	}

	/**
	 * Format the cell content to fill specific width for given text alignment
	 *
	 * @param   string  $text
	 * @param   int     $width
	 * @param   string  $align
	 *
	 * @return  string
	 *
	 * @since  2.5.5
	 */
	private function alignText(string $text, int $width, string $align): string
	{
		switch (strtoupper($align))
		{
			case 'R':
				return str_pad($text, $width, ' ', STR_PAD_LEFT);
			case 'C':
				return str_pad($text, $width, ' ', STR_PAD_BOTH);
			case 'L':
			default:
				return str_pad($text, $width);
		}
	}
}
