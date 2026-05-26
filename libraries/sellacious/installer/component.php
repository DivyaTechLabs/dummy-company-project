<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

/**
 * Installer script base class for sellacious component.
 *
 * @since   1.5.0
 */
class SellaciousInstallerComponent extends SellaciousInstallerAdapter
{
	/**
	 * The old manifest file for use during an update/uninstall
	 *
	 * @var   SimpleXMLElement
	 *
	 * @since   1.5.0
	 */
	protected $oldManifest;

	/**
	 * Runs just before any installation action is preformed on the component.
	 * Verifications and pre-requisites should run in this function.
	 *
	 * @param   string      $type       Type of PreFlight action. Possible values are: install, update, discover_install
	 * @param   JInstaller  $installer  Parent object calling object.
	 *
	 * @return  void
	 *
	 * @since   1.5.0
	 */
	public function preflight($type, $installer)
	{
		if ($type == 'update')
		{
			$this->loadOldManifest($installer);
		}
	}

	/**
	 * Runs right after any installation action is preformed on the component.
	 *
	 * @param   string      $type       Type of PostFlight action. Possible values are: install, update, discover_install
	 * @param   JInstaller  $installer  Parent object calling object.
	 *
	 * @return  void
	 *
	 * @since   1.5.0
	 */
	public function postflight($type, $installer)
	{
	}

	/**
	 * This method is called after a component is installed.
	 *
	 * @param   JInstaller  $installer  Parent object calling this method.
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since   1.5.0
	 */
	public function install($installer)
	{
		try
		{
			$this->copyFiles($installer);

			parent::install($installer);
		}
		catch (Exception $e)
		{
			throw new RuntimeException(
				JText::sprintf('Failed to update component files while running a component %s. %s', JText::_('JLIB_INSTALLER_INSTALL'))
			);
		}
	}

	/**
	 * This method is called after a component is uninstalled.
	 *
	 * @param   JInstaller  $installer  Parent object calling this method.
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since   1.5.0
	 */
	public function uninstall($installer)
	{
		try
		{
			$this->loadOldManifest($installer);

			$this->removeFiles($installer);

			parent::uninstall($installer);
		}
		catch (Exception $e)
		{
			throw new RuntimeException(
				JText::sprintf('Failed to update component files while running a component %s. %s', JText::_('JLIB_INSTALLER_UNINSTALL'))
			);
		}
	}

	/**
	 * This method is called after a component is updated.
	 *
	 * @param   JInstaller  $installer  Parent object calling object.
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since   1.5.0
	 */
	public function update($installer)
	{
		try
		{
			$this->removeFiles($installer);

			$this->copyFiles($installer);

			parent::update($installer);
		}
		catch (Exception $e)
		{
			throw new RuntimeException(
				JText::sprintf('Failed to update component files while running a component %s. %s', JText::_('JLIB_INSTALLER_UPDATE'), $e->getMessage())
			);
		}
	}

	/**
	 * Copy the new files to relevant folders
	 *
	 * @param   JInstaller  $installer  Parent object calling object
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.0
	 */
	protected function copyFiles($installer)
	{
		$manifest = $installer->getManifest();

		if (!$manifest instanceof SimpleXMLElement)
		{
			return;
		}

		if ($manifest->sellacious->files instanceof SimpleXMLElement)
		{
			foreach ($manifest->sellacious->files as $files)
			{
				$destination = (string) $files['destination'] ?: 'components/' . $installer->get('element');
				$destination = JPATH_ROOT . '/' . JPATH_SELLACIOUS_DIR . '/' . $destination;

				if (false === $this->createFiles($destination, $files, $installer))
				{
					throw new RuntimeException('Error copying component files');
				}
			}
		}

		if ($manifest->layouts instanceof SimpleXMLElement)
		{
			foreach ($manifest->layouts as $layouts)
			{
				$destination = JPATH_ROOT . '/layouts/' . (string) $layouts['destination'];

				if (false === $this->createFiles($destination, $layouts, $installer))
				{
					throw new RuntimeException('Error copying layout files');
				}
			}
		}
	}

	/**
	 * Copy the component files to relevant folders
	 *
	 * @param   JInstaller  $installer  Parent object calling object
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.0
	 */
	protected function removeFiles($installer)
	{
		$manifest = $this->oldManifest;

		if (!$manifest instanceof SimpleXMLElement)
		{
			return;
		}

		if ($manifest->sellacious->files instanceof SimpleXMLElement)
		{
			foreach ($manifest->sellacious->files as $files)
			{
				$destination = (string) $files['destination'] ?: 'components/' . $installer->get('element');
				$destination = JPATH_ROOT . '/' . JPATH_SELLACIOUS_DIR . '/' . $destination;

				if (false === $this->deleteFiles($destination, $files, $installer))
				{
					throw new RuntimeException('Error deleting old component files');
				}
			}
		}

		if ($manifest->layouts instanceof SimpleXMLElement)
		{
			$destination = JPATH_ROOT . '/layouts/' . (string) $manifest->layouts['destination'];

			if (false === $this->deleteFiles($destination, $manifest->layouts, $installer))
			{
				throw new RuntimeException('Error deleting old layout files');
			}
		}
	}

	/**
	 * Method to load the old manifest file for processing update/uninstall
	 *
	 * @param   JInstaller  $installer
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadOldManifest($installer)
	{
		$path = $installer->get('parent')->getPath('extension_administrator');

		// Use a temporary instance due to side effects
		$tmp = new JInstaller;

		$tmp->setPath('source', $path);

		if ($tmp->findManifest() && ($manifest = $tmp->getManifest()))
		{
			$this->oldManifest = $manifest;
		}
	}

	/**
	 * Method to delete files from the existing installation
	 *
	 * @param   string            $destination  The target folder
	 * @param   SimpleXMLElement  $oldFiles     List of old files
	 * @param   JInstaller        $installer    Main installer instance
	 *
	 * @return  boolean  True on success
	 *
	 * @since   2.4.0
	 */
	protected function deleteFiles($destination, $oldFiles, $installer)
	{
		if ($oldFiles instanceof SimpleXMLElement)
		{
			$oldEntries = $oldFiles->children();

			if (count($oldEntries))
			{
				$deletions = $installer->get('parent')->findDeletedFiles($oldEntries, array());

				foreach ($deletions['folders'] as $deleted_folder)
				{
					if (is_dir($destination . '/' . $deleted_folder))
					{
						JFolder::delete($destination . '/' . $deleted_folder);
					}
				}

				foreach ($deletions['files'] as $deleted_file)
				{
					if (is_file($destination . '/' . $deleted_file))
					{
						JFile::delete($destination . '/' . $deleted_file);
					}
				}
			}
		}

		return true;
	}

	/**
	 * Method to parse through a files element of the installation manifest and take appropriate action.
	 *
	 * @param   string            $destination  The target folder
	 * @param   SimpleXMLElement  $newFiles     The XML node to process
	 * @param   JInstaller        $installer    Main installer instance
	 *
	 * @return  boolean  True on success
	 *
	 * @since   1.5.0
	 */
	protected function createFiles($destination, $newFiles, $installer)
	{
		$source = $installer->get('parent')->getPath('source') . '/' . (string) $newFiles['folder'];

		if (!file_exists($source))
		{
			return false;
		}

		$copyFiles = array();

		foreach ($newFiles->children() as $file)
		{
			$path = array();

			$path['src']  = $source . '/' . $file;
			$path['dest'] = $destination . '/' . $file;
			$path['type'] = ($file->getName() == 'folder') ? 'folder' : 'file';

			// We need to ensure that the folder we are copying our file to exists
			if (basename($path['dest']) != $path['dest'])
			{
				$dir = dirname($path['dest']);

				if (!JFolder::create($dir))
				{
					JLog::add(JText::sprintf('JLIB_INSTALLER_ERROR_CREATE_DIRECTORY', $dir), JLog::WARNING, 'jerror');

					return false;
				}
			}

			// Add the file to the copy files array
			$copyFiles[] = $path;
		}

		return $installer->get('parent')->copyFiles($copyFiles);
	}
}
