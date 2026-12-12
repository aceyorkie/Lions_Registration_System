<?php

namespace App\Services;

use App\Models\TicketAssignment;

class DigitalTicketPdfGenerator
{
    private const float PAGE_WIDTH = 595.28;

    private const float PAGE_HEIGHT = 841.89;

    private const float MARGIN_X = 28.0;

    private const float MARGIN_TOP = 26.0;

    private const float MARGIN_BOTTOM = 24.0;

    private const int TICKETS_PER_PAGE = 3;

    private const float TICKET_HEIGHT = 230.0;

    private const float TICKET_GAP = 18.0;

    private const float STUB_WIDTH = 162.0;

    public function __construct(
        private readonly QrCodeGenerator $qrCodeGenerator,
    ) {}

    /**
     * Generate a print-ready Lions Club branded PDF containing one individual
     * raffle ticket (with its own unique QR code) for every assigned ticket number.
     */
    public function generateForAssignment(TicketAssignment $assignment): string
    {
        $eventName = (string) config('event.name', 'Lions Club Event');
        $headline = config('event.headline', []);
        $eventSubtitle = trim(sprintf(
            '%s %s',
            (string) ($headline['highlight'] ?? 'Official Event'),
            (string) ($headline['after'] ?? ''),
        ));

        $ticketNumbers = range($assignment->start_number, $assignment->end_number);
        $pages = array_chunk($ticketNumbers, self::TICKETS_PER_PAGE);
        $totalPages = max(1, count($pages));
        $logoData = $this->prepareLogoImage();

        /** @var array<int, string> $objects */
        $objects = [];
        $nextId = 1;
        $addObject = static function (string $body) use (&$objects, &$nextId): int {
            $id = $nextId++;
            $objects[$id] = $body;

            return $id;
        };

        // Reserve Catalog (1) and Pages (2)
        $catalogId = $addObject('');
        $pagesId = $addObject('');

        // Built-in Type1 fonts (WinAnsiEncoding, zero external font dependencies)
        $fontRegularId = $addObject('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>');
        $fontBoldId = $addObject('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>');
        $fontMonoId = $addObject('<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>');
        $fontMonoBoldId = $addObject('<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>');

        $logoObjectId = null;
        if ($logoData !== null) {
            $compressedLogo = gzcompress($logoData['rgb'], 6);
            if ($compressedLogo !== false) {
                $logoObjectId = $addObject(
                    sprintf(
                        "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode /Length %d >>\nstream\n%s\nendstream",
                        $logoData['width'],
                        $logoData['height'],
                        strlen($compressedLogo),
                        $compressedLogo,
                    )
                );
            }
        }

        $xObjectResource = $logoObjectId !== null ? sprintf('/XObject << /ImLogo %d 0 R >>', $logoObjectId) : '';
        $resourcesDict = sprintf(
            '<< /Font << /F1 %d 0 R /F2 %d 0 R /F3 %d 0 R /F4 %d 0 R >> %s >>',
            $fontRegularId,
            $fontBoldId,
            $fontMonoId,
            $fontMonoBoldId,
            $xObjectResource,
        );

        $pageObjectIds = [];
        foreach ($pages as $pageIndex => $pageTickets) {
            $stream = $this->buildPageStream(
                assignment: $assignment,
                ticketNumbers: $pageTickets,
                pageNumber: $pageIndex + 1,
                totalPages: $totalPages,
                eventName: $eventName,
                eventSubtitle: $eventSubtitle,
                hasLogo: $logoObjectId !== null,
            );

            $compressedStream = gzcompress($stream, 6);
            if ($compressedStream !== false) {
                $contentId = $addObject(
                    sprintf(
                        "<< /Filter /FlateDecode /Length %d >>\nstream\n%s\nendstream",
                        strlen($compressedStream),
                        $compressedStream,
                    )
                );
            } else {
                $contentId = $addObject(
                    sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($stream), $stream)
                );
            }

            $pageId = $addObject(sprintf(
                '<< /Type /Page /Parent %d 0 R /MediaBox [0 0 %.2F %.2F] /Resources %s /Contents %d 0 R >>',
                $pagesId,
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $resourcesDict,
                $contentId,
            ));
            $pageObjectIds[] = $pageId;
        }

        $kidsList = implode(' ', array_map(static fn (int $id): string => "{$id} 0 R", $pageObjectIds));
        $objects[$pagesId] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', $kidsList, count($pageObjectIds));
        $objects[$catalogId] = sprintf('<< /Type /Catalog /Pages %d 0 R >>', $pagesId);

        $infoId = $addObject(sprintf(
            '<< /Title (%s) /Author (%s) /Subject (%s) /Creator (%s) >>',
            $this->pdfEscape("Lions Club Digital Tickets - {$assignment->reference}"),
            $this->pdfEscape($eventName),
            $this->pdfEscape("Digital Raffle Tickets {$assignment->formattedRange()}"),
            $this->pdfEscape('Lions Club Registration System'),
        ));

        return $this->assemblePdf($objects, $catalogId, $infoId);
    }

    /**
     * Build the PDF content stream for one A4 page holding up to 3 tickets.
     *
     * @param  list<int>  $ticketNumbers
     */
    private function buildPageStream(
        TicketAssignment $assignment,
        array $ticketNumbers,
        int $pageNumber,
        int $totalPages,
        string $eventName,
        string $eventSubtitle,
        bool $hasLogo,
    ): string {
        $ops = [];
        $ticketWidth = self::PAGE_WIDTH - (self::MARGIN_X * 2);

        // Subtle page header
        $headerY = self::PAGE_HEIGHT - self::MARGIN_TOP;
        $ops[] = $this->fillColor(0, 51, 141);
        $ops[] = $this->text(self::MARGIN_X, $headerY - 11, 'F2', 10.5, strtoupper($eventName).' — OFFICIAL DIGITAL RAFFLE TICKETS');
        $ops[] = $this->fillColor(98, 115, 140);
        $ops[] = $this->text(
            self::MARGIN_X,
            $headerY - 22,
            'F1',
            8.2,
            sprintf(
                'Holder: %s   |   Ref: %s   |   Range: %s (%s %s)',
                $this->truncate($assignment->participant_name, 36),
                $assignment->reference,
                $assignment->formattedRange(),
                number_format($assignment->quantity),
                $assignment->quantity === 1 ? 'ticket' : 'tickets',
            ),
        );
        // Gold + blue header underline
        $ops[] = $this->fillRect(self::MARGIN_X, $headerY - 29, $ticketWidth, 1.5, 255, 199, 44);
        $ops[] = $this->fillRect(self::MARGIN_X, $headerY - 30.5, $ticketWidth, 1.0, 0, 51, 141);

        $firstTicketTop = $headerY - 40.0;

        foreach ($ticketNumbers as $slot => $ticketNo) {
            $topY = $firstTicketTop - ($slot * (self::TICKET_HEIGHT + self::TICKET_GAP));
            $bottomY = $topY - self::TICKET_HEIGHT;

            $ops[] = $this->drawTicketCard(
                assignment: $assignment,
                ticketNo: $ticketNo,
                x: self::MARGIN_X,
                y: $bottomY,
                width: $ticketWidth,
                height: self::TICKET_HEIGHT,
                eventName: $eventName,
                eventSubtitle: $eventSubtitle,
                hasLogo: $hasLogo,
            );

            // Cut guide between tickets on the same page
            if ($slot < count($ticketNumbers) - 1) {
                $cutY = $bottomY - (self::TICKET_GAP / 2);
                $ops[] = "q 0.72 0.78 0.87 RG 0.6 w [3 3] 0 d\n"
                    .sprintf("%.2F %.2F m %.2F %.2F l S\nQ", self::MARGIN_X, $cutY, self::MARGIN_X + $ticketWidth, $cutY);
                $ops[] = $this->fillRect(self::PAGE_WIDTH / 2 - 42, $cutY - 4.5, 84, 9, 255, 255, 255);
                $ops[] = $this->fillColor(130, 145, 168);
                $ops[] = $this->centeredText(self::PAGE_WIDTH / 2, $cutY - 2.2, 'F1', 6.8, 'CUT ALONG LINE');
            }
        }

        // Page footer
        $footerY = self::MARGIN_BOTTOM - 4;
        $ops[] = $this->fillRect(self::MARGIN_X, $footerY + 11, $ticketWidth, 0.5, 214, 224, 238);
        $ops[] = $this->fillColor(110, 120, 148);
        $ops[] = $this->text(
            self::MARGIN_X,
            $footerY,
            'F1',
            7.5,
            'Each ticket bears a unique QR code and verification ID. Digital & physical tickets represent one official entry.',
        );
        $pageLabel = sprintf('Page %d of %d', $pageNumber, $totalPages);
        $ops[] = $this->rightAlignedText(self::PAGE_WIDTH - self::MARGIN_X, $footerY, 'F2', 7.8, $pageLabel);

        return implode("\n", $ops);
    }

    /**
     * Draw a single Lions Club branded raffle ticket card at (x, y) bottom-left.
     */
    private function drawTicketCard(
        TicketAssignment $assignment,
        int $ticketNo,
        float $x,
        float $y,
        float $width,
        float $height,
        string $eventName,
        string $eventSubtitle,
        bool $hasLogo,
    ): string {
        $ops = [];
        $mainWidth = $width - self::STUB_WIDTH;
        $stubX = $x + $mainWidth;
        $topY = $y + $height;
        $formattedNo = TicketAssignment::formatTicketNumber($ticketNo);
        $verificationCode = $assignment->verificationCodeFor($ticketNo);
        $qrPayload = $assignment->qrPayloadFor($ticketNo);

        // White card base + soft stub background
        $ops[] = $this->fillRect($x, $y, $mainWidth, $height, 255, 255, 255);
        $ops[] = $this->fillRect($stubX, $y, self::STUB_WIDTH, $height, 246, 249, 254);

        // Left decorative vertical gold edge bar
        $ops[] = $this->fillRect($x, $y, 5.0, $height, 255, 199, 44);

        // Main header band (deep Lions blue + gold bottom stripe)
        $headerHeight = 56.0;
        $headerBottom = $topY - $headerHeight;
        $ops[] = $this->fillRect($x + 5.0, $headerBottom, $mainWidth - 5.0, $headerHeight, 0, 51, 141);
        $ops[] = $this->fillRect($x + 5.0, $topY - 6.0, $mainWidth - 5.0, 6.0, 0, 31, 92);
        $ops[] = $this->fillRect($x + 5.0, $headerBottom - 3.5, $mainWidth - 5.0, 3.5, 255, 199, 44);

        // Lions Club logo inside header
        $textStartX = $x + 16.0;
        if ($hasLogo) {
            $logoSize = 36.0;
            $logoX = $x + 14.0;
            $logoY = $headerBottom + (($headerHeight - 6.0 - $logoSize) / 2);
            $ops[] = sprintf('q %.2F 0 0 %.2F %.2F %.2F cm /ImLogo Do Q', $logoSize, $logoSize, $logoX, $logoY);
            $textStartX = $logoX + $logoSize + 10.0;
        }

        // Event brand & title inside header
        $ops[] = $this->fillColor(255, 212, 82);
        $ops[] = $this->text($textStartX, $topY - 21.0, 'F2', 7.2, 'LIONS CLUBS INTERNATIONAL');
        $ops[] = $this->fillColor(255, 255, 255);
        $ops[] = $this->text($textStartX, $topY - 35.0, 'F2', 12.5, $this->truncate($eventName, 26));
        $ops[] = $this->fillColor(208, 224, 250);
        $ops[] = $this->text($textStartX, $topY - 47.0, 'F1', 7.4, $this->truncate($eventSubtitle, 42));

        // Gold "OFFICIAL TICKET" badge in header right
        $pillW = 86.0;
        $pillH = 18.0;
        $pillX = $stubX - $pillW - 12.0;
        $pillY = $headerBottom + 18.0;
        $ops[] = $this->fillRect($pillX, $pillY, $pillW, $pillH, 255, 199, 44);
        $ops[] = $this->fillColor(0, 24, 69);
        $ops[] = $this->centeredText($pillX + ($pillW / 2), $pillY + 6.0, 'F2', 7.2, 'OFFICIAL TICKET');

        // Ticket number hero block
        $bodyX = $x + 18.0;
        $bodyRightX = $stubX - 14.0;
        $heroLabelY = $headerBottom - 19.0;
        $ops[] = $this->fillColor(98, 115, 140);
        $ops[] = $this->text($bodyX, $heroLabelY, 'F2', 7.5, 'TICKET NUMBER');

        $ops[] = $this->fillColor(0, 31, 92);
        $ops[] = $this->text($bodyX, $heroLabelY - 26.0, 'F4', 26.0, '#'.$formattedNo);

        // Verified Paid badge on right of hero row
        $paidW = 104.0;
        $paidH = 19.0;
        $paidX = $bodyRightX - $paidW;
        $paidY = $heroLabelY - 22.0;
        $ops[] = $this->fillRect($paidX, $paidY, $paidW, $paidH, 232, 247, 239);
        $ops[] = $this->strokeRect($paidX, $paidY, $paidW, $paidH, 167, 227, 196, 0.75);
        $ops[] = $this->fillColor(20, 147, 90);
        $ops[] = $this->centeredText($paidX + ($paidW / 2), $paidY + 6.3, 'F2', 7.6, 'PAID · CONFIRMED');

        // Subtle horizontal divider under hero row
        $dividerY = $heroLabelY - 36.0;
        $ops[] = $this->fillRect($bodyX, $dividerY, $bodyRightX - $bodyX, 0.75, 220, 229, 242);

        // Metadata 2x2 grid
        $col1X = $bodyX;
        $col2X = $bodyX + 195.0;
        $row1LabelY = $dividerY - 14.0;
        $row1ValY = $row1LabelY - 13.0;
        $row2LabelY = $row1ValY - 19.0;
        $row2ValY = $row2LabelY - 12.0;

        // Row 1: Ticket Holder & Assignment Reference
        $ops[] = $this->fillColor(110, 120, 148);
        $ops[] = $this->text($col1X, $row1LabelY, 'F2', 7.0, 'TICKET HOLDER');
        $ops[] = $this->text($col2X, $row1LabelY, 'F2', 7.0, 'ASSIGNMENT REFERENCE');

        $ops[] = $this->fillColor(15, 27, 61);
        $ops[] = $this->text($col1X, $row1ValY, 'F2', 10.8, $this->truncate($assignment->participant_name, 28));
        $ops[] = $this->fillColor(0, 51, 141);
        $ops[] = $this->text($col2X, $row1ValY, 'F4', 10.0, $assignment->reference);

        // Row 2: Council / Issuer & Ticket Range
        $ops[] = $this->fillColor(110, 120, 148);
        $ops[] = $this->text($col1X, $row2LabelY, 'F2', 7.0, 'ISSUING COUNCIL');
        $ops[] = $this->text($col2X, $row2LabelY, 'F2', 7.0, 'TICKET RANGE');

        $ops[] = $this->fillColor(46, 59, 89);
        $ops[] = $this->text($col1X, $row2ValY, 'F1', 9.2, $this->truncate($assignment->council ?: 'District Admin', 30));
        $ops[] = $this->text($col2X, $row2ValY, 'F3', 9.0, $assignment->formattedRange());

        // Bottom info strip inside main body
        $stripH = 22.0;
        $ops[] = $this->fillRect($x + 5.0, $y, $mainWidth - 5.0, $stripH, 244, 247, 252);
        $ops[] = $this->fillRect($x + 5.0, $y + $stripH, $mainWidth - 5.0, 0.5, 224, 232, 244);
        $ops[] = $this->fillColor(77, 94, 125);
        $ops[] = $this->text(
            $bodyX,
            $y + 7.5,
            'F1',
            7.2,
            'Present this digital or printed ticket for verification. Valid for one official raffle entry.',
        );

        // Right Entry Stub header (deep navy + gold stripe)
        $stubHeaderH = 26.0;
        $ops[] = $this->fillRect($stubX, $topY - $stubHeaderH, self::STUB_WIDTH, $stubHeaderH, 0, 31, 92);
        $ops[] = $this->fillRect($stubX, $topY - $stubHeaderH - 3.5, self::STUB_WIDTH, 3.5, 255, 199, 44);
        $ops[] = $this->fillColor(255, 255, 255);
        $ops[] = $this->centeredText($stubX + (self::STUB_WIDTH / 2), $topY - 16.5, 'F2', 8.0, 'OFFICIAL ENTRY STUB');

        // Vector QR Code container inside stub
        $qrBoxSize = 108.0;
        $qrBoxX = $stubX + ((self::STUB_WIDTH - $qrBoxSize) / 2);
        $qrBoxY = $topY - $stubHeaderH - 3.5 - 12.0 - $qrBoxSize;
        $ops[] = $this->fillRect($qrBoxX, $qrBoxY, $qrBoxSize, $qrBoxSize, 255, 255, 255);
        $ops[] = $this->strokeRect($qrBoxX, $qrBoxY, $qrBoxSize, $qrBoxSize, 210, 222, 240, 0.8);
        $ops[] = $this->drawVectorQr($qrPayload, $qrBoxX + 6.0, $qrBoxY + 6.0, $qrBoxSize - 12.0);

        // Ticket number & verification code under QR
        $stubCenterX = $stubX + (self::STUB_WIDTH / 2);
        $ops[] = $this->fillColor(0, 31, 92);
        $ops[] = $this->centeredText($stubCenterX, $qrBoxY - 16.0, 'F4', 12.5, '#'.$formattedNo);
        $ops[] = $this->fillColor(68, 84, 114);
        $ops[] = $this->centeredText($stubCenterX, $qrBoxY - 29.0, 'F3', 7.8, $verificationCode);
        $ops[] = $this->fillColor(115, 130, 155);
        $ops[] = $this->centeredText($stubCenterX, $y + 11.0, 'F1', 6.6, 'Scan QR to verify authenticity');

        // Perforated vertical divider line between main body and stub
        $ops[] = sprintf(
            "q 0.56 0.67 0.84 RG 1.2 w [4 3] 0 d\n%.2F %.2F m %.2F %.2F l S\nQ",
            $stubX,
            $y + 2.0,
            $stubX,
            $topY - 2.0,
        );

        // Outer crisp Lions Blue ticket border
        $ops[] = $this->strokeRect($x, $y, $width, $height, 0, 51, 141, 1.4);

        return implode("\n", $ops);
    }

    /**
     * Draw a crisp, infinitely scalable vector QR code directly in the PDF stream.
     */
    private function drawVectorQr(string $payload, float $x, float $y, float $size): string
    {
        $matrix = $this->qrCodeGenerator->buildMatrix($payload);
        $count = count($matrix);
        $moduleSize = $size / $count;

        $parts = ['q', $this->fillColor(15, 27, 61)];
        for ($row = 0; $row < $count; $row++) {
            $col = 0;
            while ($col < $count) {
                if (! $matrix[$row][$col]) {
                    $col++;

                    continue;
                }

                // Merge horizontally contiguous dark modules into a single rectangle for compact PDF size
                $runStart = $col;
                while ($col < $count && $matrix[$row][$col]) {
                    $col++;
                }

                $rectX = $x + ($runStart * $moduleSize);
                $rectW = ($col - $runStart) * $moduleSize;
                // PDF Y grows upward, so row 0 is at the top of the QR box
                $rectY = $y + (($count - 1 - $row) * $moduleSize);
                $parts[] = sprintf('%.2F %.2F %.2F %.2F re', $rectX, $rectY, $rectW, $moduleSize);
            }
        }
        $parts[] = 'f Q';

        return implode("\n", $parts);
    }

    /**
     * Load public/images/lions-logo.png and composite it onto Lions Blue (#00338D)
     * as a compact RGB pixel buffer so it renders cleanly in all PDF viewers.
     *
     * @return array{width: int, height: int, rgb: string}|null
     */
    private function prepareLogoImage(): ?array
    {
        $path = public_path('images/lions-logo.png');
        if (! is_file($path) || ! function_exists('imagecreatefrompng')) {
            return null;
        }

        $source = @imagecreatefrompng($path);
        if ($source === false) {
            return null;
        }

        $targetSize = 144;
        $canvas = imagecreatetruecolor($targetSize, $targetSize);
        $bg = imagecolorallocate($canvas, 0, 51, 141);
        imagefill($canvas, 0, 0, $bg);
        imagealphablending($canvas, true);
        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            0,
            0,
            $targetSize,
            $targetSize,
            imagesx($source),
            imagesy($source),
        );
        imagedestroy($source);

        $rgb = '';
        for ($py = 0; $py < $targetSize; $py++) {
            for ($px = 0; $px < $targetSize; $px++) {
                $color = imagecolorat($canvas, $px, $py);
                $rgb .= chr(($color >> 16) & 0xFF)
                    .chr(($color >> 8) & 0xFF)
                    .chr($color & 0xFF);
            }
        }
        imagedestroy($canvas);

        return [
            'width' => $targetSize,
            'height' => $targetSize,
            'rgb' => $rgb,
        ];
    }

    /**
     * Assemble all PDF objects, cross-reference table, and trailer into a valid PDF 1.4 binary string.
     *
     * @param  array<int, string>  $objects
     */
    private function assemblePdf(array $objects, int $catalogId, int $infoId): string
    {
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        foreach ($objects as $id => $_body) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }

        $pdf .= sprintf(
            "trailer\n<< /Size %d /Root %d 0 R /Info %d 0 R >>\nstartxref\n%d\n%%%%EOF\n",
            $count,
            $catalogId,
            $infoId,
            $xrefOffset,
        );

        return $pdf;
    }

    private function fillColor(int $r, int $g, int $b): string
    {
        return sprintf('%.4F %.4F %.4F rg', $r / 255, $g / 255, $b / 255);
    }

    private function fillRect(float $x, float $y, float $w, float $h, int $r, int $g, int $b): string
    {
        return sprintf(
            '%.4F %.4F %.4F rg %.2F %.2F %.2F %.2F re f',
            $r / 255,
            $g / 255,
            $b / 255,
            $x,
            $y,
            $w,
            $h,
        );
    }

    private function strokeRect(float $x, float $y, float $w, float $h, int $r, int $g, int $b, float $lineWidth = 1.0): string
    {
        return sprintf(
            'q %.4F %.4F %.4F RG %.2F w %.2F %.2F %.2F %.2F re S Q',
            $r / 255,
            $g / 255,
            $b / 255,
            $lineWidth,
            $x,
            $y,
            $w,
            $h,
        );
    }

    private function text(float $x, float $y, string $font, float $size, string $content): string
    {
        return sprintf(
            'BT /%s %.2F Tf 1 0 0 1 %.2F %.2F Tm (%s) Tj ET',
            $font,
            $size,
            $x,
            $y,
            $this->pdfEscape($content),
        );
    }

    private function centeredText(float $centerX, float $y, string $font, float $size, string $content): string
    {
        $estimatedWidth = $this->estimateTextWidth($content, $font, $size);

        return $this->text($centerX - ($estimatedWidth / 2), $y, $font, $size, $content);
    }

    private function rightAlignedText(float $rightX, float $y, string $font, float $size, string $content): string
    {
        $estimatedWidth = $this->estimateTextWidth($content, $font, $size);

        return $this->text($rightX - $estimatedWidth, $y, $font, $size, $content);
    }

    private function estimateTextWidth(string $text, string $font, float $size): float
    {
        $normalized = $this->normalizeWinAnsi($text);
        $length = strlen($normalized);

        if ($font === 'F3' || $font === 'F4') {
            // Courier is strictly monospaced at 0.600 em per glyph
            return $length * $size * 0.60;
        }

        $factor = $font === 'F2' ? 0.56 : 0.52;

        return $length * $size * $factor;
    }

    private function truncate(string $text, int $maxLength): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        if (mb_strlen($clean) <= $maxLength) {
            return $clean;
        }

        return rtrim(mb_substr($clean, 0, max(1, $maxLength - 3))).'...';
    }

    private function pdfEscape(string $text): string
    {
        $encoded = $this->normalizeWinAnsi($text);

        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $encoded);
    }

    private function normalizeWinAnsi(string $text): string
    {
        $replaced = str_replace(
            ['–', '—', '·', '•', '✓', '₱', '’', '‘', '“', '”'],
            ['-', '-', '·', '*', 'OK', 'PHP ', "'", "'", '"', '"'],
            $text,
        );

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $replaced);
            if ($converted !== false) {
                return $converted;
            }
        }

        return preg_replace('/[^\x20-\x7E]/', '', $replaced) ?? $replaced;
    }
}
