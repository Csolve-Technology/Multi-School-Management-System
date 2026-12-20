<?php

declare(strict_types=1);

namespace Zone;

/** Fixtures for the explicit CLI demo only. Nothing in dashboard() uses this class. */
final class ReportingDemo
{
    private const CITIES = [
        'Adama', 'Bishoftu', 'Mojo', 'Dukem', 'Batu', 'Meki', 'Adaa', 'Lume', 'Bora',
        'Dugda', 'Adami Tulu', 'Gimbichu', 'Fentale', 'Boset', 'Liben Chukala',
        'Welenchiti', 'Awash Melkasa', 'Wonji', 'Qoka', 'Dera', 'Ejere', 'Ude',
        'Chefe Donsa', 'Godino', 'Dire', 'Tuludimtu', 'Dembela', 'Bekejo', 'Itaya',
        'Metehara', 'Abadir', 'Anole', 'Biftu', 'Kality', 'Welenchiti Rural', 'Sire',
        'Jido Kombolcha',
    ];

    public static function batches(): iterable
    {
        $month = (int) date('n');
        $current = (int) date('Y') - ($month < 9 ? 1 : 0);
        for ($year = $current - 3; $year <= $current; $year++) {
            $periods = $year === $current ? min(10, ($month + 3) % 12 + 1) : 10;
            for ($period = 0; $period < $periods; $period++) {
                $date = sprintf('%04d-%02d-01', $year + (int) ($period >= 4), ($period + 8) % 12 + 1);
                foreach (self::CITIES as $i => $city) {
                    yield [
                        'version' => 1, 'approved' => true,
                        'city' => ['code' => sprintf('DEMO%02d', $i + 1), 'name' => $city],
                        'year' => "$year/" . ($year + 1), 'date' => $date,
                        'semester' => $period < 5 ? 'Semester 1' : 'Semester 2',
                        'schools' => self::schools($i, $current - $year, $period, $periods),
                    ];
                }
            }
        }
    }

    private static function share(int $total, int $index, int $count): int
    {
        return intdiv($total, $count) + (int) ($index < $total % $count);
    }

    private static function schools(int $i, int $yearsAgo, int $period, int $periods): array
    {
        // Preserve the prototype's city totals, order, school names and levels.
        $count = [38, 31, 23, 19, 25, 21][$i] ?? 10 + ($i * 11) % 13 + $i % 6;
        $enrollment = [42680, 34720, 18040, 15440, 17720, 14860][$i] ?? 4860 + ($i * 739) % 9100;
        $attendance = [95.8, 96.4, 92.1, 94.2, 87.7, 89.1][$i] ?? 87 + ($i * 29 % 91) / 10;
        $pass = [89.4, 92.1, 84.6, 86.8, 76.2, 79.5][$i] ?? 76 + ($i * 17 % 140) / 10;
        $ratio = [35, 33, 42, 38, 52, 48][$i] ?? 36 + $i % 15;
        $gap = [12, 8, 18, 15, 37, 29][$i] ?? 9 + $i * 17 % 28;
        $enrollment = (int) round($enrollment * (1 - .036 * $yearsAgo - .004 * ($periods - 1 - $period)));
        $teachers = (int) round($enrollment / $ratio);
        $attendance += .35 * ($period - ($periods - 1) / 2) - $yearsAgo * .58;
        $pass -= $yearsAgo * .58;

        $schools = [];
        $previous = 0;
        for ($j = 0; $j < $count; $j++) {
            $type = ['Primary', 'Preparatory', 'Community', 'Model', 'Secondary'][$j % 5];
            $students = self::share($enrollment, $j, $count);
            $female = (int) round($students * (.47 + ($j % 5) * .008));
            $books = (int) round($students * 3.8);
            $allocated = (int) round($books * .87);
            $dispatched = (int) round($allocated * .96);
            $received = (int) round($dispatched * .96);
            // Round cumulative counts to preserve the city pass rate across small schools.
            $passed = (int) round(($previous + $students) * $pass / 100) - (int) round($previous * $pass / 100);
            $previous += $students;
            $schools[] = [
                'id' => sprintf('%03d', $j + 1),
                'name' => self::CITIES[$i] . " $type School" . ($j < 5 ? '' : ' ' . ($j + 1)),
                'level' => in_array($type, ['Secondary', 'Preparatory'], true) ? $type : 'Primary',
                'metrics' => ($yearsAgo && !$period && $j === 0 && $i % 4 === 0) ? null : [
                    'students' => $students, 'male' => $students - $female, 'female' => $female,
                    'teachers' => self::share($teachers, $j, $count),
                    'staff' => self::share((int) round($teachers * .263), $j, $count),
                    'gap' => self::share($gap, $j, $count),
                    'present' => (int) round($students * 20 * $attendance / 100), 'possible' => $students * 20,
                    'passed' => $passed, 'examined' => $students,
                    'rooms' => (int) ceil($students / 80), 'sections' => (int) ceil($students / 45),
                    'books' => $books, 'allocated' => $allocated, 'dispatched' => $dispatched,
                    'received' => $received, 'distributed' => (int) round($received * .97),
                ],
            ];
        }
        return $schools;
    }
}
