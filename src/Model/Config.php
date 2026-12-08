<?php
declare(strict_types=1);

/**
 * @section LICENSE
 * This file is created by vianetz <info@vianetz.com>.
 * The code is distributed under the GPL license.
 *
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@vianetz.com so we can send you a copy immediately.
 *
 * @package     Vianetz\Pdf
 * @author      Christoph Massmann, <cm@vianetz.com>
 * @link        https://www.vianetz.com
 * @copyright   Copyright (c) since 2006 vianetz - Dipl.-Ing. C. Massmann (https://www.vianetz.com)
 * @license     http://www.gnu.org/licenses/gpl-3.0.txt GNU GENERAL PUBLIC LICENSE
 */

namespace Vianetz\Pdf\Model;

use Vianetz\Pdf\UnsupportedChrootDirException;

final class Config
{
    public const PAPER_ORIENTATION_LANDSCAPE = 'landscape';
    public const PAPER_ORIENTATION_PORTRAIT = 'portrait';

    private const DEFAULT_PDF_SIZE = 'a4';

    /** Always one of the names in {@see \Vianetz\Pdf\Model\PaperSize} - validated by {@see self::setPdfSize()}. */
    private string $pdfSize = self::DEFAULT_PDF_SIZE;
    private string $pdfOrientation = self::PAPER_ORIENTATION_PORTRAIT;
    private string $pdfAuthor = '';
    private string $pdfTitle = '';
    private bool $isDebugMode = false;
    private string $tempDir = '';

    /** What the renderer may do with the html - all default to the safe option. */
    private bool $isPhpEnabled = false;
    private bool $isJavascriptEnabled = false;
    /** Null keeps the renderer's default, i.e. its install directory. */
    private ?string $chrootDir = null;
    /** @var list<string> Empty disables remote loading. */
    private array $allowedRemoteHosts = [];

    public function __construct()
    {
        $this->tempDir = sys_get_temp_dir();
    }

    public function getPdfSize(): string
    {
        return $this->pdfSize;
    }

    public function getPdfOrientation(): string
    {
        return $this->pdfOrientation;
    }

    public function getPdfAuthor(): string
    {
        return $this->pdfAuthor;
    }

    public function getPdfTitle(): string
    {
        return $this->pdfTitle;
    }

    public function isDebugMode(): bool
    {
        return $this->isDebugMode;
    }

    public function getTempDir(): string
    {
        return $this->tempDir;
    }

    public function getChrootDir(): ?string
    {
        return $this->chrootDir;
    }

    public function isPhpEnabled(): bool
    {
        return $this->isPhpEnabled;
    }

    public function isRemoteEnabled(): bool
    {
        return $this->allowedRemoteHosts !== [];
    }

    public function isJavascriptEnabled(): bool
    {
        return $this->isJavascriptEnabled;
    }

    /** @return list<string> */
    public function getAllowedRemoteHosts(): array
    {
        return $this->allowedRemoteHosts;
    }

    /** @throws \Vianetz\Pdf\UnsupportedPaperSizeException */
    public function setPdfSize(string $pdfSize): self
    {
        $this->pdfSize = PaperSize::fromName($pdfSize)->toString();

        return $this;
    }

    public function setPdfOrientation(string $pdfOrientation): self
    {
        $this->pdfOrientation = $pdfOrientation;

        return $this;
    }

    public function setPdfAuthor(string $pdfAuthor): self
    {
        $this->pdfAuthor = $pdfAuthor;

        return $this;
    }

    public function setPdfTitle(string $pdfTitle): self
    {
        $this->pdfTitle = $pdfTitle;

        return $this;
    }

    public function setIsDebugMode(bool $isDebugMode): self
    {
        $this->isDebugMode = $isDebugMode;

        return $this;
    }

    public function setTempDir(string $tempDir): self
    {
        $this->tempDir = $tempDir;

        return $this;
    }

    /**
     * Directory the renderer may read local files from, e.g. your logo. The file system root is rejected.
     *
     * @throws \Vianetz\Pdf\UnsupportedChrootDirException
     */
    public function setChrootDir(string $chrootDir): self
    {
        $realPath = realpath($chrootDir);
        if (trim($chrootDir) === '' || ($realPath !== false && dirname($realPath) === $realPath)) {
            throw new UnsupportedChrootDirException(
                'Chroot dir "' . $chrootDir . '" is not supported, use the directory holding your files instead.'
            );
        }

        $this->chrootDir = $chrootDir;

        return $this;
    }

    /** Execute `<script type="text/php">` - arbitrary code execution, so only for html you fully control. */
    public function setIsPhpEnabled(bool $isPhpEnabled): self
    {
        $this->isPhpEnabled = $isPhpEnabled;

        return $this;
    }

    /** Embed `<script type="text/javascript">` into the pdf, where it runs in the reader's pdf viewer. */
    public function setIsJavascriptEnabled(bool $isJavascriptEnabled): self
    {
        $this->isJavascriptEnabled = $isJavascriptEnabled;

        return $this;
    }

    /**
     * Load remote images and stylesheets from these hosts only - an empty list disables remote loading.
     * Deliberately no "every host", as the requests are made from your server.
     *
     * @param list<string> $allowedRemoteHosts
     */
    public function setAllowedRemoteHosts(array $allowedRemoteHosts): self
    {
        $this->allowedRemoteHosts = $allowedRemoteHosts;

        return $this;
    }
}