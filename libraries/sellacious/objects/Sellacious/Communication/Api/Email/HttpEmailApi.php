<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Communication\Api\Email;

defined('_JEXEC') or die;

use Exception;
use JFactory;
use JText;
use Joomla\CMS\Http\HttpFactory;
use Sellacious\Communication\Api\AbstractCommunicationApi;
use Sellacious\Communication\Message\AbstractMessage;

/**
 * Email message API for email via remote HTTP API
 *
 * @since   2.5.2
 */
class HttpEmailApi extends AbstractCommunicationApi
{
	/**
	 * The endpoint URL to send the email data
	 *
	 * @var  string|null
	 *
	 * @since   2.5.2
	 */
	protected ?string $endpoint;

	/**
	 * Constructor.
	 *
	 * @param   string  $name         The handler name
	 * @param   string  $title        The handler title
	 * @param   string  $description  The handler description
	 *
	 * @since   2.5.2
	 */
	public function __construct($name, $title, $description)
	{
		parent::__construct($name, $title, $description);

		$config = JFactory::getConfig();

		$this->endpoint = $config->get('mailer_http_endpoint');
	}

	/**
	 * Performs the mechanism to send the message via remote API
	 *
	 * @param   AbstractMessage  $message  The message body
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.2
	 */
	public function send($message)
	{
		if (!$this->endpoint)
		{
			JText::_('COM_SELLACIOUS_COMMUNICATION_EMAIL_HTTP_ENDPOINT_NOT_SET');
		}

		$data = [
			'subject'     => $message->get('subject') ?: JText::_('COM_SELLACIOUS_COMMUNICATION_EMAIL_NO_SUBJECT'),
			'sender'      => $message->get('sender'),
			'body'        => $message->get('body'),
			'recipients'  => $message->get('recipients'),
			'replyTo'     => $message->get('replyTo'),
			'attachments' => [],
		];

		foreach ($message->get('attachments') as $att)
		{
			$path = $att->getPath(true);

			if (!file_exists($path))
			{
				throw new Exception("Attachment file does not exist: $path");
			}

			$content = base64_encode(file_get_contents($path));

			$data['attachments'][] = [
				'name'        => $att->getName(),
				'content'     => $content,
				'encoding'    => $att->getEncoding(),
				'mime'        => $att->getMime(),
				'disposition' => $att->getDisposition(),
			];
		}

		$http = HttpFactory::getHttp();

		$response = $http->post($this->endpoint, json_encode($data), [
			'Content-Type' => 'application/json',
		]);

		if ($response->code != 200)
		{
			throw new Exception($response->body);
		}

		return true;
	}
}
