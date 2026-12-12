<?php

namespace Tests\Feature;

use App\Models\ModelBase;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Modelo solo para pruebas: demuestra la herencia de ModelBase. */
class ElementoPrueba extends ModelBase
{
    protected $table = 'elementos_prueba';

    protected $fillable = ['nombre'];
}

class ModelBaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Tabla temporal con la estructura de auditoría del curso.
        Schema::create('elementos_prueba', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_auditoria_completa_crear_actualizar_borrar_restaurar(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();

        $this->actingAs($a);
        $elemento = ElementoPrueba::create(['nombre' => 'Martillo']);
        $this->assertSame($a->id, $elemento->fresh()->created_by);
        $this->assertNull($elemento->fresh()->updated_by);

        $this->actingAs($b);
        $elemento->update(['nombre' => 'Martillo grande']);
        $this->assertSame($b->id, $elemento->fresh()->updated_by);

        $this->actingAs($a);
        ElementoPrueba::findOrFail($elemento->id)->delete();
        $borrado = ElementoPrueba::withTrashed()->findOrFail($elemento->id);
        $this->assertSame($a->id, $borrado->created_by);
        $this->assertSame($b->id, $borrado->updated_by);
        $this->assertSame($a->id, $borrado->deleted_by);
        $this->assertNotNull($borrado->deleted_at);
        $this->assertNull(ElementoPrueba::find($elemento->id));

        $this->actingAs($b);
        ElementoPrueba::onlyTrashed()->findOrFail($elemento->id)->restore();
        $restaurado = ElementoPrueba::findOrFail($elemento->id);
        $this->assertNull($restaurado->deleted_by);
        $this->assertNull($restaurado->deleted_at);
        $this->assertSame($b->id, $restaurado->updated_by);
    }

    public function test_el_cliente_no_puede_fijar_responsables(): void
    {
        $a = User::factory()->create();
        $otro = User::factory()->create();
        $this->actingAs($a);

        $elemento = ElementoPrueba::create(['nombre' => 'Llave', 'created_by' => $otro->id]);

        $this->assertSame($a->id, $elemento->fresh()->created_by);
    }

    public function test_sin_usuario_autenticado_no_se_puede_escribir(): void
    {
        Auth::forgetGuards();
        $this->expectException(\LogicException::class);

        ElementoPrueba::create(['nombre' => 'Sin actor']);
    }

    public function test_borrado_fisico_no_permitido(): void
    {
        $this->actingAs(User::factory()->create());
        $elemento = ElementoPrueba::create(['nombre' => 'Tornillo']);

        $this->expectException(\LogicException::class);
        $elemento->forceDelete();
    }
}
