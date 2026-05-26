<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Barcode\Barcode;

use InvalidArgumentException;
use JText;

defined('_JEXEC') or die;

/**
 * Barcode type base class for all type of supported barcodes
 *
 * @since   2.4.0
 */
class ArbitraryBarcode extends AbstractBarcode
{
	/**
	 * Get a translatable label for the barcode type
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getLabel()
	{
		return JText::_('COM_SELLACIOUS_BARCODE_BARCODE_TYPE_ARBITRARY');
	}

	/**
	 * Check if the given value is valid for the barcode type
	 *
	 * @param   string  $value
	 * @param   bool    $strict
	 *
	 * @return  bool
	 *
	 * @throws  InvalidArgumentException
	 *
	 * @since   2.4.0
	 */
	public function validate($value, $strict = false)
	{
		return true;
	}

	/**
	 * Get normalised format of the given value for the barcode type
	 *
	 * @param   string  $value
	 *
	 * @return  string
	 *
	 * @throws  InvalidArgumentException
	 *
	 * @since   2.4.0
	 */
	public function normalise($value)
	{
		return $value;
	}
}
