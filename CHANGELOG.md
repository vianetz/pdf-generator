# Change Log
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/)
and this project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]
### Changed
- FPDF library to version 1.8.5 or higher, as older versions fail on PHP 8 and above

## [8.0.0] - 2026-12-10
### Added
- `Pdf::attachContent()` to attach contents without a file
### Changed
- **Breaking:** `MergerInterface::addAttachment()` and `PdfMerge::addAttachment()` take the content and file name instead of a file name
- `Pdf::attach()` reads the file immediately, so it may be removed afterwards, and throws `FileNotFoundException` for missing files
- `Merger\ZugferdFpdf`: an attached ZUGFeRD/Factur-X XML makes the pdf a PDF/A-3 hybrid invoice (XMP metadata, `AFRelationship /Alternative`, PDF 1.7); fonts must be embedded for PDF/A-3 conformance
- Several ZUGFeRD XML files are only embedded, as a hybrid invoice represents exactly one invoice
- Other attachments next to a ZUGFeRD XML are restricted to the mime types horstoeko supports

## [7.0.0] - 2026-12-08
### Changed
- Renderer is locked down by default: no inline php, javascript or remote resources and no chroot to `/`, see `Config` for the options to enable them
- Remote resources can only be loaded from hosts allowed via `Config::setAllowedRemoteHosts()`
- `Config::setChrootDir()` rejects the file system root
- Dompdf library to version 3.1 or higher
### Removed
- TCPDF based merger `Merger\Fpdi`, use the default `Merger\Fpdf` instead (FPDI does not support `tecnickcom/tcpdf` 7 and above)

## [6.1.0] - 2026-08-09
### Changed
- Every render works on a copy of the merger, so custom mergers with mutable state have to implement `__clone()`
- Tests are no longer part of the distributed package
### Fixed
- "FPDF error: The document is closed" when adding a document or attachment after a first render

## [6.0.0] - 2026-08-09
### Changed
- Supported paper sizes limited to a3, a4, a5, letter and legal
- `Vianetz\Pdf\Exception` is an interface now, all exceptions extend the matching SPL exception
### Fixed
- Missing files, empty documents and attachments added after a render no longer result in incomplete PDFs

## [5.0.0] - 2025-01-10
### Added
- Merger for Zugferd PDFs, i.e. PDFs with XML attachments
### Changed
- TCPDF to Fpdf library for merging as default (both libraries supported now)
- Several public interfaces to support type hints and make purpose clearer
- The general pdf background file is now used for the first page as well, unless a dedicated background
  file for the first page is set - this reverses the behaviour introduced in 1.0.3
- A missing pdf background template file now throws a `FileNotFoundException` instead of being silently
  ignored, i.e. rendering no longer continues without the background
### Removed
- Deprecated ZendPdf merger  

## [4.0.2] - 2024-10-13
### Changed
- Dompdf library to version 3.x

## [4.0.1] - 2023-11-10
### Fixed
- Issue with total page count not being replaced for some font families

## [4.0.0] - 2023-07-09
### Changed
- Raised minimum PHP version to 7.4
- Small refactorings for typehints
- Debug file appends content now
### Fixed
- Issue with pdf author not being set correctly

## [3.1.0] - 2022-08-24
### Changed
- Upgraded DomPDF library to version 2
- Upgraded other dependences
- Raised minimum PHP version to 7

## [3.0.0] - 2021-06-01
### Changed
- Refactored logic for pdf attachment files
- Switched from deprecated FPDF library to TCPDF

## [2.2.0] - 2021-02-05
### Added
- Added support for PHP 8
### Changed
- Updated PDF libraries

## [2.1.0] - 2020-12-19
### Added
- Total page count is now available via placeholder `__PDF_TPC__` 

## [2.0.0] - 2020-11-05
### Changed
- Upgraded DomPDF dependency to 0.8.6 and added chroot setting

## [1.4.0] - 2020-10-15
### Changed
- `PdfMerge` class can now automatically instantiate the merger class

## [1.3.0] - 2020-10-04
### Changed
- No temporary files necessary for pdf merging anymore

## [1.2.2] - 2020-10-03
### Changed
- Updated dependency for DomPdf library (because they introduced breaking changes in 0.8.6)

## [1.2.1] - 2019-07-11
### Fixed
- Improved dependency constraints in ```composer.json``` for better compatibility

## [1.2.0] - 2019-03-28
### Added
- Added setter for pdf background templates

## [1.1.1] - 2019-02-23
### Added
- Updated Fpdi library to version 2.2

## [1.1.0] - 2018-01-05
### Added
- Configuration for paper orientation and size 

## [1.0.3] - 2017-09-13
### Fixed
- Fixed issue that pdf background file for subsequent pages will also be taken for first page

## [1.0.2] - 2017-08-09
### Fixed
- PDF author is now set correctly

## [1.0.1] - 2017-06-06
### Fixed
- Corrected library dependencies

## [1.0.0] - 2017-05-06
### Added
- Initial version of the library
