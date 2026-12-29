<?php

namespace Tests\Feature;

use App\Models\DocumentCounter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentCounterTest extends TestCase
{
    use RefreshDatabase;

    public function test_generates_sequential_numbers_by_type_and_resets_per_year(): void
    {
        $firstInternal = DocumentCounter::nextNumber('internal', 2569);
        $secondInternal = DocumentCounter::nextNumber('internal', 2569);
        $firstIncoming = DocumentCounter::nextNumber('incoming', 2569);
        $nextYearInternal = DocumentCounter::nextNumber('internal', 2570);

        $this->assertSame('001', $firstInternal['formatted']);
        $this->assertSame('002', $secondInternal['formatted']);
        $this->assertSame('รับ 001', $firstIncoming['formatted']);
        $this->assertSame('001', $nextYearInternal['formatted']);
        $this->assertSame(2570, $nextYearInternal['year']);
    }
}
