<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Platform;
use App\Models\TimeEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Monthly work report. Months and dates follow Europe/Athens. Entries use the work date. */
class ReportController extends Controller
{
    private const TZ = 'Europe/Athens';

    public function index(Request $request): View
    {
        [$filters, $start, $end] = $this->filters($request);
        $entries = $this->entries($filters, $start, $end)->get();

        // Group per developer, keep each author's own entries in order.
        $byAuthor = $entries->groupBy('author_id')->map(function ($rows) {
            return [
                'author' => $rows->first()->author,
                'entries' => $rows,
                'total_minutes' => (int) $rows->sum('minutes'),
            ];
        })->sortBy(fn ($g) => $g['author']->name);

        return view('admin.reports.index', [
            'filters' => $filters,
            'month' => $start->format('Y-m'),
            'groups' => $byAuthor,
            'grandTotal' => (int) $entries->sum('minutes'),
            'developers' => User::whereIn('role', ['admin', 'developer'])->orderBy('name')->get(),
            'platforms' => Platform::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse|Response
    {
        [$filters, $start, $end] = $this->filters($request);
        $entries = $this->entries($filters, $start, $end)->get();

        $filename = 'report-'.$start->format('Y-m').'.csv';

        return response()->streamDownload(function () use ($entries) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Excel reads Greek text correctly.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Συντάκτης', 'Ημερομηνία εργασίας', 'Περιγραφή', 'Αναφορά', 'Τίτλος θέματος', 'Πλατφόρμα', 'Κατηγορία', 'Διάρκεια (λεπτά)']);

            $grouped = $entries->groupBy('author_id')->sortBy(fn ($rows) => $rows->first()->author->name);
            foreach ($grouped as $rows) {
                foreach ($rows as $e) {
                    fputcsv($out, [
                        $e->author->name,
                        $e->work_date->timezone(self::TZ)->format('d/m/Y'),
                        $e->description,
                        $e->issue->reference,
                        $e->issue->title,
                        $e->issue->platform?->name,
                        $e->issue->category?->name,
                        $e->minutes,
                    ]);
                }
                fputcsv($out, ['Σύνολο '.$rows->first()->author->name, '', '', '', '', '', '', (int) $rows->sum('minutes')]);
            }

            fputcsv($out, ['Γενικό σύνολο', '', '', '', '', '', '', (int) $entries->sum('minutes')]);
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** @return array{0: array, 1: CarbonImmutable, 2: CarbonImmutable} */
    private function filters(Request $request): array
    {
        $monthInput = $request->query('month', CarbonImmutable::now(self::TZ)->format('Y-m'));
        $start = CarbonImmutable::createFromFormat('Y-m-d', $monthInput.'-01', self::TZ)
            ?: CarbonImmutable::now(self::TZ)->startOfMonth();
        $start = $start->startOfMonth();
        $end = $start->endOfMonth();

        $filters = [
            'author_id' => $request->query('author_id') ?: null,
            'platform_id' => $request->query('platform_id') ?: null,
            'category_id' => $request->query('category_id') ?: null,
        ];

        return [$filters, $start, $end];
    }

    private function entries(array $filters, CarbonImmutable $start, CarbonImmutable $end)
    {
        return TimeEntry::query()
            ->with(['author', 'issue.platform', 'issue.category'])
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->when($filters['author_id'], fn (Builder $q, $v) => $q->where('author_id', $v))
            ->when($filters['platform_id'], fn (Builder $q, $v) => $q->whereHas('issue', fn ($i) => $i->where('platform_id', $v)))
            ->when($filters['category_id'], fn (Builder $q, $v) => $q->whereHas('issue', fn ($i) => $i->where('category_id', $v)))
            ->orderBy('work_date')
            ->orderBy('id');
    }
}
