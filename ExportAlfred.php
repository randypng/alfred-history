<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Every vintage of the release series Clometrix measures, from the St. Louis
 * Fed's ALFRED archive, written to files for a data archive (Randy, 30
 * November 2026: keep a full copy of the first prints, in case the API
 * changes; it is the backbone of the release history).
 *
 * For each series, into <to>/<SERIES>/:
 *
 *   meta.json            the series as FRED describes it: title, units,
 *                        frequency, seasonal adjustment, notes
 *   release-dates.csv    every vintage date: each day a new release or
 *                        revision of the series came out
 *   all-vintages.csv.gz  every value the series has ever had: observation
 *                        date, value, and the days it was the current one
 *                        (realtime_start to realtime_end)
 *   first-print.csv      each observation's first published value, the one
 *                        the market reacted to, with the day it came out
 *
 * The series are those release:first-prints reads (FirstPrints::SERIES),
 * ADP's private employment and the household count it is set against
 * (RegionFigures), and a few more releases worth keeping (EXTRA).
 *
 *   php artisan alfred:export --to=/home/clometrix/alfred-export
 *
 * About two calls a series, more for the long weekly ones, 0.6 seconds
 * apart: FRED allows 120 a minute. Only reads ALFRED; writes nothing to the
 * database. The key never appears in an error.
 */
class ExportAlfred extends Command
{
	protected $signature = 'alfred:export
							{--to= : Folder to write into; made if missing. Not inside the site}
							{--series= : One series only, by its FRED id}
							{--sleep=0.6 : Seconds between ALFRED calls}';

	protected $description = 'Write every ALFRED vintage of the release series to files, for a data archive';

	/** Releases kept beside the ones the site measures: FRED id => why */
	public const EXTRA = [
		'UMCSENT'	=> 'University of Michigan consumer sentiment',
		'DFEDTARU'	=> 'Federal funds target range, upper limit',
		'DFEDTARL'	=> 'Federal funds target range, lower limit',
		'M2SL'		=> 'M2 money stock',
		'INDPRO'	=> 'Industrial production',
		'HOUST'		=> 'Housing starts',
	];

	protected const API = 'https://api.stlouisfed.org/fred/';

	public function handle(): int
	{
		$to		= rtrim((string) $this->option('to'), '/');
		$key	= (string) config('services.agencies.fred.key');

		if ( $to === '' || str_starts_with(realpath(dirname($to)) ?: $to, base_path()) ) {
			$this->error('Give --to a folder outside the site, such as ~/alfred-export.');
			return self::FAILURE;
		}
		if ( $key === '' ) {
			$this->error('No FRED key here (services.agencies.fred.key).');
			return self::FAILURE;
		}
		if ( !is_dir($to) && !mkdir($to, 0775, true) ) {
			$this->error('Cannot make ' . $to);
			return self::FAILURE;
		}

		$series = $this->option('series') ? [ strtoupper((string) $this->option('series')) ] : self::series();
		$failed = [];

		foreach ( $series as $id ) {
			try {
				$this->export($id, $to . '/' . $id, $key);
			} catch ( \Throwable $e ) {
				// The address holds the key: only the message's first line
				$failed[] = $id;
				$this->warn($id . ': failed, ' . strtok(str_replace($key, '***', $e->getMessage()), "\n"));
			}
		}

		$this->info(count($series) - count($failed) . ' of ' . count($series) . ' series written to ' . $to . ( $failed ? '. Failed: ' . implode(', ', $failed) : '' ));

		return $failed ? self::FAILURE : self::SUCCESS;
	}

	/** The FRED ids to export, each once */
	public static function series(): array
	{
		$ids = array_map(fn ( $s ) => $s[0], FirstPrints::SERIES);

		return array_values(array_unique(array_merge($ids, [ 'ADPMNUSNERSA', 'NPPTTL' ], array_keys(self::EXTRA))));
	}

	/** One series' four files */
	protected function export(string $id, string $dir, string $key): void
	{
		if ( !is_dir($dir) ) {
			mkdir($dir, 0775, true);
		}

		$meta = $this->alfred('series', [ 'series_id' => $id ], $key)['seriess'][0] ?? null;
		if ( !$meta ) {
			throw new \RuntimeException('FRED does not know this series');
		}
		file_put_contents($dir . '/meta.json', json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");

		// Every day the series changed
		$dates = [];
		for ( $offset = 0; ; $offset += 10000 ) {
			$page	= $this->alfred('series/vintagedates', [ 'series_id' => $id, 'limit' => 10000, 'offset' => $offset ], $key)['vintage_dates'] ?? [];
			$dates	= array_merge($dates, $page);
			if ( count($page) < 10000 ) {
				break;
			}
		}
		file_put_contents($dir . '/release-dates.csv', "vintage_date\n" . implode("\n", $dates) . "\n");

		// Every value it has ever had, a page of 100,000 at a time
		$gz		= gzopen($dir . '/all-vintages.csv.gz', 'wb9');
		$first	= [];
		$rows	= 0;
		gzwrite($gz, "date,value,realtime_start,realtime_end\n");

		// ALFRED answers for at most 2,000 vintage dates at once: the daily
		// target range has over 5,000 (DFEDTARU, DFEDTARL, refused on 30
		// November; 1.259.1). Such a series is asked for in windows of 2,000
		// vintage dates, and a value the windows cut in two is joined again
		$windows = [];
		foreach ( array_chunk($dates, 2000) as $i => $chunk ) {
			$next		= array_chunk($dates, 2000)[$i + 1][0] ?? null;
			$windows[]	= [ $i === 0 ? '1776-07-04' : $chunk[0], $next ? date('Y-m-d', strtotime($next . ' -1 day')) : '9999-12-31' ];
		}
		$windows = $windows ?: [ [ '1776-07-04', '9999-12-31' ] ];

		$all = [];
		foreach ( $windows as [ $start, $end ] ) {
			for ( $offset = 0; ; $offset += 100000 ) {
				$page = $this->alfred('series/observations', [
					'series_id' => $id, 'realtime_start' => $start, 'realtime_end' => $end,
					'limit' => 100000, 'offset' => $offset, 'sort_order' => 'asc',
				], $key)['observations'] ?? [];

				foreach ( $page as $o ) {
					$all[$o['date']][] = [ $o['value'], $o['realtime_start'], $o['realtime_end'] ];
				}
				if ( count($page) < 100000 ) {
					break;
				}
			}
		}

		ksort($all);
		foreach ( $all as $date => $spans ) {
			usort($spans, fn ( $a, $b ) => strcmp($a[1], $b[1]));
			$joined = [];
			foreach ( $spans as $span ) {
				$last = count($joined) - 1;
				if ( $last >= 0 && $joined[$last][0] === $span[0] && date('Y-m-d', strtotime($joined[$last][2] . ' +1 day')) === $span[1] ) {
					$joined[$last][2] = $span[2];
				} else {
					$joined[] = $span;
				}
			}
			foreach ( $joined as [ $value, $from, $until ] ) {
				gzwrite($gz, $date . ',' . $value . ',' . $from . ',' . $until . "\n");
				$rows++;
				// The first value published for each date: "." is a gap, not a figure
				if ( $value !== '.' && ( !isset($first[$date]) || $from < $first[$date][1] ) ) {
					$first[$date] = [ $value, $from ];
				}
			}
		}
		gzclose($gz);

		ksort($first);
		$csv = "date,first_value,published\n";
		foreach ( $first as $date => [ $value, $published ] ) {
			$csv .= $date . ',' . $value . ',' . $published . "\n";
		}
		file_put_contents($dir . '/first-print.csv', $csv);

		$this->line($id . ': ' . count($dates) . ' release dates, ' . number_format($rows) . ' values, ' . count($first) . ' first prints');
	}

	/** One ALFRED call, as JSON, after the pause FRED's limit asks for */
	protected function alfred(string $path, array $query, string $key): array
	{
		usleep((int) ( (float) $this->option('sleep') * 1000000 ));

		$response = Http::timeout(120)->connectTimeout(20)->retry(3, 5000, throw: false)
			->get(self::API . $path, $query + [ 'api_key' => $key, 'file_type' => 'json' ]);

		if ( !$response->successful() ) {
			throw new \RuntimeException($path . ' answered HTTP ' . $response->status() . ': ' . mb_substr((string) ( $response->json('error_message') ?? '' ), 0, 200));
		}

		return (array) $response->json();
	}
}
