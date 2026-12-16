<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\Dojo;
use App\Models\MonthlyReport;
use App\Services\AnalyticsService;
use App\Services\ReportService;
use Database\Seeders\CoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_coach_can_generate_and_download_monthly_pdf_reports(): void
    {
        Storage::fake('local');
        $this->seed(CoreSeeder::class);
        $dojo = Dojo::query()->firstOrFail();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'gender' => 'M',
            'birth_date' => '2010-01-01',
            'discipline' => 'both',
            'status' => 'active',
        ]);

        $response = $this->actingAs($coach)
            ->from(route('athletes.show', $athlete))
            ->post(route('reports.generate', $athlete), ['period' => '2026-03']);

        $response->assertRedirect(route('athletes.show', $athlete));
        $response->assertSessionHas('success');
        $response->assertSessionHas('download_url');

        $report = MonthlyReport::query()->where('athlete_id', $athlete->id)->firstOrFail();

        $this->assertSame('2026-03-01', $report->period->toDateString());
        $this->assertSame("reports/{$athlete->id}/laporan-2026-03.pdf", $report->file_path);
        Storage::disk('local')->assertExists($report->file_path);

        $content = Storage::disk('local')->get($report->file_path);
        $this->assertStringStartsWith('%PDF', $content);
        $this->assertGreaterThan(1000, strlen($content));

        $download = $this->actingAs($coach)
            ->get(route('reports.download', $report));

        $download->assertOk();
        $download->assertHeader('content-type', 'application/pdf');
    }

    public function test_cannot_download_report_of_inaccessible_athlete(): void
    {
        Storage::fake('local');
        $this->seed(CoreSeeder::class);
        $dojo = Dojo::query()->firstOrFail();
        $otherDojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $coach->id]);
        $otherAthlete = Athlete::factory()->create(['dojo_id' => $otherDojo->id]);

        $report = MonthlyReport::factory()->create(['athlete_id' => $athlete->id]);
        $otherReport = MonthlyReport::factory()->create(['athlete_id' => $otherAthlete->id]);

        Storage::disk('local')->put($report->file_path, '%PDF-1.4 dummy');
        Storage::disk('local')->put($otherReport->file_path, '%PDF-1.4 dummy');

        $this->actingAs($coach)
            ->get(route('reports.download', $report))
            ->assertOk();

        $this->actingAs($coach)
            ->get(route('reports.download', $otherReport))
            ->assertForbidden();
    }

    public function test_download_regenerates_missing_pdf_file(): void
    {
        Storage::fake('local');
        $this->seed(CoreSeeder::class);
        $dojo = Dojo::query()->firstOrFail();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'discipline' => 'both',
            'status' => 'active',
        ]);

        $report = MonthlyReport::factory()->create([
            'athlete_id' => $athlete->id,
            'period' => '2026-03-01',
            'file_path' => 'reports/file-hilang.pdf',
        ]);

        $this->actingAs($coach)
            ->get(route('reports.download', $report))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $report->refresh();
        $this->assertSame("reports/{$athlete->id}/laporan-2026-03.pdf", $report->file_path);
        Storage::disk('local')->assertExists($report->file_path);
        $this->assertSame(1, MonthlyReport::query()->where('athlete_id', $athlete->id)->count());
    }

    public function test_radar_data_preserves_null_series_and_falls_back_for_invalid_periods(): void
    {
        $this->travelTo(Carbon::parse('2026-03-15 10:00:00'));
        $this->seed(CoreSeeder::class);
        $dojo = Dojo::query()->firstOrFail();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'gender' => 'M',
            'birth_date' => '2010-01-01',
            'discipline' => 'both',
            'status' => 'active',
        ]);

        $radar = app(AnalyticsService::class)->radarData($athlete, '2026-02-31', 'bukan-periode');

        $this->assertSame('2026-03-01', $radar['period']['value']);
        $this->assertSame('2026-02-01', $radar['compare_period']['value']);
        $this->assertNotEmpty($radar['axes']);
        $this->assertContains(null, $radar['series']['current'], true);
        $this->assertContains(null, $radar['series']['compare'], true);
        $this->assertContains(null, $radar['series']['target'], true);
        $this->assertNull($radar['summary']['current_overall']);
        $this->assertNull($radar['summary']['overall_delta']);
    }

    public function test_radar_svg_skips_null_values_and_handles_empty_series(): void
    {
        $service = app(ReportService::class);

        $svg = $service->radarSvg(
            ['A', 'B', 'C', 'D'],
            [
                ['name' => 'Bulan ini', 'values' => [50, null, 50, null], 'color' => '#0f766e', 'fill' => true],
                ['name' => 'Target', 'values' => [null, null, null, null], 'color' => '#ef4444'],
            ],
        );

        $this->assertStringContainsString('180.0,130.2', $svg);
        $this->assertStringContainsString('180.0,241.8', $svg);
        $this->assertStringNotContainsString('180.0,186.0', $svg);
        $this->assertStringNotContainsString('#ef4444', $svg);
        $this->assertStringNotContainsString('NaN', $svg);

        $emptySvg = $service->radarSvg(['A', 'B', 'C'], []);
        $this->assertStringContainsString('<svg', $emptySvg);
        $this->assertStringContainsString('</svg>', $emptySvg);
    }
}
