# Own build (v5.13.6-db, branch `branch-5-13`)

Own build of Nextcloud Mail: upstream tag v5.13.6 plus the changes below, while they wait for
review upstream. This branch is never submitted as a pull request; every change also lives on its
own branch (against `main` where it has been submitted upstream).

The installable package is attached to the matching release of this repository. Its version is
5.13.6.1: above the upstream number, so the database changes of this build run, and still
below 5.13.7, so Nextcloud replaces it with the next official Mail release from the app store;
install the next own build instead if you want to keep these changes. Nextcloud does not install a
lower version over it, so going back to an older package needs the version in its
`appinfo/info.xml` raised. Use it at your own
risk and keep a copy of the `mail` app folder you replace.

The last column refers to the item in our own wish list.

## In this build

| Change | Branch | Upstream | List |
|---|---|---|---|
| Fold an account to a single line, indent its mailboxes | `feat/fold-accounts` | PR #13736, **merged** 2026-11-20 (in `main`, not in a 5.13 release) | 1 |
| Optional account label in combined mailboxes, label as mailbox name, label in the navigation | `feat/account-label` (+ `v5.12.3-db-account-label-name`) | PR #14336, open (one commit against `main`, Vue 3; its review fixes are in this build too, the label form stays usable while saving and the label shrinks with the row since 5.13.6-db). Label text in the account color in the light theme, lightened only in the dark theme (since 5.13.4-db.3) | 2 |
| Maximized composer uses the screen and is remembered after a reload | `feat/composer-maximize` | not submitted | 3 |
| Reply to the open message with Ctrl+R / Cmd+R | `feat/reply-shortcut` | not submitted | 4 |
| Mailbox search: subqueries instead of joins, correlated subqueries, tag ids as integers | `perf/search-recipient-subqueries` (deleted) | PR #13803, **merged**; backported to stable5.13 (#13848) and stable5.12 (#13851) | 5 |
| Fetch preview body parts in batches; analyze structure before attachment names | `perf/preview-enhancer-attachments` | not submitted; since 5.13.6 upstream analyzes the previews in chunks before the attachment names itself, so the build carries the upstream version of `PreviewEnhancer` | 5 |
| Cache the HTML body fetched on a cache miss | `perf/cache-html-body-miss` | not submitted | 5 |
| Abort superseded envelope list requests | `perf/cancel-stale-envelope-loads` | not submitted | 5 |
| Fetch the text parts of a message in one request | `perf/message-open-single-fetch` | not submitted | 5 |
| Apply the limit once across body search chunks | `perf/body-search-global-limit` | not submitted | 5 |
| Sync: at most one page of new messages when the client knows none (fixed the sync OOM loop) | `fix/sync-without-known-ids` | PR #13823, **merged** 2026-11-20, in upstream 5.13.4; the build now carries the upstream version (the initial sync returns no messages, the client loads the first page itself) | – |
| Show the own build version in About | – (build only) | never | – |
| No draft of a reply or forward the user didn't edit | `fix/no-draft-without-edits` | not submitted (main port needed) | 9 |
| No draft of a new message with nothing but the signature (no text, subject, recipients or attachments) | `fix/no-draft-signature-only` | not submitted | 9 |
| Reply actions named after what they do ("Reply all" / "Reply") | `fix/no-draft-without-edits` | not submitted | 11 |
| Reply from the message list again | `feat/list-reply` | not submitted | 16 |
| Type to find an account or alias in the From field | `feat/searchable-from` | not submitted | 8 |
| Convert non-UTF-8 subjects and recipients before insert | `fix/utf8-recipient-labels` | PR #13782, open. The build carries the first version; the reworked PR (invalid UTF-8 replaced in `Address::getLabel()` and in Message-ID/In-Reply-To/References) is not in it yet, see below | – |
| `mail:account:list` and better account commands | `feat/account-commands-help` | not submitted | – |
| Number of messages of a thread in the message list, also in the unread dot; updated after a background sync, up and down | `feat/thread-count` | not submitted. Also for a reply in another folder, such as Sent (since 5.13.4-db.5) | 13a |
| Select across date groups, and "Select all" | `feat/select-across-groups` | not submitted. Shift-click range starts from the last clicked message itself, not its old position in the list (since 5.13.4-db.4) | 15 |
| Open an office attachment in the office app (click or menu), on its editor page; PDFs too with Euro-Office/ONLYOFFICE; also CSV, and TXT, MD, TSV, Pages, Numbers and Keynote with Euro-Office/ONLYOFFICE; LOG, JSON, XML, YAML, conf, HTML and PHP open in Text as source, in the Viewer over Mail | `feat/open-attachment-in-office` | not submitted | 14 |
| Configurable single-key shortcuts of the message list, and a key to mark as spam | `feat/configurable-shortcuts` | not submitted | – |
| Reply among the configurable shortcuts, Ctrl/Cmd combinations (e.g. R to reply, Ctrl+R to refresh); own keys kept after a reload; a plain reply key can still be typed in the composer | `feat/configurable-reply-refresh` | not submitted | 21 |
| Favorite among the actions shown when hovering a message | `feat/hover-favorite` | not submitted | 20 |
| Refresh the open message list every 5/15/30/60 minutes (default 15) or manually | `feat/auto-refresh` | not submitted | 19 |
| In a thread, save or open the attachment of its own message (was: same attachment number of the selected message, e.g. an .eml instead of a PDF) | `fix/attachment-of-its-own-message` (upstream: `fix/attachment-save-own-message`) | PR #14007, **merged** in `main` ("Save to Files" part; opening in office is own-build only) | 23 |
| Archive several selected threads at once, each to the archive mailbox of its own account (one thread after another, see below) | `feat/archive-selection` | not submitted | 24 |
| Play audio attachments in the message (player in the attachment, click plays or pauses) | `feat/play-audio-attachments` | not submitted | 25 |
| Table-based HTML signatures keep their layout (table and cell attributes and styles, linked images, no figure or cell paragraph margins) | `fix/signature-html-formatting` | not submitted | – |
| Composer shows images from hosts the admin allows (setting `composer_image_domains`, see below) | `fix/signature-html-formatting` | not submitted | – |
| Phone number links (`tel:`) in received HTML messages stay clickable | `fix/html-tel-links` (against `main`) | not submitted | – |
| Sync: no message skipped for good when it arrives during a sync (token taken before the search; new messages filtered by UID, so a missing one below the highest cached UID is synced too) | `fix/sync-token-before-search` (against `main`) | PR #14030, closed in favor of #14338 (open). Since 5.13.6-db on top of the upstream partial sync that fetches new UIDs in chunks: the token is still taken before the search and new UIDs are filtered on the cached UIDs | – |
| Saving to Files leaves no empty file behind when the write is blocked (e.g. by the antivirus app) | `fix/no-empty-file-after-blocked-save` | not submitted | – |
| Openable attachments are copied to "Mail attachments" when a message is opened (not from junk, up to 25 MB), so a click opens at once; copies unused for 7 days and unchanged move to the trash bin, changed ones stay | `feat/prefetch-attachments` | not submitted | – |
| Virus scan of received mail with ClamAV: an infected message has its attachments blocked (download, preview, zip, Save to Files, open, forward, API) and moves to junk or trash; settings in Administration > Groupware (see below) | `feat/attachment-virus-scan` | proposed in issue #14091 | – |
| Delete selected threads one after another instead of all at once (parallel logins were refused by the mail server, after three refusals Mail locked the account for up to three hours: "Too many auth attempts") | `fix/sequential-thread-delete` (against `main`) | PR #14267, **merged** 2026-11-24, in upstream 5.13.5 | – |
| Delete a thread over one IMAP connection instead of one login per message (`main` already batches this) | `fix/thread-delete-one-connection` | not needed upstream | – |
| Actions menu of an account named for screen readers, as in PR #13736 | `feat/fold-accounts` | PR #13736, merged | 1 |
| "Show priority inbox" switch in Appearance: when off, the priority inbox is not in the navigation and the app opens the unified inbox (issue #7630) | `feat/hide-priority-inbox` (against `main`), 5.13 port `feat/hide-priority-inbox-5.13` | PR #14334, open; review fixes in the build since 5.13.6-db (deleting the open folder opens the default mailbox, with one account its inbox) | 6 |
| "Use AI features" switch in Assistance features: when off, no summaries, smart replies, translation, event suggestions or follow-up reminders, and the backend sends none of the user's messages to the assistant; the follow-up switch is now also enforced in the backend (issue #12550) | `feat/user-ai-toggle` (against `main`), 5.13 port `feat/user-ai-toggle-5.13` | PR #14335, open; also blocks the translation offer and an open translation dialog, and for a delegated mailbox the owner's choice counts (review fixes in the build since 5.13.6-db) | – |
| Search in all folders of the account (chip "All folders" and a checkbox in the search dialog, issue #8966); a hit from another folder shows the folder name, a hit in junk a red "Junk" label. Only folders opened at least once are searched; turn on "Sync in background" for Junk to find recent junk | `feat/search-all-mailboxes` | not submitted (#8966: "not planned") | 26 |
| A reply starts from the alias the message was sent to (To, then Cc, then From; From first in Sent and for follow-ups), only from the account holding the message; the sender can still be changed | `feat/reply-from-alias` | port of PR #13802 (Lorenz Loesch, issue #6236), open; "Reply" to a mailing list message still goes to the sender as in 5.13 | 27 |

## Settings

| Setting | Default | Purpose |
|---|---|---|
| `composer_image_domains` | empty | Host names (comma separated) the Mail page may load images from over https, e.g. the host of a signature generator. Without it, a pasted signature with images hosted elsewhere shows broken images in the composer (recipients do see them). |

```
occ config:app:set mail composer_image_domains --value=signatures.example.com
```

Only plain host names are accepted; anything with a scheme, path, port or wildcard is ignored.

The virus scan is set up in Administration > Groupware > Virus scan. It is off by default. Without
an own ClamAV address, Mail uses the daemon (`tcp://host:port`) or socket of the Antivirus for files
app; its `clamscan` executable mode is not supported. Messages larger than the stream limit of
ClamAV count as not scannable; `antivirus_max_size` (bytes) overrides the limit taken from the
antivirus app and should stay at or below `StreamMaxLength` in `clamd.conf`.

| Setting | Default | Purpose |
|---|---|---|
| `antivirus_enabled` | off | Scan received messages with attachments |
| `antivirus_infected_action` | `junk` | Move an infected message to `junk`, `trash`, or leave it (`none`) |
| `antivirus_allow_infected_download` | off | Users may still download, open and forward infected attachments |
| `antivirus_allow_unscanned` | off | Attachments that could not be scanned are available with a warning instead of blocked |
| `antivirus_clamd_address` | empty | ClamAV daemon, `tcp://host:port` or `unix:///path/to/clamd.sock` |
| `antivirus_max_size` | 0 | Largest message sent to ClamAV in bytes; 0 takes the limit of the antivirus app, else 25 MiB |

`.log` attachments open in Text only when the server maps that extension to a text type. Add this
to `config/mimetypemapping.json` (keep what is already there), then update the database:

```
{ "log": ["text/plain"] }
occ maintenance:mimetype:update-db --repair-filecache
```

## Notes for upstream

Points to settle before submitting `fix/signature-html-formatting` to nextcloud/mail:

- **Two changes in one branch.** Split them into two PRs: the HTML support for table layouts
  (`htmlSupport.js`, `CellParagraphPlugin`, `LinkImage`, figure `margin: 0`) and the
  `composer_image_domains` setting.
- **The setting relaxes the page's content security policy.** Explain why it is safe: it is
  empty by default, admin-only, https and plain host names only, and received messages are
  not affected (they render in a frame with their own policy and load remote images through
  the proxy). Maintainers may prefer an admin settings field over an `occ`-only setting, or
  proxying composer images instead of allowing hosts.
- **Port to `main` (Vue 3).** The editor config moved there; check the CKEditor version and
  whether `LinkImage` is already loaded.
- **Behaviour changes to mention:** bold in a pasted signature comes back as `<strong>`;
  image figures go out with `margin: 0`; a single plain paragraph in a table cell is unwrapped
  in the sent HTML.
- **Tests:** `src/tests/unit/ckeditor/htmlSupport.spec.js` (a table-based signature survives
  a round trip) and `tests/Unit/Controller/PageControllerTest.php` (host filtering).

## Not in this build

| Change | Branch | Why |
|---|---|---|
| Reworked UTF-8 fix of PR #13782: invalid UTF-8 replaced in `Address::getLabel()` and in Message-ID/In-Reply-To/References, `AddressTest` runs with the unit tests | `fix/utf8-recipient-labels` (fork copy, commits 89e9c514d and 5e09d39f9) | made for the review on `main` on 2026-12-09; the build still has the first version, which covers the same cases on insert |
| Remove the `loadMore` bus handler when a list unmounts | `fix/mailbox-unsubscribe-load-more` | `main` only: 5.13 uses `load-more` everywhere |
| Reconcile known messages on the initial sync | `fix/sync-init-reconcile-known` | follow-up on #13823, never submitted or tested in a build |
| At most `MAX_NEW_MESSAGES` new messages per partial sync | `fix/partial-sync-bound` | obsolete: upstream fixed #13778 with #14322/#14323 |
| Preview structure analyzed before attachment names | `perf/preview-enhancer-attachments` | upstream 5.13.6 does this itself, in chunks |

Check this table after every rebuild on a new upstream version: every own commit of a branch
should be in `git log --format=%s vX.Y.Z..branch-5-13` or listed here.

## Branches

Every branch of our own, also those not in this build. Keep this list up to date with every new
branch, so it stays clear which changes are ours and where they live. All are on the fork
(`dillardblom/nextcloud-mail`). "5.12" means based on the 5.12 line and merged into the own
builds; "main" means against upstream `main`, for a pull request.

| Branch | Base | In this build | Note |
|---|---|---|---|
| `branch-5-13` | v5.13.6 (v5.13.1 until 2026-11-20, v5.13.3 until 2026-11-26, v5.13.4 until 2026-12-11) | – | this build |
| `v5.12.3-db` … `v5.12.6-db` | 5.12 | merged | earlier own builds; `v5.12.6-db` still takes later work |
| `v5.12.2-db` | 5.12 | no | first own build; local and fork copies differ, the fork is the newer one |
| `feat/fold-accounts` | main | yes | PR #13736, merged |
| `v5.12.2-db-pr13736`, `v5.12.2-db-pr13736-align` | 5.12 | no | 5.12 versions of #13736 tried in the build; replaced by `feat/fold-accounts` |
| `pr-13736-screenshots` | main | no | screenshots for #13736 |
| `feat/account-label`, `v5.12.3-db-account-label-name` | main / 5.12 | yes | `feat/account-label` is PR #14336 (one commit on `main`, Vue 3, with the navigation label); the review fixes are applied to this build directly in `branch-5-13` |
| `pr-hide-priority-inbox-screenshots`, `pr-user-ai-toggle-screenshots`, `pr-account-label-screenshots`, `pr-mailbox-remount-screenshots` | – | yes | images for the PR descriptions only |
| `fix/mailbox-load-on-remount` | main | yes | PR #14367, closed in favor of #14346 (same fix by a maintainer) |
| `fix/mailbox-unsubscribe-load-more` | main | yes | PR #14368: remove the `loadMore` bus handler on unmount (split off from #14367); main only, not needed in this build |
| `feat/composer-maximize` | main | yes | |
| `feat/reply-shortcut` | main | yes | |
| `perf/preview-enhancer-attachments` | main | replaced by upstream | upstream 5.13.6 does the same |
| `perf/cache-html-body-miss` | main | yes | |
| `perf/cancel-stale-envelope-loads` | main | yes | |
| `perf/message-open-single-fetch` | main | yes | |
| `perf/body-search-global-limit` | main | yes | |
| `fix/sync-without-known-ids` | main | yes | PR #13823, merged |
| `fix/sync-init-reconcile-known` | main | no | follow-up on #13823: reconcile known messages on the initial sync; not submitted |
| `fix/partial-sync-bound` | main | no | at most `MAX_NEW_MESSAGES` new messages per partial sync (upstream issue #13778); not submitted |
| `fix/sync-token-before-search` | main | yes | PR #14030, closed in favor of #14338 |
| `fix/utf8-recipient-labels` | main | first version only | PR #13782; the fork copy is the reworked PR (not in the build yet), the local copy the older 5.12 version that is in the build |
| `feat/account-commands-help` | main | yes | |
| `fix/no-draft-without-edits` | 5.12 | yes | needs a port to `main` |
| `fix/no-draft-signature-only` | 5.12 | yes | |
| `feat/list-reply` | 5.12 | yes | |
| `feat/searchable-from` | 5.12 | yes | |
| `feat/thread-count` | 5.12 | yes | |
| `feat/select-across-groups` | 5.12 | yes | |
| `feat/open-attachment-in-office` | 5.12 | yes | |
| `feat/configurable-shortcuts` | 5.12 | yes | |
| `feat/configurable-reply-refresh` | 5.12 | yes | on top of `feat/configurable-shortcuts` |
| `feat/hover-favorite` | 5.12 | yes | |
| `feat/auto-refresh` | 5.12 | yes | |
| `fix/attachment-of-its-own-message` | 5.12 | yes | build version, with opening in office |
| `fix/attachment-save-own-message` | main | – | PR #14007, merged |
| `feat/archive-selection` | 5.12 | yes | |
| `fix/sequential-thread-delete` | main | yes | PR #14267, merged |
| `feat/hide-priority-inbox`, `feat/hide-priority-inbox-5.13` | main / 5.13 | yes | PR #14334 |
| `feat/user-ai-toggle`, `feat/user-ai-toggle-5.13` | main / 5.13 | yes | PR #14335 |
| `fix/thread-delete-one-connection` | 5.12 | yes | `main` already batches this |
| `feat/play-audio-attachments` | 5.12 | yes | |
| `fix/signature-html-formatting` | 5.12 | yes | see Notes for upstream |
| `fix/html-tel-links` | main | yes | |
| `fix/no-empty-file-after-blocked-save` | 5.12 | yes | |
| `feat/prefetch-attachments` | 5.12 | yes | on top of `feat/open-attachment-in-office` |
| `feat/attachment-virus-scan` | 5.12 | yes | on top of `feat/prefetch-attachments`; issue #14091 |
| `feat/search-all-mailboxes` | 5.13 | yes | on top of `branch-5-13` |
| `feat/reply-from-alias` | 5.13 | yes | on top of `branch-5-13`; port of upstream PR #13802 |

Not in the list: `backup/*` (local states before a squash or rewrite) and
`upstream-pr-13206` / `v5.12.2-db-pr13206` (someone else's pull request #13206, tried in a build).

## Install

Download the newest `mail-v5.13.6-db.N.tar.gz` (or `mail-v5.13.6-db.tar.gz`) from the [releases](https://github.com/dillardblom/nextcloud-mail/releases), then on the server:

1. Make a copy of the current `apps/mail` or `custom_apps/mail` folder.
2. Unpack the package next to that folder as the web server user, and swap the two folders.
3. Run `occ upgrade`, and make browsers load the new scripts (they keep the old ones while the
   version number stays the same): raise the theming cachebuster with
   `occ config:app:set theming cachebuster --value=<current value + 1>`.

The code integrity check will report the mail app as changed; that is expected for a build that is
not signed by Nextcloud.

When the version number goes up (a new upstream base or a build with database changes),
`occ upgrade` keeps the server in maintenance mode until it is done: on nc01 that took about
11 minutes on 2026-12-11 (the code integrity check is slow under the IO load of the host). Plan
it at a quiet moment and tell the users. A build with the same version number only needs the
folder swap and the cachebuster, without downtime.

Keep the old folder outside `custom_apps` while `occ upgrade` runs: a copy such as `mail.old`
inside it is seen as an app ("mailold") and the upgrade stops in maintenance mode.

A script that runs `occ app:update --all` after a server update (AIO did, the workspace
`update.sh` on nc01 does too) replaces this build as soon as the app store has a higher version.

## Next base

Base `branch-5-13` follows the stable5.13 tags. To carry later work from the 5.12 build:
`git merge v5.12.6-db`. For a new upstream 5.13.x, merge that tag.

Merge with care between the 5.12 and 5.13 lines: their merge base predates 5.12, so git reports
conflicts in files upstream did not change. Merge per file with the previous upstream tag as the base.

6.0 (Vue 3, `main`) only once it is stable; the UI changes then need porting.
