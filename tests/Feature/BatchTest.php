<?php

namespace Tests\Feature;

use App\Models\Batch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_batch_one_is_registered_out_of_the_box(): void
    {
        $batch = Batch::query()->where('number', 1)->first();

        $this->assertNotNull($batch);
        $this->assertSame('Batch 1', $batch->name);
    }

    public function test_next_batches_are_numbered_sequentially(): void
    {
        $second = Batch::createNext();
        $third = Batch::createNext();

        $this->assertSame(2, $second->number);
        $this->assertSame('Batch 2', $second->name);
        $this->assertSame(3, $third->number);
        $this->assertSame('Batch 3', $third->name);
    }
}
