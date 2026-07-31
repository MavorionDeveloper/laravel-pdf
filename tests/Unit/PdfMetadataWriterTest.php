<?php

namespace Mavorion\LaravelPdf\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Mavorion\LaravelPdf\PdfBuilder;
use Mavorion\LaravelPdf\PdfMetadata;
use Mavorion\LaravelPdf\PdfMetadataWriter;

class PdfMetadataWriterTest extends TestCase
{
    protected function buildMinimalPdf()
    {
        $header = "%PDF-1.4\n";
        $pos = strlen($header);

        $offsets = [];

        $offsets[1] = $pos;
        $obj1 = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $pos += strlen($obj1);

        $offsets[2] = $pos;
        $obj2 = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $pos += strlen($obj2);

        $offsets[3] = $pos;
        $obj3 = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>\nendobj\n";
        $pos += strlen($obj3);

        $xrefOffset = $pos;
        $xref = "xref\n0 4\n";
        $xref .= "0000000000 65535 f \n";
        $xref .= sprintf("%010d 00000 n \n", $offsets[1]);
        $xref .= sprintf("%010d 00000 n \n", $offsets[2]);
        $xref .= sprintf("%010d 00000 n \n", $offsets[3]);

        $trailer = "trailer\n<< /Size 4 /Root 1 0 R >>\n";
        $startxref = "startxref\n{$xrefOffset}\n%%EOF\n";

        return $header.$obj1.$obj2.$obj3.$xref.$trailer.$startxref;
    }

    public function test_returns_unchanged_content_when_metadata_is_empty()
    {
        $pdf = $this->buildMinimalPdf();

        $result = PdfMetadataWriter::write($pdf, new PdfMetadata);

        $this->assertSame($pdf, $result);
    }

    public function test_writes_title_metadata_to_pdf()
    {
        $pdf = $this->buildMinimalPdf();

        $metadata = new PdfMetadata('Invoice #123');

        $result = PdfMetadataWriter::write($pdf, $metadata);

        $this->assertContains('/Title (Invoice #123)', $result);
        $this->assertContains('4 0 obj', $result);
        $this->assertContains('/Info 4 0 R', $result);
        $this->assertContains('/Root 1 0 R', $result);
        $this->assertContains('%%EOF', $result);
    }

    public function test_writes_all_metadata_fields()
    {
        $pdf = $this->buildMinimalPdf();

        $metadata = new PdfMetadata(
            'My Document',
            'John Doe',
            'Testing',
            'pdf, test, metadata',
            'Laravel PDF',
            "D:20260207120000+00'00'"
        );

        $result = PdfMetadataWriter::write($pdf, $metadata);

        $this->assertContains('/Title (My Document)', $result);
        $this->assertContains('/Author (John Doe)', $result);
        $this->assertContains('/Subject (Testing)', $result);
        $this->assertContains('/Keywords (pdf, test, metadata)', $result);
        $this->assertContains('/Creator (Laravel PDF)', $result);
        $this->assertContains("/CreationDate (D:20260207120000+00'00')", $result);
    }

    public function test_escapes_parentheses_and_backslashes_in_strings()
    {
        $pdf = $this->buildMinimalPdf();

        $metadata = new PdfMetadata('Title (with) parens\\slash');

        $result = PdfMetadataWriter::write($pdf, $metadata);

        $this->assertContains('/Title (Title \\(with\\) parens\\\\slash)', $result);
    }

    public function test_encodes_non_ascii_characters_as_utf16be_hex_strings()
    {
        $pdf = $this->buildMinimalPdf();

        $metadata = new PdfMetadata("Facture n\u{00B0}42");

        $result = PdfMetadataWriter::write($pdf, $metadata);

        $this->assertContains('<FEFF', $result);
        $this->assertNotContains('/Title (', $result);
    }

    public function test_preserves_the_prev_xref_offset_for_incremental_updates()
    {
        $pdf = $this->buildMinimalPdf();

        preg_match('/startxref\s+(\d+)\s+%%EOF/', $pdf, $matches);
        $originalXrefOffset = $matches[1];

        $metadata = new PdfMetadata('Test');

        $result = PdfMetadataWriter::write($pdf, $metadata);

        $this->assertContains('/Prev '.$originalXrefOffset, $result);
    }

    public function test_increments_the_size_in_the_new_trailer()
    {
        $pdf = $this->buildMinimalPdf();

        $metadata = new PdfMetadata('Test');

        $result = PdfMetadataWriter::write($pdf, $metadata);

        $this->assertContains('/Size 5', $result);
    }

    public function test_writes_a_valid_xref_entry_for_the_new_object()
    {
        $pdf = $this->buildMinimalPdf();

        $metadata = new PdfMetadata('Test');

        $result = PdfMetadataWriter::write($pdf, $metadata);

        $this->assertContains("xref\n4 1\n", $result);

        $expectedOffset = strlen($pdf);
        $formattedOffset = sprintf('%010d', $expectedOffset);
        $this->assertContains($formattedOffset.' 00000 n ', $result);
    }

    public function test_only_includes_non_null_metadata_fields()
    {
        $pdf = $this->buildMinimalPdf();

        $metadata = new PdfMetadata('Only Title');

        $result = PdfMetadataWriter::write($pdf, $metadata);

        $this->assertContains('/Title (Only Title)', $result);
        $this->assertNotContains('/Author', $result);
        $this->assertNotContains('/Subject', $result);
        $this->assertNotContains('/Keywords', $result);
        $this->assertNotContains('/Creator', $result);
        $this->assertNotContains('/CreationDate', $result);
    }

    public function test_stores_metadata_via_the_meta_method()
    {
        $builder = new PdfBuilder;

        $builder->meta('My Title', 'Jane Doe', null, 'invoice, billing');

        $this->assertSame('My Title', $builder->metadata->title);
        $this->assertSame('Jane Doe', $builder->metadata->author);
        $this->assertSame('invoice, billing', $builder->metadata->keywords);
        $this->assertNull($builder->metadata->subject);
        $this->assertNull($builder->metadata->creator);
        $this->assertNull($builder->metadata->creationDate);
    }

    public function test_formats_datetimeinterface_as_a_pdf_date_string()
    {
        $builder = new PdfBuilder;

        $date = new DateTimeImmutable('2026-03-15 14:30:00', new DateTimeZone('UTC'));

        $builder->meta('Test', null, null, null, null, $date);

        $this->assertSame("D:20260315143000+00'00'", $builder->metadata->creationDate);
    }

    public function test_formats_datetimeinterface_with_non_utc_timezone()
    {
        $builder = new PdfBuilder;

        $date = new DateTimeImmutable('2026-06-01 09:00:00', new DateTimeZone('Europe/Brussels'));

        $builder->meta(null, null, null, null, null, $date);

        $this->assertSame("D:20260601090000+02'00'", $builder->metadata->creationDate);
    }

    public function test_passes_string_creationdate_through_unchanged()
    {
        $builder = new PdfBuilder;

        $builder->meta(null, null, null, null, null, "D:20260101120000Z00'00'");

        $this->assertSame("D:20260101120000Z00'00'", $builder->metadata->creationDate);
    }

    public function test_reports_isempty_correctly()
    {
        $this->assertTrue((new PdfMetadata)->isEmpty());
        $this->assertFalse((new PdfMetadata('Hi'))->isEmpty());
    }
}
