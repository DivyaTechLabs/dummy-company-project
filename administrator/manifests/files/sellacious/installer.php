<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Sellacious\Config\ConfigHelper;

defined('JPATH_PLATFORM') or die;

/**
 * Class SellaciousInstallerScript
 *
 * @since   1.0.0
 */
class SellaciousInstallerScript
{
	/**
	 * @var  SimpleXMLElement
	 *
	 * @since   1.0.0
	 */
	protected $menu;

	/**
	 * @var  string
	 *
	 * @since   1.0.0
	 */
	protected $installDir;

	/**
	 * Method to run before an install/update/uninstall method.
	 * Used to warn user that core package needs to be installed first before installing this one.
	 *
	 * @param   string                 $type
	 * @param   JInstallerAdapterFile  $installer
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function preFlight($type, $installer)
	{
		$this->fixInstallTarget($installer);
	}

	/**
	 * Method to install the component.
	 * Used to mark installation records for backoffice extensions and create backoffice menu.
	 *
	 * @param   JInstallerAdapterFile  $installer
	 *
	 * @since   1.0.0
	 */
	public function install($installer)
	{
		// Install backoffice extensions
		$this->installSql();

		// Create menu items for backoffice
		$root = $installer->getParent()->getPath('source');
		$file = $root . '/sellacious/menu.xml';

		$this->rebuildMenu($file, true);

		// Todo: Provide a rollback mechanism by pushing appropriate step to the JInstallerAdapter
	}

	/**
	 * Called on update
	 *
	 * @param   JInstallerAdapterFile  $installer  The object responsible for running this script
	 *
	 * @return  boolean  True on success
	 *
	 * @since   1.0.0
	 */
	public function update($installer)
	{
		// Install missing backoffice extensions
		$this->installSql();

		$this->fixPriceDisplay();
		$this->moveBasicPriceToPsx();

		// Menu items for backoffice
		// After v1.5.0 we don't touch the menu as it is customisable by the user and we must not mess it up.

		return true;
	}

	/**
	 * Method to uninstall the component.
	 * Used to remove the sellacious backoffice files in case it is missed by Joomla uninstall handler.
	 *
	 * @param   JInstallerAdapterFile  $installer
	 *
	 * @since   1.0.0
	 */
	public function uninstall($installer)
	{
		// We allow renaming of 'sellacious' folder, let the un-installer know the current name.
		$this->fixInstallTarget($installer);

		$this->uninstallSql();
	}

	/**
	 * Rebuild backoffice menu from the xml
	 *
	 * @param   string  $file   The menu xml file to be loaded
	 * @param   bool    $clear  Whether to clear all the existing menu items before recreating them.
	 *
	 * @since   1.5.0
	 */
	public function rebuildMenu($file, $clear = false)
	{
		if (!file_exists($file))
		{
			return;
		}

		$menu = simplexml_load_file($file);

		if (!($menu instanceof SimpleXMLElement))
		{
			return;
		}

		// Make sure the target menu type exists
		$menuType = JTable::getInstance('MenuType');
		$menuType->load(array('menutype' => $menu['menutype']));

		// Client id is only available with J3.7+
		if ($menuType->get('client_id') != 2)
		{
			$type = array(
				'menutype'    => $menu['menutype'],
				'title'       => 'Sellacious Backoffice Menu',
				'description' => 'Menu for Sellacious Backoffice',
			);

			if (property_exists($menuType, 'client_id'))
			{
				$type['client_id'] = 2;
			}

			$menuType->bind($type);
			$menuType->check();
			$menuType->store();
		}

		if ($clear)
		{
			$db    = JFactory::getDbo();
			$query = $db->getQuery(true);
			$query->delete('#__menu')->where('menutype = ' . $db->q($menu['menutype']));

			$db->setQuery($query)->execute();
		}

		$this->createMenu($menu);
	}

	/**
	 * Create the menu for sellacious Backoffice
	 *
	 * @param   SimpleXMLElement  $menu       The menu node to process
	 * @param   array             $inherited  A menu table object for the parent menu reference
	 *
	 * @return  void
	 *
	 * @since  1.0.0
	 */
	protected function createMenu(SimpleXMLElement $menu, array $inherited = array())
	{
		// Merge given attributes from parent menu item into the current
		$menuAttr   = $menu->attributes();
		$properties = $inherited;

		// Merge doesn't work with attributes iterator
		foreach ($menuAttr as $key => $property)
		{
			$properties[$key] = (string) $property;
		}

		$attributes = $menu->xpath('attributes');
		$attributes = array_merge($properties, array_map('strval', (array) $attributes[0]));

		// If we have an id use it, else create the menu with given properties
		if (empty($attributes['id']))
		{
			/** @var  JTableMenu  $table */
			$table = JTable::getInstance('Menu');
			$keys  = array(
				'link'      => $attributes['link'],
				'client_id' => $attributes['client_id'],
			);

			if ($attributes['link'] == '' || $attributes['link'] == '#')
			{
				$keys['alias'] = $attributes['alias'];
			}

			$table->load($keys);

			if ($table->get('id'))
			{
				$attributes['id'] = $table->get('id');
			}

			if (isset($attributes['component']))
			{
				$component = JComponentHelper::getComponent($attributes['component']);

				$attributes['component_id'] = $component->id;

				unset($attributes['component']);
			}

			$table->bind($attributes);
			$table->setLocation($table->get('parent_id'), 'last-child');
			$table->check();
			$table->store();

			$attributes['id'] = $table->get('id');
		}

		$properties['parent_id'] = $attributes['id'];

		// Now create the child menu items for this menu item
		foreach ($menu->xpath('menu') as $child)
		{
			$this->createMenu($child, $properties);
		}
	}

	/**
	 * Get the base path for sellacious backend directory. Tries to automatically resolve and update any change in path
	 *
	 * @param   bool  $absolute  Whether to return an absolute physical path
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	protected function getAppPath($absolute = false)
	{
		static $appPath;

		// If sellacious directory is not already identified, evaluate it.
		if (!isset($appPath))
		{
			jimport('joomla.filesystem.folder');

			$folders = JFolder::folders(JPATH_SITE);

			foreach ($folders as $folder)
			{
				$filename = JPATH_SITE . '/' . $folder . '/sellacious.xml';

				if (file_exists($filename) && ($xml = simplexml_load_file($filename)) && ($xml instanceof SimpleXMLElement))
				{
					if ($xml['type'] == 'application' && strtolower($xml->name) == 'sellacious')
					{
						$appPath = $folder;

						break;
					}
				}
			}

			// WARNING: Make sure we are in a subdirectory, prevent accidental deletion of entire site root.
			if (strlen($appPath) == 0 || !is_dir(JPATH_SITE . '/' . $appPath))
			{
				$appPath = false;
			}
		}

		return $appPath ? ($absolute ? JPATH_SITE . '/' . $appPath : $appPath) : false;
	}

	/**
	 * Install extensions for the backoffice
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	protected function installSql()
	{
		$queries = array();

		$this->getExtensionInstall($queries);
		$this->getTemplateInstall($queries);
		$this->getModuleInstall($queries);

		$db = JFactory::getDbo();

		foreach ($queries as $query)
		{
			if ($query)
			{
				$db->setQuery($query)->execute();
			}
		}
	}

	/**
	 * Remove all SQL records that were inserted for this installation
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	protected function uninstallSql()
	{
		$queries = array();

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$queries[] = (string) $query->clear()->delete('#__extensions')->where('client_id = 2');
		$queries[] = (string) $query->clear()->delete('#__template_styles')->where('client_id = 2');
		$queries[] = (string) $query->clear()->delete('#__menu')->where('client_id = 2');
		$queries[] = (string) $query->clear()->delete('#__menu_types')->where("menutype = 'sellacious-menu'");
		$queries[] = (string) $query->clear()->delete('#__modules')->where('client_id = 2');
		$queries[] = (string) $query->clear()->delete('#__modules_menu')->where('moduleid NOT IN (SELECT id FROM #__modules)');

		foreach ($queries as $query)
		{
			$db->setQuery($query)->execute();
		}
	}

	/**
	 * Install backoffice extensions
	 *
	 * @param   array  $queries  The array to be populated
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	public function getExtensionInstall(array &$queries)
	{
		// Nowdoc tag XML_FORMAT is important for this file to be processed by build script
		$manifest = <<<'XML_FORMAT'
<extension>
	<author>Izhar Aazmi</author>
	<creationDate>July 17, 2025</creationDate>
	<copyright>Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.</copyright>
	<authorEmail>hello@codeacious.tech</authorEmail>
	<authorUrl>https://www.codeacious.tech</authorUrl>
	<version>2.6.2</version>
</extension>
XML_FORMAT;

		$mCache   = array();
		$manifest = simplexml_load_string($manifest);

		foreach ($manifest as $ek => $ev)
		{
			$mCache[$ek] = (string) $ev;
		}

		$mCache     = json_encode($mCache);
		$columns    = 'name, type, element, folder, client_id, enabled, access, protected, manifest_cache';
		$extensions = array(
			array('sellacious', 'template', 'sellacious', '', 2, 1, 1, 1, $mCache),
			array('mod_custom', 'module', 'mod_custom', '', 2, 1, 1, 1, $mCache),
			array('mod_login', 'module', 'mod_login', '', 2, 1, 1, 1, $mCache),
			array('mod_toolbar', 'module', 'mod_toolbar', '', 2, 1, 1, 1, $mCache),
			array('mod_smartymenu', 'module', 'mod_smartymenu', '', 2, 1, 2, 1, $mCache),
			array('mod_title', 'module', 'mod_title', '', 2, 1, 1, 1, $mCache),
			array('mod_breadcrumbs', 'module', 'mod_breadcrumbs', '', 2, 1, 1, 1, $mCache),
			array('mod_footer', 'module', 'mod_footer', '', 2, 1, 1, 1, $mCache),
		);

		$db      = JFactory::getDbo();
		$query   = $db->getQuery(true);
		$records = array();

		$query->select('extension_id')->from('#__extensions');

		foreach ($extensions as $extension)
		{
			$where = array(
				'type = ' . $db->q($extension[1]),
				'element = ' . $db->q($extension[2]),
				'folder = ' . $db->q($extension[3]),
				'client_id = ' . $db->q($extension[4]),
			);

			$query->clear('where')->where($where);
			$exists = $db->setQuery($query)->loadResult();

			if (!$exists)
			{
				$records[] = $extension;
			}
		}

		$queries[] = $this->getInsertQuery('#__extensions', $columns, $records);
	}

	/**
	 * Install backoffice template styles
	 *
	 * @param   array  $queries
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	protected function getTemplateInstall(array &$queries)
	{
		$columns = 'template, client_id, home, title';
		$styles  = array(
			array('sellacious', 2, 1, 'Sellacious - Backoffice'),
		);

		$db      = JFactory::getDbo();
		$query   = $db->getQuery(true);
		$records = array();

		$query->select('id')->from('#__template_styles');

		foreach ($styles as $style)
		{
			$where = array(
				'template = ' . $db->q($style[0]),
				'client_id = ' . $db->q($style[1]),
			);

			$query->clear('where')->where($where);
			$exists = $db->setQuery($query)->loadResult();

			if (!$exists)
			{
				$records[] = $style;
			}
		}

		$queries[] = $this->getInsertQuery('#__template_styles', $columns, $records);
	}

	/**
	 * Install backoffice modules
	 *
	 * @param   array  $queries  The array to be populated
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	protected function getModuleInstall(array &$queries)
	{
		$columns = 'title, content, ordering, position, published, module, access, showtitle, params, client_id, language';
		$modules = array(
			array('Title', '', 1, 'title', 1, 'mod_title', 1, 1, '', 2, '*'),
			array('Toolbar', '', 1, 'toolbar', 1, 'mod_toolbar', 1, 1, '', 2, '*'),
			array('Smarty Menu', '', 1, 'menu', 1, 'mod_smartymenu', 1, 0, '{"menutype":"sellacious-menu","layout":"_:default","moduleclass_sfx":"","cache":"0","module_tag":"div","bootstrap_size":"0","header_tag":"h3","header_class":"","style":"0"}', 2, '*'),
			array('Breadcrumbs', '', 1, 'ribbon-left', 1, 'mod_breadcrumbs', 1, 1, '{"moduleclass_sfx":"","showHome":"1","homeText":"","showComponent":"1","separator":"","cache":"1","cache_time":"900","cachemode":"itemid"}', 2, '*'),
			array('Footer', '', 1, 'footer', 1, 'mod_footer', 1, 1, '{"moduleclass_sfx":""}', 2, '*'),
		);

		$db      = JFactory::getDbo();
		$query   = $db->getQuery(true);
		$records = array();

		$query->select('id')->from('#__modules');

		foreach ($modules as $module)
		{
			$where = array(
				'module = ' . $db->q($module[5]),
				'client_id = ' . $db->q($module[9]),
			);

			$query->clear('where')->where($where);
			$exists = $db->setQuery($query)->loadResult();

			if (!$exists)
			{
				$records[] = $module;
			}
		}

		$query = $this->getInsertQuery('#__modules', $columns, $records);

		if ($query)
		{
			$queries[] = $query;

			$subQuery  = $db->getQuery(true)->select('id, 0')->from('#__modules')->where('client_id = 2');
			$queries[] = 'INSERT IGNORE ' . 'INTO #__modules_menu (moduleid, menuid) ' . (string) $subQuery;
		}
	}

	/**
	 * Get insert query for the table with given column names and data rows
	 *
	 * @param   string  $table    The table name
	 * @param   mixed   $columns  The comma separated column names, or an array of column names
	 * @param   array   $records  The data rows
	 *
	 * @return  string  The insert query
	 *
	 * @since   1.0.0
	 */
	protected function getInsertQuery($table, $columns, $records)
	{
		if (count($records))
		{
			$db    = JFactory::getDbo();
			$query = $db->getQuery(true);

			$query->insert($table)->columns($columns);

			foreach ($records as $record)
			{
				$query->values(implode(', ', $db->q($record)));
			}

			return $query;
		}

		return false;
	}

	/**
	 * We allow renaming of 'sellacious' folder, let the un-installer know the current name.
	 *
	 * @param   JInstallerAdapterFile  $installer
	 *
	 * @since   1.5.2
	 */
	protected function fixInstallTarget($installer)
	{
		try
		{
			$xml = $installer->getManifest();

			if ($installDir = $this->getAppPath(false))
			{
				foreach ($xml->fileset->files as $file)
				{
					if (strpos($file['target'], 'sellacious/') === 0 || $file['target'] == 'sellacious')
					{
						$file['target'] = $installDir . substr($file['target'], strlen('sellacious'));
					}
				}
			}
		}
		catch (Exception $e)
		{
		}
	}

	/**
	 * Since `v2.4.0` we use `pricing_types`. The `pricing_model` and `price_display` are deprecated
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function fixPriceDisplay()
	{
		try
		{
			if (!class_exists('SellaciousHelper'))
			{
				return;
			}

			$config = ConfigHelper::getInstance('com_sellacious');

			$pTypes = $config->get('pricing_types');
			$model  = $config->get('pricing_model');

			// If pricing_types is already set, nothing to do here.
			if  ($pTypes)
			{
				return;
			}

			$types   = array();
			$allowed = $config->getArray('allowed_price_display') ?: array(0, 1, 2, 3);

			if (in_array(0, $allowed))
			{
				switch ($model)
				{
					case 'flat':
						$types[] = 'flat';
						break;
					case 'basic':
						$types[] = 'flat';
						$types[] = 'basic';
						break;
					default:
					case 'advance':
						$types[] = 'flat';
						$types[] = 'basic';
						$types[] = 'dynamic';
						break;
				}
			}

			if (in_array(1, $allowed))
			{
				$types[] = 'call';
			}

			if (in_array(2, $allowed))
			{
				$types[] = 'email';
			}

			if (in_array(3, $allowed))
			{
				$types[] = 'queryform';
			}

			$db     = JFactory::getDbo();
			$query  = $db->getQuery(true);
			$values = array(($model === 'basic' || $model === 'flat') ? $model : 'dynamic', 'call', 'email', 'queryform');

			foreach ($values as $pd => $pt)
			{
				$query->clear();
				$query->update('#__sellacious_product_sellers')
				      ->set('pricing_type = ' . $db->q($pt))
				      ->where('price_display = ' . $db->q($pd));

				// Only update what is not already set
				$query->where('pricing_type = ' . $db->q(''));

				$db->setQuery($query)->execute();
			}

			$config->set('pricing_types', $types);
			$config->set('pricing_model', null);
			$config->set('allowed_price_display', null);

			$config->store();
		}
		catch (Exception $e)
		{
			try
			{
				$app = JFactory::getApplication();
				$app->enqueueMessage('Could not update pricing types settings. Please do it manually from the settings page in sellacious.', 'warning');
			}
			catch (Exception $e)
			{
			}
		}
	}

	/**
	 * Method to move flat and basic prices to psx table, we use prices table only for dynamic prices now
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function moveBasicPriceToPsx()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		// This part may take a very long time, but must be allowed to finish.
		set_time_limit(0);
		ignore_user_abort(true);

		$query->select('SUM(psx.product_price) AS total, COUNT(psx.id) AS num')
			->from($db->qn('#__sellacious_product_sellers', 'psx'))
			->where("(psx.pricing_type = 'flat' OR psx.pricing_type = 'basic')");

		try
		{
			$row = $db->setQuery($query)->loadObject();

			if (!$row || $row->num <= 0 || $row->total >= CURRENCY_PRECISION)
			{
				return;
			}

			// Copy to psx table
			$query->clear();
			$query->update($db->qn('#__sellacious_product_sellers', 'psx'))
				->join('inner', $db->qn('#__sellacious_product_prices', 'pp') . ' USING (product_id, seller_uid)')
				->where("(psx.pricing_type = 'flat' OR psx.pricing_type = 'basic')")
				->set('psx.cost_price = pp.cost_price')
				->set('psx.margin = pp.margin')
				->set('psx.margin_type = pp.margin_type')
				->set('psx.list_price = pp.list_price')
				->set('psx.calculated_price = pp.calculated_price')
				->set('psx.ovr_price = pp.ovr_price')
				->set('psx.product_price = pp.product_price');

			$db->setQuery($query)->execute();

			// Clear from prices table
			$query = <<<SQL
DELETE pp FROM `#__sellacious_product_prices` AS pp
INNER JOIN `#__sellacious_product_sellers` AS psx
WHERE pp.product_id=psx.product_id
  AND pp.seller_uid=psx.seller_uid
  AND (psx.pricing_type = 'flat' OR psx.pricing_type = 'basic');
SQL;

			$db->setQuery($query)->execute();
		}
		catch (Exception $e)
		{
			JLog::add('Failed to migrate flat prices and basic prices.' . $e->getMessage(), JLog::ERROR, 'jerror');

			return;
		}
	}
}
