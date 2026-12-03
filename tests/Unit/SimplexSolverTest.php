<?php

namespace Tests\Unit;

use App\Services\LP\LpFormatWriter;
use App\Services\LP\LpModel;
use App\Services\LP\LpResult;
use App\Services\LP\SimplexSolver;
use PHPUnit\Framework\TestCase;

class SimplexSolverTest extends TestCase
{
    public function test_masalah_klasik_maksimisasi(): void
    {
        // max 3x + 2y  ⇔  min -3x - 2y ; x + y ≤ 4 ; x + 3y ≤ 6 ; x ≤ 3
        $m = (new LpModel)->addVariable('x', 0, 3, -3)->addVariable('y', 0, null, -2)
            ->addConstraint('c1', ['x' => 1, 'y' => 1], '<=', 4)
            ->addConstraint('c2', ['x' => 1, 'y' => 3], '<=', 6);
        $r = (new SimplexSolver)->solve($m);
        $this->assertTrue($r->isOptimal());
        $this->assertEqualsWithDelta(-11, $r->objective, 1e-9);
        $this->assertEqualsWithDelta(3, $r->values['x'], 1e-9);
        $this->assertEqualsWithDelta(1, $r->values['y'], 1e-9);
    }

    public function test_ransum_dua_bahan_dengan_kendala_kesetaraan(): void
    {
        // min 2a + 5b ; a + b = 100 ; 8a + 40b ≥ 1600 (PK ≥ 16%) → b = 25, a = 75, Z = 275
        $m = (new LpModel)->addVariable('a', 0, 100, 2)->addVariable('b', 0, 100, 5)
            ->addConstraint('TOTAL', ['a' => 1, 'b' => 1], '=', 100)
            ->addConstraint('PK', ['a' => 8, 'b' => 40], '>=', 1600);
        $r = (new SimplexSolver)->solve($m);
        $this->assertEqualsWithDelta(75, $r->values['a'], 1e-9);
        $this->assertEqualsWithDelta(25, $r->values['b'], 1e-9);
        $this->assertEqualsWithDelta(275, $r->objective, 1e-9);
    }

    public function test_batas_bawah_variabel(): void
    {
        $m = (new LpModel)->addVariable('a', 30, 100, 2)->addVariable('b', 0, 100, 1)
            ->addConstraint('TOTAL', ['a' => 1, 'b' => 1], '=', 100);
        $r = (new SimplexSolver)->solve($m);
        $this->assertEqualsWithDelta(30, $r->values['a'], 1e-9);
        $this->assertEqualsWithDelta(70, $r->values['b'], 1e-9);
    }

    public function test_infeasible_terdeteksi(): void
    {
        // PK maksimum 40% tidak mungkin mencapai 50%
        $m = (new LpModel)->addVariable('a', 0, 100, 1)->addVariable('b', 0, 100, 1)
            ->addConstraint('TOTAL', ['a' => 1, 'b' => 1], '=', 100)
            ->addConstraint('PK', ['a' => 10, 'b' => 40], '>=', 5000);
        $this->assertSame(LpResult::INFEASIBLE, (new SimplexSolver)->solve($m)->status);
    }

    public function test_penulis_format_lp_solve(): void
    {
        $m = (new LpModel)->addVariable('x1', 2.5, 50, 1.25)->addVariable('x2', 0, null, 3)
            ->addConstraint('PK min', ['x1' => 9.4, 'x2' => -1], '>=', 1500);
        $txt = LpFormatWriter::write($m);
        $this->assertStringContainsString('min: 1.25 x1 +3 x2;', $txt);
        $this->assertStringContainsString('PK_min: 9.4 x1 -1 x2 >= 1500;', $txt);
        $this->assertStringContainsString('x1 >= 2.5;', $txt);
        $this->assertStringContainsString('x1 <= 50;', $txt);
    }
}
