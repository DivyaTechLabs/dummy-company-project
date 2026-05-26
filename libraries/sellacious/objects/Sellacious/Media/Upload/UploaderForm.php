<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Media\Upload;

use Exception;
use InvalidArgumentException;
use JFactory;
use JFile;
use Joomla\Utilities\ArrayHelper;
use JText;
use JUri;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\MediaHelper;
use SellaciousHelper;

defined('_JEXEC') or die;

/**
 * Sellacious media upload handler object from html form
 *
 * @since   2.4.0
 */
class UploaderForm
{
	/**
	 * The form control
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $control;

	/**
	 * The table name for media reference
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $tableName;

	/**
	 * The field context for media reference
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $context;

	/**
	 * The record id for media reference
	 *
	 * @var  int
	 *
	 * @since   2.4.0
	 */
	protected $recordId;

	/**
	 * The allowed file extensions
	 *
	 * @var  string[]
	 *
	 * @since   2.4.0
	 */
	protected $extensions = [];

	/**
	 * The remove/rename options as an object array / 2d array
	 *
	 * @var  array
	 *
	 * @since   2.4.0
	 */
	protected $options;

	/**
	 * Handle the upload for the record when the response is from the Uploader form field
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function upload()
	{
		if (!$this->control || !$this->context || !$this->tableName || !$this->recordId)
		{
			throw new InvalidArgumentException('Upload handler is not initialised with proper values!');
		}

		$helper   = SellaciousHelper::getInstance();
		$uploader = new Uploader($this->extensions);
		$files    = $uploader->select($this->control);
		$urls     = [];

		if (is_array($this->options) || is_object($this->options))
		{
			foreach ($this->options as $idx => $image)
			{
				$image = (object) $image;

				if (isset($image->id, $image->remove))
				{
					// Todo: Match reference
					$helper->media->remove($image->id);
				}
				elseif (isset($image->url))
				{
					$url = $image->url;
					$url = !empty($url) && parse_url($url, PHP_URL_SCHEME) == '' ? JUri::root() . $url : $url;

					if (!$helper->core->isValidUrl($url))
					{
						throw new Exception(JText::_('COM_SELLACIOUS_ERROR_UPLOAD_INVALID_URL'));
					}

					if (isset($image->id))
					{
						$filename = MediaHelper::createFilenameFromUrl($url, '@@*');

						$mo = [
							'id'            => $image->id,
							'path'          => $url,
							'original_name' => $filename,
							'label'         => $image->title ?: $filename,
							'group'         => isset($image->group) ? $image->group : null
						];

						$this->saveUrlMedia($url, $mo);
					}
					elseif (!empty($url))
					{
						$urls[] = (object) ['url' => $url, 'title' => $image->title, 'group' => isset($image->group) ? $image->group : null];
					}
				}
				elseif (isset($image->title) && trim($image->title) !== '')
				{
					if (isset($image->id))
					{
						// Todo: Match reference
						$obj  = $helper->media->getItem($image->id);
						$base = MediaHelper::stripExtension($image->title);
						$base = trim($base);

						if (strlen($base))
						{
							$mo = (object) ['id' => $image->id, 'original_name' => $obj->original_name, 'label' => $base, 'group' => isset($image->group) ? $image->group : null];

							$db = JFactory::getDbo();
							$db->updateObject('#__sellacious_media', $mo, ['id']);
						}
					}
					elseif (isset($files["{$idx}.file"]))
					{
						$base = MediaHelper::stripExtension($image->title);
						$base = trim($base);

						if ($base !== '')
						{
							$files[$idx . '.file']->label = $base;
						}

						$files[$idx . '.file']->group = isset($image->group) ? $image->group : null;
					}
				}
			}
		}

		$pathName = strpos($this->tableName, '/') === false ? 'com_sellacious/' . $this->tableName : $this->tableName;

		foreach ($files as $file)
		{
			$file->moveTo('images/' . $pathName . '/' . $this->context . '/' . $this->recordId, '@@-*', true);
			$file->saveTo($this->tableName, $this->context, $this->recordId);

			// Remove local file if on cloud?
			$config = ConfigHelper::getInstance('com_sellacious');
			$keep   = $config->get('keep_cloud_synced_local_media');

			if (!$keep && $file->uploaded && $file->id)
			{
				if ($helper->media->loadResult(['id' => $file->id, 'list.select' => 'a.on_cloud']))
				{
					JFile::delete($file->location);
				}
			}
		}

		foreach ($urls as $url)
		{
			$label = MediaHelper::createFilenameFromUrl($url->url, '@@-*');

			$mo = [
				'id'            => null,
				'table_name'    => $this->tableName,
				'record_id'     => $this->recordId,
				'context'       => $this->context,
				'group'         => isset($url->group) ? $url->group : null,
				'original_name' => $label,
				'label'         => $url->title ?: $label,
			];

			$this->saveUrlMedia($url->url, $mo);
		}

		return $files;
	}

	/**
	 * Method to save URL into media
	 *
	 * @param   string    $url         The URL to save
	 * @param   array     $options     Data related to the URL
	 *
	 * @return  bool|int
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function saveUrlMedia($url, array $options)
	{
		$helper = SellaciousHelper::getInstance();

		if (!$options)
		{
			return false;
		}

		if (!$helper->core->isUrlReachable($url))
		{
			throw new Exception(JText::_('COM_SELLACIOUS_ERROR_UPLOAD_URL_UNREACHABLE'));
		}

		$id = ArrayHelper::getValue($options, 'id', 0);
		$mo = (object) $options;

		$name = basename($url);
		$ext  = strtolower(MediaHelper::getExtension($name));

		if (!in_array($ext, $this->extensions))
		{
			throw new Exception(JText::sprintf('COM_SELLACIOUS_ERROR_UPLOAD_URL_NOT_ALLOWED', $url));
		}

		$db = JFactory::getDbo();

		$mo->original_name = isset($mo->original_name) ? $mo->original_name : $name;
		$mo->label         = isset($mo->label) ? $mo->label : $mo->original_name;
		$mo->type          = isset($mo->type) ? $mo->type : '';
		$mo->size          = isset($mo->size) ? $mo->size : 0;
		$mo->group         = isset($mo->group) ? $mo->group : null;

		if ($id > 0)
		{
			$db->updateObject('#__sellacious_media', $mo, ['id']);
		}
		else
		{
			$mo->id            = null;
			$mo->path          = isset($mo->path) ? $mo->path : $url;
			$mo->group         = isset($mo->group) ? $mo->group : null;
			$mo->doc_type      = isset($mo->doc_type) ? $mo->doc_type : null;
			$mo->doc_reference = isset($mo->doc_reference) ? $mo->doc_reference : null;
			$mo->protected     = isset($mo->protected) ? $mo->protected : 0;
			$mo->is_external   = isset($mo->is_external) ? $mo->is_external : 1;
			$mo->state         = isset($mo->state) ? $mo->state : 1;

			$db->insertObject('#__sellacious_media', $mo);

			$id = $db->insertid();
		}

		return $id;
	}

	/**
	 * Set the form control
	 *
	 * @param   string  $control
	 *
	 * @return  UploaderForm
	 *
	 * @since   2.4.0
	 */
	public function setControl($control)
	{
		$this->control = $control;

		return $this;
	}

	/**
	 * Set the table name for media reference
	 *
	 * @param   string  $tableName
	 *
	 * @return  UploaderForm
	 *
	 * @since   2.4.0
	 */
	public function setTableName($tableName)
	{
		$this->tableName = $tableName;

		return $this;
	}

	/**
	 * Set the field context for media reference
	 *
	 * @param   string  $context
	 *
	 * @return  UploaderForm
	 *
	 * @since   2.4.0
	 */
	public function setContext($context)
	{
		$this->context = $context;

		return $this;
	}

	/**
	 * Set the record id for media reference
	 *
	 * @param   int  $recordId
	 *
	 * @return  UploaderForm
	 *
	 * @since   2.4.0
	 */
	public function setRecordId($recordId)
	{
		$this->recordId = $recordId;

		return $this;
	}

	/**
	 * Set the allowed file extensions
	 *
	 * @param   string[]  $extensions
	 *
	 * @return  UploaderForm
	 *
	 * @since   2.4.0
	 */
	public function setExtensions(array $extensions)
	{
		$this->extensions = $extensions;

		return $this;
	}

	/**
	 * Set the remove/rename options as an object array / 2d array
	 *
	 * @param   array  $options
	 *
	 * @return  UploaderForm
	 *
	 * @since   2.4.0
	 */
	public function setOptions(array $options)
	{
		$this->options = $options;

		return $this;
	}
}
