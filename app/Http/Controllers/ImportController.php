<?php

namespace App\Http\Controllers;

use App\Models\Upload;
use App\Jobs\ProcessCsvJob;
use App\Models\ImportLog;
use App\Models\Product;
use Illuminate\Http\Request;

class ImportController extends Controller
{

    public function index(Request $request)
    {

        $uploads = Upload::withCount('products')->orderBy('created_at', 'desc')->get();

        $statusFilter = $request->get('status');
        $productQuery = Product::with('upload')->orderBy('updated_at', 'desc');

        if (in_array($statusFilter, ['pending', 'processing', 'successful', 'failed'])) {
            $productQuery->where('status', $statusFilter);
        }

        $products = $productQuery->paginate(10, ['*'], 'products_page')->withQueryString();

        $logTypeFilter = $request->get('log_type');
        $logQuery = ImportLog::with('upload')->orderBy('created_at', 'desc');

        if (in_array($logTypeFilter, ['error', 'success', 'info', 'warning'])) {
            $logQuery->where('type', $logTypeFilter);
        }

        $logs = $logQuery->paginate(15, ['*'], 'logs_page')->withQueryString();


        return view('dashboard', compact('uploads', 'products', 'logs', 'statusFilter', 'logTypeFilter'));
    }


    public function upload(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|mimes:csv,txt|max:10240'
        ]);

        $file = $request->file('csv_file');

        $path = $file->store('csv_uploads');

        $upload = Upload::create([
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'status' => 'pending'
        ]);

        ProcessCsvJob::dispatch($upload->id);

        return redirect()
            ->back()
            ->with('success', 'CSV uploaded successfully.');
    }
}
