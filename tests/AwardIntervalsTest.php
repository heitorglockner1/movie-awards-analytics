<?php

declare(strict_types=1);

namespace Tests;

final class AwardIntervalsTest extends TestCase
{
    public function test_proposal_file_returns_the_expected_intervals(): void
    {
        $this->assertAwardIntervals([
            'min' => [$this->entry('Joel Silver', 1990, 1991)],
            'max' => [$this->entry('Matthew Vaughn', 2002, 2015)],
        ]);
    }

    public function test_tied_producers_are_all_listed_by_previous_win_then_name(): void
    {
        $this->bootWith('tied-producers-in-min-and-max.csv');

        $this->assertAwardIntervals([
            'min' => [
                $this->entry('Bob', 1980, 1981),
                $this->entry('amy', 1990, 1991),
                $this->entry('Zed', 1990, 1991),
                $this->entry('Cat', 2010, 2011),
            ],
            'max' => [
                $this->entry('Dan', 1970, 1980),
                $this->entry('Cat', 2000, 2010),
            ],
        ]);
    }

    public function test_accented_names_are_ordered_along_with_unaccented_ones(): void
    {
        $this->bootWith('accented-names-in-a-tie.csv');

        $entries = [
            $this->entry('Álvaro', 1990, 1991),
            $this->entry('Bia', 1990, 1991),
            $this->entry('Zed', 1990, 1991),
        ];

        $this->assertAwardIntervals(['min' => $entries, 'max' => $entries]);
    }

    public function test_same_name_in_two_unicode_forms_is_one_producer(): void
    {
        $this->bootWith('same-name-in-two-unicode-forms.csv');

        $this->assertAwardIntervals([
            'min' => [$this->entry('José', 1990, 1992)],
            'max' => [$this->entry('José', 1990, 1992)],
        ]);
    }

    public function test_two_wins_in_the_same_year_give_interval_zero(): void
    {
        $this->bootWith('two-wins-in-the-same-year.csv');

        $this->assertAwardIntervals([
            'min' => [$this->entry('Ana', 1990, 1990)],
            'max' => [$this->entry('Ana', 1990, 1995)],
        ]);
    }

    public function test_equivalent_rows_are_counted_once(): void
    {
        $this->bootWith('equivalent-repeated-rows.csv');

        $this->assertAwardIntervals([
            'min' => [$this->entry('Ana', 1990, 1995)],
            'max' => [$this->entry('Ana', 1990, 1995)],
        ]);
    }

    public function test_distinct_films_stay_distinct_wins_next_to_a_repeated_row(): void
    {
        $this->bootWith('two-films-in-a-year-with-a-repeated-row.csv');

        $this->assertAwardIntervals([
            'min' => [$this->entry('Ana', 1990, 1990)],
            'max' => [$this->entry('Ana', 1990, 1990)],
        ]);
    }

    public function test_1950_and_the_current_year_are_accepted(): void
    {
        $this->travelTo('2026-06-01');
        $this->bootWith('first-and-last-accepted-years.csv');

        $this->assertAwardIntervals([
            'min' => [$this->entry('Ana', 1950, 2026)],
            'max' => [$this->entry('Ana', 1950, 2026)],
        ]);
    }

    public function test_no_producer_with_two_wins_returns_empty_lists(): void
    {
        $this->bootWith('no-producer-with-two-wins.csv');

        $this->assertAwardIntervals(['min' => [], 'max' => []]);
    }

    public function test_name_variations_are_merged_and_every_separator_is_split(): void
    {
        $this->bootWith('name-variations-and-separators.csv');

        $this->assertAwardIntervals([
            'min' => [
                $this->entry('José Silva', 1990, 1992),
                $this->entry('Ann Anderson', 2007, 2009),
                $this->entry('Bo', 2007, 2009),
            ],
            'max' => [$this->entry('José Silva', 1992, 2000)],
        ]);
    }

    public function test_bom_crlf_blank_lines_and_empty_extra_columns_are_accepted(): void
    {
        $this->bootWith('bom-crlf-and-blank-lines.csv');

        $this->assertAwardIntervals([
            'min' => [$this->entry('Ann', 1990, 1993)],
            'max' => [$this->entry('Ann', 1990, 1993)],
        ]);
    }

    public function test_non_breaking_spaces_are_trimmed(): void
    {
        $this->bootWith('non-breaking-spaces.csv');

        $this->assertAwardIntervals([
            'min' => [$this->entry('Ana', 1990, 1995)],
            'max' => [$this->entry('Ana', 1990, 1995)],
        ]);
    }

    public function test_trailing_semicolon_in_header_is_accepted(): void
    {
        $this->bootWith('trailing-semicolon-in-header.csv');

        $this->assertAwardIntervals([
            'min' => [$this->entry('Ana', 1990, 1992)],
            'max' => [$this->entry('Ana', 1990, 1992)],
        ]);
    }

    public function test_windows_1252_file_is_converted_to_utf8(): void
    {
        $this->bootWith('windows-1252-encoding.csv');

        $this->assertAwardIntervals([
            'min' => [$this->entry('José', 1990, 1994)],
            'max' => [$this->entry('José', 1990, 1994)],
        ]);
    }
}
