<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InstalledEquipment;
use App\Models\InstallationJob;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\SiteSurvey;
use App\Support\SearchHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    /**
     * Unified Global Omnisearch across all CRM data models.
     */
    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->input('q', ''));
        if (strlen($query) < 2) {
            return response()->json([
                'query'   => $query,
                'results' => [],
                'total'   => 0,
            ]);
        }

        $results = array_merge(
            $this->searchLeads($query),
            $this->searchQuotations($query),
            $this->searchJobs($query),
            $this->searchProjects($query),
            $this->searchEquipment($query),
            $this->searchInvoices($query),
            $this->searchSurveys($query),
            $this->searchProducts($query)
        );

        return response()->json([
            'query'   => $query,
            'results' => $results,
            'total'   => count($results),
        ]);
    }

    private function searchLeads(string $query): array
    {
        $leadsQuery = Lead::query();
        SearchHelper::whereContains($leadsQuery, ['customer_name', 'phone', 'email', 'site_address'], $query);
        $leads = $leadsQuery->take(4)->get();

        $items = [];
        foreach ($leads as $lead) {
            $items[] = [
                'type'     => 'Leads & Customers',
                'title'    => $lead->customer_name,
                'subtitle' => "📞 {$lead->phone} " . ($lead->site_address ? "• {$lead->site_address}" : ''),
                'url'      => route('leads.show', $lead),
                'badge'    => ucfirst($lead->status),
                'icon'     => 'user',
            ];
        }
        return $items;
    }

    private function searchQuotations(string $query): array
    {
        $qQuery = Quotation::with('lead');
        SearchHelper::whereContains($qQuery, ['quotation_no', 'lead.customer_name'], $query);
        $quotations = $qQuery->take(4)->get();

        $items = [];
        foreach ($quotations as $quotation) {
            $items[] = [
                'type'     => 'Quotations & Deals',
                'title'    => $quotation->quotation_no,
                'subtitle' => ($quotation->lead?->customer_name ?? 'N/A') . ' • ₹' . number_format((float) $quotation->total, 2),
                'url'      => route('quotations.show', $quotation),
                'badge'    => ucfirst($quotation->status),
                'icon'     => 'document',
            ];
        }
        return $items;
    }

    private function searchJobs(string $query): array
    {
        $jQuery = InstallationJob::with('quotation.lead');
        SearchHelper::whereContains($jQuery, ['job_no', 'quotation.lead.customer_name'], $query);
        $jobs = $jQuery->take(4)->get();

        $items = [];
        foreach ($jobs as $job) {
            $items[] = [
                'type'     => 'Tasks & Field Jobs',
                'title'    => $job->job_no,
                'subtitle' => ($job->quotation?->lead?->customer_name ?? 'N/A') . ' • ' . ucfirst(str_replace('_', ' ', $job->status)),
                'url'      => route('jobs.show', $job),
                'badge'    => 'Field Job',
                'icon'     => 'wrench',
            ];
        }
        return $items;
    }

    private function searchProjects(string $query): array
    {
        $pQuery = Project::query();
        SearchHelper::whereContains($pQuery, ['project_code', 'title'], $query);
        $projects = $pQuery->take(4)->get();

        $items = [];
        foreach ($projects as $project) {
            $items[] = [
                'type'     => 'Infrastructure Projects',
                'title'    => $project->project_code . ' — ' . $project->title,
                'subtitle' => 'Status: ' . ucfirst(str_replace('_', ' ', $project->status)),
                'url'      => route('projects.show', $project),
                'badge'    => 'Project',
                'icon'     => 'briefcase',
            ];
        }
        return $items;
    }

    private function searchEquipment(string $query): array
    {
        $eQuery = InstalledEquipment::with('lead');
        SearchHelper::whereContains($eQuery, ['equipment_name', 'serial_number', 'mac_address', 'location_tag', 'lead.customer_name'], $query);
        $equipments = $eQuery->take(4)->get();

        $items = [];
        foreach ($equipments as $equipment) {
            $items[] = [
                'type'     => 'Cameras & Equipment',
                'title'    => $equipment->equipment_name,
                'subtitle' => "S/N: " . ($equipment->serial_number ?: 'N/A') . " • " . ($equipment->lead?->customer_name ?? 'N/A'),
                'url'      => route('equipment.show', $equipment),
                'badge'    => 'Asset',
                'icon'     => 'camera',
            ];
        }
        return $items;
    }

    private function searchInvoices(string $query): array
    {
        $iQuery = Invoice::with('quotation.lead');
        SearchHelper::whereContains($iQuery, ['invoice_no', 'quotation.lead.customer_name'], $query);
        $invoices = $iQuery->take(4)->get();

        $items = [];
        foreach ($invoices as $inv) {
            $items[] = [
                'type'     => 'Invoices & Billing',
                'title'    => $inv->invoice_no,
                'subtitle' => ($inv->quotation?->lead?->customer_name ?? 'N/A') . ' • Total: ₹' . number_format((float) $inv->total, 2),
                'url'      => route('invoices.show', $inv),
                'badge'    => ucfirst($inv->status),
                'icon'     => 'receipt',
            ];
        }
        return $items;
    }

    private function searchSurveys(string $query): array
    {
        $sQuery = SiteSurvey::with('lead');
        SearchHelper::whereContains($sQuery, ['site_address', 'contact_person', 'lead.customer_name'], $query);
        $surveys = $sQuery->take(3)->get();

        $items = [];
        foreach ($surveys as $survey) {
            $items[] = [
                'type'     => 'Site Surveys',
                'title'    => "Survey for " . ($survey->lead?->customer_name ?? 'Client'),
                'subtitle' => ($survey->site_address ?: 'No address') . " • " . ucfirst($survey->status),
                'url'      => route('site-surveys.show', $survey),
                'badge'    => 'Survey',
                'icon'     => 'clipboard',
            ];
        }
        return $items;
    }

    private function searchProducts(string $query): array
    {
        $prodQuery = Product::query();
        SearchHelper::whereContains($prodQuery, ['name', 'model_no', 'sku', 'brand', 'category'], $query);
        $products = $prodQuery->take(3)->get();

        $items = [];
        foreach ($products as $prod) {
            $items[] = [
                'type'     => 'Product Catalog',
                'title'    => $prod->name,
                'subtitle' => "Model: " . ($prod->model_no ?: 'N/A') . " • Price: ₹" . number_format((float) $prod->unit_price, 2),
                'url'      => route('products.index', ['search' => $prod->name]),
                'badge'    => 'Product',
                'icon'     => 'cube',
            ];
        }
        return $items;
    }
}
