<?php

namespace Ryr\Ui\Tests\Unit;

use Illuminate\Support\Carbon;
use Ryr\Ui\Support\BulkRun;
use Ryr\Ui\Tests\TestCase;

class BulkRunTest extends TestCase
{
    public function test_from_fills_every_key_with_safe_defaults(): void
    {
        $this->assertSame([
            'title' => '', 'status' => 'scheduled', 'started_at' => null, 'finished_at' => null, 'started_by' => null, 'retries' => 0,
            'counts' => ['pending' => 0, 'sending' => 0, 'sent' => 0, 'bounced' => 0, 'failed' => 0, 'no_email' => 0, 'excluded' => 0],
            'failures' => [],
        ], BulkRun::from([]));
    }

    public function test_from_writes_times_as_iso_8601_and_sorts_failed_before_bounced(): void
    {
        config(['app.timezone' => 'America/Bogota']);
        $run = BulkRun::from([
            'status' => 'sending',
            'started_at' => Carbon::parse('2026-12-08 22:00:00', 'UTC'),
            'counts' => ['sent' => '7', 'failed' => -2],
            'failures' => [
                ['client' => 'B', 'kind' => 'bounced'],
                ['client' => 'F1', 'kind' => 'failed'],
                ['client' => 'X', 'kind' => 'anything'],
            ],
        ]);

        $this->assertSame('2026-12-08T22:00:00+00:00', $run['started_at']);
        $this->assertSame(7, $run['counts']['sent']);
        $this->assertSame(0, $run['counts']['failed']);
        $this->assertSame(['F1', 'X', 'B'], array_column($run['failures'], 'client'));
        $this->assertSame(['failed', 'failed', 'bounced'], array_column($run['failures'], 'kind'));
        $this->assertSame('5:00 p. m.', BulkRun::time($run['started_at']), 'printed in the app timezone');
    }

    public function test_totals_leave_excluded_and_no_email_out_of_the_bar(): void
    {
        $run = BulkRun::from(['counts' => ['pending' => 19, 'sending' => 1, 'sent' => 78, 'bounced' => 3, 'failed' => 3, 'no_email' => 14, 'excluded' => 18]]);

        $this->assertSame(['to_send' => 104, 'done' => 84, 'left' => 20, 'clients' => 136], array_slice(BulkRun::totals($run), 0, 4));
        $this->assertEqualsWithDelta(84 / 104, BulkRun::totals($run)['ratio'], 1e-9);
        $this->assertSame(0.0, BulkRun::totals(BulkRun::from([]))['ratio']);
    }

    public function test_times_and_numbers_print_like_the_script(): void
    {
        $this->assertSame('5:00 p. m.', BulkRun::time('2026-12-08T17:00:00-05:00', 'America/Bogota'));
        $this->assertSame('12:05 a. m.', BulkRun::time('2026-12-08T00:05:00-05:00', 'America/Bogota'));
        $this->assertSame('9:30 a. m.', BulkRun::time('2026-12-08T14:30:00Z', 'America/Bogota'));
        $this->assertNull(BulkRun::time(null));
        $this->assertSame('1.234', BulkRun::number(1234));
        $this->assertSame('136', BulkRun::number(136));
    }

    public function test_texts_cover_singulars_and_a_run_without_times(): void
    {
        $text = BulkRun::texts(BulkRun::from(['status' => 'finished', 'counts' => ['sent' => 1]]), 25);

        $this->assertSame('1 cliente', $text['meta'], 'no rate once finished, no time when the app has none');
        $this->assertNull($text['notice']);
        $this->assertSame('finished', $text['state']);
        $this->assertSame('Ningún correo falló ni rebotó.', $text['empty']);
    }
}
