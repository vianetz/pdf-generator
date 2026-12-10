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

use horstoeko\mimedb\MimeDb;
use horstoeko\zugferd\exception\ZugferdBaseException;
use horstoeko\zugferd\ZugferdDocumentPdfMerger;
use horstoeko\zugferd\ZugferdPdfWriter;
use horstoeko\zugferd\ZugferdProfileResolver;
use setasign\Fpdi\PdfParser\StreamReader;
use Vianetz\Pdf\Model\Config;

/**
 * A ZUGFeRD / Factur-X xml attachment turns the pdf into a PDF/A-3 hybrid invoice: the xml is embedded as alternative
 * representation (with the file name defined by its profile) and described in the XMP metadata. Other files are just
 * embedded, as are several ZUGFeRD xml files because a hybrid invoice represents exactly one invoice (e.g. not a bulk
 * print).
 *
 * @property ZugferdPdfWriter $fpdiModel
 */
final class ZugferdFpdf extends Fpdf
{
    private Config $config;
    /** @var list<array{content: string, fileName: string}> */
    private array $zugferdXmls = [];
    /** @var list<array{content: string, fileName: string}> */
    private array $attachments = [];

    public function __construct(?Config $config = null)
    {
        $this->config = $config ?? new Config();

        parent::__construct($this->config, new ZugferdPdfWriter());
    }

    public function addAttachment(string $content, string $fileName): self
    {
        if (self::isZugferdXml($content)) {
            $this->zugferdXmls[] = ['content' => $content, 'fileName' => $fileName];
        } else {
            $this->attachments[] = ['content' => $content, 'fileName' => $fileName];
        }

        return $this;
    }

    public function toPdf(): string
    {
        if (count($this->zugferdXmls) !== 1) {
            foreach ([...$this->zugferdXmls, ...$this->attachments] as $attachment) {
                $mimeType = (new MimeDb())->findFirstMimeTypeByExtension(pathinfo($attachment['fileName'], PATHINFO_EXTENSION));
                $this->fpdiModel->attach(
                    StreamReader::createByString($attachment['content']),
                    $attachment['fileName'],
                    '',
                    'Unspecified',
                    $mimeType ?? 'application/octet-stream'
                );
            }

            return parent::toPdf();
        }

        $merger = (new ZugferdDocumentPdfMerger($this->zugferdXmls[0]['content'], parent::toPdf()))
            ->setAdditionalCreatorTool(self::CREATOR)
            ->setAttachmentRelationshipTypeToAlternative()
            ->setAttachmentPaneVisibility(false)
            // PDF/A requires the same author and title in the document info and the XMP metadata
            ->setMetaInformationCallback(fn (string $field): ?string => [
                'author' => $this->config->getPdfAuthor(),
                'title' => $this->config->getPdfTitle(),
            ][$field] ?? null);
        foreach ($this->attachments as $attachment) {
            $merger->attachAdditionalFileByContent($attachment['content'], $attachment['fileName']);
        }

        return $merger->generateDocument()->downloadString();
    }

    private static function isZugferdXml(string $content): bool
    {
        try {
            ZugferdProfileResolver::resolveProfileId($content);

            return true;
        } catch (ZugferdBaseException $exception) {
            return false;
        }
    }
}
