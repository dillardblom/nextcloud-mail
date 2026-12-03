<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2019 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Mail\IMAP\Search;

use Horde_Imap_Client_Exception;
use Horde_Imap_Client_Search_Query;
use OCA\Mail\Account;
use OCA\Mail\Db\Mailbox;
use OCA\Mail\Exception\ServiceException;
use OCA\Mail\IMAP\IMAPClientFactory;
use OCA\Mail\Service\Search\SearchQuery;
use Psr\Log\LoggerInterface;
use function array_reduce;

class Provider {
	public function __construct(
		private IMAPClientFactory $clientFactory,
		private LoggerInterface $logger,
	) {
	}

	/**
	 * A mailbox the server can't search is left out of the result
	 *
	 * @param Mailbox[] $mailboxes
	 *
	 * @return array<int, int[]> the matching UIDs by mailbox id
	 */
	public function findMatchesInMailboxes(Account $account, array $mailboxes, SearchQuery $searchQuery): array {
		$client = $this->clientFactory->getClient($account);
		$query = $this->convertMailQueryToHordeQuery($searchQuery);
		$matches = [];
		try {
			foreach ($mailboxes as $mailbox) {
				try {
					$matches[$mailbox->getId()] = $client->search($mailbox->getName(), $query)['match']->ids;
				} catch (Horde_Imap_Client_Exception $e) {
					$this->logger->info('Could not search mailbox ' . $mailbox->getId() . ': ' . $e->getMessage(), ['exception' => $e]);
				}
			}
		} finally {
			$client->logout();
		}
		return $matches;
	}

	/**
	 * @return int[]
	 * @throws ServiceException
	 */
	public function findMatches(Account $account,
		Mailbox $mailbox,
		SearchQuery $searchQuery): array {
		$client = $this->clientFactory->getClient($account);
		try {
			$fetchResult = $client->search(
				$mailbox->getName(),
				$this->convertMailQueryToHordeQuery($searchQuery)
			);
		} catch (Horde_Imap_Client_Exception $e) {
			throw new ServiceException('Could not get message IDs: ' . $e->getMessage(), 0, $e);
		} finally {
			$client->logout();
		}

		return $fetchResult['match']->ids;
	}

	/**
	 * @param SearchQuery $searchQuery
	 *
	 * @todo possible optimization: filter flags here as well as it might speed up IMAP search
	 *
	 * @return Horde_Imap_Client_Search_Query
	 */
	private function convertMailQueryToHordeQuery(SearchQuery $searchQuery): Horde_Imap_Client_Search_Query {
		$query = new Horde_Imap_Client_Search_Query();

		$query->charset('UTF-8');
		return array_reduce(
			$searchQuery->getBodies(),
			static function (Horde_Imap_Client_Search_Query $query, string $textToken) {
				$query->text($textToken, true);
				return $query;
			},
			$query
		);
	}
}
