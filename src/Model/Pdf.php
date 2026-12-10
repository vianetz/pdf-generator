<?php
declare(strict_types=1);

/**
 * vianetz Pdf Factory
 *
 * This class wraps all the internal processes and is the main class that is intended to be used by developers.
 * Usage:
 * 1) Instantiate (optionally with your custom generator class)
 * 2) add($document), attach($file) or attachContent($content, $fileName)
 * 3) toPdf() or saveToFile()
 *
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

use Vianetz\Pdf\FileNotFoundException;
use Vianetz\Pdf\InvalidDocumentException;
use Vianetz\Pdf\Model\Generator\AbstractGenerator;
use Vianetz\Pdf\NoDataException;

class Pdf implements CanSave, Pdfable
{
    private AbstractGenerator $generator;
    /** Never merged into, every render works on a copy - see {@see self::toPdf()}. */
    private MergerInterface $merger;
    private ?string $pdfContents = null;

    /** @var list<\Vianetz\Pdf\Model\Pdfable|\Vianetz\Pdf\Model\Htmlable> */
    private array $documents = [];
    /** @var list<array{content: string, fileName: string}> */
    private array $attachments = [];

    protected Config $config;
    protected EventManagerInterface $eventManager;

    final public function __construct(
        Config $config,
        EventManagerInterface $eventManager,
        AbstractGenerator $generator,
        MergerInterface $merger
    ) {
        $this->generator = $generator;
        $this->merger = $merger;
        $this->config = $config;
        $this->eventManager = $eventManager;
    }

    /** {@inheritDoc} */
    final public function toPdf(): string
    {
        if ($this->pdfContents === null) {
            // The pdf libraries close their document on output, so a merger is good for one render only.
            $pdfMerge = PdfMerge::create(clone $this->merger);

            $this->renderPdfContentsForAllDocuments($pdfMerge);
            $this->renderAttachments($pdfMerge);

            $this->pdfContents = $pdfMerge->toPdf();
        }

        $this->eventManager->dispatch('vianetz_pdf_get_contents', ['contents' => $this->pdfContents]);

        return $this->pdfContents;
    }

    /** {@inheritDoc} */
    final public function saveToFile(string $fileName): bool
    {
        $pdfContents = $this->toPdf();

        return @file_put_contents($fileName, $pdfContents) !== false;
    }

    /**
     * @api
     * @param \Vianetz\Pdf\Model\Pdfable|\Vianetz\Pdf\Model\Htmlable $documentModel
     */
    final public function add($documentModel): self
    {
        $this->documents[] = $documentModel;
        // Reset cached pdf contents.
        $this->pdfContents = null;

        return $this;
    }

    /**
     * The file is read immediately, so it may be removed afterwards.
     *
     * @throws FileNotFoundException
     */
    final public function attach(string $file): self
    {
        $content = is_file($file) ? file_get_contents($file) : false;
        if ($content === false) {
            throw new FileNotFoundException(sprintf('attachment %s not found', $file));
        }

        return $this->attachContent($content, basename($file));
    }

    final public function attachContent(string $content, string $fileName): self
    {
        $this->attachments[] = ['content' => $content, 'fileName' => $fileName];
        // Reset cached pdf contents.
        $this->pdfContents = null;

        return $this;
    }

    /**
     * Returns the number of documents added to the generator.
     */
    final public function countDocuments(): int
    {
        return count($this->documents);
    }

    /**
     * Render method for compatibility reasons.
     *
     * Note:
     * This method only exists for compatibility reasons to provide the same interface as the original Zend_Pdf
     * components.
     */
    final public function render(): string
    {
        return $this->toPdf();
    }

    public function getConfig(): Config
    {
        return $this->config;
    }

    /**
     * Return merged pdf contents of all documents and save it to single temporary files.
     *
     * @throws \Vianetz\Pdf\NoDataException|\Vianetz\Pdf\InvalidDocumentException
     */
    private function renderPdfContentsForAllDocuments(PdfMerge $pdfMerge): void
    {
        $hasData = false;
        foreach ($this->documents as $documentInstance) {
            $this->eventManager->dispatch('vianetz_pdf_document_render_before', [
                'document' => $documentInstance,
                'merger' => $pdfMerge,
            ]);

            if ($documentInstance instanceof Htmlable) {
                $pdfContents = $this->generator->import($documentInstance->toHtml())->toPdf();
                if (empty($pdfContents)) {
                    continue;
                }
            } elseif ($documentInstance instanceof Pdfable) {
                $pdfContents = $documentInstance->toPdf();
                if (empty($pdfContents)) {
                    continue;
                }
            } else {
                throw new InvalidDocumentException('invalid document type');
            }

            if ($documentInstance instanceof HasBackgroundPdf) {
                $pdfMerge->mergePdfString($pdfContents, $documentInstance->getPdfBackgroundFile(), $documentInstance->getPdfBackgroundFileForFirstPage());
            } else {
                $pdfMerge->mergePdfString($pdfContents);
            }

            $hasData = true;

            $this->eventManager->dispatch('vianetz_pdf_document_render_after', [
                'document' => $documentInstance,
                'merger' => $pdfMerge,
            ]);
        }

        if (! $hasData) {
            throw new NoDataException('No data to print.');
        }
    }

    private function renderAttachments(PdfMerge $pdfMerge): void
    {
        foreach ($this->attachments as $attachment) {
            $pdfMerge->addAttachment($attachment['content'], $attachment['fileName']);
        }
    }
}
