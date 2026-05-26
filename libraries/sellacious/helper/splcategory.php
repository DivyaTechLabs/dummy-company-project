<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Media\Image\ImageHelper;

defined('_JEXEC') or die;

/**
 * Sellacious Special category helper.
 *
 * @since  1.0.0
 */
class SellaciousHelperSplCategory extends SellaciousHelperBase
{
	/**
	 * Get List of images for a given product, if no images are set an array containing one blank image is returned
	 *
	 * @param   int   $pk     Category id of the item
	 * @param   bool  $blank  Whether to return a blank (placeholder) image in case no matching images are found
	 *
	 * @return  string[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.6.0
	 */
	public function getImages($pk, $blank = true)
	{
		$images = ImageHelper::getImages('splcategories', $pk);
		$paths  = [];

		foreach ($images as $image)
		{
			$paths[] = $image->getUrl();
		}

		$pFiles = $this->helper->media->getFilesFromPattern('splcategories', 'images', array($this, 'replaceKeys'), array($pk));

		foreach ($pFiles as $file)
		{
			$paths[] = $this->helper->media->getURL($file->path);
		}

		if (count($paths) == 0 && $blank)
		{
			$paths[] = $this->helper->media->getBlankImage(true);
		}

		return $paths;
	}

	/**
	 * Generate style declaration for given special category
	 *
	 * @param   string  $selector  CSS selector prefix to '.spl-cat-NN' base selector
	 * @param   mixed   $catId     Category id or array of Ids, null to use all special categories
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getCss($selector = '', $catId = null)
	{
		$css     = array();
		$filters = array('list.select' => 'a.id, a.params');

		if ($catId)
		{
			$filters['id'] = (int) $catId;
		}

		$records = $this->loadObjectList($filters);

		foreach ($records as $record)
		{
			$params = new Registry($record->params);

			// New or old format?
			$styles = $params->get('styles', $params);
			$style  = array();

			foreach ($styles as $prop => $value)
			{
				$style[] = "\t{$prop}: {$value};";
			}

			$css[] = sprintf("\n%s.spl-cat-%s {\n%s\n}", $selector, $record->id, implode($style));
		}

		return implode($css);
	}

	/**
	 * Replace short-code from path
	 *
	 * @param   string  $path   File path
	 * @param   int     $catid  Category id
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   1.6.0
	 */
	public function replaceKeys($path, $catid)
	{
		// %category_id% | %category_title% | %category_alias%
		$p = explode(',', 'category_id,category_title,category_alias');

		preg_match_all('#%(.*?)%#i', strtolower($path), $matches, PREG_SET_ORDER);

		$keys  = ArrayHelper::getColumn($matches, 1);
		$pKeys = array_intersect($p, $keys);

		if (count($pKeys))
		{
			$filter = array(
				'list.select' => 'a.id AS category_id, a.title AS category_title, a.path AS category_alias',
				'id'          => $catid,
			);

			$obj = $this->loadObject($filter);

			foreach ($pKeys as $key)
			{
				$path = str_ireplace("%$key%", $obj ? $obj->$key : '', $path);
			}
		}

		if (strtoupper(JFile::stripExt(basename($path))) != '%RANDOM%')
		{
			$path = str_ireplace("%RANDOM%", '*', $path);
		}

		return $path;
	}
}
