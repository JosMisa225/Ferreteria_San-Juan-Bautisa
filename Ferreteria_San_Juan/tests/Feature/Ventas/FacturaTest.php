<?php

namespace Tests\Feature\Ventas;

use App\Models\User;
use App\Models\Venta;
use App\Services\VentaService;
use App\Support\MontoEnLetras;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FacturaTest extends TestCase
{
    use ConDatosDeVenta, RefreshDatabase;

    private User $cajero;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ferreteria.emisor' => [
            'rtn' => '06019999000001', 'direccion' => 'Barrio El Centro, Choluteca', 'telefono' => '2782-0000', 'correo' => 'ventas@ferreteria.test',
        ]]);
        $this->prepararVentas($this->administrador());
        $this->cajero = $this->crearUsuario(rol: 'Cajero');
    }

    /** 2 martillos y 1.5 llaves: L 731.00 + ISV 109.65 = L 840.65. */
    private function vender(array $cambios = []): Venta
    {
        return $this->comoActor($this->cajero, fn () => app(VentaService::class)->crear($this->datosVenta($cambios)));
    }

    public function test_muestra_los_datos_fiscales(): void
    {
        $this->crearCai($this->administrador());
        $venta = $this->vender(['cliente_id' => $this->cliente->id]);
        $this->actingAs($this->cajero);

        $this->get(route('ventas.show', $venta->id))->assertSee('Ver factura');
        $this->get(route('ventas.factura', $venta->id))->assertOk()
            ->assertSeeInOrder(['RTN 06019999000001', 'Barrio El Centro, Choluteca', '000-001-01-00000001'])
            ->assertSee($this->cliente->nombreMostrar())->assertSee($this->cliente->documento())
            ->assertSeeInOrder(['Importe exento', 'L 0.00', 'Importe gravado 15 %', 'L 731.00', 'ISV 15 %', 'L 109.65', 'Total a pagar', 'L 840.65'])
            ->assertSee('Ochocientos cuarenta lempiras con 65/100')
            ->assertSee('CAI-PRUEBA-0001')->assertSee('000-001-01-00000002') // fin del rango
            ->assertSee(now()->addYear()->format('d/m/Y'))
            ->assertDontSee('ANULADA')->assertDontSee('Faltan datos');

        $pdf = $this->get(route('ventas.factura-pdf', $venta->id))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('Factura-000-001-01-00000001.pdf', $pdf->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_avisa_si_faltan_datos_del_negocio(): void
    {
        config(['ferreteria.emisor.rtn' => null]);
        $this->crearCai($this->administrador());

        $venta = $this->vender();

        $this->actingAs($this->cajero)->get(route('ventas.factura', $venta->id))->assertOk()
            ->assertSee('Faltan datos de la ferretería en la factura: RTN.')->assertSee('Consumidor final');
    }

    public function test_una_venta_anulada_lo_dice_en_la_factura(): void
    {
        $this->crearCai($this->administrador());
        $venta = $this->vender();
        $this->comoActor($this->administrador(), fn () => app(VentaService::class)->anular($venta->id, 'Error de digitación'));

        $this->actingAs($this->cajero)->get(route('ventas.factura', $venta->id))->assertOk()->assertSee('ANULADA');
    }

    public function test_sin_factura_no_hay_hoja(): void
    {
        $venta = $this->vender(); // sin CAI
        $this->actingAs($this->cajero);

        $this->get(route('ventas.show', $venta->id))->assertDontSee('Ver factura');
        $this->get(route('ventas.factura', $venta->id))->assertNotFound();
    }

    public function test_api_devuelve_lo_mismo(): void
    {
        $sinFactura = $this->vender(['detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '1']]]);
        $this->crearCai($this->administrador());
        $venta = $this->vender();
        $this->getJson("/api/ventas/{$venta->id}/factura")->assertUnauthorized();

        Sanctum::actingAs($this->cajero);
        $this->getJson("/api/ventas/{$venta->id}/factura")->assertOk()
            ->assertJsonPath('data.numero', '000-001-01-00000001')
            ->assertJsonPath('data.emisor.rtn', '06019999000001')
            ->assertJsonPath('data.cai.fecha_limite_emision', now()->addYear()->toDateString())
            ->assertJsonPath('data.total', '840.65')
            ->assertJsonPath('data.anulada', false)
            ->assertJsonCount(2, 'data.lineas');
        $this->getJson("/api/ventas/{$sinFactura->id}/factura")->assertNotFound()
            ->assertJsonPath('message', 'Esta venta no tiene factura.');
    }

    #[DataProvider('montos')]
    public function test_monto_en_letras(string $monto, string $letras): void
    {
        $this->assertSame($letras, MontoEnLetras::lempiras($monto));
    }

    /** @return list<array{string, string}> */
    public static function montos(): array
    {
        return [
            ['0.50', 'Cero lempiras con 50/100'],
            ['1.00', 'Un lempira con 00/100'],
            ['16.00', 'Dieciséis lempiras con 00/100'],
            ['21.05', 'Veintiún lempiras con 05/100'],
            ['31.00', 'Treinta y un lempiras con 00/100'],
            ['100.00', 'Cien lempiras con 00/100'],
            ['101.00', 'Ciento un lempiras con 00/100'],
            ['1000.00', 'Mil lempiras con 00/100'],
            ['1495.00', 'Mil cuatrocientos noventa y cinco lempiras con 00/100'],
            ['21500.99', 'Veintiún mil quinientos lempiras con 99/100'],
            ['100000.00', 'Cien mil lempiras con 00/100'],
            ['1000000.00', 'Un millón de lempiras con 00/100'],
            ['2001001.00', 'Dos millones mil un lempiras con 00/100'],
            ['9999999999.99', 'Nueve mil novecientos noventa y nueve millones novecientos noventa y nueve mil novecientos noventa y nueve lempiras con 99/100'],
        ];
    }
}
