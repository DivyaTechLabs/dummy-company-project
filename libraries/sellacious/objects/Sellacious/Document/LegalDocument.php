<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Document;

// No direct access
defined('_JEXEC') or die;

use Exception;
use Joomla\CMS\Factory;
use JText;
use RuntimeException;
use Sellacious\LongTexts\LongTextHelper;
use stdClass;

/**
 * Class handling a legal document.
 *
 * @since  2.6.2
 */
class LegalDocument
{
	/**
	 * @var   int
	 *
	 * @since  2.6.2
	 */
	protected int $id = 0;

	/**
	 * @var   int
	 *
	 * @since  2.6.2
	 */
	protected int $categoryId;

	/**
	 * @var   string
	 *
	 * @since  2.6.2
	 */
	protected string $type;

	/**
	 * @var   string
	 *
	 * @since  2.6.2
	 */
	protected string $content = '';

	/**
	 * @var   string
	 *
	 * @since  2.6.2
	 */
	protected string $version;

	/**
	 * @param   string  $type        Type of legal documents ("terms")
	 * @param   int     $categoryId  ID of the Sellacious category
	 *
	 * @since  2.6.2
	 */
	public function __construct(string $type, int $categoryId)
	{
		$this->type       = $type;
		$this->categoryId = $categoryId;

		$this->load();
	}

	/**
	 * Save content for the legal doc
	 *
	 * @param   string  $content  Content to save
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since  2.6.2
	 */
	public function save(string $content): bool
	{
		$db     = Factory::getDbo();
		$now    = Factory::getDate();
		$user   = Factory::getUser();
		$record = new stdClass;

		if ($this->id > 0)
		{
			// Don't save anything if the content is not changed
			if ($content === $this->content)
			{
				return true;
			}

			// TODO: Implement versioning in future
			$record->id          = $this->id;
			$record->content     = $content;
			$record->modified    = $now->toSql();
			$record->modified_by = $user->id;

			try
			{
				$db->updateObject('#__sellacious_legal_documents', $record, ['id'], true);
			}
			catch (RuntimeException $e)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_LEGAL_DOCUMENT_SAVE_ERROR_TERMS'));
			}
		}
		else
		{
			$record->category_id = $this->categoryId;
			$record->type        = $this->type;
			$record->content     = $content;
			$record->active      = 1;
			$record->created     = $now->toSql();
			$record->created_by  = $user->id;

			// Currently, only one version of a document will be saved
			// TODO: Implement versioning in future
			$record->version = '1.0.0';

			try
			{
				$db->insertObject('#__sellacious_legal_documents', $record, 'id');
			}
			catch (RuntimeException $e)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_LEGAL_DOCUMENT_SAVE_ERROR_TERMS'));
			}

			// Delete it from legacy (for Tnc)
			if ($this->type === 'terms')
			{
				LongTextHelper::delete('categories', $this->categoryId, 'tnc_body');
			}
		}

		return true;
	}

	/**
	 * Get legal document's content
	 *
	 * @return  string
	 *
	 * @since  2.6.2
	 */
	public function getContent(): string
	{
		if (!$this->content)
		{
			// If legacy document exists (for TnC), then return it
			if ($this->type === 'terms')
			{
				$terms = $this->getLegacyContent();

				if ($terms)
				{
					return $this->content = $terms;
				}
			}

			$this->load();
		}

		return $this->content;
	}

	/**
	 * Get legacy content for backward compatibility
	 *
	 * @return  string|null
	 *
	 * @since  2.6.2
	 */
	public function getLegacyContent(): ?string
	{
		if ($this->type !== 'terms')
		{
			return '';
		}

		return LongTextHelper::getContents('categories', $this->categoryId, 'tnc_body');
	}

	/**
	 * @return  int
	 *
	 * @since  2.6.2
	 */
	public function getId(): int
	{
		return $this->id;
	}

	/**
	 * @return  string
	 *
	 * @since  2.6.2
	 */
	public function getVersion(): string
	{
		return $this->version;
	}

	/**
	 * Load the document for latest version
	 *
	 * @return  void
	 *
	 * @since  2.6.2
	 */
	protected function load()
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id, a.content, a.version')
			->from($db->qn('#__sellacious_legal_documents', 'a'));

		$query->where('a.category_id = ' . $this->categoryId);
		$query->where('a.type = ' . $db->q($this->type));

		// Always get current version
		$query->where('a.active = 1');

		$doc = $db->setQuery($query)->loadObject();

		if ($doc)
		{
			$this->id      = (int) $doc->id;
			$this->content = (string) $doc->content;
			$this->version = (string) $doc->version;
		}
	}
}
