<?php

declare(strict_types=1);

/*
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Mail\Tests\Unit\IMAP\Search;

use ChristophWurst\Nextcloud\Testing\TestCase;
use Horde_Imap_Client_Exception;
use Horde_Imap_Client_Ids;
use Horde_Imap_Client_Socket;
use OCA\Mail\Account;
use OCA\Mail\Db\Mailbox;
use OCA\Mail\IMAP\IMAPClientFactory;
use OCA\Mail\IMAP\Search\Provider;
use OCA\Mail\Service\Search\SearchQuery;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface;

class ProviderTest extends TestCase {
	private IMAPClientFactory&MockObject $clientFactory;
	private Horde_Imap_Client_Socket&MockObject $client;
	private Provider $provider;

	protected function setUp(): void {
		parent::setUp();

		$this->clientFactory = $this->createMock(IMAPClientFactory::class);
		$this->client = $this->createMock(Horde_Imap_Client_Socket::class);
		$this->clientFactory->method('getClient')
			->willReturn($this->client);
		$this->provider = new Provider($this->clientFactory, $this->createMock(LoggerInterface::class));
	}

	private function mailbox(int $id, string $name): Mailbox {
		$mailbox = new Mailbox();
		$mailbox->setId($id);
		$mailbox->setName($name);
		return $mailbox;
	}

	public function testSearchesAllMailboxesOverOneConnection(): void {
		$query = new SearchQuery();
		$query->addBody('invoice');
		$this->clientFactory->expects($this->once())
			->method('getClient');
		$this->client->expects($this->exactly(2))
			->method('search')
			->willReturnCallback(fn (string $mailbox) => ['match' => new Horde_Imap_Client_Ids($mailbox === 'INBOX' ? [1, 2] : [7])]);
		$this->client->expects($this->once())
			->method('logout');

		$matches = $this->provider->findMatchesInMailboxes(
			$this->createMock(Account::class),
			[$this->mailbox(10, 'INBOX'), $this->mailbox(11, 'Junk')],
			$query,
		);

		$this->assertSame([10 => [1, 2], 11 => [7]], $matches);
	}

	public function testLeavesOutAMailboxThatCannotBeSearched(): void {
		$this->client->method('search')
			->willReturnCallback(function (string $mailbox) {
				if ($mailbox === 'Gone') {
					throw new Horde_Imap_Client_Exception('Mailbox does not exist');
				}
				return ['match' => new Horde_Imap_Client_Ids([3])];
			});
		$this->client->expects($this->once())
			->method('logout');

		$matches = $this->provider->findMatchesInMailboxes(
			$this->createMock(Account::class),
			[$this->mailbox(10, 'Gone'), $this->mailbox(11, 'Junk')],
			new SearchQuery(),
		);

		$this->assertSame([11 => [3]], $matches);
	}
}
