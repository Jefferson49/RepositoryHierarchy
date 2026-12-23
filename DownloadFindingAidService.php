<?php

/**
 * webtrees: online genealogy
 * Copyright (C) 2026 webtrees development team
 *                    <http://webtrees.net>
 *
 * RepositoryHierarchy (webtrees custom module):
 * Copyright (C) 2026 Markus Hemprich
 *                    <http://www.familienforschung-hemprich.de>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

namespace Jefferson49\Webtrees\Module\RepositoryHierarchy;

use Com\Tecnick\Pdf\Tcpdf;
use Fisharebest\Localization\Locale;
use Fisharebest\Webtrees\Contracts\UserInterface;
use Fisharebest\Webtrees\Enums\TextDirection;
use Fisharebest\Webtrees\Factories\LanguageFactory;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Report\Config;
use Fisharebest\Webtrees\Report\PageOrientation;
use Fisharebest\Webtrees\Report\PaperSize;
use Fisharebest\Webtrees\Report\PdfRenderer;
use Fisharebest\Webtrees\Webtrees;
use Psr\Http\Message\ResponseInterface;

/**
 * Download Service for finding aids
 */
class DownloadFindingAidService extends DownloadService
{
    //The repository hierarchy, to which the service relates
    private RepositoryHierarchy $repository_hierarchy;

    //The user, for which the service is executed
    private UserInterface $user;


    /**
     * Constructor
     *
     * @param RepositoryHierarchy $repository_hierarchy
     * @param UserInterface       $user
     */
    public function __construct(
        RepositoryHierarchy $repository_hierarchy,
        UserInterface $user
    ) {
        //Initialize variables
        $this->repository_hierarchy = $repository_hierarchy;
        $this->user = $user;
    }

    /**
     * Generate HTML for finding aid
     *
     * @param bool $forPDF
     *
     * @return string
     */
    public function generateHtml(bool $forPDF = false): string
    {
        if (version_compare(Webtrees::VERSION, '2.3', '>=')) {
            $language_tag = I18N::languageTag();
        }
        else {
            $language_tag = I18N::locale()->languageTag();
        }

        //Convert different English 'en-*' tags to simple 'en' tag
        $language_tag = substr($language_tag, 0, 2) === 'en' ? 'en' : $language_tag;

        if (version_compare(Webtrees::VERSION, '2.3', '>=')) {
            $language_factory = Registry::container()->get(LanguageFactory::class);
            $language = $language_factory->fromLanguageTag($language_tag);
        }
        else {
            $language = Locale::create($language_tag);
        }

        return view(
            RepositoryHierarchy::viewsNamespace() . '::finding-aid',
            [
                'language_tag'          => $language_tag,
                'language'              => $language,
                'repository_hierarchy'  => $this->repository_hierarchy,
                'forPDF'                => $forPDF,
            ]
        );
    }

    /**
     * Return PDF response to download a finding aid
     *
     * @param string $filename Name of download file without extension
     *
     * @return ResponseInterface
     */
    public function downloadPDFResponse(string $filename): ResponseInterface
    {
        return $this->responseForPdfDownload($this->createPDF(), $filename);
    }

    /**
     * Return HTML response to download a finding aid
     *
     * @param string $filename Name of download file without extension
     *
     * @return ResponseInterface
     */
    public function downloadHtmlResponse(string $filename): ResponseInterface
    {
        return $this->responseForHtmlDownload($this->generateHtml(), $filename);
    }

    /**
     * Create PDF
     *
     * @return string
     */
    public function createPDF(): string
    {
        if (version_compare(Webtrees::VERSION, '2.3', '>=')) {

            //Create PDF document and settings
            $renderer = new PdfRenderer();
            $config = $this->getPdfConfig();
            $renderer->setup($config);

            //Code from: Fisharebest\Webtrees\Report\PdfRenderer
            //Last check: 2026-12-22
            $tcpdf = new Tcpdf(
                'pt',
                true,
                $config->font_subsetting,
                $config->compression,
                '',
                null,
                [
                    // Keep remote resource loading disabled unless explicitly enabled.
                    'allowedHosts' => [],
                ],
            );

            // Emit page transparency groups only when the page actually blends.
            $tcpdf->setPageTransparencyGroup('auto');

            // Make PDF metadata deterministic for regression testing and reproducible output.
            $timestamp = $config->timestamp->getTimestamp();
            $unique_id = md5(json_encode($config));

            $tcpdf->setDocCreationDate($timestamp);
            $tcpdf->setDocModificationDate($timestamp);
            $tcpdf->setFileId($unique_id);
            $tcpdf->setDocumentId($unique_id);
            $tcpdf->setProducerSuffix('');

            $tcpdf->setRTL($config->rtl);
            $tcpdf->setCreator($config->author);
            $tcpdf->setAuthor($config->author);
            $tcpdf->setTitle($config->title);
            $tcpdf->setSubject($config->description);
            $tcpdf->font->insert($tcpdf->pon, $config->font, '', 10.0);
            $tcpdf->addPage([
                'width' => $config->paper_width,
                'height' => $config->paper_height,
                'autobreak' => true,
                'margin' => [
                    'PL' => $config->left_margin,
                    'PR' => $config->right_margin,
                    'CT' => $config->top_margin,
                    'CB' => $config->bottom_margin,
                ],
            ]);

            //Load HTML and render
            $tcpdf->addHTMLCell(
                $this->generateHtml(true),
                $config->left_margin,
                $config->top_margin,
                $config->paper_width - $config->left_margin - $config->right_margin
            );

            //Return the generated PDF as a string
            return $tcpdf->getOutPDFString();
        }
        else {
            //Create PDF document and settings
            $pdf = new PdfRenderer();
            $pdf->setup();
            $pdf->tcpdf->setFontSize(10);

            //Load HTML and render
            $html = $this->generateHtml(true);
            $pdf->tcpdf->AddPage();
            $pdf->tcpdf->writeHTML($html);
            $pdf->tcpdf->lastPage();

            //Return the generated PDF as a string
            return $pdf->tcpdf->Output('doc.pdf', 'S');
        }
    }

    /**
     * Get the PDF configuration
     * (for tecnickcom/tc-lib-pdf in webtrees 2.3)
     *
     * @return Config
     */
    public function getPdfConfig(): Config
    {
        $author             = Webtrees::NAME . ' ' . Webtrees::VERSION;
        $report_title       = I18N::translate('Finding Aid');
        $report_description = I18N::translate('Finding Aid');
        $timestamp          = Registry::timestampFactory()->now();
        $font_subsetting    = true;
        $compression        = true;

        $page_size   = PaperSize::A4;
        $page_width  = $page_size->width();
        $page_height = $page_size->height();

        //Code from: Fisharebest\Webtrees\Report\ParserGenerate
        //Last check: 2026-12-22
        $config = new Config(
            $page_width,
            $page_height,
            18.0 * 72.0 / 25.4,
            9.9 * 72.0 / 25.4,
            26.8 * 72.0 / 25.4,
            21.6 * 72.0 / 25.4,
            4.9 * 72.0 / 25.4,
            9.9 * 72.0 / 25.4,
            PageOrientation::from('portrait'),
            $page_size,
            I18N::textDirection() === TextDirection::RTL,
            // I18N: This is a report footer. %s is the name of the application.
            I18N::translate('Generated by %s', $author),
            $author,
            $report_title,
            $report_description,
            I18N::textDirection() === TextDirection::RTL ? 'right' : 'left',
            I18N::textDirection() === TextDirection::RTL ? '&rlm;' : '&lrm;',
            'dejavusans',
            $timestamp,
            $font_subsetting,
            $compression
        );

        return $config;
    }

    /**
     * Return response with PDF values (for debugging purposes)
     *
     * @param PdfRenderer $pdf Name of download file without extension
     *
     * @return ResponseInterface
     */
    public function getPDFvalues(PdfRenderer $pdf): ResponseInterface
    {
        //Get settings
        $margins = $pdf->tcpdf->getMargins();
        $original_margins = $pdf->tcpdf->getOriginalMargins();
        $scale_factor = $pdf->tcpdf->getScaleFactor();
        $width_page_current_units = $pdf->tcpdf->getPageWidth();
        $height_page_current_units = $pdf->tcpdf->getPageHeight();
        $left_margin = $margins['left'];
        $right_margin =  $margins['right'];
        $original_left_margin = $original_margins['left'];
        $original_right_margin =  $original_margins['right'];
        $font_size = $pdf->tcpdf->getFontSize();
        $font_size_pt = $pdf->tcpdf->getFontSizePt();
        $font_family = $pdf->tcpdf-> getFontFamily();
        $font_style = $pdf->tcpdf-> getFontStyle();

        //Create modal HTML text
        $text = '<p>scale_factor: ' . $scale_factor . '</p>'.
                '<p>width_page_current_units: ' . $width_page_current_units . '</p>'.
                '<p>height_page_current_units: ' . $height_page_current_units . '</p>'.
                '<p>left_margin: ' . $left_margin . '</p>'.
                '<p>right_margin: ' . $right_margin . '</p>' .
                '<p>original_left_margin: ' . $original_left_margin . '</p>'.
                '<p>original_right_margin: ' . $original_right_margin . '</p>' .
                '<p>font_size: ' . $font_size . '</p>' .
                '<p>font_size_pt: ' . $font_size_pt . '</p>' .
                '<p>font_family: ' . $font_family . '</p>' .
                '<p>font_style: ' . $font_style . '</p>' .
                '';

        //Return modal with text
        return response(
            view(
                RepositoryHierarchy::viewsNamespace() . '::error',
                [
                    'title' => '',
                    'text'  => $text,
                ]
            )
        );
    }

    /**
     * Generate test HTML (for debugging)
     *
     * @param bool $forPDF
     *
     * @return string
     */
    public function generateTestHtml(bool $forPDF = false): string
    {
        return view(RepositoryHierarchy::viewsNamespace() . '::test', []);
    }
}
