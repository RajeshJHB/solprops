<?php

namespace App\Http\Controllers;

use App\Actions\ImportHistoricalInvoices;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\InvoiceImportRequest;
use App\Models\UnitLease;
use App\Support\LeaseScreenReturn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class InvoiceImportController extends Controller implements HasMiddleware
{
    use ResolvesPortfolio;

    public static function middleware(): array
    {
        return [
            'auth',
            'verified',
            EnsurePropertyManager::class,
        ];
    }

    public function create(Request $request, UnitLease $unitLease): View
    {
        $this->ensureRentalAccess($request, 'unit_lease', $unitLease->id);

        return view('invoices.import', [
            'lease' => $unitLease,
            'from' => LeaseScreenReturn::fromRequest($request),
        ]);
    }

    public function store(
        InvoiceImportRequest $request,
        UnitLease $unitLease,
        ImportHistoricalInvoices $import,
    ): RedirectResponse {
        $this->ensureRentalAccess($request, 'unit_lease', $unitLease->id);

        try {
            $count = $import($unitLease, $request->file('spreadsheet'), $request->user());
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('property-details.rental-ids.invoices.import', $this->importQuery($unitLease, $request))
                ->withInput()
                ->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('property-details.rental-ids.invoices.import', $this->importQuery($unitLease, $request))
                ->withInput()
                ->with('error', 'The spreadsheet could not be imported. Check the file and try again.');
        }

        $label = $count === 1 ? 'invoice' : 'invoices';

        return redirect()
            ->to($this->returnUrl($unitLease, $request))
            ->with('success', "Imported {$count} {$label} for {$unitLease->rentalIdLabel()}.");
    }

    /**
     * @return array{unitLease: UnitLease, from?: string}
     */
    private function importQuery(UnitLease $lease, Request $request): array
    {
        $from = LeaseScreenReturn::fromRequest($request);

        return array_filter([
            'unitLease' => $lease,
            'from' => $from,
        ]);
    }

    private function returnUrl(UnitLease $lease, Request $request): string
    {
        $from = LeaseScreenReturn::fromRequest($request);

        if ($from === LeaseScreenReturn::RENTAL_IDS) {
            return route('property-details.rental-ids');
        }

        if ($lease->isCurrentOnUnit() && $lease->unit) {
            return route('units.edit', $lease->unit);
        }

        return route('property-details.rental-ids.edit', $lease);
    }
}
