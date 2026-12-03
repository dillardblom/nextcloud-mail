<?php

declare(strict_types=1);

/*
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Mail\Tests\Unit\Service\Search;

use ChristophWurst\Nextcloud\Testing\TestCase;
use OCA\Mail\Service\Search\FilterStringParser;

class FilterStringParserTest extends TestCase {
	private FilterStringParser $parser;

	protected function setUp(): void {
		parent::setUp();

		$this->parser = new FilterStringParser();
	}

	public function testSearchesOneMailboxByDefault(): void {
		$query = $this->parser->parse('subject:invoice');

		$this->assertFalse($query->getAllMailboxes());
	}

	public function testSearchesAllMailboxes(): void {
		$query = $this->parser->parse('subject:invoice mailboxes:all');

		$this->assertTrue($query->getAllMailboxes());
		$this->assertSame(['invoice'], $query->getSubjects());
	}

	public function testIgnoresUnknownMailboxesValue(): void {
		$query = $this->parser->parse('mailboxes:some');

		$this->assertFalse($query->getAllMailboxes());
	}
}
