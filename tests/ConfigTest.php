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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Vianetz\Pdf\Model\Config;
use Vianetz\Pdf\Model\PaperSize;
use Vianetz\Pdf\UnsupportedChrootDirException;
use Vianetz\Pdf\UnsupportedPaperSizeException;

final class ConfigTest extends TestCase
{
    public function testDefaultPdfSizeIsSupported(): void
    {
        $this->assertContains((new Config())->getPdfSize(), PaperSize::names());
    }

    public function testSupportedPdfSizeIsAccepted(): void
    {
        $this->assertEquals('a3', (new Config())->setPdfSize('a3')->getPdfSize());
    }

    public function testPdfSizeIsNormalized(): void
    {
        $this->assertEquals('letter', (new Config())->setPdfSize(' LETTER ')->getPdfSize());
    }

    public function testUnsupportedPdfSizeThrowsExceptionRightAway(): void
    {
        $this->expectException(UnsupportedPaperSizeException::class);

        (new Config())->setPdfSize('b5');
    }

    public function testChrootDirIsAccepted(): void
    {
        $this->assertEquals(__DIR__, (new Config())->setChrootDir(__DIR__)->getChrootDir());
    }

    /** @return array<string,array{string}> */
    public static function unsupportedChrootDirDataProvider(): array
    {
        return [
            'root' => ['/'],
            'root in disguise' => [__DIR__ . str_repeat('/..', substr_count(__DIR__, '/'))],
            'empty' => [''],
            'blank' => ['  '],
        ];
    }

    /** @dataProvider unsupportedChrootDirDataProvider */
    #[DataProvider('unsupportedChrootDirDataProvider')]
    public function testUnsupportedChrootDirThrowsExceptionRightAway(string $chrootDir): void
    {
        $this->expectException(UnsupportedChrootDirException::class);

        (new Config())->setChrootDir($chrootDir);
    }
}
