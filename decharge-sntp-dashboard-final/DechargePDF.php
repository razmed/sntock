<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/arabic.php';

const HELVETICA_WIDTHS = [
    32=>278,33=>278,34=>355,35=>556,36=>556,37=>889,38=>667,39=>191,40=>333,41=>333,
    42=>389,43=>584,44=>278,45=>333,46=>278,47=>278,48=>556,49=>556,50=>556,51=>556,
    52=>556,53=>556,54=>556,55=>556,56=>556,57=>556,58=>278,59=>278,60=>584,61=>584,
    62=>584,63=>556,64=>1015,65=>667,66=>667,67=>722,68=>722,69=>667,70=>611,71=>778,
    72=>722,73=>278,74=>500,75=>667,76=>556,77=>833,78=>722,79=>778,80=>667,81=>778,
    82=>722,83=>667,84=>611,85=>722,86=>667,87=>944,88=>667,89=>667,90=>611,91=>278,
    92=>278,93=>278,94=>469,95=>556,96=>333,97=>556,98=>556,99=>500,100=>556,101=>556,
    102=>278,103=>556,104=>556,105=>222,106=>222,107=>500,108=>222,109=>833,110=>556,
    111=>556,112=>556,113=>556,114=>333,115=>500,116=>278,117=>556,118=>500,119=>722,
    120=>500,121=>500,122=>500,123=>334,124=>260,125=>334,126=>584,
];

function pdf_string_width(string $text, float $size): float {
    $w = 0;
    $len = strlen($text);
    for ($i = 0; $i < $len; $i++) {
        $code = ord($text[$i]);
        $w += HELVETICA_WIDTHS[$code] ?? 556;
    }
    return $w / 1000 * $size;
}

function pdf_to_latin1(string $text): string {
    $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
    if ($converted === false) {
        $converted = @mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
    }
    return $converted !== false ? $converted : $text;
}

function pdf_escape(string $text): string {
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
}

function pdf_wrap_text(string $text, float $size, float $maxWidthPt): array {
    if ($text === '') return [''];
    $words = explode(' ', $text);
    $lines = [];
    $current = '';
    foreach ($words as $word) {
        $candidate = $current === '' ? $word : $current . ' ' . $word;
        if (pdf_string_width($candidate, $size) <= $maxWidthPt) {
            $current = $candidate;
            continue;
        }
        if ($current !== '') {
            $lines[] = $current;
            $current = '';
        }
        if (pdf_string_width($word, $size) <= $maxWidthPt) {
            $current = $word;
        } else {
            $chunk = '';
            for ($i = 0; $i < strlen($word); $i++) {
                $ch = $word[$i];
                if (pdf_string_width($chunk . $ch, $size) <= $maxWidthPt) {
                    $chunk .= $ch;
                } else {
                    if ($chunk !== '') $lines[] = $chunk;
                    $chunk = $ch;
                }
            }
            $current = $chunk;
        }
    }
    if ($current !== '') $lines[] = $current;
    return $lines ?: [''];
}

function pdf_jpeg_info(string $data): ?array {
    if (substr($data, 0, 2) !== "\xFF\xD8") return null;
    $len = strlen($data);
    $i = 2;
    while ($i < $len - 8) {
        if ($data[$i] !== "\xFF") { $i++; continue; }
        $marker = ord($data[$i + 1]);
        if ($marker === 0xD8 || $marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD7)) {
            $i += 2;
            continue;
        }
        if ($marker === 0xD9) break;
        if ($i + 3 >= $len) break;
        $segLen = (ord($data[$i + 2]) << 8) + ord($data[$i + 3]);
        if ($marker >= 0xC0 && $marker <= 0xCF && $marker !== 0xC4 && $marker !== 0xC8 && $marker !== 0xCC) {
            $height = (ord($data[$i + 5]) << 8) + ord($data[$i + 6]);
            $width = (ord($data[$i + 7]) << 8) + ord($data[$i + 8]);
            $numComp = ord($data[$i + 9]);
            return [$width, $height, $numComp];
        }
        $i += 2 + $segLen;
    }
    return null;
}

function pdf_paeth(int $a, int $b, int $c): int {
    $p = $a + $b - $c;
    $pa = abs($p - $a); $pb = abs($p - $b); $pc = abs($p - $c);
    if ($pa <= $pb && $pa <= $pc) return $a;
    if ($pb <= $pc) return $b;
    return $c;
}

function pdf_png_decode(string $raw): ?array {
    if (substr($raw, 0, 8) !== "\x89PNG\r\n\x1a\n") return null;
    $pos = 8;
    $len = strlen($raw);
    $width = $height = $bitDepth = $colorType = null;
    $idat = '';
    while ($pos + 8 <= $len) {
        $chunkLen = unpack('N', substr($raw, $pos, 4))[1];
        $pos += 4;
        $chunkType = substr($raw, $pos, 4);
        $pos += 4;
        $chunkData = substr($raw, $pos, $chunkLen);
        $pos += $chunkLen + 4;
        if ($chunkType === 'IHDR') {
            $width = unpack('N', substr($chunkData, 0, 4))[1];
            $height = unpack('N', substr($chunkData, 4, 4))[1];
            $bitDepth = ord($chunkData[8]);
            $colorType = ord($chunkData[9]);
            $interlace = ord($chunkData[12]);
            if ($bitDepth !== 8 || $interlace !== 0) return null;
        } elseif ($chunkType === 'IDAT') {
            $idat .= $chunkData;
        } elseif ($chunkType === 'IEND') {
            break;
        }
    }
    if ($width === null || $idat === '' || !in_array($colorType, [0, 2, 4, 6], true)) {
        return null;
    }
    $rawPixels = @gzuncompress($idat);
    if ($rawPixels === false) {
        $rawPixels = @gzinflate(substr($idat, 2, -4));
        if ($rawPixels === false) return null;
    }
    $channelsMap = [0 => 1, 2 => 3, 4 => 2, 6 => 4];
    $channels = $channelsMap[$colorType];
    $bpp = $channels;
    $stride = $width * $bpp;
    $prevRow = array_fill(0, $stride, 0);
    $rgbOut = '';
    $alphaOut = ($channels === 2 || $channels === 4) ? '' : null;
    $offset = 0;
    for ($y = 0; $y < $height; $y++) {
        if ($offset >= strlen($rawPixels)) break;
        $filterType = ord($rawPixels[$offset]);
        $offset++;
        $rowBytes = substr($rawPixels, $offset, $stride);
        $offset += $stride;
        $recon = [];
        for ($x = 0; $x < $stride; $x++) {
            $rawByte = ord($rowBytes[$x] ?? "\x00");
            $a = $x >= $bpp ? $recon[$x - $bpp] : 0;
            $b = $prevRow[$x];
            $c = $x >= $bpp ? $prevRow[$x - $bpp] : 0;
            switch ($filterType) {
                case 1: $val = ($rawByte + $a) & 0xFF; break;
                case 2: $val = ($rawByte + $b) & 0xFF; break;
                case 3: $val = ($rawByte + intdiv($a + $b, 2)) & 0xFF; break;
                case 4: $val = ($rawByte + pdf_paeth($a, $b, $c)) & 0xFF; break;
                default: $val = $rawByte;
            }
            $recon[$x] = $val;
        }
        if ($colorType === 0 || $colorType === 2) {
            foreach ($recon as $v) $rgbOut .= chr($v);
        } elseif ($colorType === 4) {
            for ($px = 0; $px < $width; $px++) {
                $rgbOut .= chr($recon[$px * 2]);
                $alphaOut .= chr($recon[$px * 2 + 1]);
            }
        } elseif ($colorType === 6) {
            for ($px = 0; $px < $width; $px++) {
                $rgbOut .= chr($recon[$px * 4]) . chr($recon[$px * 4 + 1]) . chr($recon[$px * 4 + 2]);
                $alphaOut .= chr($recon[$px * 4 + 3]);
            }
        }
        $prevRow = $recon;
    }
    $colorSpace = ($colorType === 0 || $colorType === 4) ? '/DeviceGray' : '/DeviceRGB';
    $result = [
        'width' => $width, 'height' => $height, 'colorspace' => $colorSpace,
        'data' => gzcompress($rgbOut, 6),
    ];
    if ($alphaOut !== null) {
        $result['smask'] = ['width' => $width, 'height' => $height, 'data' => gzcompress($alphaOut, 6)];
    }
    return $result;
}

function pdf_resolve_asset(string $baseNameNoExt): ?string {
    foreach (['.jpg', '.jpeg', '.png', '.JPG', '.PNG'] as $ext) {
        $candidate = $baseNameNoExt . $ext;
        if (file_exists($candidate)) return $candidate;
    }
    return null;
}

class DechargePDF
{
    public array $data = [];

    private const MM_TO_PT = 2.8346456693;
    private float $pageWidthMM = 210;
    private float $pageHeightMM = 297;
    private float $marginLR = 10;
    private float $headerBottomY = 0;

    private array $pages = [];
    private string $currentContent = '';
    private bool $hasPage = false;

    private array $images = [];

    public function __construct(string $orientation = 'P', string $unit = 'mm', string $format = 'A4') {}

    public function SetMargins(float $left, float $top, float $right): void
    {
        $this->marginLR = $left;
    }

    public function SetAutoPageBreak(bool $auto, float $margin = 0): void {}

    private function mm(float $v): float { return $v * self::MM_TO_PT; }

    private function yTop(float $ymm): float { return $this->mm($this->pageHeightMM) - $this->mm($ymm); }

    private function append(string $op): void { $this->currentContent .= $op . "\n"; }

    public function AddPage(): void
    {
        if ($this->hasPage) { $this->pages[] = $this->currentContent; }
        $this->currentContent = '';
        $this->hasPage = true;
        $this->drawHeaderInternal();
        $this->drawFooterInternal();
    }

    private function getImage(string $path): ?string
    {
        if (isset($this->images[$path])) return $path;
        if (!file_exists($path)) return null;
        $raw = file_get_contents($path);
        return $this->registerImageBytes($path, $raw);
    }

    private function registerImageBytes(string $key, string $raw): ?string
    {
        if (isset($this->images[$key])) return $key;

        if (substr($raw, 0, 2) === "\xFF\xD8") {
            $info = pdf_jpeg_info($raw);
            if (!$info) return null;
            [$w, $h, $comp] = $info;
            $colorSpace = $comp === 1 ? '/DeviceGray' : ($comp === 4 ? '/DeviceCMYK' : '/DeviceRGB');
            $this->images[$key] = [
                'width' => $w, 'height' => $h, 'colorspace' => $colorSpace,
                'filter' => '/DCTDecode', 'data' => $raw, 'smask' => null,
            ];
            return $key;
        }

        if (substr($raw, 0, 8) === "\x89PNG\r\n\x1a\n") {
            $decoded = pdf_png_decode($raw);
            if (!$decoded) return null;
            $this->images[$key] = [
                'width' => $decoded['width'], 'height' => $decoded['height'],
                'colorspace' => $decoded['colorspace'], 'filter' => '/FlateDecode',
                'data' => $decoded['data'], 'smask' => $decoded['smask'] ?? null,
            ];
            return $key;
        }

        return null;
    }

    private function drawImageMM(?string $path, float $xmm, float $ymm, float $wmm, float $hmm): bool
    {
        if ($path === null) return false;
        $key = $this->getImage($path);
        return $this->drawImageByKeyMM($key, $xmm, $ymm, $wmm, $hmm);
    }

    private function drawImageByKeyMM(?string $key, float $xmm, float $ymm, float $wmm, float $hmm): bool
    {
        if ($key === null || !isset($this->images[$key])) return false;
        $xPt = $this->mm($xmm);
        $yPt = $this->yTop($ymm) - $this->mm($hmm);
        $wPt = $this->mm($wmm);
        $hPt = $this->mm($hmm);
        $this->append('q');
        $this->append(sprintf('%.2F 0 0 %.2F %.2F %.2F cm', $wPt, $hPt, $xPt, $yPt));
        $this->append('/Im_' . $this->imageResName($key) . ' Do');
        $this->append('Q');
        return true;
    }

    private function getArabicImageKey(string $text, float $targetHeightMM, float $maxWidthMM): ?string
    {
        $key = 'arabic:' . md5($text . '|' . $targetHeightMM . '|' . $maxWidthMM);
        if (isset($this->images[$key])) return $key;

        $visual = arabic_prepare_for_gd($text);
        $png = arabic_render_png($visual, $targetHeightMM, $maxWidthMM);
        if ($png === null) return null;

        return $this->registerImageBytes($key, $png);
    }

    private function imageResName(string $path): string { return substr(md5($path), 0, 8); }

    private function setFillColor(int $r, int $g, int $b): void
    { $this->append(sprintf('%.3F %.3F %.3F rg', $r / 255, $g / 255, $b / 255)); }

    private function setStrokeColor(int $r, int $g, int $b): void
    { $this->append(sprintf('%.3F %.3F %.3F RG', $r / 255, $g / 255, $b / 255)); }

    private function setTextColor(int $r, int $g, int $b): void
    { $this->append(sprintf('%.3F %.3F %.3F rg', $r / 255, $g / 255, $b / 255)); }

    private function rectMM(float $xmm, float $ymm, float $wmm, float $hmm, string $style = 'S', float $lineWidth = 0.5): void
    {
        $x = $this->mm($xmm);
        $y = $this->yTop($ymm) - $this->mm($hmm);
        $w = $this->mm($wmm);
        $h = $this->mm($hmm);
        $this->append(sprintf('%.2F w', $this->mm($lineWidth)));
        $this->append(sprintf('%.2F %.2F %.2F %.2F re', $x, $y, $w, $h));
        $op = $style === 'F' ? 'f' : ($style === 'DF' ? 'B' : 'S');
        $this->append($op);
    }

    private function lineMM(float $x1mm, float $y1mm, float $x2mm, float $y2mm, float $lineWidth = 0.4): void
    {
        $this->append(sprintf('%.2F w', $this->mm($lineWidth)));
        $this->append(sprintf('%.2F %.2F m', $this->mm($x1mm), $this->yTop($y1mm)));
        $this->append(sprintf('%.2F %.2F l', $this->mm($x2mm), $this->yTop($y2mm)));
        $this->append('S');
    }

    private function textMM(float $xmm, float $ymm, string $text, string $align = 'L', string $font = 'helvetica', float $size = 11, float $maxWidthMM = 0): void
    {
        $text = pdf_to_latin1($text);
        $fontRes = $font === 'helvetica-bold' ? 'F2' : 'F1';
        $widthPt = pdf_string_width($text, $size);
        $xPt = $this->mm($xmm);
        if ($align === 'C') {
            $refWidthPt = $maxWidthMM > 0 ? $this->mm($maxWidthMM) : 0;
            $xPt = $refWidthPt > 0 ? $this->mm($xmm) + ($refWidthPt - $widthPt) / 2 : $xPt - $widthPt / 2;
        } elseif ($align === 'R') {
            $refWidthPt = $maxWidthMM > 0 ? $this->mm($maxWidthMM) : 0;
            $xPt = $refWidthPt > 0 ? $this->mm($xmm) + $refWidthPt - $widthPt : $xPt - $widthPt;
        }
        $yPt = $this->yTop($ymm);
        $this->append('BT');
        $this->append(sprintf('/%s %.2F Tf', $fontRes, $size));
        $this->append(sprintf('1 0 0 1 %.2F %.2F Tm', $xPt, $yPt));
        $this->append('(' . pdf_escape($text) . ') Tj');
        $this->append('ET');
    }

    private function textColoredParts(float $xmm, float $ymm, array $parts, float $size = 14): void
    {
        $totalWidth = 0;
        foreach ($parts as [$t, $c]) { $totalWidth += pdf_string_width(pdf_to_latin1($t), $size); }
        $xPt = $this->mm($xmm) - $totalWidth / 2;
        $yPt = $this->yTop($ymm);
        foreach ($parts as [$t, $color]) {
            $t = pdf_to_latin1($t);
            $this->append(sprintf('%.3F %.3F %.3F rg', $color[0] / 255, $color[1] / 255, $color[2] / 255));
            $this->append('BT');
            $this->append(sprintf('/F2 %.2F Tf', $size));
            $this->append(sprintf('1 0 0 1 %.2F %.2F Tm', $xPt, $yPt));
            $this->append('(' . pdf_escape($t) . ') Tj');
            $this->append('ET');
            $xPt += pdf_string_width($t, $size);
        }
        $this->setTextColor(0, 0, 0);
    }

    private function drawHeaderInternal(): void
    {
        $sideW = 28; $sideH = 32;
        $centerW = 135; $centerH = 32;
        $marginTop = 10;
        $x0 = $this->marginLR;
        $headerY = $marginTop;

        $leftX = $x0;
        $centerX = $leftX + $sideW;
        $rightX = $centerX + $centerW;

        $this->setStrokeColor(0, 0, 0);
        $this->rectMM($leftX, $headerY, $sideW, $sideH, 'S');
        $this->rectMM($centerX, $headerY, $centerW, $centerH, 'S');
        $this->rectMM($rightX, $headerY, $sideW, $sideH, 'S');

        $logoW = 27; $logoH = 28;
        $logoPath = pdf_resolve_asset(ASSETS_DIR . '/sntp_logo');
        $logoY = $headerY + ($sideH - $logoH) / 2;

        $drawnLeft = $this->drawImageMM($logoPath, $leftX + ($sideW - $logoW) / 2, $logoY, $logoW, $logoH);
        $drawnRight = $this->drawImageMM($logoPath, $rightX + ($sideW - $logoW) / 2, $logoY, $logoW, $logoH);
        if (!$drawnLeft) $this->drawLogoFallback($leftX, $headerY, $sideW, $sideH);
        if (!$drawnRight) $this->drawLogoFallback($rightX, $headerY, $sideW, $sideH);

        $cx = $centerX + $centerW / 2;
        $this->setTextColor(0, 0, 0);
        $this->textMM($centerX, $headerY + 5, 'GROUPE-GITRA', 'C', 'helvetica', 12, $centerW);

        $this->textColoredParts($cx, $headerY + 13, [
            ['S', [200, 25, 25]], ['ociete ', [0, 0, 0]],
            ['N', [200, 25, 25]], ['ationale ', [0, 0, 0]], ['de ', [0, 0, 0]],
            ['T', [200, 25, 25]], ['ravaux ', [0, 0, 0]],
            ['P', [200, 25, 25]], ['ublics', [0, 0, 0]],
        ], 15);

        $arabicText = 'الشركة الوطنية للأشغال العمومية';
        $arabicKey = $this->getArabicImageKey($arabicText, 5, $centerW - 10);
        if ($arabicKey !== null) {
            $img = $this->images[$arabicKey];
            $imgWmm = $img['width'] / (300 / 25.4);
            $imgHmm = $img['height'] / (300 / 25.4);
            $imgX = $cx - $imgWmm / 2;
            $imgY = $headerY + 19 - $imgHmm / 2;
            $this->drawImageByKeyMM($arabicKey, $imgX, $imgY, $imgWmm, $imgHmm);
        } else {
            $this->setTextColor(0, 0, 0);
            $this->textMM($centerX, $headerY + 19, '[ Societe Nationale de Travaux Publics - SNTP ]', 'C', 'helvetica', 9, $centerW);
        }

        $this->setTextColor(0, 0, 0);
        $this->textMM($centerX, $headerY + 25, 'EPE / S.P.A au Capital Social de 2.400.000.000,00 DA', 'C', 'helvetica-bold', 9, $centerW);

        $this->headerBottomY = $headerY + $sideH + 10;
    }

    private function drawLogoFallback(float $xmm, float $ymm, float $wmm, float $hmm): void
    {
        $this->setFillColor(200, 25, 25);
        $this->rectMM($xmm + 1, $ymm + 1, $wmm - 2, $hmm - 2, 'F');
        $this->setTextColor(255, 255, 255);
        $this->textMM($xmm, $ymm + $hmm / 2 + 2, 'SNTP', 'C', 'helvetica-bold', 10, $wmm);
        $this->setTextColor(0, 0, 0);
    }

    private function drawFooterInternal(): void
    {
        $marginLeft = 12;
        $badgeWidth = 40;
        $badgeHeight = 5;

        $footerYFromBottom = 5;
        $badgeYFromBottom = $footerYFromBottom + 8;
        $lineYFromBottom = $badgeYFromBottom + $badgeHeight / 2;
        $addressYFromBottom = $lineYFromBottom - 5;
        $contactYFromBottom = $addressYFromBottom - 4;

        $toTopY = fn(float $yFromBottom): float => $this->pageHeightMM - $yFromBottom;

        $imageTopY = $toTopY($badgeYFromBottom + $badgeHeight);
        $isoPath = pdf_resolve_asset(ASSETS_DIR . '/ISO') ?? pdf_resolve_asset(ASSETS_DIR . '/iso');
        $drawn = $this->drawImageMM($isoPath, $marginLeft, $imageTopY, $badgeWidth, $badgeHeight);
        if (!$drawn) {
            $this->drawIsoFallback($marginLeft, $imageTopY, $badgeWidth, $badgeHeight);
        }

        $lineY = $toTopY($lineYFromBottom);
        $this->setStrokeColor(200, 25, 25);
        $this->lineMM($marginLeft - 5, $lineY, $marginLeft - 2, $lineY);
        $this->lineMM($marginLeft + $badgeWidth + 2, $lineY, $this->pageWidthMM - $marginLeft + 5, $lineY);

        $this->setTextColor(0, 0, 0);
        $this->textMM(80, $toTopY($addressYFromBottom), 'Siege Social : Route Nationale n5 El Hamiz BP 38 - Bordj El Kiffan - Alger', 'L', 'helvetica-bold', 9);
        $this->textMM(80, $toTopY($contactYFromBottom), 'Tel : 023.86.35.05/09  Fax : 023.86.35.03  Site internet : www.sntp.dz', 'L', 'helvetica-bold', 9);
    }

    private function drawIsoFallback(float $xmm, float $ymm, float $wmm, float $hmm): void
    {
        $this->setFillColor(50, 90, 200);
        $this->rectMM($xmm, $ymm, $wmm, $hmm, 'F');
        $this->setTextColor(255, 255, 255);
        $this->textMM($xmm, $ymm + $hmm / 2 + 1.5, 'ISO 9001 - 14001 - 45001', 'C', 'helvetica-bold', 6, $wmm);
        $this->setTextColor(0, 0, 0);
    }

    public function drawIntro(): float
    {
        $marginLeft = $this->marginLR;
        $marginRight = $this->marginLR;
        $w = $this->pageWidthMM;
        $base = $this->headerBottomY + 5;

        $this->setTextColor(0, 0, 0);
        $this->textMM($marginLeft, $base, 'Direction de Ressources Humaines et Moyens Generaux', 'L', 'helvetica', 12);
        $this->textMM($w - $marginRight - 80, $base, $this->data['lieu'] . ', LE ' . $this->data['date'], 'R', 'helvetica', 11, 80);

        $this->textMM($marginLeft, $base + 10, "Departement Informatique et Systeme d'Information", 'L', 'helvetica', 12);

        $this->textMM(0, $base + 25, 'Decharge', 'C', 'helvetica-bold', 24, $w);

        $this->textMM($marginLeft, $base + 45, 'Je Soussigne(e) Mme/Mr : ........................', 'L', 'helvetica', 11);
        $this->textMM($marginLeft, $base + 53, $this->data['entity_type'] . ' : ' . $this->data['entity_name'], 'L', 'helvetica', 11);
        $this->textMM($marginLeft, $base + 61, 'Fonction : ........................', 'L', 'helvetica', 11);
        $this->textMM($marginLeft, $base + 69, 'Atteste avoir recu le materiel mentionne ci-dessous de la part du', 'L', 'helvetica', 11);
        $this->textMM($marginLeft, $base + 77, "Departement Informatique et Systeme d'Information de la SNTP en bon etat de fonctionnement.", 'L', 'helvetica', 11);

        return $base + 93;
    }

    public function drawTableHeader(float $y): float
    {
        $w = $this->pageWidthMM;
        $marginLeft = $this->marginLR;
        $marginRight = $this->marginLR;
        $headerH = 12;

        [$xN, $wN, $xDes, $wDes, $xSer, $wSer, $xQte, $wQte] = $this->tableColumns();

        $this->setFillColor(240, 240, 240);
        $this->setStrokeColor(0, 0, 0);
        $this->rectMM($marginLeft, $y, $w - $marginLeft - $marginRight, $headerH, 'DF');
        $this->lineMM($xDes, $y, $xDes, $y + $headerH);
        $this->lineMM($xSer, $y, $xSer, $y + $headerH);
        $this->lineMM($xQte, $y, $xQte, $y + $headerH);

        $this->setTextColor(0, 0, 0);
        $this->textMM($xN, $y + $headerH / 2 + 1.5, 'N', 'C', 'helvetica-bold', 10, $wN);
        $this->textMM($xDes, $y + $headerH / 2 + 1.5, 'Designation', 'C', 'helvetica-bold', 10, $wDes);
        $this->textMM($xSer, $y + $headerH / 2 + 1.5, 'N de serie', 'C', 'helvetica-bold', 10, $wSer);
        $this->textMM($xQte, $y + $headerH / 2 + 1.5, 'Qte', 'C', 'helvetica-bold', 10, $wQte);

        return $y + $headerH;
    }

    private function tableColumns(): array
    {
        $marginLeft = $this->marginLR;
        $xN = $marginLeft;             $wN = 10;
        $xDes = $xN + $wN;             $wDes = 120;
        $xSer = $xDes + $wDes;         $wSer = 40;
        $xQte = $xSer + $wSer;         $wQte = 20;
        return [$xN, $wN, $xDes, $wDes, $xSer, $wSer, $xQte, $wQte];
    }

    public function drawTableRow(float $y, int $index, string $designation, array $serials, string $qte): float
    {
        $h = $this->pageHeightMM;
        [$xN, $wN, $xDes, $wDes, $xSer, $wSer, $xQte, $wQte] = $this->tableColumns();

        $fontSize = 9;
        $desLines = pdf_wrap_text(pdf_to_latin1($designation), $fontSize, $this->mm($wDes - 4));

        $serLines = [];
        foreach ($serials as $s) {
            $prefixed = '-' . $s;
            foreach (pdf_wrap_text(pdf_to_latin1($prefixed), $fontSize, $this->mm($wSer - 4)) as $wrapped) {
                $serLines[] = $wrapped;
            }
        }
        if (empty($serLines)) {
            $serLines = ['-/'];
        }

        $lineH = 4.5;
        $nbLines = max(1, count($desLines), count($serLines));
        $rowH = max(12, $nbLines * $lineH + 3);

        if ($y + $rowH > $h - 30) {
            $this->AddPage();
            $y = $this->headerBottomY;
            $y = $this->drawTableHeader($y);
        }

        $this->setStrokeColor(0, 0, 0);
        $this->rectMM($xN, $y, $wN, $rowH, 'S');
        $this->rectMM($xDes, $y, $wDes, $rowH, 'S');
        $this->rectMM($xSer, $y, $wSer, $rowH, 'S');
        $this->rectMM($xQte, $y, $wQte, $rowH, 'S');

        $this->setTextColor(0, 0, 0);
        $this->textMM($xN, $y + $rowH / 2 + 1.5, (string) $index, 'C', 'helvetica', $fontSize, $wN);
        $this->textMM($xQte, $y + $rowH / 2 + 1.5, $qte, 'C', 'helvetica', $fontSize, $wQte);

        foreach ($desLines as $i => $line) {
            $this->textMM($xDes, $y + 4.5 + $i * $lineH, $line, 'C', 'helvetica', $fontSize, $wDes);
        }
        foreach ($serLines as $i => $line) {
            $this->textMM($xSer, $y + 4.5 + $i * $lineH, $line, 'C', 'helvetica', $fontSize, $wSer);
        }

        return $y + $rowH;
    }

    public function drawDriverSection(float $y, string $entityType, string $entityName): float
    {
        $h = $this->pageHeightMM;
        $marginLeft = $this->marginLR;

        if ($y + 45 > $h - 30) {
            $this->AddPage();
            $y = $this->headerBottomY + 20;
        } else {
            $y += 10;
        }

        $this->setTextColor(0, 0, 0);
        $lines = [
            'Je Soussigne(e) Mme/Mr : ........................',
            'Fonction : Chauffeur',
            'Atteste avoir charge dans mon vehicule le materiel mentionne ci-dessus de la part du',
            "Departement Informatique et Systeme d'Information de la SNTP en bon etat.",
            $entityType . ' de livraison : ' . $entityName,
        ];
        foreach ($lines as $line) {
            $this->textMM($marginLeft, $y, $line, 'L', 'helvetica', 11);
            $y += 6;
        }
        return $y;
    }

    /**
     * IMPORTANT (correctif) : Output() peut etre appele PLUSIEURS FOIS
     * (une fois pour sauvegarder le fichier sur le serveur, une fois pour
     * le telechargement navigateur). L'ancienne version poussait le
     * contenu de la page courante dans $this->pages a CHAQUE appel, ce qui
     * dupliquait la derniere page au 2e appel -> "decharge en double".
     * Desormais on calcule une liste LOCALE de pages a chaque appel, sans
     * modifier l'etat interne : Output() est appelable autant de fois que
     * necessaire sans effet de bord.
     */
    public function Output(string $target, string $mode = 'F'): void
    {
        $pagesToRender = $this->pages;
        if ($this->hasPage) {
            $pagesToRender[] = $this->currentContent;
        }
        $bytes = $this->build($pagesToRender);

        if ($mode === 'F') {
            file_put_contents($target, $bytes);
            return;
        }

        if (!headers_sent()) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . basename($target) . '"');
            header('Content-Length: ' . strlen($bytes));
            header('Cache-Control: private, max-age=0, must-revalidate');
        }
        echo $bytes;
    }

    private function build(array $pagesToRender): string
    {
        $objects = [];
        $numPages = count($pagesToRender);
        $nextObj = 5;

        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $imageResourceEntries = [];
        foreach ($this->images as $key => $img) {
            $imgObjNum = $nextObj++;
            $smaskRef = '';
            if (!empty($img['smask'])) {
                $smaskObjNum = $nextObj++;
                $smaskData = $img['smask']['data'];
                $objects[$smaskObjNum] = "<< /Type /XObject /Subtype /Image /Width {$img['smask']['width']} /Height {$img['smask']['height']} "
                    . "/ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /FlateDecode /Length " . strlen($smaskData) . " >>\nstream\n"
                    . $smaskData . "\nendstream";
                $smaskRef = " /SMask $smaskObjNum 0 R";
            }
            $stream = $img['data'];
            $objects[$imgObjNum] = "<< /Type /XObject /Subtype /Image /Width {$img['width']} /Height {$img['height']} "
                . "/ColorSpace {$img['colorspace']} /BitsPerComponent 8 /Filter {$img['filter']}$smaskRef /Length " . strlen($stream) . " >>\nstream\n"
                . $stream . "\nendstream";
            $imageResourceEntries[] = '/Im_' . $this->imageResName($key) . " $imgObjNum 0 R";
        }
        $imageResources = implode(' ', $imageResourceEntries);

        $kids = [];
        for ($i = 0; $i < $numPages; $i++) {
            $pageObjNum = $nextObj++;
            $contentObjNum = $nextObj++;
            $kids[] = "$pageObjNum 0 R";

            $content = $pagesToRender[$i];
            $resources = "<< /Font << /F1 3 0 R /F2 4 0 R >>";
            if ($imageResources !== '') { $resources .= " /XObject << $imageResources >>"; }
            $resources .= " >>";

            $mediaW = $this->mm($this->pageWidthMM);
            $mediaH = $this->mm($this->pageHeightMM);
            $objects[$pageObjNum] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 " . round($mediaW, 2) . " " . round($mediaH, 2) . "] "
                . "/Resources $resources /Contents $contentObjNum 0 R >>";
            $objects[$contentObjNum] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
        }

        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $kids) . "] /Count $numPages >>";

        ksort($objects);
        $maxObj = max(array_keys($objects));

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        for ($n = 1; $n <= $maxObj; $n++) {
            $offsets[$n] = strlen($pdf);
            if (!isset($objects[$n])) {
                $pdf .= "$n 0 obj\n<< >>\nendobj\n";
                continue;
            }
            $pdf .= "$n 0 obj\n" . $objects[$n] . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . ($maxObj + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($n = 1; $n <= $maxObj; $n++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$n]);
        }
        $pdf .= "trailer\n<< /Size " . ($maxObj + 1) . " /Root 1 0 R >>\nstartxref\n$xrefOffset\n%%EOF";

        return $pdf;
    }
}
