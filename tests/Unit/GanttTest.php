<?php

namespace Tests\Unit;

use App\Models\Eskaria;
use App\Services\Gantt;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GanttTest extends TestCase
{
    public function test_leihoa_astelehenean_hasten_da(): void
    {
        $g = new Gantt(4, Carbon::parse('2026-12-17')); // osteguna
        $this->assertSame('2026-12-14', $g->hasiera->toDateString());
        $this->assertSame('2027-01-10', $g->amaiera->toDateString());
        $this->assertSame(28, $g->egunak);
    }

    public function test_barren_posizioak(): void
    {
        $g = new Gantt(4, Carbon::parse('2026-12-14'));
        $e = new Eskaria(['hasiera_data' => '2026-12-14', 'muga_data' => '2026-12-20']);

        $this->assertSame(['left' => 0.0, 'width' => 25.0], $g->barra($e));

        // Leihoaren ezkerretik hasten dena mozten da.
        $e = new Eskaria(['hasiera_data' => '2026-12-01', 'muga_data' => '2026-12-20']);
        $this->assertSame(0.0, $g->barra($e)['left']);

        // Leihotik kanpo dagoenak ez du barrarik.
        $e = new Eskaria(['hasiera_data' => '2027-03-01', 'muga_data' => '2027-03-05']);
        $this->assertNull($g->barra($e));
    }
}
