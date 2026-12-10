<?php

namespace Ryr\Ui\Tests\Unit;

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ryr\Ui\Support\Field;
use Ryr\Ui\Support\Icons;

class FieldTest extends TestCase
{
    public static function names(): array
    {
        return [
            ['email', 'email', 'email'],
            ['clientes[0][email]', 'clientes.0.email', 'clientes-0-email'],
            ['soportes[]', 'soportes', 'soportes'],
            ['fecha_pago', 'fecha_pago', 'fecha_pago'],
        ];
    }

    #[DataProvider('names')]
    public function test_names_become_validation_keys_and_ids(string $name, string $key, string $id): void
    {
        $this->assertSame($key, Field::key($name));
        $this->assertSame($id, Field::id($name));
    }

    public function test_an_id_can_take_a_suffix(): void
    {
        $this->assertSame('clientes-42', Field::id('clientes[]', '42'));
    }

    public function test_errors_are_read_by_key_and_by_list_item(): void
    {
        $bag = new ViewErrorBag;
        $bag->put('default', new MessageBag(['email' => ['Falta el dominio.'], 'soportes.1' => ['El archivo está vacío.']]));

        $this->assertSame('Falta el dominio.', Field::error($bag, 'email'));
        $this->assertSame('El archivo está vacío.', Field::error($bag, 'soportes'));
        $this->assertNull(Field::error($bag, 'nit'));
        $this->assertNull(Field::error(null, 'email'));
    }

    public function test_described_by_skips_empty_ids(): void
    {
        $this->assertSame('a b', Field::describedBy(['a', null, '', 'b']));
        $this->assertSame('a b', Field::describedBy(['a b', 'b']));
        $this->assertNull(Field::describedBy([null, '']));
    }

    public function test_icons_are_decorative_unless_labelled_and_unknown_ones_fail(): void
    {
        $this->assertStringContainsString('aria-hidden="true"', Icons::svg('check'));
        $this->assertStringContainsString('role="img" aria-label="Listo"', Icons::svg('check', 20, 'Listo'));

        $this->expectException(\InvalidArgumentException::class);
        Icons::svg('nope');
    }
}
