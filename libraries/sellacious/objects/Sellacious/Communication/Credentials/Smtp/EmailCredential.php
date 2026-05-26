<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Communication\Credentials\Smtp;

// no direct access.
use JFactory;
use Joomla\CMS\Mail\Mail;
use Sellacious\Communication\Credentials\AbstractCredential;

defined('_JEXEC') or die;

/**
 * EmailCredential Object
 *
 * @since   2.5.2
 */
class EmailCredential extends AbstractCredential
{
	/**
	 * @var  string
	 *
	 * @since   2.5.2
	 */
	protected string $host;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $port;

	/**
	 * @var  string
	 *
	 * @since   2.5.2
	 */
	protected string $user;

	/**
	 * @var  string
	 *
	 * @since   2.5.2
	 */
	protected string $pass;

	/**
	 * @var  string
	 *
	 * @since   2.5.2
	 */
	protected string $secure;

	/**
	 * @var  string
	 *
	 * @since   2.5.2
	 */
	protected string $fromName;

	/**
	 * @var  string
	 *
	 * @since   2.5.2
	 */
	protected string $fromEmail;

	/**
	 * @param   string  $host
	 * @param   int     $port
	 * @param   string  $user
	 * @param   string  $pass
	 * @param   string  $secure
	 * @param   string  $fromName
	 * @param   string  $fromEmail
	 *
	 * @since   2.5.2
	 */
	public function __construct(string $host, int $port, string $user, string $pass, string $secure, string $fromName, string $fromEmail)
	{
		$this->host      = $host;
		$this->port      = $port;
		$this->user      = $user;
		$this->pass      = $pass;
		$this->secure    = $secure;
		$this->fromName  = $fromName;
		$this->fromEmail = $fromEmail;
	}

	/**
	 * Swap credential with current credential on provided mailer
	 *
	 * @param   Mail  $mail
	 *
	 * @since   2.5.2
	 */
	public function attachTo(Mail $mail)
	{
		$mail->useSmtp(1, $this->host, $this->user, $this->pass, $this->secure, $this->port);
		$mail->setFrom($this->fromEmail, $this->fromName);
	}

	/**
	 * Whether this credential object is valid and can be used
	 *
	 * @return  bool
	 *
	 * @throws  \phpmailerException
	 *
	 * @since   2.5.2
	 */
	public function canConnect(): bool
	{
		$mailer = JFactory::getMailer();

		$mailer->useSmtp(1, $this->host, $this->user, $this->pass, $this->secure, $this->port);

		return $mailer->smtpConnect();
	}

	/**
	 * Get hash key to identify this credentials
	 *
	 * @return  string
	 *
	 * @since   2.5.2
	 */
	public function getHashKey(): string
	{
		return sprintf('smtp:%s:%s:%s', $this->host, $this->port, $this->user);
	}
}
