<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\DemandHistoryImport;
use App\Models\Organization;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Loads monthly totals of bags requested per blood type from an organization's own records, so the demand
 * forecast has history from before the organization used BloodLink. Totals only, in the shape
 * `bloodlink:export-demand` writes:
 *
 *     month,blood_type,bags
 *     2024-01,O+,14
 *
 *     php artisan bloodlink:import-demand records.csv --organization=3 --source="Davao Regional blood bank logbook 2023-2025"
 *
 * The whole file is checked first and nothing is written unless every row is good. Rows for a month and
 * blood type that were imported before are refused unless --replace is given. A file that carries demo
 * bags (the export's demo_bags column) is refused: only real totals belong here.
 */
class ImportDemandCommand extends Command
{
    protected $signature = 'bloodlink:import-demand
        {path : CSV file with the columns month (YYYY-MM), blood_type and bags}
        {--organization= : Id of the organization the totals belong to}
        {--source= : Where the figures came from (shown next to the chart)}
        {--replace : Replace totals already imported for the same month and blood type}';

    protected $description = 'Load monthly bags requested per blood type from an organization\'s records (totals only) into the demand forecast';

    private const TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public function handle(): int
    {
        $org = Organization::find($this->option('organization'));
        if (! $org) {
            $this->error('Give an existing organization with --organization=ID.');

            return self::FAILURE;
        }

        $source = trim((string) $this->option('source'));
        if ($source === '') {
            $this->error('Say where the figures came from with --source="...": the chart shows it.');

            return self::FAILURE;
        }

        $path = $this->argument('path');
        if (! is_file($path) || ! is_readable($path)) {
            $this->error("Cannot read {$path}.");

            return self::FAILURE;
        }

        [$rows, $errors] = $this->read($path);

        if ($errors !== []) {
            foreach (array_slice($errors, 0, 15) as $error) {
                $this->error($error);
            }
            $this->error(count($errors).' problem(s). Nothing was imported.');

            return self::FAILURE;
        }

        if ($rows === []) {
            $this->error('The file has no rows. Nothing was imported.');

            return self::FAILURE;
        }

        $existing = DemandHistoryImport::where('organization_id', $org->id)
            ->get()
            ->keyBy(fn ($i) => $i->month->format('Y-m').'|'.$i->blood_type);

        $clashes = collect($rows)->filter(fn ($r) => $existing->has($r['month'].'|'.$r['blood_type']))->count();
        if ($clashes > 0 && ! $this->option('replace')) {
            $this->error("{$clashes} row(s) are for a month and blood type that was imported before. Nothing was imported; add --replace to overwrite them.");

            return self::FAILURE;
        }

        DB::transaction(function () use ($rows, $org, $source) {
            foreach ($rows as $row) {
                DemandHistoryImport::updateOrCreate(
                    ['organization_id' => $org->id, 'month' => $row['month'].'-01', 'blood_type' => $row['blood_type']],
                    ['bags' => $row['bags'], 'source' => $source],
                );
            }

            $months = collect($rows)->pluck('month')->unique()->sort()->values();
            AuditLog::record('Demand History Imported', count($rows)." monthly total(s) for {$org->org_name}, {$months->first()} to {$months->last()}, source: {$source} (totals only, no personal data).");
        });

        $this->info(count($rows).' monthly total(s) imported for '.$org->org_name.($clashes ? " ({$clashes} replaced)" : '').'. The forecast uses them for months without requests of their own.');

        return self::SUCCESS;
    }

    /**
     * @return array{0: list<array{month: string, blood_type: string, bags: int}>, 1: list<string>} the rows and the problems found
     */
    private function read(string $path): array
    {
        $handle = fopen($path, 'r');
        $header = fgetcsv($handle, escape: '');
        // Excel's byte order mark would otherwise stick to the first column name.
        $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header ?: []);

        foreach (['month', 'blood_type', 'bags'] as $column) {
            if (! in_array($column, $header, true)) {
                fclose($handle);

                return [[], ['The file needs the columns month, blood_type and bags (found: '.implode(', ', $header).').']];
            }
        }

        $currentMonth = now()->toDisplay()->format('Y-m');
        $rows = [];
        $errors = [];
        $seen = [];
        $line = 1;

        while (($cells = fgetcsv($handle, escape: '')) !== false) {
            $line++;
            if ($cells === [null] || count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }

            $row = array_combine($header, array_pad(array_map('trim', $cells), count($header), ''));

            if (isset($row['demo_bags']) && (int) $row['demo_bags'] > 0) {
                $errors[] = "Line {$line}: demo_bags is above 0. That file counts made-up demo requests; import real totals only.";

                continue;
            }

            $month = $row['month'];
            if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
                $errors[] = "Line {$line}: month \"{$month}\" must look like 2024-03.";

                continue;
            }
            if ($month >= $currentMonth) {
                $errors[] = "Line {$line}: month {$month} is not a finished month; the current month is still running.";

                continue;
            }
            if (Carbon::createFromFormat('Y-m', $month)->year < 2000) {
                $errors[] = "Line {$line}: month {$month} is implausibly old.";

                continue;
            }

            if (! in_array($row['blood_type'], self::TYPES, true)) {
                $errors[] = "Line {$line}: blood type \"{$row['blood_type']}\" must be one of ".implode(', ', self::TYPES).'.';

                continue;
            }

            if (! preg_match('/^\d{1,6}$/', $row['bags'])) {
                $errors[] = "Line {$line}: bags \"{$row['bags']}\" must be a whole number, zero or more.";

                continue;
            }

            $key = $month.'|'.$row['blood_type'];
            if (isset($seen[$key])) {
                $errors[] = "Line {$line}: {$month} {$row['blood_type']} already appears on line {$seen[$key]}.";

                continue;
            }
            $seen[$key] = $line;

            $rows[] = ['month' => $month, 'blood_type' => $row['blood_type'], 'bags' => (int) $row['bags']];
        }

        fclose($handle);

        return [$rows, $errors];
    }
}
