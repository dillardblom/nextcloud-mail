<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2020 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Mail\Tests\Unit\Service\Search;

use ChristophWurst\Nextcloud\Testing\TestCase;
use OCA\Mail\Account;
use OCA\Mail\Contracts\IMailSearch;
use OCA\Mail\Db\Mailbox;
use OCA\Mail\Db\MailboxMapper;
use OCA\Mail\Db\Message;
use OCA\Mail\Db\MessageMapper;
use OCA\Mail\Exception\MailboxLockedException;
use OCA\Mail\Exception\MailboxNotCachedException;
use OCA\Mail\IMAP\PreviewEnhancer;
use OCA\Mail\IMAP\Search\Provider;
use OCA\Mail\Service\Search\FilterStringParser;
use OCA\Mail\Service\Search\Flag;
use OCA\Mail\Service\Search\MailSearch;
use OCA\Mail\Service\Search\SearchQuery;
use OCP\AppFramework\Utility\ITimeFactory;
use PHPUnit\Framework\MockObject\MockObject;

class MailSearchTest extends TestCase {
	/** @var FilterStringParser|MockObject */
	private $filterStringParser;

	/** @var MailSearch */
	private $search;

	/** @var Provider|MockObject */
	private $imapSearchProvider;

	/** @var PreviewEnhancer|MockObject */
	private $previewEnhancer;

	/** @var MessageMapper|MockObject */
	private $messageMapper;

	/** @var ITimeFactory|MockObject */
	private $timeFactory;

	private MailboxMapper&MockObject $mailboxMapper;

	protected function setUp(): void {
		parent::setUp();

		$this->filterStringParser = $this->createMock(FilterStringParser::class);
		$this->imapSearchProvider = $this->createMock(Provider::class);
		$this->messageMapper = $this->createMock(MessageMapper::class);
		$this->previewEnhancer = $this->createMock(PreviewEnhancer::class);
		$this->timeFactory = $this->createMock(ITimeFactory::class);
		$this->mailboxMapper = $this->createMock(MailboxMapper::class);

		$this->search = new MailSearch(
			$this->filterStringParser,
			$this->imapSearchProvider,
			$this->messageMapper,
			$this->previewEnhancer,
			$this->timeFactory,
			$this->mailboxMapper,
		);
	}

	public function testFindMessagesNotCached() {
		$account = $this->createStub(Account::class);
		$mailbox = new Mailbox();
		$mailbox->setSyncNewToken('abc');
		$mailbox->setSyncChangedToken('def');
		$this->expectException(MailboxNotCachedException::class);

		$this->search->findMessages(
			$account,
			$mailbox,
			'DESC',
			null,
			null,
			null,
			null,
			null
		);
	}

	public function testFindMessagesLocked() {
		$account = $this->createStub(Account::class);
		$mailbox = new Mailbox();
		$mailbox->setSyncNewLock(123);
		$this->expectException(MailboxLockedException::class);

		$this->search->findMessages(
			$account,
			$mailbox,
			'DESC',
			null,
			null,
			null,
			null,
			null,
		);
	}

	public function testNoFindMessages() {
		$account = $this->createMock(Account::class);
		$account->expects($this->once())
			->method('getUserId')
			->willReturn('admin');
		$mailbox = new Mailbox();
		$mailbox->setSyncNewToken('abc');
		$mailbox->setSyncChangedToken('def');
		$mailbox->setSyncVanishedToken('ghi');

		$messages = $this->search->findMessages(
			$account,
			$mailbox,
			'DESC',
			null,
			null,
			null,
			null,
			null
		);

		$this->assertEmpty($messages);
	}

	public function testFindFlagsLocally() {
		$account = $this->createMock(Account::class);
		$account->expects($this->once())
			->method('getUserId')
			->willReturn('admin');
		$mailbox = new Mailbox();
		$mailbox->setSyncNewToken('abc');
		$mailbox->setSyncChangedToken('def');
		$mailbox->setSyncVanishedToken('ghi');
		$query = new SearchQuery();
		$query->addFlag(Flag::is(Flag::SEEN));
		$this->filterStringParser->expects($this->once())
			->method('parse')
			->with('my search')
			->willReturn($query);
		$this->messageMapper->expects($this->once())
			->method('findByIds')
			->willReturn([
				$this->createMock(Message::class),
				$this->createMock(Message::class),
			]);
		$this->messageMapper->expects($this->once())
			->method('findThreadUnreadState')
			->willReturnArgument(0);
		$this->imapSearchProvider->expects($this->never())
			->method('findMatches');
		$this->previewEnhancer->expects($this->once())
			->method('process')
			->willReturnArgument(2);

		$messages = $this->search->findMessages(
			$account,
			$mailbox,
			'DESC',
			'my search',
			null,
			null,
			null,
			null,
			true
		);

		$this->assertCount(2, $messages);
	}

	public function testFindText() {
		$account = $this->createMock(Account::class);
		$account->expects($this->once())
			->method('getUserId')
			->willReturn('admin');
		$mailbox = new Mailbox();
		$mailbox->setSyncNewToken('abc');
		$mailbox->setSyncChangedToken('def');
		$mailbox->setSyncVanishedToken('ghi');
		$query = new SearchQuery();
		$query->addBody('my');
		$query->addBody('search');
		$this->filterStringParser->expects($this->once())
			->method('parse')
			->with('my search')
			->willReturn($query);
		$this->imapSearchProvider->expects($this->once())
			->method('findMatches')
			->with($account, $mailbox, $query)
			->willReturn([2, 3]);
		$this->messageMapper->expects($this->once())
			->method('findByIds')
			->willReturn([
				$this->createMock(Message::class),
				$this->createMock(Message::class),
			]);
		$this->messageMapper->expects($this->once())
			->method('findThreadUnreadState')
			->willReturnArgument(0);
		$this->previewEnhancer->expects($this->once())
			->method('process')
			->willReturnArgument(2);

		$messages = $this->search->findMessages(
			$account,
			$mailbox,
			'DESC',
			'my search',
			null,
			null,
			null,
			null,
			true
		);

		$this->assertCount(2, $messages);
	}

	private function mailbox(int $id, bool $cached, string $specialUse = '[]'): Mailbox {
		$mailbox = new Mailbox();
		$mailbox->setId($id);
		$mailbox->setSpecialUse($specialUse);
		if ($cached) {
			$mailbox->setSyncNewToken('abc');
			$mailbox->setSyncChangedToken('def');
			$mailbox->setSyncVanishedToken('ghi');
		}
		return $mailbox;
	}

	private function message(int $id, int $mailboxId): Message {
		$message = new Message();
		$message->setId($id);
		$message->setMailboxId($mailboxId);
		return $message;
	}

	public function testFindInAllMailboxesSkipsUncachedAndRepeatingMailboxes(): void {
		$account = $this->createMock(Account::class);
		$account->method('getUserId')
			->willReturn('admin');
		$inbox = $this->mailbox(1, true, '["inbox"]');
		$junk = $this->mailbox(2, true, '["junk"]');
		$this->mailboxMapper->expects($this->once())
			->method('findAll')
			->with($account)
			->willReturn([
				$inbox,
				$junk,
				$this->mailbox(3, false),
				$this->mailbox(4, true, '["all"]'),
				$this->mailbox(5, true, '["flagged"]'),
				$this->mailbox(6, false, '["archive"]'),
			]);
		$query = new SearchQuery();
		$query->setAllMailboxes(true);
		$this->filterStringParser->method('parse')
			->willReturn($query);
		$this->messageMapper->expects($this->exactly(2))
			->method('findIdsByQuery')
			->willReturnCallback(fn (Mailbox $mailbox) => match ($mailbox->getId()) {
				1 => [11, 12],
				2 => [21],
			});
		$this->messageMapper->expects($this->once())
			->method('sortIdsBySentAt')
			->with([11, 12, 21], 'DESC', 20, true)
			->willReturn([21, 11]);
		$this->messageMapper->expects($this->once())
			->method('findByIds')
			->with('admin', [21, 11], 'DESC')
			->willReturn([$this->message(21, 2), $this->message(11, 1)]);
		$processed = [];
		$this->previewEnhancer->expects($this->exactly(2))
			->method('process')
			->willReturnCallback(function (Account $account, Mailbox $mailbox, array $messages) use (&$processed) {
				$processed[$mailbox->getId()] = array_map(static fn (Message $message) => $message->getId(), $messages);
				return $messages;
			});

		$messages = $this->search->findMessages($account, $inbox, 'DESC', 'mailboxes:all', null, 20, null, null);

		$this->assertSame([21, 11], array_map(static fn (Message $message) => $message->getId(), $messages));
		$this->assertSame([2 => [21], 1 => [11]], $processed);
		$this->assertContainsEquals(Flag::not(Flag::DELETED), $query->getFlags());
	}

	public function testFindInAllMailboxesSearchesBodiesPerMailbox(): void {
		$account = $this->createMock(Account::class);
		$account->method('getUserId')
			->willReturn('admin');
		$inbox = $this->mailbox(1, true, '["inbox"]');
		$junk = $this->mailbox(2, true, '["junk"]');
		$this->mailboxMapper->method('findAll')
			->willReturn([$inbox, $junk]);
		$query = new SearchQuery();
		$query->setAllMailboxes(true);
		$query->addBody('invoice');
		$this->filterStringParser->method('parse')
			->willReturn($query);
		$this->imapSearchProvider->expects($this->never())
			->method('findMatches');
		$this->imapSearchProvider->expects($this->once())
			->method('findMatchesInMailboxes')
			->with($account, [$inbox, $junk], $query)
			->willReturn([2 => [200]]);
		$this->messageMapper->expects($this->once())
			->method('findIdsByQuery')
			->with($junk, $query, 'DESC', 20, [200])
			->willReturn([]);
		$this->messageMapper->method('sortIdsBySentAt')
			->willReturn([]);
		$this->messageMapper->method('findByIds')
			->willReturn([]);
		$this->previewEnhancer->expects($this->never())
			->method('process');

		$messages = $this->search->findMessages($account, $inbox, 'DESC', 'mailboxes:all body:invoice', null, 20, null, null);

		$this->assertSame([], $messages);
	}

	public function testFindInAllMailboxesFromFlaggedIsNotLimitedToFlagged(): void {
		$account = $this->createMock(Account::class);
		$account->method('getUserId')
			->willReturn('admin');
		$flagged = $this->mailbox(5, true, '["flagged"]');
		$this->mailboxMapper->method('findAll')
			->willReturn([$flagged, $this->mailbox(1, true, '["inbox"]')]);
		$query = new SearchQuery();
		$query->setAllMailboxes(true);
		$this->filterStringParser->method('parse')
			->willReturn($query);
		$searched = [];
		$this->messageMapper->method('findIdsByQuery')
			->willReturnCallback(function (Mailbox $mailbox) use (&$searched) {
				$searched[] = $mailbox->getId();
				return [];
			});
		$this->messageMapper->method('sortIdsBySentAt')
			->willReturn([]);
		$this->messageMapper->method('findByIds')
			->willReturn([]);

		$this->search->findMessages($account, $flagged, 'DESC', 'mailboxes:all', null, 20, null, null);

		$this->assertNotContainsEquals(Flag::is(Flag::FLAGGED), $query->getFlags());
		$this->assertSame([5, 1], $searched);
	}

	public function testFindInAllMailboxesKeepsAllMailWithoutArchive(): void {
		$account = $this->createMock(Account::class);
		$account->method('getUserId')
			->willReturn('admin');
		$inbox = $this->mailbox(1, true, '["inbox"]');
		$this->mailboxMapper->method('findAll')
			->willReturn([$inbox, $this->mailbox(4, true, '["all"]')]);
		$query = new SearchQuery();
		$query->setAllMailboxes(true);
		$this->filterStringParser->method('parse')
			->willReturn($query);
		$searched = [];
		$this->messageMapper->method('findIdsByQuery')
			->willReturnCallback(function (Mailbox $mailbox) use (&$searched) {
				$searched[] = $mailbox->getId();
				return [];
			});
		$this->messageMapper->method('sortIdsBySentAt')
			->willReturn([]);
		$this->messageMapper->method('findByIds')
			->willReturn([]);

		$this->search->findMessages($account, $inbox, 'DESC', 'mailboxes:all', null, 20, null, null);

		$this->assertSame([1, 4], $searched);
	}

	public function testFindInOneMailboxDoesNotLookAtOtherMailboxes(): void {
		$account = $this->createMock(Account::class);
		$account->method('getUserId')
			->willReturn('admin');
		$inbox = $this->mailbox(1, true, '["inbox"]');
		$this->filterStringParser->method('parse')
			->willReturn(new SearchQuery());
		$this->mailboxMapper->expects($this->never())
			->method('findAll');
		$this->messageMapper->expects($this->never())
			->method('sortIdsBySentAt');
		$this->messageMapper->expects($this->once())
			->method('findIdsByQuery')
			->with($inbox)
			->willReturn([]);
		$this->messageMapper->method('findByIds')
			->willReturn([]);
		$this->previewEnhancer->method('process')
			->willReturnArgument(2);

		$messages = $this->search->findMessages($account, $inbox, 'DESC', 'subject:invoice', null, 20, null, null);

		$this->assertSame([], $messages);
	}

	public function testFindMessagesFlagsThreadsWithUnreadMessagesInTheThreadedView(): void {
		$account = $this->createMock(Account::class);
		$account->method('getUserId')->willReturn('admin');
		$mailbox = new Mailbox();
		$mailbox->setSyncNewToken('abc');
		$mailbox->setSyncChangedToken('def');
		$mailbox->setSyncVanishedToken('ghi');
		$this->filterStringParser->method('parse')->willReturn(new SearchQuery());
		$found = [$this->createMock(Message::class)];
		$flagged = [$this->createMock(Message::class), $this->createMock(Message::class)];
		$this->messageMapper->method('findByIds')->willReturn($found);
		$this->messageMapper->expects($this->once())
			->method('findThreadUnreadState')
			->with($found)
			->willReturn($flagged);
		$this->previewEnhancer->expects($this->once())
			->method('process')
			->with($account, $mailbox, $flagged)
			->willReturnArgument(2);

		$messages = $this->search->findMessages($account, $mailbox, 'DESC', null, null, null, null, IMailSearch::VIEW_THREADED, true);

		$this->assertSame($flagged, $messages);
	}

	public function testFindMessagesDoesNotLookUpThreadsInTheSingletonView(): void {
		$account = $this->createMock(Account::class);
		$account->method('getUserId')->willReturn('admin');
		$mailbox = new Mailbox();
		$mailbox->setSyncNewToken('abc');
		$mailbox->setSyncChangedToken('def');
		$mailbox->setSyncVanishedToken('ghi');
		$this->filterStringParser->method('parse')->willReturn(new SearchQuery());
		$found = [$this->createMock(Message::class)];
		$this->messageMapper->method('findByIds')->willReturn($found);
		$this->messageMapper->expects($this->never())
			->method('findThreadUnreadState');
		$this->previewEnhancer->method('process')->willReturnArgument(2);

		$messages = $this->search->findMessages($account, $mailbox, 'DESC', null, null, null, null, IMailSearch::VIEW_SINGLETON);

		$this->assertSame($found, $messages);
	}

	public function testFindMessagesMatchesUnreadThreads(): void {
		$account = $this->createMock(Account::class);
		$account->method('getUserId')->willReturn('admin');
		$mailbox = new Mailbox();
		$mailbox->setSyncNewToken('abc');
		$mailbox->setSyncChangedToken('def');
		$mailbox->setSyncVanishedToken('ghi');
		$query = new SearchQuery();
		$this->filterStringParser->method('parse')->willReturn($query);
		$this->messageMapper->expects($this->once())
			->method('findIdsByQuery')
			->with($mailbox, $query, 'DESC', null, null, null, true)
			->willReturn([]);
		$this->messageMapper->method('findByIds')->willReturn([]);
		$this->messageMapper->method('findThreadUnreadState')->willReturnArgument(0);
		$this->previewEnhancer->method('process')->willReturnArgument(2);

		$this->search->findMessages($account, $mailbox, 'DESC', null, null, null, null, IMailSearch::VIEW_THREADED, true);
	}

	public function testFindMessagesWithBodySearchMatchesUnreadThreads(): void {
		$account = $this->createMock(Account::class);
		$account->method('getUserId')->willReturn('admin');
		$mailbox = new Mailbox();
		$mailbox->setSyncNewToken('abc');
		$mailbox->setSyncChangedToken('def');
		$mailbox->setSyncVanishedToken('ghi');
		$query = new SearchQuery();
		$query->addBody('text');
		$this->filterStringParser->method('parse')->willReturn($query);
		$this->imapSearchProvider->method('findMatches')->willReturn([2, 3]);
		$this->messageMapper->expects($this->once())
			->method('findIdsByQuery')
			->with($mailbox, $query, 'DESC', null, [2, 3], null, true)
			->willReturn([]);
		$this->messageMapper->method('findByIds')->willReturn([]);
		$this->messageMapper->method('findThreadUnreadState')->willReturnArgument(0);
		$this->previewEnhancer->method('process')->willReturnArgument(2);

		$this->search->findMessages($account, $mailbox, 'DESC', 'text', null, null, null, IMailSearch::VIEW_THREADED, true);
	}

	public function testFindMessagesWithoutUnreadThreadsForOtherCallers(): void {
		$account = $this->createMock(Account::class);
		$account->method('getUserId')->willReturn('admin');
		$mailbox = new Mailbox();
		$mailbox->setSyncNewToken('abc');
		$mailbox->setSyncChangedToken('def');
		$mailbox->setSyncVanishedToken('ghi');
		$query = new SearchQuery();
		$this->filterStringParser->method('parse')->willReturn($query);
		$this->messageMapper->expects($this->once())
			->method('findIdsByQuery')
			->with($mailbox, $query, 'DESC', null, null, null, false)
			->willReturn([]);
		$this->messageMapper->method('findByIds')->willReturn([]);
		$this->messageMapper->expects($this->never())->method('findThreadUnreadState');
		$this->previewEnhancer->method('process')->willReturnArgument(2);

		$this->search->findMessages($account, $mailbox, 'DESC', 'is:unread', null, null, null, IMailSearch::VIEW_THREADED);
	}
}
