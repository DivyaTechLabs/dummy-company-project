<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Component\ComSellacious\Route\Traits;

defined('_JEXEC') or die;

/**
 * PreprocessRouteTrait
 *
 * @since   2.4.1
 */
trait PreprocessRouteTrait
{
	/**
	 * Get the supported layout names for this view
	 *
	 * @return  string[]
	 *
	 * @since   2.4.2
	 */
	abstract protected function getLayouts();

	/**
	 * Generic method to preprocess a URL
	 * This will try to obtain the appropriate menu Itemid for the specific query
	 *
	 * @param   array  $query  An associative array of URL arguments
	 *
	 * @return  static
	 *
	 * @since   2.4.1
	 */
	public function preprocess(array &$query)
	{
		$link = $this->getViewLink($query);
		$lang = isset($query['lang']) ? $query['lang'] : '*';
		$keys = ['component_id' => $this->component->id, 'link' => $link, 'language' => [$lang, '*']];
		$item = $this->menu->getItems(array_keys($keys), array_values($keys), true);

		if (is_object($item))
		{
			$this->setActive($item);
		}
		else
		{
			$item = $this->menu->getDefault($lang);

			if (is_object($item))
			{
				$this->setActive($item);
			}
		}

		return $this;
	}

	/**
	 * Get the base URL for this view/layout
	 *
	 * @param   array $query
	 *
	 * @return  string
	 *
	 * @since   2.4.2
	 */
	protected function getViewLink(array $query)
	{
		$layout = isset($query['layout']) ? $query['layout'] : 'default';

		if ($layout === 'default' || !in_array($layout, $this->getLayouts()))
		{
			return "index.php?option={$this->component->option}&view={$this->name}";
		}
		else
		{
			return "index.php?option={$this->component->option}&view={$this->name}&layout={$layout}";
		}
	}
}
