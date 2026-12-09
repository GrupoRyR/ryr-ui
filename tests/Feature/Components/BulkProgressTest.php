<?php

namespace Ryr\Ui\Tests\Feature\Components;

use Illuminate\Support\Fluent;
use Ryr\Ui\Support\BulkRun;
use Ryr\Ui\Tests\TestCase;

class BulkProgressTest extends TestCase
{
    private const TAG = '<x-ryr::bulk-progress :run="$run" :per-minute="25" poll="/cobro/envios/7/estado" retry="/cobro/envios/7/reintentar" id="envio" />';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.timezone' => 'America/Bogota']);
    }

    /** The gallery sample: 136 clients, 18 excluded, 14 without e-mail, 84 of 104 processed, 3 bounced, 3 failed. */
    private function fixture(string $name): array
    {
        return json_decode((string) file_get_contents(__DIR__."/../../browser/fixtures/bulk-run-{$name}.json"), true);
    }

    private function text(\DOMXPath $x, string $class): string
    {
        return trim($x->query("//*[contains(concat(' ', @class, ' '), ' {$class} ')]")->item(0)?->textContent ?? '');
    }

    public function test_the_server_render_is_complete_from_the_run_state(): void
    {
        $x = $this->dom($this->render(self::TAG, ['run' => $this->fixture('sending')]));
        $root = $x->query('//div[@id="envio"]')->item(0);

        $this->assertSame('ryr-bulk-progress', $root->getAttribute('data-module'));
        $this->assertSame('/cobro/envios/7/estado', $root->getAttribute('data-poll'));
        $this->assertSame('5', $root->getAttribute('data-interval'));
        $this->assertSame('25', $root->getAttribute('data-per-minute'));
        $this->assertSame('America/Bogota', $root->getAttribute('data-timezone'));
        $this->assertSame(BulkRun::from($this->fixture('sending')), json_decode($root->getAttribute('data-run'), true));

        $this->assertSame('Cobro semanal · martes 8 de diciembre', $this->text($x, 'ryr-bulk__title'));
        $this->assertSame('envio-title', $x->query('//h3')->item(0)->getAttribute('id'));
        $this->assertSame('Empezó a las 5:00 p. m. · 136 clientes · a 25 por minuto', $this->text($x, 'ryr-bulk__meta'));
        $this->assertSame('Laura Gómez empezó este envío a las 5:00 p. m. Lo ves en vivo: se actualiza sin recargar.', $this->text($x, 'ryr-bulk__notice-text'));
        $this->assertSame('84 de 104 correos procesados', preg_replace('/\s+/', ' ', $x->query('//p[@class="ryr-bulk__line"]/span')->item(0)->textContent));
        $this->assertSame('Faltan 20', $this->text($x, 'ryr-bulk__left'));
        $this->assertSame('No se envían 18 excluidos ni 14 sin correo.', $this->text($x, 'ryr-bulk__out'));

        $bar = $x->query('//div[@role="progressbar"]')->item(0);
        $this->assertSame('envio-title', $bar->getAttribute('aria-labelledby'));
        $this->assertSame(['0', '104', '84', '84 de 104 correos procesados'], [$bar->getAttribute('aria-valuemin'), $bar->getAttribute('aria-valuemax'), $bar->getAttribute('aria-valuenow'), $bar->getAttribute('aria-valuetext')]);
        $this->assertSame('transform: scaleX(0.8077)', $x->query('span', $bar)->item(0)->getAttribute('style'));

        $counts = [];
        foreach ($x->query('//li[@data-count]') as $li) {
            $this->assertSame(1, $x->query('.//svg[@aria-hidden="true"]', $li)->length, 'every counter has an icon next to its word');
            $counts[$li->getAttribute('data-count')] = [trim($x->query('.//span[@class="ryr-bulk__label"]', $li)->item(0)->textContent), $x->query('.//span[@class="ryr-bulk__n"]', $li)->item(0)->textContent];
        }
        $this->assertSame([
            'pending' => ['Pendientes', '19'], 'sending' => ['Enviando', '1'], 'sent' => ['Enviados', '78'], 'bounced' => ['Rebotados', '3'],
            'failed' => ['Fallidos', '3'], 'no_email' => ['Sin correo', '14'], 'excluded' => ['Excluidos', '18'],
        ], $counts);

        $live = $x->query('//p[@role="status"]')->item(0);
        $this->assertSame('polite', $live->getAttribute('aria-live'));
        $this->assertSame('', $live->textContent, 'the server never announces');
    }

    public function test_only_the_current_state_pill_shows_and_each_has_icon_and_word(): void
    {
        $visible = fn (array $run) => array_map(
            fn ($pill) => [$pill->getAttribute('data-state'), trim($pill->textContent)],
            iterator_to_array($this->dom($this->render(self::TAG, ['run' => $run]))->query('//span[@class="ryr-bulk__state"]/span[not(@hidden)]'))
        );

        $this->assertSame([['sending', 'Enviando']], $visible($this->fixture('sending')));
        $this->assertSame([['finished-failed', 'Terminado con fallidos']], $visible($this->fixture('finished')));
        $this->assertSame([['finished', 'Terminado']], $visible(['status' => 'finished', 'counts' => ['sent' => 5]]));
        $this->assertSame([['scheduled', 'Programado']], $visible(['status' => 'scheduled']));
        $this->assertSame(4, $this->dom($this->render(self::TAG, ['run' => $this->fixture('sending')]))->query('//span[@class="ryr-bulk__state"]/span/svg')->length);
    }

    public function test_failures_list_failed_first_with_email_and_reason(): void
    {
        $x = $this->dom($this->render(self::TAG, ['run' => $this->fixture('sending')]));
        $rows = $x->query('//ul[@class="ryr-bulk__list"]/li');

        $this->assertSame('Fallidos y rebotados (6)', $this->text($x, 'ryr-bulk__failures-title'));
        $this->assertSame(6, $rows->length);
        $this->assertSame(['failed', 'failed', 'failed', 'bounced', 'bounced', 'bounced'], array_map(fn ($li) => $li->getAttribute('data-kind'), iterator_to_array($rows)));
        $this->assertSame('Comercial de Prueba Ltda.', $x->query('.//span[@class="ryr-bulk__client"]', $rows->item(0))->item(0)->textContent);
        $this->assertSame('Fallido', trim($x->query('.//span[@data-status="crit"]', $rows->item(0))->item(0)->textContent));
        $this->assertSame('Rebotado', trim($x->query('.//span[@data-status="warn"]', $rows->item(3))->item(0)->textContent));
        $this->assertSame('cartera@distribuidora-ficticia.example.com: El buzón no existe (550 5.1.1).', $x->query('.//span[@class="ryr-bulk__reason"]', $rows->item(3))->item(0)->textContent);
        $wrap = $x->query('//div[@class="ryr-bulk__list-wrap"]')->item(0);
        $this->assertSame(['0', 'region', 'envio-failures'], [$wrap->getAttribute('tabindex'), $wrap->getAttribute('role'), $wrap->getAttribute('aria-labelledby')]);
        $this->assertStringContainsString('corrige el correo en la ficha del cliente', $this->text($x, 'ryr-bulk__note'));
    }

    public function test_retry_is_a_post_form_with_csrf_shown_only_with_failed_mails(): void
    {
        $x = $this->dom($this->render(self::TAG, ['run' => $this->fixture('sending')]));
        $form = $x->query('//form')->item(0);

        $this->assertSame('POST', $form->getAttribute('method'));
        $this->assertSame('/cobro/envios/7/reintentar', $form->getAttribute('action'));
        $this->assertFalse($form->hasAttribute('hidden'));
        $this->assertSame(1, $x->query('.//input[@type="hidden"][@name="_token"]', $form)->length);
        $this->assertSame('submit', $x->query('.//button', $form)->item(0)->getAttribute('type'));
        $this->assertSame('Reintentar fallidos (3)', $this->text($x, 'ryr-bulk__retry-label'));

        $none = $this->first($this->render(self::TAG, ['run' => ['status' => 'sending', 'counts' => ['sent' => 4, 'pending' => 6]]]), '//form');
        $this->assertTrue($none->hasAttribute('hidden'), 'the form stays in the page, hidden, so the script can show it later');

        $html = $this->render('<x-ryr::bulk-progress :run="$run" />', ['run' => $this->fixture('sending')]);
        $this->assertStringNotContainsString('<form', $html);
        $this->assertStringNotContainsString('data-poll', $html, 'without poll nothing polls');
    }

    public function test_a_finished_run_says_when_it_ended_and_drops_the_rate(): void
    {
        $x = $this->dom($this->render(self::TAG, ['run' => $this->fixture('finished')]));

        $this->assertSame('Empezó a las 5:00 p. m. y terminó a las 5:04 p. m. · 136 clientes', $this->text($x, 'ryr-bulk__meta'));
        $this->assertSame('Laura Gómez empezó este envío a las 5:00 p. m. y terminó a las 5:04 p. m.', $this->text($x, 'ryr-bulk__notice-text'));
        $this->assertSame('No falta ninguno', $this->text($x, 'ryr-bulk__left'));
        $this->assertSame('transform: scaleX(1)', $x->query('//div[@role="progressbar"]/span')->item(0)->getAttribute('style'));
    }

    public function test_a_scheduled_run_without_failures_explains_the_empty_list(): void
    {
        $run = ['title' => 'Cobro semanal', 'status' => 'scheduled', 'started_at' => '2026-12-08T17:00:00-05:00', 'counts' => ['pending' => 104, 'no_email' => 14, 'excluded' => 18]];
        $x = $this->dom($this->render('<x-ryr::bulk-progress :run="$run" :level="2" />', ['run' => $run]));

        $this->assertSame('Sale a las 5:00 p. m. · 136 clientes', $this->text($x, 'ryr-bulk__meta'));
        $this->assertSame('Este envío sale solo a las 5:00 p. m.', $this->text($x, 'ryr-bulk__notice-text'));
        $this->assertSame('Todavía no sale ningún correo.', $this->text($x, 'ryr-bulk__empty'));
        $this->assertSame('Fallidos y rebotados', trim($x->query('//h3')->item(0)->textContent));
        $this->assertSame(1, $x->query('//h2[@class="ryr-bulk__title"]')->length);
        $this->assertMatchesRegularExpression('/^ryr-bulk-[a-z0-9]{8}$/', $x->query('//div[@data-module]')->item(0)->getAttribute('id'));
    }

    public function test_the_default_id_is_stable_across_renders_and_follows_the_run(): void
    {
        $id = fn (array $run) => $this->first($this->render('<x-ryr::bulk-progress :run="$run" />', ['run' => $run]), '//div[@data-module]')->getAttribute('id');
        $run = ['title' => 'Cobro semanal', 'status' => 'sending', 'started_at' => '2026-12-08T17:00:00-05:00', 'counts' => ['pending' => 2]];

        $this->assertSame($id($run), $id(['counts' => ['pending' => 1, 'sent' => 1]] + $run), 'a poll or a morph keeps the id');
        $this->assertNotSame($id($run), $id(['title' => 'Cobro mensual'] + $run));
        $this->assertNotSame($id($run), $id(['started_at' => '2026-12-09T17:00:00-05:00'] + $run));
        $this->assertSame('envio', $this->first($this->render(self::TAG, ['run' => $run]), '//div[@data-module]')->getAttribute('id'));
    }

    public function test_nothing_to_send_reads_as_0_of_1_never_a_maximum_of_0(): void
    {
        $bar = $this->first($this->render('<x-ryr::bulk-progress :run="$run" />', ['run' => ['status' => 'finished', 'counts' => ['excluded' => 3, 'no_email' => 1]]]), '//div[@role="progressbar"]');

        $this->assertSame(['1', '0', '0 de 0 correos procesados'], [$bar->getAttribute('aria-valuemax'), $bar->getAttribute('aria-valuenow'), $bar->getAttribute('aria-valuetext')]);
    }

    public function test_without_started_by_there_is_no_notice_and_objects_work_as_runs(): void
    {
        $run = new Fluent(['title' => 'Cobro', 'status' => 'sending', 'counts' => new Fluent(['sent' => 1, 'pending' => 1])]);
        $x = $this->dom($this->render('<x-ryr::bulk-progress :run="$run" />', ['run' => $run]));

        $this->assertTrue($x->query('//div[contains(@class, "ryr-bulk__notice")]')->item(0)->hasAttribute('hidden'));
        $this->assertSame('Falta 1', $this->text($x, 'ryr-bulk__left'));
        $this->assertSame('2 clientes', $this->text($x, 'ryr-bulk__meta'));
    }

    public function test_client_text_is_escaped(): void
    {
        $html = $this->render('<x-ryr::bulk-progress :run="$run" />', ['run' => [
            'status' => 'sending', 'counts' => ['failed' => 1],
            'failures' => [['client' => '<script>alert(1)</script>', 'email' => 'a@example.com', 'reason' => '<b>x</b>']],
        ]]);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<b>x</b>', $html);
    }

    public function test_an_unknown_status_fails_loudly(): void
    {
        $this->expectException(\Throwable::class);
        $this->expectExceptionMessage('Unknown bulk run status [paused]');
        $this->render('<x-ryr::bulk-progress :run="$run" />', ['run' => ['status' => 'paused']]);
    }
}
