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
use Vianetz\Pdf\Model\Config;
use Vianetz\Pdf\Model\HtmlDocument;
use Vianetz\Pdf\Model\PdfFactory;

/** What the renderer is allowed to do with the html it is given. */
final class RendererSecurityTest extends TestCase
{
    use TempFiles;

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->tearDownTempFiles();
    }

    private function renderWith(Config $config, string $html): string
    {
        $pdf = PdfFactory::general()->create($config);
        $pdf->add(new HtmlDocument($html));

        return $pdf->toPdf();
    }

    /** Html that writes a file only if the renderer executes inline php. */
    private function htmlWritingFile(string $fileName): string
    {
        return '<html><body><script type="text/php">'
            . 'file_put_contents(' . var_export($fileName, true) . ', "executed");'
            . '</script>rendered</body></html>';
    }

    public function testInlinePhpIsNotExecutedByDefault(): void
    {
        $canary = $this->createTempDir() . DIRECTORY_SEPARATOR . 'canary.txt';

        $this->renderWith(new Config(), $this->htmlWritingFile($canary));

        $this->assertFileDoesNotExist($canary, 'the renderer executed php from the document');
    }

    public function testInlinePhpIsExecutedOnlyWhenExplicitlyEnabled(): void
    {
        $canary = $this->createTempDir() . DIRECTORY_SEPARATOR . 'canary.txt';

        $this->renderWith((new Config())->setIsPhpEnabled(true), $this->htmlWritingFile($canary));

        $this->assertFileExists($canary, 'enabling inline php had no effect');
    }

    public function testDocumentStillRendersWithTheSafeDefaults(): void
    {
        $pdfContents = $this->renderWith(new Config(), '<html><body>SAFE-DEFAULTS</body></html>');

        $this->assertEquals(1, PdfContents::pageCount($pdfContents));
        $this->assertStringContainsString('SAFE-DEFAULTS', PdfContents::text($pdfContents));
    }

    public function testConfigDefaultsToTheSafeOption(): void
    {
        $config = new Config();

        $this->assertFalse($config->isPhpEnabled());
        $this->assertFalse($config->isRemoteEnabled());
        $this->assertFalse($config->isJavascriptEnabled());
        $this->assertEquals([], $config->getAllowedRemoteHosts());
        // Not "/", the old default dompdf warns against.
        $this->assertNull($config->getChrootDir());
    }

    public function testSettingsArePassedThroughToTheRenderer(): void
    {
        $chrootDir = $this->createTempDir();

        $config = (new Config())
            ->setIsPhpEnabled(true)
            ->setIsJavascriptEnabled(true)
            ->setChrootDir($chrootDir)
            ->setAllowedRemoteHosts(['images.example.com']);

        $options = $this->rendererOptionsFor($config);

        $this->assertTrue($options->getIsPhpEnabled());
        $this->assertTrue($options->getIsRemoteEnabled());
        $this->assertTrue($options->getIsJavascriptEnabled());
        $this->assertEquals([$chrootDir], $options->getChroot());
        $this->assertEquals(['images.example.com'], $options->getAllowedRemoteHosts());
    }

    public function testAllowedRemoteHostsEnableRemoteLoading(): void
    {
        $config = (new Config())->setAllowedRemoteHosts(['images.example.com']);

        $this->assertTrue($config->isRemoteEnabled());
    }

    public function testEmptyAllowedRemoteHostsDisableRemoteLoading(): void
    {
        $config = (new Config())
            ->setAllowedRemoteHosts(['images.example.com'])
            ->setAllowedRemoteHosts([]);

        $options = $this->rendererOptionsFor($config);

        $this->assertFalse($config->isRemoteEnabled());
        $this->assertFalse($options->getIsRemoteEnabled());
        // Dompdf reads an empty list as "every host".
        $this->assertNull($options->getAllowedRemoteHosts());
    }

    public function testChrootDirContainingACommaStaysOneDirectory(): void
    {
        $chrootDir = $this->createTempDir() . DIRECTORY_SEPARATOR . 'shop,live';
        mkdir($chrootDir);

        $options = $this->rendererOptionsFor((new Config())->setChrootDir($chrootDir));

        $this->assertEquals([$chrootDir], $options->getChroot());
    }

    public function testUnsetSettingsLeaveTheRendererAtItsOwnDefaults(): void
    {
        $options = $this->rendererOptionsFor(new Config());

        $this->assertFalse($options->getIsPhpEnabled());
        $this->assertFalse($options->getIsRemoteEnabled());
        $this->assertFalse($options->getIsJavascriptEnabled());
        $this->assertNull($options->getAllowedRemoteHosts());
        // Still the dompdf install directory.
        $this->assertEquals((new \Dompdf\Options())->getChroot(), $options->getChroot());
    }

    /** The options the generator handed to dompdf. */
    private function rendererOptionsFor(Config $config): \Dompdf\Options
    {
        $generator = new \Vianetz\Pdf\Model\Generator\Dompdf($config);
        $generator->import('<html><body>x</body></html>');

        $property = (new \ReflectionObject($generator))->getProperty('domPdf');
        if (PHP_VERSION_ID < 80100) {
            // Required up to 8.0, a deprecated no-op from 8.5 on.
            $property->setAccessible(true);
        }

        /** @var \Dompdf\Dompdf $domPdf */
        $domPdf = $property->getValue($generator);

        return $domPdf->getOptions();
    }
}
