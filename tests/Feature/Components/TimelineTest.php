<?php

namespace Ryr\Ui\Tests\Feature\Components;

use Carbon\CarbonImmutable;
use Illuminate\View\ViewException;
use InvalidArgumentException;
use Ryr\Ui\Support\Timeline;
use Ryr\Ui\Tests\TestCase;

class TimelineTest extends TestCase
{
    private function rounds(): array
    {
        return [
            [
                ['at' => '2026-12-02T09:15:00-05:00', 'person' => 'Carlos Méndez', 'action' => 'Recibido de Tesorería, versión 1', 'status' => 'received'],
                ['at' => '2026-12-03T11:02:00-05:00', 'person' => 'Andrea Ríos', 'action' => 'Devolvió en la revisión contable', 'status' => 'returned', 'reason' => "El valor no coincide.\nAdjunta la orden ajustada."],
            ],
            [
                ['at' => '2026-12-05T16:20:00-05:00', 'person' => 'Carlos Méndez', 'action' => 'Reenviado desde Tesorería, versión 2', 'status' => 'resubmitted'],
                (object) ['at' => '2026-12-09T13:47:00Z', 'person' => 'Laura Gómez', 'on_behalf_of' => 'Andrea Ríos', 'action' => 'Aprobó la revisión contable', 'status' => 'approved', 'rule' => 'Monto mayor a $ 20.000.000', 'rule_version' => 3],
                ['at' => '2026-12-09T13:48:00Z', 'action' => 'Empezó la aprobación de monto', 'status' => 'step', 'note' => 'Lo decide la gerente.'],
            ],
        ];
    }

    public function test_shortcut_renders_an_ordered_list_of_rounds_with_the_newest_open(): void
    {
        $x = $this->dom($this->render('<x-ryr::timeline label="Historial de AP-1042" :rounds="$r" />', ['r' => $this->rounds()]));

        $this->assertSame('Historial de AP-1042', $x->query('//ol[@class="ryr-timeline"]')->item(0)->getAttribute('aria-label'));
        $details = $x->query('//ol[@class="ryr-timeline"]/li/details');
        $this->assertSame(2, $details->length);
        $this->assertFalse($details->item(0)->hasAttribute('open'));
        $this->assertTrue($details->item(1)->hasAttribute('open'));
        $this->assertTrue($details->item(0)->hasAttribute('wire:ignore.self'));
        $this->assertSame([2, 3], [$x->query('(//ol[@class="ryr-timeline__events"])[1]/li')->length, $x->query('(//ol[@class="ryr-timeline__events"])[2]/li')->length]);
    }

    public function test_round_summary_counts_events_dates_and_result(): void
    {
        $x = $this->dom($this->render('<x-ryr::timeline label="H" :rounds="$r" />', ['r' => $this->rounds()]));
        $summaries = $x->query('//summary');

        $this->assertStringContainsString('Ronda 1', $summaries->item(0)->textContent);
        $this->assertStringContainsString('2 eventos · 2–3 dic', $summaries->item(0)->textContent);
        $this->assertStringContainsString('Devuelto', $summaries->item(0)->textContent);
        // Without an explicit result a round takes its last decisive event (here the approval before the next step).
        $this->assertStringContainsString('3 eventos · 5–9 dic', $summaries->item(1)->textContent);
        $this->assertStringContainsString('Aprobado', $summaries->item(1)->textContent);
    }

    public function test_round_without_a_decisive_event_is_in_progress(): void
    {
        $html = $this->render('<x-ryr::timeline label="H" :rounds="$r" />', ['r' => [[['at' => '2026-12-11T15:42:00-05:00', 'action' => 'Recibido de Compras', 'status' => 'received']]]]);

        $this->assertStringContainsString('En curso', $this->first($html, '//summary')->textContent);
        $this->assertStringContainsString('1 evento · 11 dic', $this->first($html, '//summary')->textContent);
    }

    public function test_event_shows_action_status_person_substitute_bogota_time_reason_note_and_rule(): void
    {
        $x = $this->dom($this->render('<x-ryr::timeline label="H" :rounds="$r" />', ['r' => $this->rounds()]));
        $approved = $x->query('//li[@data-status="approved"]')->item(0);

        $this->assertSame('ok', $approved->getAttribute('data-tone'));
        $this->assertStringContainsString('Aprobó la revisión contable', $approved->textContent);
        $this->assertStringContainsString('Laura Gómez, en reemplazo de Andrea Ríos', $approved->textContent);
        $time = $x->query('.//time', $approved)->item(0);
        $this->assertSame('2026-12-09T08:47:00-05:00', $time->getAttribute('datetime'));
        $this->assertSame('9 dic 2026, 8:47 a. m.', $time->textContent);
        $this->assertStringContainsString('Regla: Monto mayor a $ 20.000.000 · versión 3', $approved->textContent);
        $this->assertSame('true', $x->query('.//span[@class="ryr-timeline__dot"]', $approved)->item(0)->getAttribute('aria-hidden'));

        $returned = $x->query('//li[@data-status="returned"]')->item(0);
        $this->assertSame('warn', $returned->getAttribute('data-tone'));
        $this->assertStringContainsString("El valor no coincide.\nAdjunta la orden ajustada.", $x->query('.//div[@class="ryr-timeline__reason"]', $returned)->item(0)->textContent);

        $step = $x->query('//li[@data-status="step"]')->item(0);
        $this->assertStringContainsString('Lo decide la gerente.', $step->textContent);
        $this->assertStringContainsString('8:48 a. m.', $step->textContent);
    }

    public function test_composed_rounds_and_events_with_a_status_label(): void
    {
        $html = $this->render('<x-ryr::timeline label="H"><x-ryr::timeline.round :number="1" result="approved" meta="1 evento · 4 dic" :open="true"><x-ryr::timeline.event at="2026-12-04T22:30:00Z" person="Sistema" action="Resultado enviado a Tesorería" status="retrying" status-label="Reintentando (2 de 5)" /></x-ryr::timeline.round></x-ryr::timeline>');

        $this->assertStringContainsString('Reintentando (2 de 5)', $html);
        $this->assertStringContainsString('4 dic 2026, 5:30 p. m.', $html);
        $this->assertStringContainsString('Aprobado', $this->first($html, '//summary')->textContent);
    }

    public function test_times_follow_the_timezone_prop(): void
    {
        $html = $this->render('<x-ryr::timeline label="H" timezone="UTC" :rounds="$r" />', ['r' => [[['at' => CarbonImmutable::parse('2026-12-04T22:30:00Z'), 'action' => 'A', 'status' => 'received']]]]);

        $this->assertStringContainsString('4 dic 2026, 10:30 p. m.', $html);
    }

    public function test_unknown_status_and_result_throw(): void
    {
        $this->expectException(ViewException::class);
        $this->render('<x-ryr::timeline label="H" :rounds="$r" />', ['r' => [[['at' => '2026-12-04', 'action' => 'A', 'status' => 'paid']]]]);
    }

    public function test_unknown_round_result_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Timeline::result('paid');
    }

    public function test_event_without_action_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Timeline::rounds([[['at' => '2026-12-04', 'status' => 'received']]]);
    }

    public function test_noon_and_midnight_use_twelve(): void
    {
        $this->assertSame('1 ene 2027, 12:05 a. m.', Timeline::dateTime('2027-01-01T00:05:00-05:00'));
        $this->assertSame('1 ene 2027, 12:00 p. m.', Timeline::dateTime('2027-01-01T12:00:00-05:00'));
        $this->assertSame('2 eventos · 30 dic – 2 ene', Timeline::meta([['at' => '2026-12-30T10:00:00-05:00'], ['at' => '2027-01-02T10:00:00-05:00']]));
    }
}
