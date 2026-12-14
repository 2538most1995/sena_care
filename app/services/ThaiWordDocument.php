<?php
if (!defined('APP_ROOT')) die('Direct access not permitted');

/** Minimal WordprocessingML for editable A4 reports. Sizes are in points, layout in twips. */
final class ThaiWordDocument
{
    public const MIME = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const REL = 'http://schemas.openxmlformats.org/package/2006/relationships';
    private const FONT = '<w:rFonts w:ascii="TH Sarabun New" w:hAnsi="TH Sarabun New" w:eastAsia="TH Sarabun New" w:cs="TH Sarabun New"/>';
    private string $body = '';
    private array $media = [];
    private array $links = [];
    private bool $afterMemo = false;

    private static function escape(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8');
    }

    /** ICU word boundaries are byte offsets. Only add optional breaks between Thai words. */
    public static function thaiBreaks(string $line): string
    {
        if (mb_strlen($line) < 56 || !preg_match('/[ก-ฮ]/u', $line) || !class_exists(IntlBreakIterator::class)) return $line;
        $words = IntlBreakIterator::createWordInstance('th_TH');
        if (!$words || !$words->setText($line)) return $line;
        $result = $previous = '';
        foreach ($words->getPartsIterator() as $word) {
            if (preg_match('/[ก-ฮะ-ฺเ-ๅ็-๎]$/u', $previous) && preg_match('/^[ก-ฮเ-ไ]/u', $word)) {
                $result .= "\u{200B}";
            }
            $result .= $word;
            $previous = $word;
        }
        return $result;
    }

    public static function run(string $text, int $pt = 16, bool $bold = false, string $color = '000000',
                               string $underline = '', bool $hints = false): string
    {
        $size = $pt * 2;
        $props = self::FONT.($bold ? '<w:b/><w:bCs/>' : '')
            .'<w:color w:val="'.$color.'"/><w:sz w:val="'.$size.'"/><w:szCs w:val="'.$size.'"/>'
            .($underline ? '<w:u w:val="'.$underline.'"/>' : '').'<w:lang w:val="th-TH" w:bidi="th-TH"/>';
        $parts = [];
        foreach (preg_split('/\r\n|[\r\n\x{2028}\x{2029}]/u', $text) as $line) {
            $parts[] = '<w:t xml:space="preserve">'.self::escape($hints ? self::thaiBreaks($line) : $line).'</w:t>';
        }
        return '<w:r><w:rPr>'.$props.'</w:rPr>'.implode('<w:br/>', $parts).'</w:r>';
    }

    /** $runs contains only generated XML. User input always goes through run(). */
    public static function paragraph(string $runs, string $align = 'left', int $before = 0, int $after = 0,
                                     int $line = 240, int $first = 0, int $left = 0, bool $keep = false,
                                     bool $page = false, string $tabs = '', bool $dotted = false, string $style = ''): string
    {
        return '<w:p><w:pPr>'.($style ? '<w:pStyle w:val="'.$style.'"/>' : '')
            .($keep ? '<w:keepNext/>' : '').($page ? '<w:pageBreakBefore/>' : '')
            .($dotted ? '<w:pBdr><w:bottom w:val="dotted" w:sz="4" w:color="555555"/><w:between w:val="dotted" w:sz="4" w:color="555555"/></w:pBdr>' : '')
            .$tabs.'<w:spacing w:before="'.$before.'" w:after="'.$after.'" w:line="'.$line.'" w:lineRule="auto"/>'
            .'<w:ind w:left="'.$left.'" w:firstLine="'.$first.'"/><w:jc w:val="'.$align.'"/></w:pPr>'.$runs.'</w:p>';
    }

    /** Column widths are percentages. Each cell contains one or more editable paragraphs. */
    public static function table(array $widths, array $rows, array $shaded = [], bool $header = false,
                                 bool $plain = false, bool $together = false, int $width = 9864, bool $top = false): string
    {
        $cols = array_map(fn($percent) => (int)round($width*$percent/100), $widths);
        $xml = '<w:tbl><w:tblPr><w:tblW w:w="'.$width.'" w:type="dxa"/>';
        if (!$plain) {
            $xml .= '<w:tblBorders><w:bottom w:val="single" w:sz="4" w:color="D3DFEA"/>'
                .'<w:insideH w:val="single" w:sz="4" w:color="D3DFEA"/></w:tblBorders>';
        }
        $xml .= '<w:tblLayout w:type="fixed"/><w:tblCellMar>';
        foreach (['top'=>24,'left'=>68,'bottom'=>24,'right'=>68] as $side=>$pad) {
            $xml .= '<w:'.$side.' w:w="'.$pad.'" w:type="dxa"/>';
        }
        $xml .= '</w:tblCellMar></w:tblPr><w:tblGrid>';
        foreach ($cols as $col) $xml .= '<w:gridCol w:w="'.$col.'"/>';
        $xml .= '</w:tblGrid>';
        foreach ($rows as $i=>$row) {
            $heading = $header && $i === 0;
            $xml .= '<w:tr><w:trPr>'.($together || $heading ? '<w:cantSplit/>' : '').($heading ? '<w:tblHeader/>' : '').'</w:trPr>';
            foreach ($row as $j=>$cell) {
                $xml .= '<w:tc><w:tcPr><w:tcW w:w="'.$cols[$j].'" w:type="dxa"/>'
                    .($heading || in_array($j,$shaded,true) ? '<w:shd w:val="clear" w:fill="F0F4F8"/>' : '')
                    .'<w:vAlign w:val="'.($top ? 'top' : 'center').'"/></w:tcPr>'.$cell.'</w:tc>';
            }
            $xml .= '</w:tr>';
        }
        return $xml.'</w:tbl>';
    }

    public function add(string $blocks): void
    {
        $this->body .= $blocks;
    }

    public function endSection(bool $memo = false): void
    {
        $this->add('<w:p><w:pPr><w:spacing w:line="20" w:lineRule="exact"/>'.$this->section($memo).'</w:pPr></w:p>');
        $this->afterMemo = $memo;
    }

    private function section(bool $memo): string
    {
        $refs = $memo ? '' : '<w:headerReference w:type="default" r:id="header"/><w:footerReference w:type="default" r:id="footer"/>';
        $margins = $memo ? 'w:top="850" w:right="1134" w:bottom="1134" w:left="1701"' :
            'w:top="1134" w:right="1021" w:bottom="1021" w:left="1021"';
        return '<w:sectPr>'.$refs.'<w:type w:val="nextPage"/><w:pgSz w:w="11906" w:h="16838"/>'
            .'<w:pgMar '.$margins.' w:header="454" w:footer="454" w:gutter="0"/>'
            .($this->afterMemo ? '<w:pgNumType w:start="1"/>' : '').'</w:sectPr>';
    }

    public function link(string $url, string $title): string
    {
        $id = 'link'.count($this->links);
        $this->links[$id] = $url;
        return '<w:hyperlink r:id="'.$id.'">'.self::run($title,14,false,'04395E','single').'</w:hyperlink>';
    }

    /** Keep JPEG/PNG files on disk until ZIP finalization, even for a whole term. */
    public function image(string $file, float $maxWidth, float $maxHeight, string $alt): string
    {
        $size = is_file($file) ? @getimagesize($file) : false;
        if (!$size || !in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return self::run('ไม่พบไฟล์รูปภาพแนบ',14);
        }
        [$w,$h,$type] = $size;
        if ($type === IMAGETYPE_WEBP) {
            if (!function_exists('imagecreatefromwebp') || !($img = @imagecreatefromwebp($file))) {
                return self::run('ไม่สามารถแสดงภาพ WebP ได้',14);
            }
            ob_start();
            imagepng($img);
            return $this->drawing(ob_get_clean(), 'png', $w, $h, $maxWidth, $maxHeight, $alt, false);
        }
        return $this->drawing($file, $type === IMAGETYPE_JPEG ? 'jpg' : 'png', $w, $h, $maxWidth, $maxHeight, $alt, true);
    }

    public function qr(string $url): string
    {
        $png = (new \Mpdf\QrCode\Output\Png())->output(new \Mpdf\QrCode\QrCode($url,'M'), 240, compression: 6);
        return $this->drawing($png,'png',240,240,22,22,'สแกนเปิดแผนที่',false);
    }

    private function drawing(string $source, string $ext, int $w, int $h, float $maxWidth, float $maxHeight,
                             string $alt, bool $file): string
    {
        $id = count($this->media) + 1;
        $name = "media/image$id.$ext";
        $this->media["img$id"] = [$name, $source, $file];
        $scale = min($maxWidth/$w, $maxHeight/$h) * 36000; // EMU per mm
        $cx = (int)round($scale*$w);
        $cy = (int)round($scale*$h);
        $label = self::escape($alt);
        return <<<XML
<w:r><w:drawing><wp:inline><wp:extent cx="$cx" cy="$cy"/><wp:docPr id="$id" name="Image$id" descr="$label"/>
<wp:cNvGraphicFramePr><a:graphicFrameLocks noChangeAspect="1"/></wp:cNvGraphicFramePr>
<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">
<pic:pic><pic:nvPicPr><pic:cNvPr id="$id" name="Image$id"/><pic:cNvPicPr/></pic:nvPicPr>
<pic:blipFill><a:blip r:embed="img$id"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>
<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="$cx" cy="$cy"/></a:xfrm>
<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic>
</a:graphicData></a:graphic></wp:inline></w:drawing></w:r>
XML;
    }

    private static function styles(): string
    {
        $normal = self::FONT.'<w:sz w:val="32"/><w:szCs w:val="32"/><w:lang w:val="th-TH" w:bidi="th-TH"/>';
        $styles = '<w:styles xmlns:w="'.self::W.'"><w:docDefaults><w:rPrDefault><w:rPr>'.$normal.'</w:rPr></w:rPrDefault>'
            .'<w:pPrDefault><w:pPr><w:widowControl/><w:spacing w:before="0" w:after="0" w:line="240" w:lineRule="auto"/>'
            .'</w:pPr></w:pPrDefault></w:docDefaults>'
            .'<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>';
        foreach (['Title'=>'Title','Heading1'=>'heading 1','Header'=>'header','Footer'=>'footer'] as $id=>$name) {
            $styles .= '<w:style w:type="paragraph" w:styleId="'.$id.'"><w:name w:val="'.$name.'"/>'
                .'<w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/>'
                .($id === 'Heading1' ? '<w:pPr><w:keepNext/><w:outlineLvl w:val="0"/></w:pPr>' : '').'</w:style>';
        }
        return $styles.'</w:styles>';
    }

    public function save(string $path): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('ไม่สามารถสร้างเอกสาร Word ได้');
        }
        $xmlns = 'xmlns:w="'.self::W.'" xmlns:r="'.self::R.'"';
        $parts = [
            'document' => '<w:document '.$xmlns.' xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"'
                .' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
                .'<w:body>'.$this->body.$this->section(false).'</w:body></w:document>',
            'styles' => self::styles(),
            'settings' => '<w:settings '.$xmlns.'><w:compat><w:doNotExpandShiftReturn/>'
                .'<w:compatSetting w:name="compatibilityMode" w:uri="http://schemas.microsoft.com/office/word" w:val="15"/>'
                .'</w:compat></w:settings>',
            'header1' => '<w:hdr '.$xmlns.'>'.self::paragraph(self::run('SENA CARE     รายงานการติดตามเยี่ยมบ้านผู้เรียน',12,false,'526C81'),'right',style:'Header').'</w:hdr>',
            'footer1' => '<w:ftr '.$xmlns.'>'.self::paragraph(self::run('หน้า ',12,false,'526C81').'<w:fldSimple w:instr="PAGE"/>','right',style:'Footer').'</w:ftr>',
        ];
        $types = '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/><Default Extension="jpg" ContentType="image/jpeg"/>'
            .'<Default Extension="png" ContentType="image/png"/>';
        $rels = '<Relationships xmlns="'.self::REL.'">';
        $zip->addFromString('_rels/.rels', $rels.'<Relationship Id="root" Type="'.self::R.'/officeDocument" Target="word/document.xml"/></Relationships>');
        foreach ($parts as $name=>$xml) {
            $kind = rtrim($name,'1');
            $content = $kind === 'document' ? 'document.main' : $kind;
            $types .= '<Override PartName="/word/'.$name.'.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.'.$content.'+xml"/>';
            if ($kind !== 'document') $rels .= '<Relationship Id="'.$kind.'" Type="'.self::R.'/'.$kind.'" Target="'.$name.'.xml"/>';
            $zip->addFromString('word/'.$name.'.xml', $xml);
        }
        foreach ($this->media as $id=>[$name,$source,$file]) {
            $rels .= '<Relationship Id="'.$id.'" Type="'.self::R.'/image" Target="'.$name.'"/>';
            if ($file) $zip->addFile($source, 'word/'.$name);
            else $zip->addFromString('word/'.$name, $source);
        }
        foreach ($this->links as $id=>$url) {
            $rels .= '<Relationship Id="'.$id.'" Type="'.self::R.'/hyperlink" Target="'.self::escape($url).'" TargetMode="External"/>';
        }
        $zip->addFromString('word/_rels/document.xml.rels', $rels.'</Relationships>');
        $zip->addFromString('[Content_Types].xml', $types.'</Types>');
        if (!$zip->close()) throw new RuntimeException('ไม่สามารถบันทึกเอกสาร Word ได้');
    }

    public function download(string $filename): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sena-docx-');
        if ($path === false) throw new RuntimeException('สร้างไฟล์ชั่วคราวไม่สำเร็จ');
        try {
            $this->save($path);
            header('Content-Type: '.self::MIME);
            header('Content-Disposition: attachment; filename="'.$filename.'"');
            header('Cache-Control: private, no-store');
            header('X-Content-Type-Options: nosniff');
            readfile($path);
        } finally {
            if (is_file($path)) unlink($path);
        }
    }
}
