<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Media\Management;

use JFactory;
use Joomla\String\Inflector;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Image\Image;
use Sellacious\Media\Parser\AbstractPatternParser;

/**
 * Media scope class
 *
 * @property-read   string $component
 * @property-read   string $context
 * @property-read   string $field
 * @property-read   string $tableName
 * @property-read   bool   $hasRecordId
 *
 * @since  2.4.1
 */
class MediaScope
{
	/**
	 * @var  string  The component name
	 *
	 * @since  2.4.1
	 */
	protected $component;

	/**
	 * @var  string  The context name
	 *
	 * @since  2.4.1
	 */
	protected $context;

	/**
	 * @var  string  The field name
	 *
	 * @since  2.4.1
	 */
	protected $field;

	/**
	 * @var  string  The table name
	 *
	 * @since  2.4.1
	 */
	protected $tableName;

	/**
	 * @var  bool  The record id flag
	 *
	 * @since  2.4.1
	 */
	protected $hasRecordId;

	/**
	 * @var  string  The label for the scope
	 *
	 * @since  2.4.1
	 */
	protected $label = '';

	/**
	 * @var  AbstractPatternParser|null
	 *
	 * @since   2.5.2
	 */
	protected ?AbstractPatternParser $parser = null;

	/**
	 * Constructor
	 *
	 * @param   string  $component    The component name
	 * @param   string  $context      The context name
	 * @param   string  $field        The field name
	 * @param   string  $tableName    The table name
	 * @param   bool    $hasRecordId  The record id flag
	 *
	 * @since   2.4.1
	 */
	public function __construct($component, $context, $field, $tableName, $hasRecordId = true)
	{
		$this->component   = $component;
		$this->context     = $context;
		$this->field       = $field;
		$this->tableName   = $tableName;
		$this->hasRecordId = $hasRecordId;
	}

	/**
	 * Get the label of the scope
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	public function getLabel()
	{
		if (!strlen($this->label))
		{
			$lang = JFactory::getLanguage();

			$langKey = strtoupper('COM_DISTYMAN_MEDIA_SCOPE_' . $this->component . '_' . $this->context . '_' . $this->field . '_LABEL');

			if (!$lang->hasKey($langKey))
			{
				$this->label = ucwords(str_replace('_', ' ', $this->context . ' ' . $this->field));
			}
			else
			{
				$this->label = \JText::_($langKey);
			}
		}

		return $this->label;
	}

	/**
	 * Set the label of the scope
	 *
	 * @param   string  $newLabel  The label to set
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public function setLabel($newLabel)
	{
		$this->label = $newLabel;
	}

	/**
	 * Method to get the scope as string
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	public function __toString()
	{
		return $this->component . '/' . $this->context . '/' . $this->field;
	}

	/**
	 * Method to get the path of a record
	 *
	 * @param   integer  $recordId  The record id
	 * @param   string   $prefix    The path prefix
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	public function getPath($recordId = null, $prefix = 'images')
	{
		$path = $prefix ? $prefix . '/' . $this : (string) $this;

		return $this->hasRecordId && $recordId !== null ? $path . '/' . $recordId : $path;
	}

	/**
	 * Method to get the record id and file name from path
	 *
	 * @param   string  $path  The path of the media
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	public function splitPath($path)
	{
		$subPath    = str_replace($this->getPath() . '/', '', $path);
		$recordInfo = explode('/', $subPath);

		if (is_numeric($this->hasRecordId) || $this->hasRecordId)
		{
			$recordId = $recordInfo[0];
			$fileName = $recordInfo[1];
		}
		else
		{
			// Need to reevaluate this case
			$recordId = null;
			$fileName = $subPath;
		}

		return [$recordId, $fileName];
	}

	/**
	 * Method to check if a record exists
	 *
	 * @param   integer  $recordId  The record id
	 *
	 * @return  boolean
	 *
	 * @since   2.4.1
	 */
	public function recordExists($recordId)
	{
		if (is_numeric($this->hasRecordId) || !$this->hasRecordId)
		{
			return true;
		}

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('id')
			->from($db->qn($this->tableName))
			->where('id = ' . $recordId);

		$result = $db->setQuery($query)->loadResult();

		return !is_null($result);
	}

	/**
	 * Method to set the availability status of a cache record
	 *
	 * @param   MediaMeta  $meta  The media meta object
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public function validate(MediaMeta $meta)
	{
		$meta->has_record = $this->recordExists($meta->record_id);
	}

	/**
	 * Method to read the class properties
	 *
	 * @param   string  $key
	 *
	 * @return  mixed
	 *
	 * @since   2.4.1
	 */
	public function __get($key)
	{
		if (isset($this->$key))
		{
			return $this->$key;
		}

		return null;
	}

	/**
	 * Get a placeholder image
	 *
	 * @return  Image
	 *
	 * @since   2.4.1
	 */
	public function getBlankImage()
	{
		try
		{
			$template = JFactory::getApplication()->getTemplate();
		}
		catch (Exception $e)
		{
			$template = 'protostar';
		}

		$paths = array();

		$paths[] = "templates/{$template}/images/{$this->component}/{$this->context}/{$this->field}/placeholder.jpg";
		$paths[] = "templates/{$template}/images/{$this->component}/{$this->context}/{$this->field}/placeholder.png";
		$paths[] = "media/{$this->component}/images/{$this->context}/{$this->field}/placeholder.jpg";
		$paths[] = "media/{$this->component}/images/{$this->context}/{$this->field}/placeholder.png";

		$paths[] = "templates/{$template}/images/{$this->component}/{$this->context}/placeholder.jpg";
		$paths[] = "templates/{$template}/images/{$this->component}/{$this->context}/placeholder.png";
		$paths[] = "media/{$this->component}/images/{$this->context}/placeholder.jpg";
		$paths[] = "media/{$this->component}/images/{$this->context}/placeholder.png";

		$paths[] = "templates/{$template}/images/{$this->component}/placeholder.jpg";
		$paths[] = "templates/{$template}/images/{$this->component}/placeholder.png";
		$paths[] = "media/{$this->component}/images/placeholder.jpg";
		$paths[] = "media/{$this->component}/images/placeholder.png";

		$paths[] = "templates/{$template}/images/sellacious/placeholder.jpg";
		$paths[] = "templates/{$template}/images/sellacious/placeholder.png";
		$paths[] = "media/sellacious/images/placeholder.jpg";
		$paths[] = "media/sellacious/images/placeholder.png";

		foreach ($paths as $path)
		{
			if (file_exists(JPATH_ROOT . '/' . $path))
			{
				return new Image($path);
			}
		}

		return new Image('media/com_sellacious/images/no_image.jpg');
	}

	/**
	 * Method to get the url of a controller task for the record id
	 *
	 * @param   int     $id    The record id
	 * @param   string  $type  The task type
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	public function getRoute($id, $type = 'edit')
	{
		$inflector  = Inflector::getInstance();
		$controller = $inflector->toSingular($this->context) ? : $this->context;

		return 'index.php?option=' . $this->component . '&task=' . $controller . '.' . $type . '&id=' . $id;
	}

	/**
	 * Set pattern parser for this scope
	 *
	 * @param   AbstractPatternParser  $parser
	 *
	 * @return  $this
	 *
	 * @since   2.5.2
	 */
	public function setPatternParser(AbstractPatternParser $parser): self
	{
		$this->parser = $parser;

		return $this;
	}

	/**
	 * Get associated shortcode pattern parser for this scope
	 *
	 * @return  AbstractPatternParser|null
	 *
	 * @since   2.5.2
	 */
	public function getPatternParser(): ?AbstractPatternParser
	{
		return $this->parser;
	}

	/**
	 * Can media of this scope can be directly linked to records from patterns
	 *
	 * @return  bool
	 *
	 * @since   2.5.2
	 */
	public function canLinkFromPattern(): bool
	{
		if (!$this->parser)
		{
			return false;
		}

		$config = ConfigHelper::getInstance('com_sellacious');

		return $config->get(sprintf('copy_media_%s_%s', $this->context, $this->field), 0);
	}
}
