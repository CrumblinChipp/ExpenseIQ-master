<?php

namespace App\Livewire\Reports;

use App\Models\Category;
use App\Services\ReportService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Index extends Component
{
    public $year;

    // Category ids ticked in the filter (strings, because that is what checkboxes send).
    // Everything ticked = "All categories".
    public array $selectedCategories = [];

    // Export Modal
    public bool $showExportModal = false;

    public $exportFrom;
    public $exportTo;
    public $exportCategory = 'all';
    public $exportFormat = 'csv';

    public function mount()
    {
        $this->year = now()->year;
        $this->selectedCategories = $this->visibleCategoryIds();
    }

    // =========================
    // Category filter
    // =========================

    protected function visibleCategoryIds(): array
    {
        return Category::visibleTo(Auth::id())
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    /** The ids come from the browser, so only keep categories this user may really see. */
    protected function validSelection(array $visible): array
    {
        return array_values(array_intersect($visible, array_map('strval', $this->selectedCategories)));
    }

    /** "All categories" checkbox: everything ticked -> untick all, otherwise tick all. */
    public function toggleAllCategories(): void
    {
        $all = $this->visibleCategoryIds();

        $this->selectedCategories = count($this->validSelection($all)) === count($all) ? [] : $all;
    }

    // =========================
    // Export Modal
    // =========================

    public function openExportModal()
    {
        $this->exportFrom = now()->startOfMonth()->format('Y-m-d');
        $this->exportTo = now()->endOfMonth()->format('Y-m-d');
        $this->exportCategory = 'all';
        $this->exportFormat = 'csv';

        $this->showExportModal = true;
    }

    public function closeExportModal()
    {
        $this->showExportModal = false;
    }

    public function downloadReport()
    {
        $route = $this->exportFormat === 'pdf'
            ? 'reports.export.pdf'
            : 'reports.export.csv';

        return redirect()->route($route, [
            'from' => $this->exportFrom,
            'to' => $this->exportTo,
            'category' => $this->exportCategory,
        ]);
    }

    public function render()
    {
        $service = app(ReportService::class);
        $years = $service->availableYears(Auth::id());

        $year = (int) $this->year;

        if (! in_array($year, $years, true)) {
            $year = now()->year;
        }

        $this->year = $year;

        $categories = Category::visibleTo(Auth::id())->orderBy('category_name')->get();

        $visible     = $categories->pluck('id')->map(fn ($id) => (string) $id)->all();
        $selected    = $this->validSelection($visible);
        $allSelected = count($selected) === count($visible);

        return view('livewire.reports.index', [
            'year' => $year,
            'years' => $years,
            'overview' => $service->getRecordsOverview(
                Auth::id(),
                $year,
                $allSelected ? null : array_map('intval', $selected)
            ),
            'categories' => $categories,
            'allSelected' => $allSelected,
            'selectedCount' => count($selected),
            // Changes whenever the filter changes, so the charts are rebuilt (see the view).
            'filterKey' => $allSelected ? 'all' : md5(implode(',', $selected)),
        ])->layout('layouts.app');
    }
}