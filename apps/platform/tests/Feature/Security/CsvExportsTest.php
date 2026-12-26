<?php

declare(strict_types=1);

use App\Support\Csv;
use Illuminate\Support\Facades\File;

/* S23.17, security review gap 6: no CSV RealPod hands out can carry a formula. */

it('makes formula-looking cells plain text and leaves numbers alone', function (mixed $value, string $expected) {
    expect(Csv::cell($value))->toBe($expected);
})->with([
    ['=HYPERLINK("http://evil.test","Click")', '\'=HYPERLINK("http://evil.test","Click")'],
    ['+1+1', "'+1+1"],
    ['-2+3', "'-2+3"],
    ['@SUM(A1)', "'@SUM(A1)"],
    ["\tcmd", "'\tcmd"],
    ["\rcmd", "'\rcmd"],
    ['Grace Hill', 'Grace Hill'],
    ['-12.50', '-12.50'],
    [-3, '-3'],
    [4.5, '4.5'],
    [null, ''],
]);

it('writes rows through the helper', function () {
    $out = fopen('php://temp', 'r+');
    expect($out)->not->toBeFalse();
    Csv::row($out, ['=1+2', 'ok', -5]);
    rewind($out);

    expect(stream_get_contents($out))->toBe("'=1+2,ok,-5\n");
});

it('sends every export through the helper', function () {
    $raw = collect(File::allFiles(app_path()))
        ->filter(fn (SplFileInfo $file) => str_contains((string) file_get_contents($file->getPathname()), 'fputcsv('))
        ->reject(fn (SplFileInfo $file) => $file->getPathname() === app_path('Support/Csv.php'))
        ->reject(fn (SplFileInfo $file) => str_contains((string) file_get_contents($file->getPathname()), 'Csv::'))
        ->map(fn (SplFileInfo $file) => str_replace(app_path().'/', '', $file->getPathname()))
        ->values()->all();

    expect($raw)->toBe([]);
});
