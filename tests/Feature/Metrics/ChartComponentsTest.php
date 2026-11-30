<?php

namespace Tests\Feature\Metrics;

use Tests\TestCase;

class ChartComponentsTest extends TestCase
{
    public function test_bars_draw_linked_rows_with_values_and_a_data_table(): void
    {
        $view = $this->blade(
            '<x-chart.bars title="By category" :series="[\'Cases\']" :rows="$rows" />',
            ['rows' => [
                ['label' => 'Fraud', 'values' => [4], 'href' => 'https://example.test/fraud'],
                ['label' => 'Theft', 'values' => [1]],
            ]],
        );

        $view->assertSee('By category')
            ->assertSee('href="https://example.test/fraud"', false)
            ->assertSee('Fraud: Cases 4')
            ->assertSee('Show data')
            ->assertSeeInOrder(['Fraud', '4', 'Theft', '1']);
    }

    public function test_grouped_bars_have_a_legend_and_single_series_bars_do_not(): void
    {
        $grouped = $this->blade(
            '<x-chart.bars title="Teams" :series="[\'Received\', \'Resolved\']" :rows="[[\'label\' => \'Team A\', \'values\' => [3, 2]]]" />',
        );
        $grouped->assertSee('var(--viz-series-2)', false)->assertSee('Team A: Received 3, Resolved 2');

        $single = $this->blade('<x-chart.bars title="One" :series="[\'Cases\']" :rows="[[\'label\' => \'A\', \'values\' => [3]]]" />');
        $single->assertDontSee('var(--viz-series-2)', false);
    }

    public function test_charts_show_an_empty_state_instead_of_a_blank_plot(): void
    {
        $this->blade('<x-chart.bars title="Nothing" :series="[\'Cases\']" :rows="[]" empty-message="No cases received in this period." />')
            ->assertSee('No cases received in this period.')
            ->assertDontSee('Show data');

        $this->blade('<x-chart.trend title="Trend" :labels="[\'a\' => \'1 Nov\']" :series="[[\'name\' => \'Received\', \'values\' => [0]]]" />')
            ->assertSee('Nothing to show for this period.');

        $this->blade('<x-chart.donut title="Status" :segments="[[\'label\' => \'Open\', \'value\' => 0]]" />')
            ->assertSee('Nothing to show for this period.');
    }

    public function test_trend_draws_each_series_with_hover_text_and_a_legend(): void
    {
        $view = $this->blade(
            '<x-chart.trend title="Trend" :labels="$labels" :series="$series" />',
            [
                'labels' => ['2026-11-01' => '1 Nov', '2026-11-02' => '2 Nov', '2026-11-03' => '3 Nov'],
                'series' => [
                    ['name' => 'Received', 'values' => [1, 3, 2]],
                    ['name' => 'Resolved', 'values' => [0, 1, 4]],
                ],
            ],
        );

        $view->assertSee('<polyline', false)
            ->assertSee('2 Nov — Received: 3, Resolved: 1')
            ->assertSee('var(--viz-series-2)', false)
            ->assertSeeInOrder(['Show data', '1 Nov', '1', '0']);
    }

    public function test_donut_lists_each_part_with_its_share(): void
    {
        $view = $this->blade(
            '<x-chart.donut title="Status" :segments="$segments" total-label="cases" />',
            ['segments' => [
                ['label' => 'Open', 'value' => 3, 'href' => 'https://example.test/open'],
                ['label' => 'Closed', 'value' => 1],
                ['label' => 'Never', 'value' => 0],
            ]],
        );

        $view->assertSee('75%')
            ->assertSee('25%')
            ->assertSee('href="https://example.test/open"', false)
            ->assertDontSee('Never');
    }

    public function test_stat_shows_the_change_coloured_by_whether_it_is_good(): void
    {
        $better = $this->blade(
            '<x-metrics.stat label="Resolved" metric="finished" :comparison="[\'current\' => 5, \'previous\' => 3, \'change\' => 2.0]" />',
        );
        $better->assertSee('+2 vs previous period')->assertSee('text-green-700', false)->assertSee('an improvement');

        $worse = $this->blade(
            '<x-metrics.stat label="Days to resolve" metric="days_to_resolve" unit=" days" :comparison="[\'current\' => 9.5, \'previous\' => 7, \'change\' => 2.5]" />',
        );
        $worse->assertSee('9.5 days')->assertSee('+2.5 days vs previous period')->assertSee('text-red-700', false);

        $this->blade('<x-metrics.stat label="Open now" :value="4" />')->assertSee('4')->assertDontSee('vs previous period');
    }
}
