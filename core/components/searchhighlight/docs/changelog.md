# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.2.1] - 2026-12-29

### Security

- Fix the execution of MODX tags sent in the searched request parameter

### Fixed

- No replacements in scripts, styles, textareas, comments, section markers, the highlight chunk's HTML tags and non-HTML resources
- Correct handling of HTML entities, including numeric ones
- No broken pages or errors with extra spaces, invalid or array request parameters, terms like `_`, or a missing highlight chunk
- The system setting `searchTerms` is used to replace the search terms marker
- Correct link for removing the highlighting without friendly URLs
- PHP 8.1 deprecation messages
- The system setting `debug` logs information in the MODX error log

## [2.2.0] - 2022-02-03

### Changed

- Code refactoring
- Full MODX 3 compatibility

## [2.1.2] - 2020-07-31

### Changed

- No replacements in html tags

## [2.1.1] - 2019-03-13

### Changed

- The search is working case insensitive again

## [2.1.0] - 2019-02-24

### Changed

- Totally refactored code

### Added

- Added all available system settings

## [2.0.0] - 2015-11-30

### Added

- Initial release for MODX Revolution
