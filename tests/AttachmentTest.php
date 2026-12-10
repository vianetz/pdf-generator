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

namespace Vianetz\Pdf\Test;

use PHPUnit\Framework\TestCase;
use Vianetz\Pdf\FileNotFoundException;
use Vianetz\Pdf\Model\Config;
use Vianetz\Pdf\Model\Generator\Dompdf;
use Vianetz\Pdf\Model\HtmlDocument;
use Vianetz\Pdf\Model\Merger\Fpdf;
use Vianetz\Pdf\Model\Merger\ZugferdFpdf;
use Vianetz\Pdf\Model\NoneEventManager;
use Vianetz\Pdf\Model\Pdf;

/**
 * Attaching files to the generated pdf, i.e. the ZUGFeRD / Factur-X use case. Only ZugferdFpdf can do this,
 * so most tests here are skipped without the suggested horstoeko/zugferd package.
 */
final class AttachmentTest extends TestCase
{
    use TempFiles;

    private const XML_CONTENTS = '<?xml version="1.0" encoding="UTF-8"?><CrossIndustryInvoice/>';

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->tearDownTempFiles();
    }

    private function requireZugferdPackage(): void
    {
        if (! class_exists(\horstoeko\zugferd\ZugferdPdfWriter::class)) {
            self::markTestSkipped('the suggested package horstoeko/zugferd is not installed');
        }
    }

    private function createXmlFile(): string
    {
        return $this->createTempFile(self::XML_CONTENTS, 'factur-x.xml');
    }

    /** A real EN 16931 invoice, as the pdf/a metadata is derived from its profile. */
    private function createZugferdXmlFile(string $invoiceId = '100000001'): string
    {
        return $this->createTempFile($this->createZugferdXml($invoiceId), 'factur-x.xml');
    }

    private function createZugferdXml(string $invoiceId = '100000001'): string
    {
        return \horstoeko\zugferd\ZugferdDocumentBuilder::CreateNew(\horstoeko\zugferd\ZugferdProfiles::PROFILE_EN16931)
            ->setDocumentInformation($invoiceId, '380', new \DateTime('2026-11-01'), 'EUR')
            ->setDocumentSeller('Shop GmbH')
            ->getContent();
    }

    private function createPdf(string $marker = 'INVOICE-MARKER', ?Config $config = null): Pdf
    {
        $config ??= new Config();

        $pdf = new Pdf($config, new NoneEventManager(), new Dompdf($config), new ZugferdFpdf($config));
        $pdf->add(new HtmlDocument('<html><body>' . $marker . '</body></html>'));

        return $pdf;
    }

    public function testDefaultMergerCannotAddAttachments(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote(Fpdf::class, '/') . '/');

        (new Fpdf())->addAttachment(self::XML_CONTENTS, 'attachment.xml');
    }

    public function testZugferdMergerEmbedsTheAttachment(): void
    {
        $this->requireZugferdPackage();

        $xmlFile = $this->createXmlFile();

        $pdf = $this->createPdf();
        $pdf->attach($xmlFile);

        $pdfContents = $pdf->toPdf();

        $this->assertEquals(1, PdfContents::pageCount($pdfContents));
        $this->assertStringContainsString('EmbeddedFile', $pdfContents);
        $this->assertStringContainsString(basename($xmlFile), $pdfContents);
    }

    /** ZUGFeRD 2.x / Factur-X: the xml is an alternative representation of the visual invoice. */
    public function testZugferdXmlIsAlternativeRepresentation(): void
    {
        $this->requireZugferdPackage();

        $pdf = $this->createPdf();
        $pdf->attach($this->createZugferdXmlFile());

        $pdfContents = $pdf->toPdf();

        preg_match_all('#/AFRelationship\s*/(\w+)#', $pdfContents, $matches);
        $this->assertSame(['Alternative'], $matches[1]);
    }

    public function testZugferdXmlIsDescribedInXmpMetadata(): void
    {
        $this->requireZugferdPackage();

        $pdf = $this->createPdf();
        $pdf->attach($this->createZugferdXmlFile());

        $xmp = $this->xmpMetadata($pdf->toPdf());

        $this->assertMatchesRegularExpression('#pdfaid:part(>|=")3#', $xmp, 'PDF/A-3');
        $this->assertStringContainsString('urn:factur-x:pdfa:CrossIndustryDocument:invoice:1p0#', $xmp);
        $this->assertMatchesRegularExpression('#fx:DocumentFileName(>|=")factur-x\.xml#', $xmp);
        $this->assertMatchesRegularExpression('#fx:DocumentType(>|=")INVOICE#', $xmp);
        $this->assertMatchesRegularExpression('#fx:ConformanceLevel(>|=")EN 16931#', $xmp);
    }

    public function testZugferdPdfStillContainsTheInvoice(): void
    {
        $this->requireZugferdPackage();

        $pdf = $this->createPdf();
        $pdf->attach($this->createZugferdXmlFile());

        $pdfContents = $pdf->toPdf();

        $this->assertEquals(1, PdfContents::pageCount($pdfContents));
        $this->assertStringContainsString('INVOICE-MARKER', PdfContents::text($pdfContents));
    }

    public function testZugferdPdfKeepsConfiguredAuthorAndTitle(): void
    {
        $this->requireZugferdPackage();

        $pdf = $this->createPdf('INVOICE-MARKER', (new Config())->setPdfAuthor('Configured Author')->setPdfTitle('Configured Title'));
        $pdf->attach($this->createZugferdXmlFile());

        $pdfContents = $pdf->toPdf();
        $xmp = $this->xmpMetadata($pdfContents);

        $this->assertMatchesRegularExpression('#<dc:creator>.*?<rdf:li>Configured Author</rdf:li>#s', $xmp);
        $this->assertMatchesRegularExpression('#<dc:title>.*?<rdf:li[^>]*>Configured Title</rdf:li>#s', $xmp);
        $this->assertStringContainsString('/Author (Configured Author)', $pdfContents);
    }

    /** This library followed by the ZUGFeRD library, the same in document info and XMP metadata as required by PDF/A. */
    public function testZugferdPdfHasCreatorOfThisLibrary(): void
    {
        $this->requireZugferdPackage();

        $pdf = $this->createPdf();
        $pdf->attachContent($this->createZugferdXml(), 'factur-x.xml');

        $pdfContents = $pdf->toPdf();

        preg_match('#/Creator \(([^)]*)\)#', $pdfContents, $creator);
        preg_match('#<xmp:CreatorTool>([^<]*)#', $this->xmpMetadata($pdfContents), $creatorTool);
        $this->assertStringStartsWith(Fpdf::CREATOR . ' / ', $creator[1] ?? '');
        $this->assertSame($creator[1] ?? null, $creatorTool[1] ?? null);
    }

    public function testOtherAttachmentsAreEmbeddedNextToZugferdXml(): void
    {
        $this->requireZugferdPackage();

        $otherFile = $this->createTempFile(self::XML_CONTENTS, 'delivery-note.xml');

        $pdf = $this->createPdf();
        $pdf->attach($otherFile);
        $pdf->attach($this->createZugferdXmlFile());

        $pdfContents = $pdf->toPdf();

        $this->assertStringContainsString('delivery-note.xml', $pdfContents);
        $this->assertStringContainsString('factur-x.xml', $pdfContents);
    }

    /** A ZUGFeRD pdf represents exactly one invoice, e.g. a bulk print of several invoices is none. */
    public function testSeveralZugferdXmlsAreJustEmbedded(): void
    {
        $this->requireZugferdPackage();

        $pdf = $this->createPdf();
        $pdf->attach($this->createZugferdXmlFile('100000001'));
        $pdf->add(new HtmlDocument('<html><body>SECOND-INVOICE</body></html>'));
        $pdf->attach($this->createZugferdXmlFile('100000002'));

        $pdfContents = $pdf->toPdf();

        $this->assertEquals(2, PdfContents::pageCount($pdfContents));
        $this->assertSame(2, substr_count($pdfContents, '/Type /EmbeddedFile'));
        preg_match_all('#/AFRelationship\s*/(\w+)#', $pdfContents, $matches);
        $this->assertSame(['Unspecified', 'Unspecified'], $matches[1]);
        $this->assertSame(0, substr_count($pdfContents, '<x:xmpmeta'), 'no ZUGFeRD XMP metadata');
    }

    public function testContentIsEmbeddedWithoutFile(): void
    {
        $this->requireZugferdPackage();

        $pdf = $this->createPdf();
        $pdf->attachContent(self::XML_CONTENTS, 'notes.xml');

        $pdfContents = $pdf->toPdf();

        $this->assertSame(1, substr_count($pdfContents, '/Type /EmbeddedFile'));
        $this->assertStringContainsString('(notes.xml)', $pdfContents);
    }

    public function testZugferdContentIsHybridInvoice(): void
    {
        $this->requireZugferdPackage();

        $pdf = $this->createPdf();
        $pdf->attachContent($this->createZugferdXml(), 'factur-x.xml');

        $pdfContents = $pdf->toPdf();

        preg_match_all('#/AFRelationship\s*/(\w+)#', $pdfContents, $matches);
        $this->assertSame(['Alternative'], $matches[1]);
        $this->assertMatchesRegularExpression('#fx:DocumentFileName(>|=")factur-x\.xml#', $this->xmpMetadata($pdfContents));
    }

    /** The file may be removed right after attaching, e.g. a temporary file. */
    public function testAttachedFileIsReadImmediately(): void
    {
        $this->requireZugferdPackage();

        $xmlFile = $this->createTempFile(self::XML_CONTENTS, 'notes.xml');
        $pdf = $this->createPdf();
        $pdf->attach($xmlFile);
        unlink($xmlFile);

        $this->assertStringContainsString('(notes.xml)', $pdf->toPdf());
    }

    public function testAttachingMissingFileFails(): void
    {
        $this->expectException(FileNotFoundException::class);

        $this->createPdf()->attach($this->unwritablePath() . DIRECTORY_SEPARATOR . 'missing.xml');
    }

    public function testDocumentWithoutAttachmentsIsRenderedAsUsual(): void
    {
        $this->requireZugferdPackage();

        $pdfContents = $this->createPdf()->toPdf();

        $this->assertEquals(1, PdfContents::pageCount($pdfContents));
        $this->assertStringContainsString('INVOICE-MARKER', PdfContents::text($pdfContents));
    }

    /** The 6.0.0 regression against a real merger instead of a mock - this used to fail, not just drop the attachment. */
    public function testAttachmentAddedAfterAFirstRenderEndsUpInTheSecondRender(): void
    {
        $this->requireZugferdPackage();

        $xmlFile = $this->createXmlFile();

        $pdf = $this->createPdf();
        $firstRender = $pdf->toPdf();
        $this->assertStringNotContainsString(basename($xmlFile), $firstRender);

        $pdf->attach($xmlFile);
        $secondRender = $pdf->toPdf();

        $this->assertEquals(1, PdfContents::pageCount($secondRender));
        $this->assertStringContainsString(basename($xmlFile), $secondRender);
    }

    public function testAttachmentIsNotEmbeddedTwiceWhenRenderingAgain(): void
    {
        $this->requireZugferdPackage();

        $xmlFile = $this->createXmlFile();

        $pdf = $this->createPdf();
        $pdf->attach($xmlFile);
        $pdf->toPdf();

        $pdf->add(new HtmlDocument('<html><body>SECOND-DOCUMENT</body></html>'));
        $secondRender = $pdf->toPdf();

        // How often the writer names an attachment is its own business, so compare instead of hard coding a count.
        $renderedOnce = $this->createPdf();
        $renderedOnce->attach($xmlFile);
        $renderedOnce->add(new HtmlDocument('<html><body>SECOND-DOCUMENT</body></html>'));

        $this->assertEquals(2, PdfContents::pageCount($secondRender));
        $this->assertEquals(
            substr_count($renderedOnce->toPdf(), basename($xmlFile)),
            substr_count($secondRender, basename($xmlFile))
        );
    }

    /** The catalog's metadata stream, uncompressed as required by PDF/A. */
    private function xmpMetadata(string $pdfContents): string
    {
        if (! preg_match('#<x:xmpmeta.*?</x:xmpmeta>#s', $pdfContents, $matches)) {
            self::fail('pdf contains no XMP metadata');
        }

        return $matches[0];
    }
}
