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
use SellaciousHelper;
use stdClass;

/**
 * Class handling user agreement to a legal document.
 *
 * @since  2.6.2
 */
class UserAgreement
{
	/**
	 * @var   int
	 *
	 * @since  2.6.2
	 */
	protected int $userId = 0;

	/**
	 * @var   string
	 *
	 * @since  2.6.2
	 */
	protected string $type = 'terms';

	/**
	 * @var   string
	 *
	 * @since  2.6.2
	 */
	protected string $agreedAt = '';

	/**
	 * @var   int
	 *
	 * @since  2.6.2
	 */
	protected int $agreementId = 0;

	/**
	 * @var   string
	 *
	 * @since  2.6.2
	 */
	protected string $country;

	/**
	 * @var   string
	 *
	 * @since  2.6.2
	 */
	protected string $stateLoc;

	/**
	 * @var   string
	 *
	 * @since  2.6.2
	 */
	protected string $city;

	/**
	 * @var   string
	 *
	 * @since  2.6.2
	 */
	protected string $ip;

	/**
	 * @param   int     $userId  ID of the user
	 * @param   string  $type    Type of legal document
	 *
	 * @since  2.6.2
	 */
	public function __construct(int $userId, string $type = 'terms')
	{
		$this->userId = $userId;
		$this->type   = $type;

		$this->load();
	}

	/**
	 * Check if user has agreed to the latest version of a legal document
	 *
	 * @return  bool
	 *
	 * @since  2.6.2
	 */
	public function hasAgreed(): bool
	{
		return $this->agreementId > 0;
	}

	/**
	 * Mark document as agreed by user
	 *
	 * @param   int  $documentId  ID of the legal document
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since  2.6.2
	 */
	public function markAsAgreed(int $documentId): bool
	{
		$helper = SellaciousHelper::getInstance();
		$db     = Factory::getDbo();
		$user   = Factory::getUser();
		$now    = Factory::getDate();
		$ipInfo = $helper->location->ipInfo();

		$record              = new stdClass;
		$record->user_id     = $user->id;
		$record->document_id = $documentId;
		$record->agreed_at   = $now->toSql();
		$record->ip          = $ipInfo['request'] ?? '';
		$record->country     = $ipInfo['countryName'] ?? '';
		$record->state_loc   = $ipInfo['regionName'] ?? '';
		$record->city        = $ipInfo['city'] ?? '';

		try
		{
			$db->insertObject('#__sellacious_user_document_agreement', $record, 'id');
		}
		catch (RuntimeException $e)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_USERAGREEMENT_ERROR_NOT_SAVED'));
		}

		return true;
	}

	/**
	 * Get the date when the legal document was agreed upon by the user
	 *
	 * @return  string
	 *
	 * @since  2.6.2
	 */
	public function getAgreedAt(): string
	{
		return $this->agreedAt;
	}

	/**
	 * @return  string
	 *
	 * @since  2.6.2
	 */
	public function getIp(): string
	{
		return $this->ip;
	}

	/**
	 * Get location of the user
	 *
	 * @return  string
	 *
	 * @since  2.6.2
	 */
	public function getLocation(): string
	{
		$elements = [
			$this->city,
			$this->stateLoc,
			$this->country
		];

		$location = implode(', ', array_filter($elements));

		return $location ?: '';
	}

	/**
	 * Load the user agreement on a legal document
	 *
	 * @return  void
	 *
	 * @since  2.6.2
	 */
	protected function load()
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id, a.agreed_at, a.country, a.state_loc, a.city, a.ip')
			->from($db->qn('#__sellacious_user_document_agreement', 'a'))
			->join('inner', $db->qn('#__sellacious_legal_documents', 'b') . ' ON b.id = a.document_id')
			->where('b.type = ' . $db->q($this->type))
			->where('a.user_id = ' . $this->userId)
			->where('b.active = 1');

		$result = $db->setQuery($query)->loadObject();

		if ($result)
		{
			$this->agreementId = (int) $result->id;
			$this->agreedAt    = Factory::getDate($result->agreed_at)->format('F d, Y h:i A');
			$this->country     = (string) $result->country;
			$this->stateLoc    = (string) $result->state_loc;
			$this->city        = (string) $result->city;
			$this->ip          = (string) $result->ip;
		}
	}
}
