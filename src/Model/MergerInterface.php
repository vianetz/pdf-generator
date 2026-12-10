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

use setasign\Fpdi\PdfParser\StreamReader;

/**
 * A merger is good for one document only - {@see self::toPdf()} closes it. {@see \Vianetz\Pdf\Model\Pdf}
 * therefore renders into a copy, so implementations must copy mutable object state in `__clone()`, and only
 * an unused merger may be passed to it - copying does not reopen a closed one.
 */
interface MergerInterface extends Pdfable
{
    /** @param string|resource|StreamReader $file */
    public function importPageFromFile($file, int $pageNumber): void;

    public function importPageFromPdfString(string $pdfString, int $pageNumber): void;

    public function countPages(string $pdfString): int;

    public function addPage(): self;

    public function addAttachment(string $content, string $fileName): self;

    /** @throws \Vianetz\Pdf\FileNotFoundException */
    public function importBackgroundTemplateFile(string $pdfBackgroundFile): void;
}
