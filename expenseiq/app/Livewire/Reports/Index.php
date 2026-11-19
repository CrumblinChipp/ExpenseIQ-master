<?php

namespace App\Livewire\Reports;

use App\Models\Category;
use App\Services\ReportService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Index extends Component
{
    // Year shown in the calendar and the category / month chart.
    // (The trend charts always show the most recent 30 days and 12 weeks.)
    public $year;

    // Export Modal
    public bool $showExportModal = false;

    public $exportFrom;
    public $exportTo;
    public $exportCategory = 'all';
    public $exportFormat = 'csv';

    public function mount()
    {
        $this->year = now()->year;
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

    // =========================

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

        // The year comes from the browser, so only accept a year that is in the list.
        $year = (int) $this->year;

        if (! in_array($year, $years, true)) {
            $year = now()->year;
        }

        $this->year = $year;

        return view('livewire.reports.index', [
            'year' => $year,
            'years' => $years,
            'overview' => $service->getRecordsOverview(Auth::id(), $year),
            'categories' => Category::visibleTo(Auth::id())->orderBy('category_name')->get(),
        ])->layout('layouts.app');
    }
}