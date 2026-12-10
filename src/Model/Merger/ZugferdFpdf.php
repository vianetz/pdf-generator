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

namespace Vianetz\Pdf\Model\Merger;

use horstoeko\zugferd\exception\ZugferdBaseException;
use horstoeko\zugferd\ZugferdDocumentPdfMerger;
use horstoeko\zugferd\ZugferdPdfWriter;
use horstoeko\zugferd\ZugferdProfileResolver;
use Vianetz\Pdf\Model\Config;

/**
 * A ZUGFeRD / Factur-X xml attachment turns the pdf into a PDF/A-3 hybrid invoice: the xml is embedded as alternative
 * representation and described in the XMP metadata. Other files are just embedded, as are several ZUGFeRD xml files
 * because a hybrid invoice represents exactly one invoice (e.g. not a bulk print).
 *
 * @property ZugferdPdfWriter $fpdiModel
 */
final class ZugferdFpdf extends Fpdf
{
    private Config $config;
    /** @var list<string> */
    private array $zugferdXmlFiles = [];
    /** @var list<string> */
    private array $attachments = [];

    public function __construct(?Config $config = null)
    {
        $this->config = $config ?? new Config();

        parent::__construct($this->config, new ZugferdPdfWriter());
    }

    public function addAttachment(string $fileName): self
    {
        if (self::isZugferdXml($fileName)) {
            $this->zugferdXmlFiles[] = $fileName;
        } else {
            $this->attachments[] = $fileName;
        }

        return $this;
    }

    public function toPdf(): string
    {
        if (count($this->zugferdXmlFiles) !== 1) {
            foreach ([...$this->zugferdXmlFiles, ...$this->attachments] as $fileName) {
                $this->fpdiModel->attach($fileName);
            }

            return parent::toPdf();
        }

        $merger = (new ZugferdDocumentPdfMerger($this->zugferdXmlFiles[0], parent::toPdf()))
            ->setAttachmentRelationshipTypeToAlternative()
            ->setAttachmentPaneVisibility(false)
            // PDF/A requires the same author and title in the document info and the XMP metadata
            ->setMetaInformationCallback(fn (string $field): ?string => [
                'author' => $this->config->getPdfAuthor(),
                'title' => $this->config->getPdfTitle(),
            ][$field] ?? null);
        foreach ($this->attachments as $fileName) {
            $merger->attachAdditionalFileByRealFile($fileName);
        }

        return $merger->generateDocument()->downloadString();
    }

    private static function isZugferdXml(string $fileName): bool
    {
        try {
            ZugferdProfileResolver::resolveProfileId((string)file_get_contents($fileName));

            return true;
        } catch (ZugferdBaseException $exception) {
            return false;
        }
    }
}
