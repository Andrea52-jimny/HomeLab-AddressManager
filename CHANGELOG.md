# Changelog

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-26

First public release.

### Added
- Service status: the server checks every address at most once a minute, while a
  page is open. It can be turned off globally or per address.
- Pinned services at the top of the view, category filters, one-click copy of an
  address, and Enter to open the first search result.
- "Host e porte" page: which ports are in use on each machine, with a warning
  for duplicated addresses (also shown while filling in the form).
- Import and export from the admin panel, choosing single addresses, folders or
  categories: JSON with every field, or HTML bookmarks compatible with browsers.
  Importing only adds what is missing.
- Password change, and an option to require the password for the view as well.
- Limit on failed logins: 10 in 5 minutes per client address.
- Duplicate action for addresses, light and dark themes, phone layout.
- `WEB_PORT` in `.env`.

### Changed
- New interface, in the same family as the other HomeLab apps. The font is bundled.
- PHP 8.4 (8.2 reaches end of life on 31 December 2026).
- External icons are loaded from the site itself first; Google's favicon service
  is used only when the site has none.
- New addresses are added at the end of the list.

### Fixed
- Names of categories containing only private items were sent to visitors.
- Changing the password signs out every other session.

### Upgrading
The database schema moves from version 4 to 5 on the first page load. It only adds
columns and tables; existing data is not modified.
