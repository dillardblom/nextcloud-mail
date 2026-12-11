<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2019 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Mail\Service\Search;

use Horde_Imap_Client;
use OCA\Mail\Account;
use OCA\Mail\Contracts\IMailSearch;
use OCA\Mail\Db\Mailbox;
use OCA\Mail\Db\MailboxMapper;
use OCA\Mail\Db\Message;
use OCA\Mail\Db\MessageMapper;
use OCA\Mail\Exception\ClientException;
use OCA\Mail\Exception\MailboxLockedException;
use OCA\Mail\Exception\MailboxNotCachedException;
use OCA\Mail\Exception\ServiceException;
use OCA\Mail\IMAP\PreviewEnhancer;
use OCA\Mail\IMAP\Search\Provider as ImapSearchProvider;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IUser;

class MailSearch implements IMailSearch {
	/** @var ITimeFactory */
	private $timeFactory;

	public function __construct(
		private FilterStringParser $filterStringParser,
		private ImapSearchProvider $imapSearchProvider,
		private MessageMapper $messageMapper,
		private PreviewEnhancer $previewEnhancer,
		ITimeFactory $timeFactory,
		private MailboxMapper $mailboxMapper,
	) {
		$this->timeFactory = $timeFactory;
	}

	#[\Override]
	public function findMessage(Account $account,
		Mailbox $mailbox,
		Message $message): Message {
		$processed = $this->previewEnhancer->process(
			$account,
			$mailbox,
			[$message]
		);
		if ($processed === []) {
			throw new DoesNotExistException('Message does not exist');
		}
		return $processed[0];
	}

	/**
	 * @param Account $account
	 * @param Mailbox $mailbox
	 * @param string $sortOrder
	 * @param string|null $filter
	 * @param int|null $cursor
	 * @param int|null $limit
	 * @param string|null $view
	 *
	 * @return Message[]
	 *
	 * @throws ClientException
	 * @throws ServiceException
	 */
	#[\Override]
	public function findMessages(Account $account,
		Mailbox $mailbox,
		string $sortOrder,
		?string $filter,
		?int $cursor,
		?int $limit,
		?string $userId,
		?string $view,
		bool $matchUnreadThreads = false): array {
		if ($mailbox->hasLocks($this->timeFactory->getTime())) {
			throw MailboxLockedException::from($mailbox);
		}
		if (!$mailbox->isCached()) {
			throw MailboxNotCachedException::from($mailbox);
		}

		$query = $this->filterStringParser->parse($filter);
		if ($cursor !== null) {
			$query->setCursor($cursor);
		}
		if ($view !== null) {
			$query->setThreaded($view === self::VIEW_THREADED);
		}
		// In flagged we don't want anything but flagged messages
		if (!$query->getAllMailboxes() && $mailbox->isSpecialUse(Horde_Imap_Client::SPECIALUSE_FLAGGED)) {
			$query->addFlag(Flag::is(Flag::FLAGGED));
		}
		// Don't show deleted messages except for trash folders
		if ($query->getAllMailboxes() || !$mailbox->isSpecialUse(Horde_Imap_Client::SPECIALUSE_TRASH)) {
			$query->addFlag(Flag::not(Flag::DELETED));
		}

		if ($query->getAllMailboxes()) {
			$messages = $this->findMessagesInAllMailboxes($account, $mailbox, $query, $sortOrder, $limit, $userId);
		} else {
			$messages = $this->messageMapper->findByIds($account->getUserId(),
				$this->getIdsLocally($account, $mailbox, $query, $sortOrder, $limit, $matchUnreadThreads),
				$sortOrder,
			);
			if ($query->getThreaded() && $matchUnreadThreads) {
				$messages = $this->messageMapper->findThreadUnreadState($messages);
			}

			$messages = $this->previewEnhancer->process(
				$account,
				$mailbox,
				$messages,
				true,
				$userId
			);
		}
		if ($query->getThreaded()) {
			// The threaded list shows one message per thread: say how many it stands for
			$counts = $this->messageMapper->countThreadMessages($account, array_filter(array_map(
				static fn (Message $message) => $message->getThreadRootId(), $messages)));
			foreach ($messages as $message) {
				$message->setThreadSize($counts[$message->getThreadRootId() ?? ''] ?? 1);
			}
		}
		return $messages;
	}

	/**
	 * Find messages across all mailboxes for a user
	 *
	 * @return Message[]
	 *
	 * @throws ServiceException
	 */
	#[\Override]
	public function findMessagesGlobally(
		IUser $user,
		SearchQuery $query,
		?int $limit): array {
		return $this->messageMapper->findByIds($user->getUID(),
			$this->getIdsGlobally($user, $query, $limit),
			'DESC'
		);
	}

	/**
	 * We combine local flag and headers merge with UIDs that match the body search if necessary
	 *
	 * @throws ServiceException
	 */
	private function getIdsLocally(Account $account, Mailbox $mailbox, SearchQuery $query, string $sortOrder, ?int $limit, bool $matchUnreadThreads): array {
		if (empty($query->getBodies())) {
			return $this->messageMapper->findIdsByQuery($mailbox, $query, $sortOrder, $limit, matchUnreadThreads: $matchUnreadThreads);
		}

		$fromImap = $this->imapSearchProvider->findMatches(
			$account,
			$mailbox,
			$query
		);
		return $this->messageMapper->findIdsByQuery($mailbox, $query, $sortOrder, $limit, $fromImap, matchUnreadThreads: $matchUnreadThreads);
	}

	/**
	 * One search per mailbox, as the UIDs of a body search only identify a message within its mailbox
	 *
	 * @return Message[]
	 *
	 * @throws ServiceException
	 */
	private function findMessagesInAllMailboxes(Account $account, Mailbox $openMailbox, SearchQuery $query, string $sortOrder, ?int $limit, ?string $userId): array {
		$all = $this->mailboxMapper->findAll($account);
		$hasArchive = array_filter($all, static fn (Mailbox $mailbox) => $mailbox->isSpecialUse(Horde_Imap_Client::SPECIALUSE_ARCHIVE)) !== [];
		$mailboxes = [];
		foreach ($all as $mailbox) {
			// \Flagged only repeats other mailboxes, \All too unless it is where archived mail lives (Gmail)
			$repeats = $mailbox->isSpecialUse(Horde_Imap_Client::SPECIALUSE_FLAGGED)
				|| ($hasArchive && $mailbox->isSpecialUse(Horde_Imap_Client::SPECIALUSE_ALL));
			if ($mailbox->isCached() && ($mailbox->getId() === $openMailbox->getId() || !$repeats)) {
				$mailboxes[$mailbox->getId()] = $mailbox;
			}
		}

		$uidsByMailbox = empty($query->getBodies())
			? null
			: $this->imapSearchProvider->findMatchesInMailboxes($account, array_values($mailboxes), $query);
		$ids = [];
		foreach ($mailboxes as $mailboxId => $mailbox) {
			if ($uidsByMailbox === null) {
				$ids[] = $this->messageMapper->findIdsByQuery($mailbox, $query, $sortOrder, $limit);
			} elseif (isset($uidsByMailbox[$mailboxId])) {
				$ids[] = $this->messageMapper->findIdsByQuery($mailbox, $query, $sortOrder, $limit, $uidsByMailbox[$mailboxId]);
			}
		}
		$messages = $this->messageMapper->findByIds(
			$account->getUserId(),
			$this->messageMapper->sortIdsBySentAt(array_merge(...$ids), $sortOrder, $limit, $query->getThreaded()),
			$sortOrder,
		);

		$byMailbox = [];
		foreach ($messages as $message) {
			$byMailbox[$message->getMailboxId()][] = $message;
		}
		$processed = [];
		foreach ($byMailbox as $mailboxId => $mailboxMessages) {
			foreach ($this->previewEnhancer->process($account, $mailboxes[$mailboxId], $mailboxMessages, true, $userId) as $message) {
				$processed[$message->getId()] = $message;
			}
		}

		return array_values(array_filter(array_map(
			static fn (Message $message) => $processed[$message->getId()] ?? null,
			$messages,
		)));
	}

	/**
	 * We combine local flag and headers merge with UIDs that match the body search if necessary
	 *
	 * @todo find a way to search across all mailboxes efficiently without iterating over each of them and include IMAP results
	 *
	 * @throws ServiceException
	 */
	private function getIdsGlobally(IUser $user, SearchQuery $query, ?int $limit): array {
		return $this->messageMapper->findIdsGloballyByQuery($user, $query, $limit);
	}
}
